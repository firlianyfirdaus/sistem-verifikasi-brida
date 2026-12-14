#!/usr/bin/env python3
"""
Pengolahan LOKAL untuk gambar dan PDF hasil pindai (keputusan K-12, K-13).
Tidak ada data yang keluar dari komputer: tidak mengakses jaringan.

Pemakaian:
    python olah_gambar.py ocr <path> [--mode daftar|dokumen] [--maks-halaman 30]
        OCR lokal (Tesseract) + hitung baris tabel dari garis tabel.
        --mode daftar : untuk daftar nama (kelompok A). Teks yang dikembalikan HANYA
                        bagian di atas tabel (judul/kop), sudah disamarkan.
                        Isi tabel tidak pernah dikembalikan, hanya jumlah barisnya.
        --mode dokumen: untuk dokumen resmi (kelompok D). Teks seluruh halaman,
                        sudah disamarkan.

    python olah_gambar.py blur <path_gambar> <path_keluaran>
        Samarkan (blur) wajah pada foto kegiatan (kelompok B).

    python olah_gambar.py debug-tabel <path> <folder_keluaran>
        Diagnosis penghitung baris: tulis gambar tiap halaman dengan garis tabel (merah),
        baris terisi (hijau), kosong (abu-abu), judul (biru). Simpan di LUAR folder proyek.

    python olah_gambar.py deteksi-tabel <path>
        Apakah gambar/halaman pertama didominasi tabel (pengaman: gambar kelompok C/D
        yang ternyata daftar nama diperlakukan sebagai kelompok A).

Keluaran selalu satu objek JSON di stdout.

Kebutuhan: pytesseract, opencv-python (<5, karena detektor wajah Haar ikut terpasang),
pypdfium2 (sudah ikut pdfplumber), dan program Tesseract (atur TESSERACT_BIN bila
tidak ada di PATH, mis. C:\\Program Files\\Tesseract-OCR\\tesseract.exe).
"""
import argparse
import json
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from ekstrak import _impor_pdfplumber, samarkan  # noqa: E402

EKSTENSI_GAMBAR = (".png", ".jpg", ".jpeg")
DPI_OCR = 200


def _cv2():
    try:
        import cv2  # noqa: F401
        import numpy  # noqa: F401
        return cv2
    except ImportError:
        _keluar({"ok": False, "galat": "opencv-python belum terpasang (pip install \"opencv-python<5\")"})


def _keluar(data, kode=0):
    sys.stdout.write(json.dumps(data, ensure_ascii=False))
    sys.exit(kode)


# --------------------------------------------------------------------------
# Memuat halaman sebagai gambar
# --------------------------------------------------------------------------

def muat_halaman(path, maks):
    """Kembalikan daftar gambar BGR (numpy) per halaman."""
    cv2 = _cv2()
    import numpy as np

    if path.lower().endswith(EKSTENSI_GAMBAR):
        data = np.fromfile(path, dtype=np.uint8)  # aman untuk path Windows berkarakter non-ASCII
        img = cv2.imdecode(data, cv2.IMREAD_COLOR)
        if img is None:
            raise ValueError("gambar tidak dapat dibaca")
        return [img]

    _impor_pdfplumber()  # memastikan pypdfium2 (dependensi pdfplumber) terlihat
    import pypdfium2 as pdfium

    pdf = pdfium.PdfDocument(path)
    hasil = []
    for i in range(min(len(pdf), maks)):
        pil = pdf[i].render(scale=DPI_OCR / 72).to_pil().convert("RGB")
        hasil.append(cv2.cvtColor(np.array(pil), cv2.COLOR_RGB2BGR))
    return hasil


# --------------------------------------------------------------------------
# Deteksi tabel dari garis
# --------------------------------------------------------------------------

def garis_horizontal(img):
    """Posisi y garis horizontal panjang (>= 40% lebar), dari atas ke bawah."""
    cv2 = _cv2()
    abu = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
    biner = cv2.adaptiveThreshold(~abu, 255, cv2.ADAPTIVE_THRESH_MEAN_C, cv2.THRESH_BINARY, 15, -2)
    lebar = img.shape[1]
    kernel = cv2.getStructuringElement(cv2.MORPH_RECT, (max(30, lebar // 3), 1))
    garis = cv2.morphologyEx(biner, cv2.MORPH_OPEN, kernel)
    baris_aktif = (garis > 0).sum(axis=1) >= lebar * 0.4
    ys, mulai = [], None
    for y, aktif in enumerate(baris_aktif):
        if aktif and mulai is None:
            mulai = y
        elif not aktif and mulai is not None:
            ys.append((mulai + y) // 2)
            mulai = None
    # gabungkan garis yang sangat berdekatan (garis tebal / ganda)
    rapat = []
    for y in ys:
        if not rapat or y - rapat[-1] > 8:
            rapat.append(y)
    return rapat, biner, garis


def hitung_baris_tabel(img, detail=False):
    """Hitung baris tabel yang terisi berdasarkan garis horizontal.

    - Baris pertama di antara dua garis teratas dianggap judul kolom dan dilewati.
    - Baris 'terisi' = ada tinta di luar kolom nomor (12% kiri lebar gambar).
    Kembalikan dict: {garis, baris_terisi, y_atas, y_bawah[, pita]} atau None bila bukan tabel.
    pita (bila detail=True) = [(atas, bawah, 'judul'|'terisi'|'kosong')].
    """
    ys, biner, garis = garis_horizontal(img)
    if len(ys) < 4:  # minimal judul + 2 baris
        return {"garis": len(ys), "baris_terisi": 0, "y_atas": None, "y_bawah": None, "pita": [], "ys": ys} if detail else None
    cv2 = _cv2()
    # tinta tanpa garis tabel (horizontal & vertikal)
    tinggi, lebar = biner.shape
    kv = cv2.getStructuringElement(cv2.MORPH_RECT, (1, max(20, tinggi // 40)))
    vertikal = cv2.morphologyEx(biner, cv2.MORPH_OPEN, kv)
    tinta = cv2.subtract(cv2.subtract(biner, garis), vertikal)

    kolom_nomor = int(lebar * 0.12)
    terisi = 0
    pita = [(ys[0], ys[1], "judul")]
    for i in range(1, len(ys) - 1):  # lewati baris judul (ys[0]..ys[1])
        atas, bawah = ys[i] + 3, ys[i + 1] - 3
        if bawah - atas < 6:
            continue
        p = tinta[atas:bawah, kolom_nomor:]
        # ambang: sisa garis/derau ~0.1, baris bertulisan > 2 (piksel tinta per kolom piksel)
        if (p > 0).sum() > p.shape[1] * 0.5:
            terisi += 1
            pita.append((ys[i], ys[i + 1], "terisi"))
        else:
            pita.append((ys[i], ys[i + 1], "kosong"))
    hasil = {"garis": len(ys), "baris_terisi": terisi, "y_atas": ys[0], "y_bawah": ys[-1]}
    if detail:
        hasil.update({"pita": pita, "ys": ys})
    return hasil


def didominasi_tabel(img):
    info = hitung_baris_tabel(img)
    if not info:
        return False, info
    tinggi = img.shape[0]
    return (info["garis"] >= 8 and (info["y_bawah"] - info["y_atas"]) > tinggi * 0.35), info


# --------------------------------------------------------------------------
# OCR
# --------------------------------------------------------------------------

def _tesseract():
    try:
        import pytesseract
    except ImportError:
        _keluar({"ok": False, "galat": "pytesseract belum terpasang (pip install pytesseract)"})
    if os.environ.get("TESSERACT_BIN"):
        pytesseract.pytesseract.tesseract_cmd = os.environ["TESSERACT_BIN"]
    try:
        pytesseract.get_tesseract_version()
    except Exception:
        _keluar({"ok": False, "galat": "program Tesseract tidak ditemukan (atur TESSERACT_BIN di .env)"})
    return pytesseract


def ocr_teks(pytesseract, img):
    cv2 = _cv2()
    abu = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
    try:
        return pytesseract.image_to_string(abu, lang="ind+eng")
    except Exception:
        return pytesseract.image_to_string(abu)


def perintah_ocr(path, mode, maks):
    pyt = _tesseract()
    halaman = muat_halaman(path, maks)
    hitung = {"nik": 0, "nip": 0, "telp": 0, "email": 0}
    keluaran, tabel, berteks = [], [], 0

    for no, img in enumerate(halaman, start=1):
        info = hitung_baris_tabel(img)
        if mode == "daftar" and info:
            # HANYA area di atas tabel (judul/kop) yang dibaca; isi tabel tak pernah di-OCR.
            atas = img[: max(info["y_atas"] - 2, 0)]
            teks = ocr_teks(pyt, atas) if atas.shape[0] > 20 else ""
            teks += f"\n[TABEL DAFTAR NAMA hal. {no}: isi tidak dibaca; {info['baris_terisi']} baris terisi (dihitung dari garis tabel)]"
        elif mode == "daftar":
            # Halaman daftar tanpa garis tabel: jangan baca isinya sama sekali.
            teks = "[halaman daftar tanpa garis tabel: isi tidak dibaca]"
        else:
            teks = ocr_teks(pyt, img)

        if info:
            tabel.append({
                "halaman_awal": no, "halaman_akhir": no,
                "baris_terisi": info["baris_terisi"], "kolom": [],
                "daftar_nama": mode == "daftar", "sumber": "garis_tabel",
            })
        if len(teks.strip()) >= 30:
            berteks += 1
        keluaran.append({"halaman": no, "teks": samarkan(teks.strip(), hitung)})

    # Tabel daftar lintas halaman: jumlahkan halaman berurutan.
    gabung = []
    for t in tabel:
        if gabung and gabung[-1]["daftar_nama"] and t["daftar_nama"] and gabung[-1]["halaman_akhir"] == t["halaman_awal"] - 1:
            gabung[-1]["halaman_akhir"] = t["halaman_akhir"]
            gabung[-1]["baris_terisi"] += t["baris_terisi"]
        else:
            gabung.append(t)

    n = len(keluaran)
    skor = round(berteks / n, 3) if n else 0.0
    return {
        "ok": True,
        "sumber_teks": "ocr_lokal",
        "mode": mode,
        "jumlah_halaman": n,
        "halaman_dibaca": n,
        "halaman_berteks": berteks,
        "terpindai": True,
        "skor_kualitas": skor,
        "halaman": keluaran,
        "tabel": gabung,
        "tersamar": hitung,
        "halaman_terpilih": [h["halaman"] for h in keluaran][:15],
    }


# --------------------------------------------------------------------------
# Blur wajah
# --------------------------------------------------------------------------

def _iou(a, b):
    ax0, ay0, aw, ah = a
    bx0, by0, bw, bh = b
    ix = max(0, min(ax0 + aw, bx0 + bw) - max(ax0, bx0))
    iy = max(0, min(ay0 + ah, by0 + bh) - max(ay0, by0))
    irisan = ix * iy
    gabungan = aw * ah + bw * bh - irisan
    return irisan / gabungan if gabungan else 0.0


def deteksi_wajah(cv2, abu):
    """Gabungan tiga detektor Haar dengan aturan konfirmasi.

    Detektor 'frontalface_default' paling peka tetapi sering salah menganggap logo atau
    tulisan sebagai wajah (teruji: logo di baju ikut ter-blur). Padahal tulisan spanduk
    justru bukti yang perlu dibaca. Karena itu:
      - deteksi 'alt2' (frontal) dan 'profileface' (samping, dua arah) langsung dipakai;
      - deteksi 'default' hanya dipakai bila dikonfirmasi detektor lain (IoU >= 0.3).
    Kotak yang saling tumpang-tindih digabung menjadi satu.
    """
    def muat(nama):
        det = cv2.CascadeClassifier(os.path.join(cv2.data.haarcascades, nama))
        return None if det.empty() else det

    d_default = muat("haarcascade_frontalface_default.xml")
    d_alt2 = muat("haarcascade_frontalface_alt2.xml")
    d_profil = muat("haarcascade_profileface.xml")
    if not (d_default and d_alt2 and d_profil):
        return None

    def jalankan(det, gambar):
        return [tuple(int(v) for v in r) for r in det.detectMultiScale(gambar, scaleFactor=1.1, minNeighbors=5, minSize=(24, 24))]

    lebar = abu.shape[1]
    alt2 = jalankan(d_alt2, abu)
    profil = jalankan(d_profil, abu) + [
        (lebar - x - w, y, w, h) for (x, y, w, h) in jalankan(d_profil, cv2.flip(abu, 1))
    ]
    pasti = alt2 + profil
    default = [k for k in jalankan(d_default, abu) if any(_iou(k, p) >= 0.3 for p in pasti)]

    # Gabungkan kotak yang tumpang-tindih (wajah yang sama dari beberapa detektor).
    hasil = []
    for k in pasti + default:
        for i, h in enumerate(hasil):
            if _iou(k, h) >= 0.3:
                x0, y0 = min(k[0], h[0]), min(k[1], h[1])
                x1, y1 = max(k[0] + k[2], h[0] + h[2]), max(k[1] + k[3], h[1] + h[3])
                hasil[i] = (x0, y0, x1 - x0, y1 - y0)
                break
        else:
            hasil.append(k)
    return hasil


def perintah_blur(masuk, keluar):
    cv2 = _cv2()
    import numpy as np

    img = cv2.imdecode(np.fromfile(masuk, dtype=np.uint8), cv2.IMREAD_COLOR)
    if img is None:
        return {"ok": False, "galat": "gambar tidak dapat dibaca"}
    abu = cv2.equalizeHist(cv2.cvtColor(img, cv2.COLOR_BGR2GRAY))
    kotak = deteksi_wajah(cv2, abu)
    if kotak is None:
        return {"ok": False, "galat": "detektor wajah tidak ada (pakai opencv-python <5)"}

    for (x, y, w, h) in kotak:
        # perluas 20% supaya rambut/dagu ikut tersamar
        px, py = int(w * 0.2), int(h * 0.2)
        x0, y0 = max(x - px, 0), max(y - py, 0)
        x1, y1 = min(x + w + px, img.shape[1]), min(y + h + py, img.shape[0])
        area = img[y0:y1, x0:x1]
        k = max(31, (max(area.shape[:2]) // 2) | 1)
        img[y0:y1, x0:x1] = cv2.GaussianBlur(area, (k, k), 0)

    ok, buf = cv2.imencode(os.path.splitext(keluar)[1] or ".jpg", img)
    if not ok:
        return {"ok": False, "galat": "gagal menyimpan gambar"}
    buf.tofile(keluar)
    return {"ok": True, "wajah_disamarkan": len(kotak), "keluaran": keluar}


def perintah_debug_tabel(path, keluar, maks):
    """Tulis gambar diagnosis per halaman ke folder `keluar` (TETAP di komputer ini):
    garis horizontal terdeteksi = merah, baris dihitung terisi = hijau, kosong = abu-abu,
    baris judul = biru. Isi halaman (termasuk nama) ikut tergambar, jadi simpan di luar
    folder proyek dan jangan dibagikan."""
    cv2 = _cv2()
    os.makedirs(keluar, exist_ok=True)
    laporan = []
    for no, img in enumerate(muat_halaman(path, maks), start=1):
        info = hitung_baris_tabel(img, detail=True)
        lapis = img.copy()
        warna = {"judul": (255, 120, 0), "terisi": (0, 200, 0), "kosong": (160, 160, 160)}
        for atas, bawah, jenis in info["pita"]:
            cv2.rectangle(lapis, (0, atas), (img.shape[1] - 1, bawah), warna[jenis], -1)
        gambar = cv2.addWeighted(lapis, 0.25, img, 0.75, 0)
        for y in info["ys"]:
            cv2.line(gambar, (0, y), (img.shape[1] - 1, y), (0, 0, 255), 2)
        cv2.line(gambar, (int(img.shape[1] * 0.12), 0), (int(img.shape[1] * 0.12), img.shape[0] - 1), (255, 0, 255), 1)
        cv2.putText(gambar, f"hal {no}: garis={info['garis']} terisi={info['baris_terisi']}",
                    (20, 40), cv2.FONT_HERSHEY_SIMPLEX, 1.1, (0, 0, 255), 3)
        nama = os.path.join(keluar, f"halaman_{no:03d}.png")
        ok, buf = cv2.imencode(".png", gambar)
        if ok:
            buf.tofile(nama)
        laporan.append({
            "halaman": no,
            "garis_horizontal": info["garis"],
            "baris_terisi": info["baris_terisi"],
            "baris_kosong": sum(1 for p in info["pita"] if p[2] == "kosong"),
            "tinggi_baris_rata2": round(sum(b - a for a, b, _ in info["pita"]) / len(info["pita"]), 1) if info["pita"] else None,
            "gambar": nama,
        })
    return {"ok": True, "folder": keluar, "total_terisi": sum(h["baris_terisi"] for h in laporan), "halaman": laporan}


def main():
    ap = argparse.ArgumentParser()
    sub = ap.add_subparsers(dest="perintah", required=True)
    o = sub.add_parser("ocr")
    o.add_argument("path")
    o.add_argument("--mode", choices=["daftar", "dokumen"], default="dokumen")
    o.add_argument("--maks-halaman", type=int, default=30)
    b = sub.add_parser("blur")
    b.add_argument("masuk")
    b.add_argument("keluar")
    d = sub.add_parser("deteksi-tabel")
    d.add_argument("path")
    g = sub.add_parser("debug-tabel")
    g.add_argument("path")
    g.add_argument("keluar")
    g.add_argument("--maks-halaman", type=int, default=30)
    a = ap.parse_args()

    try:
        if a.perintah == "ocr":
            hasil = perintah_ocr(a.path, a.mode, a.maks_halaman)
        elif a.perintah == "debug-tabel":
            hasil = perintah_debug_tabel(a.path, a.keluar, a.maks_halaman)
        elif a.perintah == "blur":
            hasil = perintah_blur(a.masuk, a.keluar)
        else:
            img = muat_halaman(a.path, 1)[0]
            tabel, info = didominasi_tabel(img)
            hasil = {"ok": True, "didominasi_tabel": tabel, "info": info}
    except SystemExit:
        raise
    except Exception as e:
        hasil = {"ok": False, "galat": f"{type(e).__name__}: {e}"}
    _keluar(hasil)


if __name__ == "__main__":
    main()
