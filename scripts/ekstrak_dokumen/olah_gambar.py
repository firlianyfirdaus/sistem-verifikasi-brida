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
        Tahap 7K, tambahan keluaran (semua dihitung lokal):
          tabel[].baris_bertanda_tangan : baris daftar nama yang kolom tanda tangan/paraf-nya
                                          bertinta (None bila kolom itu tidak dikenali)
          sidik                          : sidik halaman (blok dHash) untuk halaman kembar
          stabilo, stabilo_berwarna      : hanya --mode dokumen; teks bagian yang di-highlight
                                          (sudah disamarkan) dan apakah halaman berwarna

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
from ekstrak import _impor_pdfplumber, pilih_halaman, samarkan, sidik_teks_halaman  # noqa: E402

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


def _hitung_baris_lama(img, detail=False):
    """(Cadangan v1) Hitung baris tabel yang terisi berdasarkan garis horizontal selebar halaman.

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


# --------------------------------------------------------------------------
# Penghitung baris v2: luruskan scan miring, kenali kolom dari garis vertikal,
# baris terisi = ada tulisan di KOLOM NAMA (bukan sekadar bernomor).
# --------------------------------------------------------------------------

def _biner_v2(abu):
    cv2 = _cv2()
    halus = cv2.medianBlur(abu, 3)
    blok = max(15, (min(abu.shape) // 50) | 1)
    return cv2.adaptiveThreshold(halus, 255, cv2.ADAPTIVE_THRESH_GAUSSIAN_C, cv2.THRESH_BINARY_INV, blok, 10)


def _sudut_miring(biner):
    """Sudut kemiringan garis tabel (derajat), 0 bila tak terdeteksi."""
    cv2 = _cv2()
    import numpy as np
    lebar = biner.shape[1]
    k = cv2.getStructuringElement(cv2.MORPH_RECT, (max(20, lebar // 25), 1))
    h = cv2.morphologyEx(biner, cv2.MORPH_OPEN, k)
    garis = cv2.HoughLinesP(h, 1, np.pi / 1800, threshold=80, minLineLength=lebar // 5, maxLineGap=25)
    if garis is None:
        return 0.0
    sudut = []
    for x1, y1, x2, y2 in garis[:, 0]:
        a = np.degrees(np.arctan2(y2 - y1, x2 - x1))
        if abs(a) < 5:
            sudut.append(a)
    return float(np.median(sudut)) if len(sudut) >= 2 else 0.0


def _luruskan(img, biner):
    cv2 = _cv2()
    sudut = _sudut_miring(biner)
    if abs(sudut) < 0.3:
        return img, biner, 0.0
    t, l = img.shape[:2]
    m = cv2.getRotationMatrix2D((l / 2, t / 2), sudut, 1.0)
    img2 = cv2.warpAffine(img, m, (l, t), flags=cv2.INTER_LINEAR, borderValue=(255, 255, 255))
    abu = cv2.cvtColor(img2, cv2.COLOR_BGR2GRAY)
    return img2, _biner_v2(abu), sudut


def _posisi(proyeksi, ambang, jarak_min):
    """Pusat rentang indeks yang proyeksinya >= ambang, digabung bila berdekatan."""
    pos, mulai = [], None
    for i, v in enumerate(list(proyeksi) + [0]):
        if v >= ambang and mulai is None:
            mulai = i
        elif v < ambang and mulai is not None:
            pos.append((mulai + i - 1) // 2)
            mulai = None
    rapat = []
    for p in pos:
        if not rapat or p - rapat[-1] > jarak_min:
            rapat.append(p)
    return rapat


def _runs(proyeksi, ambang):
    """Rentang indeks berurutan dengan proyeksi >= ambang: (awal, tebal, nilai_maks)."""
    hasil, mulai = [], None
    vals = list(proyeksi) + [0]
    for i, v in enumerate(vals):
        if v >= ambang and mulai is None:
            mulai = i
        elif v < ambang and mulai is not None:
            hasil.append((mulai, i - mulai, float(max(vals[mulai:i]))))
            mulai = None
    return hasil


def _pilih_garis(calon, tebal_maks=9, cakupan_min=0.58):
    """Pilih garis baris tabel dari calon (y_tengah, tebal, cakupan).

    Garis tabel tipis dan hampir penuh; baris teks cetak yang menyatu (tebal) dan coretan tanda
    tangan yang melintas (cakupan rendah) dibuang. Pita yang jauh lebih pendek dari pita lain
    (baris terbelah) digabung dengan membuang garis pemisah yang paling lemah.
    """
    import statistics
    ys = [(y, c) for y, h, c in calon if h <= tebal_maks and c >= cakupan_min]
    gabung = []
    for y, c in ys:  # gabungkan calon yang berdempetan (< 8 px)
        if gabung and y - gabung[-1][0] < 8:
            if c > gabung[-1][1]:
                gabung[-1] = (y, c)
        else:
            gabung.append((y, c))
    ys = gabung
    while len(ys) > 3:
        d = [ys[i + 1][0] - ys[i][0] for i in range(len(ys) - 1)]
        med = statistics.median(d)
        kecil = [i for i in range(1, len(d)) if d[i] < 0.6 * med]
        if not kecil:
            break
        i = kecil[0]
        dalam = [j for j in (i, i + 1) if 0 < j < len(ys) - 1]
        if not dalam:
            break
        lemah = min(dalam, key=lambda j: ys[j][1])
        if ys[lemah][1] >= 0.97:
            break
        ys.pop(lemah)
    return [y for y, _ in ys]


def _ocr_pita(pyt, img):
    """OCR satu pita tabel: garis tabel dibersihkan, diperbesar 2x, diberi tepi putih."""
    if pyt is None or img.size == 0:
        return ""
    cv2 = _cv2()
    import numpy as np
    abu = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY) if img.ndim == 3 else img
    biner = _biner_v2(abu)
    t, l = biner.shape
    garis = cv2.morphologyEx(biner, cv2.MORPH_OPEN, cv2.getStructuringElement(cv2.MORPH_RECT, (max(30, l // 8), 1)))
    garis |= cv2.morphologyEx(biner, cv2.MORPH_OPEN, cv2.getStructuringElement(cv2.MORPH_RECT, (1, max(10, int(t * 0.7)))))
    bersih = abu.copy()
    bersih[cv2.dilate(garis, np.ones((3, 3), np.uint8)) > 0] = 255
    besar = cv2.resize(bersih, None, fx=2, fy=2, interpolation=cv2.INTER_CUBIC)
    besar = cv2.copyMakeBorder(besar, 20, 20, 20, 20, cv2.BORDER_CONSTANT, value=255)
    for lang in ("ind+eng", None):
        try:
            return pyt.image_to_string(besar, lang=lang, config="--psm 6") if lang else pyt.image_to_string(besar, config="--psm 6")
        except Exception:
            continue
    return ""


def _mirip_kata(teks, kata, ambang=0.7):
    """Kata OCR yang mirip (salah baca ringan, mis. JUgAH -> jumlah)."""
    import difflib
    import re
    return any(difflib.SequenceMatcher(None, k, kata).ratio() >= ambang
               for k in re.findall(r"[a-z]{3,}", teks.lower()))


def _angka_total(teks):
    import re
    angka = [int(a.replace(".", "")) for a in re.findall(r"\d{1,3}(?:\.\d{3})+|\d+", teks)]
    return max(angka) if angka else None


KATA_TTD = ("ttd", "tanda tangan", "tandatangan", "paraf")


def _judul_ttd(teks):
    """Apakah judul kolom berbunyi tanda tangan/TTD/paraf. OCR sering salah membaca "TTD" pendek
    (mis. "TID", "T1D", "TTO", "7TD"), jadi singkatan tiga huruf dicocokkan longgar."""
    import re
    kecil = teks.lower()
    t = re.sub(r"[^a-z ]+", " ", kecil)
    if any(k in t for k in KATA_TTD) or _mirip_kata(t, "paraf", 0.8) or _mirip_kata(t, "tangan", 0.8):
        return True
    for kata in re.findall(r"[a-z0-9|!]+", kecil):
        if len(kata) == 3 and kata[0] in "t7" and kata[1] in "til1j|!7" and kata[2] in "do0":
            return True
    return False


def analisis_tabel_v2(img, pyt=None, petunjuk_ttd=None):
    """Kembalikan dict tabel atau None bila tidak ada tabel bergaris yang jelas.

    Kunci: garis, baris_terisi, baris_kosong, y_atas, y_bawah, kolom_x, sudut,
    rekap (bool), total_tertulis (int|None), pita [(atas, bawah, jenis)], ys, gambar.
    Isi kolom nama tidak pernah di-OCR; yang di-OCR hanya baris judul kolom dan,
    untuk tabel rekap, baris JUMLAH/TOTAL terakhir (angka saja yang dipakai).
    Kolom tanda tangan/paraf dikenali dari judul kolomnya; baris bertanda tangan dihitung dari
    ada-tidaknya tinta di sel kolom itu (isi sel tidak dibaca). petunjuk_ttd = (jumlah_kolom, indeks)
    dari halaman sebelumnya, untuk halaman lanjutan yang judul kolomnya tidak terbaca.
    """
    cv2 = _cv2()
    import numpy as np

    abu = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
    biner = _biner_v2(abu)
    img, biner, sudut = _luruskan(img, biner)
    tinggi, lebar = biner.shape

    # Garis vertikal -> kolom tabel
    kv = cv2.getStructuringElement(cv2.MORPH_RECT, (1, max(25, tinggi // 30)))
    vert = cv2.morphologyEx(biner, cv2.MORPH_OPEN, kv)
    calon = _posisi((vert > 0).sum(axis=0), max(40, tinggi // 12), max(15, lebar // 100))
    # Garis kolom tabel sama-sama berawal dan berakhir di tepi atas/bawah tabel. Tepi pemindai
    # (sepanjang halaman) dan tiang/tepi bangunan di foto tidak, jadi dibuang.
    rentang = []
    for x in calon:
        idx = np.where(vert[:, max(x - 3, 0):x + 4].max(axis=1) > 0)[0]
        rentang.append((x, int(idx.min()), int(idx.max())))
    if len(rentang) < 3:
        return None
    # Garis kolom harus MENUTUPI rentang tabel: boleh memanjang ke atas (garis kolom No sampai kop)
    # atau ke bawah (tepi luar sampai baris JUMLAH), tetapi tepi pemindai/tiang foto yang tidak
    # menutupi rentang itu, atau yang sepanjang halaman, dibuang.
    rentang = [r for r in rentang if r[2] - r[1] < tinggi * 0.9]
    if len(rentang) < 3:
        return None
    m_atas = float(np.median([r[1] for r in rentang]))
    m_bawah = float(np.median([r[2] for r in rentang]))
    toleransi = max(15, (m_bawah - m_atas) * 0.05)
    pakai = [r for r in rentang if r[1] <= m_atas + toleransi and r[2] >= m_bawah - toleransi]
    if len(pakai) < 3:
        return None
    kolom_x = [r[0] for r in pakai]
    # Rentang tabel: tepi yang dicapai sedikitnya dua garis kolom (tepi kiri & kanan tabel).
    v_atas = sorted(r[1] for r in pakai)[1]
    v_bawah = sorted(r[2] for r in pakai)[-2]
    if v_bawah - v_atas < 60:
        return None
    x_kiri, x_kanan = kolom_x[0], kolom_x[-1]
    lebar_tabel = x_kanan - x_kiri
    if lebar_tabel < lebar * 0.3:
        return None

    # Garis horizontal di dalam rentang tabel (garis putus-putus disambung dulu)
    sambung = cv2.morphologyEx(biner, cv2.MORPH_CLOSE, cv2.getStructuringElement(cv2.MORPH_RECT, (41, 1)))
    kh = cv2.getStructuringElement(cv2.MORPH_RECT, (max(40, lebar_tabel // 10), 1))
    horiz = cv2.morphologyEx(sambung, cv2.MORPH_OPEN, kh)
    proyeksi = (horiz[:, x_kiri:x_kanan + 1] > 0).sum(axis=1)

    # Garis baris tabel menyentuh kedua tepi tabel (garis di foto/kop umumnya tidak).
    def sentuh(y, x):
        return horiz[max(y - 4, 0):y + 5, max(x - 25, 0):x + 26].any()

    calon_y = [(y + h // 2, h, c / lebar_tabel) for y, h, c in _runs(proyeksi, lebar_tabel * 0.5)
               if v_atas - 15 <= y <= v_bawah + 15]
    ys = _pilih_garis(calon_y, tebal_maks=max(9, tinggi // 250))
    ys = [y for y in ys if sentuh(y, x_kiri) and sentuh(y, x_kanan)]
    if len(ys) < 3:
        return None
    tinggi_pita = np.diff(ys)
    median_pita = float(np.median(tinggi_pita))
    teratur = np.mean((tinggi_pita > median_pita * 0.5) & (tinggi_pita < median_pita * 2.6))
    if median_pita < 15 or teratur < 0.7:
        return None
    # Sel tabel berlatar kertas putih; area foto sebagian besar berwarna/gelap.
    area = abu[ys[0]:ys[-1], x_kiri:x_kanan] if not sudut else cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)[ys[0]:ys[-1], x_kiri:x_kanan]
    if area.size and float((area < 200).mean()) > 0.35:
        return None

    # Tinta tanpa garis tabel, komponen kecil (derau scan) dibuang
    # Garis yang dihapus dari tinta = garis asli tanpa penyambungan (penyambungan bisa
    # merangkai huruf tercetak menjadi "garis" dan ikut terhapus).
    garis_asli = cv2.morphologyEx(biner, cv2.MORPH_OPEN, kh)
    tinta = cv2.subtract(cv2.subtract(biner, cv2.dilate(garis_asli, np.ones((5, 1), np.uint8))),
                         cv2.dilate(vert, np.ones((1, 5), np.uint8)))
    n, lbl, stat, _ = cv2.connectedComponentsWithStats(tinta, connectivity=8)
    kecil = np.where(stat[:, cv2.CC_STAT_AREA] < 12)[0]
    tinta[np.isin(lbl, kecil)] = 0

    # Kolom nama = kolom sesudah kolom nomor yang sempit; bila kolom pertama tidak sempit, kolom terlebar.
    lebar_kolom = [kolom_x[i + 1] - kolom_x[i] for i in range(len(kolom_x) - 1)]
    k = 1 if len(lebar_kolom) > 1 and lebar_kolom[0] < 0.5 * max(lebar_kolom) else int(np.argmax(lebar_kolom))
    nama_a, nama_b = kolom_x[k] + 6, kolom_x[k + 1] - 6
    pita = [(ys[0], ys[1], "judul")]
    terisi = kosong = 0
    for i in range(1, len(ys) - 1):
        atas, bawah = ys[i] + 4, ys[i + 1] - 4
        if bawah - atas < 8:
            continue
        sel = tinta[atas:bawah, nama_a:nama_b]
        if (sel > 0).sum() > max(40, (nama_b - nama_a) * 0.15):
            terisi += 1
            pita.append((ys[i], ys[i + 1], "terisi"))
        else:
            kosong += 1
            pita.append((ys[i], ys[i + 1], "kosong"))

    # Kolom tanda tangan: dari judul tiap kolom (baris judul saja yang di-OCR).
    idx_ttd = None
    if pyt is not None:
        for j in range(len(kolom_x) - 1):
            if j == k:
                continue
            sel_judul = img[max(ys[0] - 2, 0):ys[1] + 2, kolom_x[j]:kolom_x[j + 1]]
            if _judul_ttd(_ocr_pita(pyt, sel_judul)):
                idx_ttd = j
                break
    if idx_ttd is None and petunjuk_ttd and petunjuk_ttd[0] == len(kolom_x) and petunjuk_ttd[1] != k:
        idx_ttd = petunjuk_ttd[1]
    bertanda = None
    if idx_ttd is not None:
        # Goresan tanda tangan/paraf bisa tipis: dibinerkan tanpa median blur (yang menghapus garis tipis),
        # lalu garis tabel dibuang seperti pada tinta kolom nama.
        abu_l = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY) if img.ndim == 3 else img
        blok = max(15, (min(abu_l.shape) // 50) | 1)
        tipis = cv2.adaptiveThreshold(abu_l, 255, cv2.ADAPTIVE_THRESH_GAUSSIAN_C, cv2.THRESH_BINARY_INV, blok, 10)
        tipis = cv2.subtract(cv2.subtract(tipis, cv2.dilate(garis_asli, np.ones((5, 1), np.uint8))),
                             cv2.dilate(vert, np.ones((1, 5), np.uint8)))
        n2, lbl2, stat2, _ = cv2.connectedComponentsWithStats(tipis, connectivity=8)
        tipis[np.isin(lbl2, np.where(stat2[:, cv2.CC_STAT_AREA] < 12)[0])] = 0
        ta, tb = kolom_x[idx_ttd] + 6, kolom_x[idx_ttd + 1] - 6
        bertanda = 0
        for a, b, jenis in pita:
            if jenis != "terisi":
                continue
            sel = tipis[a + 4:b - 4, ta:tb]
            if (sel > 0).sum() > max(25, (tb - ta) * 0.08):
                bertanda += 1

    # Tabel rekap: judul kolom memuat "JUMLAH"/"TOTAL" -> baris bukan orang; ambil angka total
    rekap, total = False, None
    judul = _ocr_pita(pyt, img[max(ys[0] - 2, 0):ys[1] + 2, x_kiri:x_kanan]) if pyt else ""
    if _mirip_kata(judul, "jumlah") or _mirip_kata(judul, "total"):
        rekap = True
        # Baris total = baris terbawah bertulisan yang kolom nomornya kosong
        # (baris data rekap selalu bernomor), atau yang terbaca JUMLAH/TOTAL.
        no_a, no_b = kolom_x[0] + 6, kolom_x[1] - 6
        for j in range(len(pita) - 1, max(len(pita) - 4, 0), -1):
            a, b, jenis = pita[j]
            if jenis == "judul":
                break
            sel_no = tinta[a + 4:b - 4, no_a:no_b]
            no_kosong = (sel_no > 0).sum() < max(15, (no_b - no_a) * 0.1)
            teks = _ocr_pita(pyt, img[a:b, x_kiri:x_kanan])
            if no_kosong or _mirip_kata(teks, "jumlah") or _mirip_kata(teks, "total"):
                total = _angka_total(teks)
                if jenis == "terisi":
                    terisi -= 1
                pita[j] = (a, b, "total")
                break

    return {
        "garis": len(ys), "baris_terisi": terisi, "baris_kosong": kosong,
        "y_atas": ys[0], "y_bawah": ys[-1], "kolom_x": kolom_x, "sudut": round(sudut, 2),
        "rekap": rekap, "total_tertulis": total, "pita": pita, "ys": ys, "gambar": img,
        "baris_bertanda_tangan": None if rekap else bertanda,
        "kolom_ttd": idx_ttd, "jumlah_kolom": len(kolom_x),
    }


def hitung_baris_tabel(img, detail=False, pyt=None, petunjuk_ttd=None):
    """Penghitung baris tabel: v2 bila kolom tabel terdeteksi, selain itu cara lama (v1)."""
    info = analisis_tabel_v2(img, pyt, petunjuk_ttd)
    if info is None:
        lama = _hitung_baris_lama(img, detail)
        if lama is not None:
            lama.update({"rekap": False, "total_tertulis": None, "versi": 1})
            if detail:
                lama["gambar"] = img
        return lama
    info["versi"] = 2
    if not detail:
        for k in ("pita", "ys", "gambar"):
            info.pop(k, None)
    return info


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


def siapkan_ocr(img):
    """Gambar untuk OCR teks dokumen: diperbesar 1,5x (setara 300 dpi) dan diambil kanal
    paling terang per piksel, sehingga stabilo berwarna (kuning/hijau/merah muda) menjadi
    latar terang sementara huruf hitam tetap gelap. Tanpa ini, baris ber-stabilo pada
    scan ARKAS tidak terbaca (mis. "Duta Genting", "Selendang Genting")."""
    cv2 = _cv2()
    if img.ndim == 2:
        abu = img
    else:
        abu = img.max(axis=2)
    return cv2.resize(abu, None, fx=1.5, fy=1.5, interpolation=cv2.INTER_CUBIC)


def ocr_teks(pytesseract, img):
    abu = siapkan_ocr(img)
    try:
        return pytesseract.image_to_string(abu, lang="ind+eng")
    except Exception:
        return pytesseract.image_to_string(abu)


MAKS_STABILO = 40


def berwarna(img):
    """Apakah halaman memuat warna (bukan scan hitam-putih/abu-abu)."""
    if img.ndim != 3:
        return False
    cv2 = _cv2()
    hsv = cv2.cvtColor(img, cv2.COLOR_BGR2HSV)
    return float(((hsv[:, :, 1] > 60) & (hsv[:, :, 2] > 120)).mean()) > 0.002


def kotak_stabilo_gambar(img):
    """Area stabilo pada scan berwarna: kuning, hijau, oranye, merah muda yang terang (bukan biru),
    berbentuk pita mendatar seperti satu atau beberapa baris teks. Kembalikan [(x, y, w, h)]."""
    if img.ndim != 3:
        return []
    cv2 = _cv2()
    import numpy as np
    hsv = cv2.cvtColor(img, cv2.COLOR_BGR2HSV)
    h, s_, v = hsv[:, :, 0], hsv[:, :, 1], hsv[:, :, 2]
    warna = ((h <= 95) | (h >= 140))  # merah muda/merah (>=140 atau <=10), oranye, kuning, hijau; biru 96-139 dibuang
    mask = (warna & (s_ > 60) & (v > 150)).astype(np.uint8) * 255
    tinggi, lebar = mask.shape
    mask = cv2.morphologyEx(mask, cv2.MORPH_CLOSE, cv2.getStructuringElement(cv2.MORPH_RECT, (25, 5)))
    mask = cv2.morphologyEx(mask, cv2.MORPH_OPEN, cv2.getStructuringElement(cv2.MORPH_RECT, (15, 3)))
    n, _, stat, _ = cv2.connectedComponentsWithStats(mask, connectivity=8)
    kotak = []
    for i in range(1, n):
        x, y, w, hh, luas = stat[i]
        if w < max(60, lebar * 0.04) or hh < 12 or hh > tinggi * 0.2:
            continue
        if luas < w * hh * 0.45 or w < hh * 1.5:
            continue
        kotak.append((int(x), int(y), int(w), int(hh)))
    kotak.sort(key=lambda b: (b[1], b[0]))
    return kotak


MAKS_SIDIK = 30
SIDIK_GRID = 16


def sidik_gambar(img, grid=SIDIK_GRID):
    """Sidik halaman untuk mengenali lembar yang sama dipakai berulang (base64, 16x16 blok x 64 bit).

    Halaman diseragamkan lebarnya, diluruskan, dan dipotong ke batas tinta; lalu tiap blok diberi
    hash gradasi 8x8 (dHash). Salinan berkas yang sama (dikompres ulang, diubah resolusi, diberi
    margin, sedikit miring) hampir semua bloknya sama, sedangkan lembar isian lain dari formulir
    yang sama berbeda pada blok berisi nama/tanda tangan. Terlalu kasar untuk membaca tulisan."""
    cv2 = _cv2()
    import base64
    import numpy as np
    abu = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY) if img.ndim == 3 else img
    abu = cv2.resize(abu, (1000, max(1, round(abu.shape[0] * 1000 / abu.shape[1]))), interpolation=cv2.INTER_AREA)
    tinta = cv2.GaussianBlur(abu, (0, 0), 2) < 200
    if float(tinta.mean()) < 0.01:
        return None  # halaman hampir kosong
    sudut = _sudut_miring((cv2.GaussianBlur(abu, (0, 0), 1) < 160).astype(np.uint8) * 255)
    if abs(sudut) >= 0.2:
        t, l = abu.shape
        abu = cv2.warpAffine(abu, cv2.getRotationMatrix2D((l / 2, t / 2), sudut, 1.0), (l, t),
                             flags=cv2.INTER_LINEAR, borderValue=255)
        tinta = cv2.GaussianBlur(abu, (0, 0), 2) < 200
    baris = np.where(tinta.mean(axis=1) >= 0.01)[0]
    kolom = np.where(tinta.mean(axis=0) >= 0.01)[0]
    if len(baris) > 10 and len(kolom) > 10:
        abu = abu[baris[0]:baris[-1] + 1, kolom[0]:kolom[-1] + 1]
    kecil = cv2.resize(abu, (grid * 9, grid * 8), interpolation=cv2.INTER_AREA).astype(np.int16)
    blok = kecil.reshape(grid, 8, grid, 9).transpose(0, 2, 1, 3)
    bit = blok[:, :, :, 1:] > blok[:, :, :, :-1] + 2
    # Blok nyaris polos (hanya bintik/derau) dianggap kosong agar derau pindaian tidak mengubah sidik.
    datar = (blok.max(axis=(2, 3)) - blok.min(axis=(2, 3))) < 24
    bit[datar] = False
    return base64.b64encode(np.packbits(bit.reshape(-1)).tobytes()).decode("ascii")


def adalah_foto(img):
    """Foto (bernada penuh) dibedakan dari dokumen/tabel (sebagian besar putih dan hitam). Salinan foto
    yang diubah ukuran atau dikompres ulang lebih banyak bergeser bloknya, jadi ambangnya sendiri."""
    cv2 = _cv2()
    abu = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY) if img.ndim == 3 else img
    kecil = cv2.resize(abu, (200, max(1, round(abu.shape[0] * 200 / max(abu.shape[1], 1)))), interpolation=cv2.INTER_AREA)
    return bool(((kecil > 50) & (kecil < 200)).mean() > 0.35)


def perintah_ocr(path, mode, maks, kata_kunci=None, maks_kirim=15, kata_utama=None):
    pyt = _tesseract()
    halaman = muat_halaman(path, maks)
    hitung = {"nik": 0, "nip": 0, "telp": 0, "email": 0}
    keluaran, tabel, berteks = [], [], 0
    stabilo, sidik, ada_warna = [], [], False
    petunjuk_ttd = None

    for no, img in enumerate(halaman, start=1):
        sg = sidik_gambar(img) if no <= MAKS_SIDIK else None
        ada_warna = ada_warna or berwarna(img)
        # Stabilo hanya dicari pada dokumen (bukan daftar nama: isi daftar tidak pernah dibaca).
        if mode == "dokumen" and len(stabilo) < MAKS_STABILO:
            for x, y, w, hh in kotak_stabilo_gambar(img):
                if len(stabilo) >= MAKS_STABILO:
                    break
                isi = " ".join(ocr_teks(pyt, img[max(y - 3, 0):y + hh + 3, max(x - 3, 0):x + w + 3]).split())
                if len(isi) >= 3:
                    stabilo.append({"halaman": no, "teks": samarkan(isi[:300], hitung)})
        info = hitung_baris_tabel(img, detail=True, pyt=pyt if mode == "daftar" else None, petunjuk_ttd=petunjuk_ttd)
        if info:
            img = info.pop("gambar", img)  # halaman yang sudah diluruskan
            info.pop("pita", None)
            info.pop("ys", None)
            if info.get("y_atas") is None:  # cadangan v1 tanpa tabel
                info = None
        if mode == "daftar" and info and info.get("rekap"):
            # Tabel rekap (judul kolom memuat JUMLAH/TOTAL): baris = kelompok, bukan orang.
            atas = img[: max(info["y_atas"] - 2, 0)]
            teks = ocr_teks(pyt, atas) if atas.shape[0] > 20 else ""
            teks_ocr = teks
            total = info.get("total_tertulis")
            teks += (f"\n[TABEL REKAP hal. {no}: isi tidak dibaca"
                     + (f"; total tertulis di baris JUMLAH: {total}]" if total else "]"))
        elif mode == "daftar" and info:
            # HANYA area di atas tabel (judul/kop) yang dibaca; isi tabel tak pernah di-OCR.
            atas = img[: max(info["y_atas"] - 2, 0)]
            teks = ocr_teks(pyt, atas) if atas.shape[0] > 20 else ""
            teks_ocr = teks
            teks += f"\n[TABEL DAFTAR NAMA hal. {no}: isi tidak dibaca; {info['baris_terisi']} baris terisi (dihitung dari garis tabel)]"
        elif mode == "daftar":
            # Halaman daftar tanpa garis tabel: jangan baca isinya sama sekali.
            teks = "[halaman daftar tanpa garis tabel: isi tidak dibaca]"
            teks_ocr = ""
        else:
            teks = ocr_teks(pyt, img)
            teks_ocr = teks

        # Sidik halaman disertai hash teks OCR-nya: halaman yang gambarnya mirip tetapi teksnya beda
        # (mis. sampul yang hanya beda tahun) tidak dianggap kembar. Area tabel diberi sidik sendiri,
        # supaya tabel yang sama di bawah kop/judul berbeda tetap dikenali.
        if sg:
            sidik.append({"halaman": no, "gambar": sg, "bagian": "halaman", "teks_halaman": sidik_teks_halaman(teks_ocr),
                          "foto": adalah_foto(img)})
        if info and no <= MAKS_SIDIK and info.get("y_atas") is not None:
            kx = info.get("kolom_x") or [0, img.shape[1]]
            potong = img[max(info["y_atas"] - 4, 0):info["y_bawah"] + 4, max(kx[0] - 4, 0):kx[-1] + 4]
            st = sidik_gambar(potong) if potong.shape[0] > 60 and potong.shape[1] > 60 else None
            if st:
                sidik.append({"halaman": no, "gambar": st, "bagian": "tabel"})

        if info and info.get("kolom_ttd") is not None:
            petunjuk_ttd = (info.get("jumlah_kolom"), info["kolom_ttd"])
        if info:
            tabel.append({
                "baris_bertanda_tangan": info.get("baris_bertanda_tangan"),
                "halaman_awal": no, "halaman_akhir": no,
                "baris_terisi": info["baris_terisi"], "kolom": [],
                "daftar_nama": mode == "daftar" and not info.get("rekap"),
                "rekap": bool(info.get("rekap")),
                "total_tertulis": info.get("total_tertulis"),
                "sumber": "garis_tabel" if info.get("versi") == 1 else "kolom_tabel_v2",
            })
        if len(teks.strip()) >= 30:
            berteks += 1
        keluaran.append({"halaman": no, "teks": samarkan(teks.strip(), hitung)})

    # Kolom tanda tangan yang baru dikenali di halaman belakang juga berlaku untuk halaman daftar
    # sebelumnya yang tata kolomnya sama (judul kolomnya salah terbaca OCR).
    if mode == "daftar" and petunjuk_ttd:
        for t in tabel:
            if t["daftar_nama"] and t["baris_bertanda_tangan"] is None:
                ulang = hitung_baris_tabel(halaman[t["halaman_awal"] - 1], detail=True, pyt=None, petunjuk_ttd=petunjuk_ttd)
                if ulang and ulang.get("baris_terisi") == t["baris_terisi"]:
                    t["baris_bertanda_tangan"] = ulang.get("baris_bertanda_tangan")

    # Tabel daftar lintas halaman: jumlahkan halaman berurutan.
    gabung = []
    for t in tabel:
        if gabung and gabung[-1]["daftar_nama"] and t["daftar_nama"] and gabung[-1]["halaman_akhir"] == t["halaman_awal"] - 1:
            gabung[-1]["halaman_akhir"] = t["halaman_akhir"]
            gabung[-1]["baris_terisi"] += t["baris_terisi"]
            a, b = gabung[-1].get("baris_bertanda_tangan"), t.get("baris_bertanda_tangan")
            gabung[-1]["baris_bertanda_tangan"] = a + b if a is not None and b is not None else None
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
        "halaman_terpilih": pilih_halaman_ocr(keluaran, kata_kunci or [], maks_kirim, kata_utama,
                                              [x["halaman"] for x in stabilo]),
        "sidik": sidik,
        # Daftar nama tidak dibaca, jadi stabilo tidak diketahui (kunci tidak dikirim).
        **({"stabilo": stabilo, "stabilo_berwarna": ada_warna} if mode == "dokumen" else {}),
    }


def pilih_halaman_ocr(halaman, kata_kunci, maks, kata_utama=None, halaman_stabilo=None):
    """Halaman scan yang dikirim ke AI dipilih menurut kata kunci (nama inovasi, kata
    indikator), sama seperti PDF berteks, bukan sekadar halaman-halaman awal."""
    return pilih_halaman(halaman, kata_kunci, maks, kata_utama, halaman_stabilo)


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
    pyt = _tesseract()
    for no, img in enumerate(muat_halaman(path, maks), start=1):
        info = hitung_baris_tabel(img, detail=True, pyt=pyt)
        if info is None:
            info = {"garis": 0, "baris_terisi": 0, "pita": [], "ys": [], "kolom_x": []}
        img = info.get("gambar", img)
        lapis = img.copy()
        warna = {"judul": (255, 120, 0), "terisi": (0, 200, 0), "kosong": (160, 160, 160), "total": (0, 200, 255)}
        for atas, bawah, jenis in info["pita"]:
            cv2.rectangle(lapis, (0, atas), (img.shape[1] - 1, bawah), warna[jenis], -1)
        gambar = cv2.addWeighted(lapis, 0.25, img, 0.75, 0)
        for y in info["ys"]:
            cv2.line(gambar, (0, y), (img.shape[1] - 1, y), (0, 0, 255), 2)
        for x in info.get("kolom_x") or [int(img.shape[1] * 0.12)]:
            cv2.line(gambar, (x, 0), (x, img.shape[0] - 1), (255, 0, 255), 1)
        label = "rekap" if info.get("rekap") else f"terisi={info['baris_terisi']}"
        cv2.putText(gambar, f"hal {no}: garis={info['garis']} {label}",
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
            "rekap": bool(info.get("rekap")),
            "total_tertulis": info.get("total_tertulis"),
            "versi": info.get("versi"),
            "tinggi_baris_rata2": round(sum(b - a for a, b, _ in info["pita"]) / len(info["pita"]), 1) if info["pita"] else None,
            "gambar": nama,
        })
    return {"ok": True, "folder": keluar,
            "total_terisi": sum(h["baris_terisi"] for h in laporan if not h["rekap"]),
            "total_tertulis_rekap": [h["total_tertulis"] for h in laporan if h["rekap"] and h["total_tertulis"]],
            "halaman": laporan}


def perintah_sidik(path):
    """Sidik gambar untuk foto/gambar yang dikirim utuh (kelompok B dan C): tidak membaca isi,
    hanya membuat sidik agar foto yang dipakai ulang dapat dikenali."""
    keluar = []
    for no, img in enumerate(muat_halaman(path, MAKS_SIDIK), start=1):
        s = sidik_gambar(img)
        if s:
            keluar.append({"halaman": no, "gambar": s, "bagian": "halaman", "teks_halaman": None, "foto": adalah_foto(img)})
    return {"ok": True, "sidik": keluar}


def main():
    ap = argparse.ArgumentParser()
    sub = ap.add_subparsers(dest="perintah", required=True)
    o = sub.add_parser("ocr")
    o.add_argument("path")
    o.add_argument("--mode", choices=["daftar", "dokumen"], default="dokumen")
    o.add_argument("--maks-halaman", type=int, default=30)
    o.add_argument("--kata-kunci", default="[]", help="JSON daftar kata kunci untuk memilih halaman")
    o.add_argument("--maks-halaman-kirim", type=int, default=15)
    o.add_argument("--kata-utama", default="[]", help="JSON nama inovasi; halamannya didahulukan")
    b = sub.add_parser("blur")
    b.add_argument("masuk")
    b.add_argument("keluar")
    d = sub.add_parser("deteksi-tabel")
    d.add_argument("path")
    si = sub.add_parser("sidik")
    si.add_argument("path")
    g = sub.add_parser("debug-tabel")
    g.add_argument("path")
    g.add_argument("keluar")
    g.add_argument("--maks-halaman", type=int, default=30)
    a = ap.parse_args()

    try:
        if a.perintah == "ocr":
            try:
                kunci = json.loads(a.kata_kunci)
            except ValueError:
                kunci = []
            try:
                utama = json.loads(a.kata_utama)
                utama = utama if isinstance(utama, list) else []
            except ValueError:
                utama = []
            hasil = perintah_ocr(a.path, a.mode, a.maks_halaman, kunci, a.maks_halaman_kirim, utama)
        elif a.perintah == "debug-tabel":
            hasil = perintah_debug_tabel(a.path, a.keluar, a.maks_halaman)
        elif a.perintah == "sidik":
            hasil = perintah_sidik(a.path)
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
