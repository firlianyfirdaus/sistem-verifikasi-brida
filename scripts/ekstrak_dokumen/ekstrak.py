#!/usr/bin/env python3
"""
Ekstraksi isi SATU berkas eviden PDF sebelum dikirim ke Gemini.

Pemakaian:
    python ekstrak.py <path_pdf> [--kata-kunci '["genting","dinas pendidikan"]']
                                 [--maks-halaman-kirim 15] [--maks-halaman-baca 300]

Mencetak satu objek JSON ke stdout:
{
  "ok": true,
  "jumlah_halaman": 12,
  "halaman_berteks": 12,
  "terpindai": false,
  "skor_kualitas": 1.0,
  "halaman": [{"halaman": 1, "teks": "..."}],          # SUDAH disamarkan
  "tabel": [{"halaman_awal": 2, "halaman_akhir": 4, "baris_terisi": 33,
             "kolom": ["No", "Nama", "Jabatan"], "daftar_nama": true}],
  "tersamar": {"nik": 0, "nip": 31, "telp": 2, "email": 0},
  "halaman_terpilih": [1, 2, 3],                       # halaman yang layak dikirim ke AI
  "stabilo": [{"halaman": 4, "teks": "..."}],          # teks yang di-highlight (sudah disamarkan)
  "sidik": [{"halaman": 1, "teks": "a1b2..."},         # sidik teks halaman untuk deteksi halaman kembar
            {"halaman": 2, "gambar": "...", "bagian": "gambar"}]  # sidik gambar tertanam/halaman bergambar
}

Prinsip privasi (keputusan K-07/K-08):
- NIK, NIP, nomor HP, dan email pribadi diganti penanda SEBELUM keluar dari skrip.
- Isi tabel daftar nama (kolom berjudul "Nama") TIDAK ikut dalam teks; diganti
  ringkasan "tabel hal. X-Y: N baris terisi, kolom: ...". Yang dibutuhkan penilaian
  hanya jumlah barisnya.
- Nomor telepon kantor (bukan 08xx/+628xx) dan email berdomain .go.id dibiarkan,
  karena itu kanal layanan resmi (dipakai mis. indikator 11), bukan data pribadi.

Skrip ini TIDAK mengakses jaringan dan TIDAK mengeksekusi apa pun dari PDF.
"""
import argparse
import colorsys
import hashlib
import json
import os
import re
import sys


def _impor_pdfplumber():
    """pdfplumber kadang tak terlihat saat dipanggil dari PHP di Windows (APPDATA tak ikut).
    Jalur site-packages pengguna bisa diberikan lewat env PYTHON_USER_SITE (config/screening.php)."""
    try:
        import pdfplumber  # noqa: F401
        return pdfplumber
    except ImportError:
        tambahan = os.environ.get("PYTHON_USER_SITE")
        if tambahan and tambahan not in sys.path:
            sys.path.append(tambahan)
        try:
            import pdfplumber  # noqa: F401
            return pdfplumber
        except ImportError:
            print(json.dumps({"ok": False, "galat": "pdfplumber belum terpasang (atur PYTHON_USER_SITE di .env)"}))
            sys.exit(2)


# --------------------------------------------------------------------------
# Penyamaran data pribadi
# --------------------------------------------------------------------------

# NIP PNS: 18 digit, sering ditulis "19800101 200501 1 001".
NIP_RE = re.compile(r"(?<!\d)\d{8}\s?\d{6}\s?\d\s?\d{3}(?!\d)")
# NIK: 16 digit.
NIK_RE = re.compile(r"(?<!\d)\d{16}(?!\d)")
# Nomor HP Indonesia: 08xx / +628xx / 628xx, total 10-14 digit, boleh dipisah spasi/titik/strip.
TELP_RE = re.compile(r"(?<![\d+])(?:\+62|62|0)\s?8(?:[\s.\-]?\d){7,11}(?!\d)")
EMAIL_RE = re.compile(r"[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}")


def samarkan(teks, hitung):
    """Ganti NIP/NIK/HP/email pribadi dengan penanda. `hitung` diperbarui di tempat."""
    if not teks:
        return teks

    def ganti(pola, penanda, kunci, s):
        def _f(_m):
            hitung[kunci] += 1
            return penanda
        return pola.sub(_f, s)

    # Urutan penting: NIP (18 digit) sebelum NIK (16 digit).
    teks = ganti(NIP_RE, "[NIP]", "nip", teks)
    teks = ganti(NIK_RE, "[NIK]", "nik", teks)
    teks = ganti(TELP_RE, "[TELP]", "telp", teks)

    def _email(m):
        alamat = m.group(0)
        if alamat.lower().endswith(".go.id"):
            return alamat  # email instansi = kanal layanan resmi
        hitung["email"] += 1
        return "[EMAIL]"

    return EMAIL_RE.sub(_email, teks)


# --------------------------------------------------------------------------
# Tabel
# --------------------------------------------------------------------------

KATA_JUDUL = ("no", "no.", "nama", "nip", "nik", "jabatan", "alamat", "kelas",
              "keterangan", "ttd", "tanda tangan", "instansi", "unit kerja", "pangkat")
KATA_TOTAL = ("jumlah", "total", "jml")


def _bersih(sel):
    return re.sub(r"\s+", " ", (sel or "")).strip()


def _baris_judul(baris):
    isi = [_bersih(s).lower() for s in baris if _bersih(s)]
    if not isi:
        return False
    cocok = sum(1 for s in isi if s in KATA_JUDUL or s.startswith("nama") or s.startswith("no."))
    return cocok >= max(1, len(isi) // 2)


def _baris_total(baris):
    awal = " ".join(_bersih(s).lower() for s in baris[:2] if _bersih(s))
    return any(awal.startswith(k) for k in KATA_TOTAL)


def _baris_terisi(baris):
    """Terisi = ada sel bermakna selain kolom nomor urut."""
    sel = [_bersih(s) for s in baris]
    if not any(sel):
        return False
    selain_nomor = [s for s in sel if s and not re.fullmatch(r"\d{1,4}\.?", s)]
    return len(selain_nomor) > 0


def _bernomor(baris):
    return bool(baris) and re.fullmatch(r"\d{1,4}\.?", _bersih(baris[0])) is not None


def _tabel_bernomor(rows):
    """Tabel yang baris datanya bernomor urut di kolom pertama. Pada tabel seperti ini baris tanpa
    nomor adalah lanjutan baris di atasnya (teks sel yang terpotong ke baris berikutnya), bukan orang baru."""
    data = [b for b in rows if b and not _baris_judul(b) and not _baris_total(b) and _baris_terisi(b)]
    bernomor = sum(1 for b in data if _bernomor(b))
    return bernomor >= 3 and bernomor * 2 >= len(data)


def ringkas_tabel(rows):
    """Kembalikan (kolom_judul, jumlah_baris_terisi, ada_judul)."""
    kolom = []
    ada_judul = False
    n = 0
    bernomor = _tabel_bernomor(rows)
    for i, baris in enumerate(rows):
        if not baris:
            continue
        if _baris_judul(baris):
            if not kolom:
                kolom = [_bersih(s) for s in baris if _bersih(s)]
            ada_judul = True
            continue
        # Baris penomoran kolom ("1 | 2 | 3 | 4") yang sering ada di bawah judul
        sel = [_bersih(s) for s in baris if _bersih(s)]
        if sel and all(re.fullmatch(r"\(?\d{1,2}\)?", s) for s in sel) and len(sel) >= 3:
            continue
        if _baris_total(baris):
            continue
        if bernomor and not _bernomor(baris):
            continue
        if _baris_terisi(baris):
            n += 1
    return kolom, n, ada_judul


def _nomor_urut(rows):
    """Nomor urut (kolom pertama) baris data pertama dan terakhir, atau (None, None)."""
    angka = []
    for baris in rows:
        sel = _bersih(baris[0]) if baris else ""
        m = re.fullmatch(r"(\d{1,4})\.?", sel)
        if m:
            angka.append(int(m.group(1)))
    return (angka[0], angka[-1]) if angka else (None, None)


def _daftar_nama(kolom):
    return any(k.lower().startswith("nama") for k in kolom)


# --------------------------------------------------------------------------
# Retrieval halaman untuk dokumen panjang
# --------------------------------------------------------------------------

def _normal(s):
    return re.sub(r"[^a-z0-9]+", " ", (s or "").lower()).strip()


def pilih_halaman(halaman, kata_kunci, maks, kata_utama=None, halaman_stabilo=None):
    """Halaman 1 selalu ikut (kop, nomor, tahun). Halaman yang memuat kata utama (nama
    inovasi) didahulukan, baru halaman lain menurut jumlah kemunculan kata kunci; bila tak
    ada yang cocok, ambil halaman awal berurutan. Tanpa prioritas ini, dokumen panjang
    (RKPD, DPA) bisa membuang halaman yang menyebut nama inovasi karena kalah jumlah
    kata umum seperti "program" dan "kegiatan". Halaman yang di-highlight (stabilo) didahulukan
    sesudah halaman nama inovasi, karena Lampiran II mewajibkan item inovasi ditandai."""
    nomor = [h["halaman"] for h in halaman]
    if len(nomor) <= maks:
        return nomor
    kunci = [_normal(k) for k in kata_kunci if _normal(k)]
    utama = [_normal(k) for k in (kata_utama or []) if _normal(k)]
    stabilo = set(halaman_stabilo or [])
    skor = []
    for h in halaman:
        t = _normal(h["teks"])
        skor.append((sum(t.count(k) for k in utama), 1 if h["halaman"] in stabilo else 0,
                     sum(t.count(k) for k in kunci), h["halaman"]))
    cocok = sorted([s for s in skor if s[0] > 0 or s[1] > 0 or s[2] > 0], key=lambda x: (-x[0], -x[1], -x[2], x[3]))
    dipilih = {nomor[0]}
    for _, _, _, n in cocok:
        if len(dipilih) >= maks:
            break
        dipilih.add(n)
    if len(dipilih) == 1:  # tak ada kata kunci yang cocok
        dipilih.update(nomor[:maks])
    return sorted(dipilih)


# --------------------------------------------------------------------------
# Stabilo (highlight), sidik halaman, nama ganda
# --------------------------------------------------------------------------

MAKS_STABILO = 40


def _rgb(warna):
    """Warna isian pdfplumber -> (r, g, b) 0..1, atau None bila bukan RGB/CMYK."""
    if not isinstance(warna, (list, tuple)):
        return None
    if len(warna) == 3:
        return tuple(float(v) for v in warna)
    if len(warna) == 4:  # CMYK
        c, m, y, k = (float(v) for v in warna)
        return ((1 - c) * (1 - k), (1 - m) * (1 - k), (1 - y) * (1 - k))
    return None


def warna_stabilo(warna):
    """Kuning, hijau, oranye, merah muda yang terang. Biru/abu-abu (latar judul tabel) bukan stabilo."""
    rgb = _rgb(warna)
    if rgb is None:
        return False
    h, l, s_ = colorsys.rgb_to_hls(*rgb)
    jenuh = max(rgb) - min(rgb)
    hue = h * 360
    biru = 170 <= hue <= 265
    return jenuh >= 0.2 and max(rgb) >= 0.8 and l >= 0.45 and not biru


def kotak_stabilo(page):
    """Kotak highlight di halaman PDF berteks: anotasi Highlight dan kotak isian berwarna stabilo."""
    kotak = []
    for a in page.annots or []:
        jenis = str((a.get("data") or {}).get("Subtype", ""))
        if "Highlight" in jenis:
            kotak.append((a["x0"], a["top"], a["x1"], a["bottom"]))
    for r in page.rects or []:
        if r.get("fill") is False:
            continue
        tinggi = r.get("height", 0)
        if 4 <= tinggi <= 60 and r.get("width", 0) >= 15 and warna_stabilo(r.get("non_stroking_color")):
            kotak.append((r["x0"], r["top"], r["x1"], r["bottom"]))
    return kotak


def teks_dalam_kotak(page, kotak, di_luar_nama=None):
    x0, top, x1, bottom = kotak
    x0, top = max(x0, page.bbox[0]), max(top - 1, page.bbox[1])
    x1, bottom = min(x1, page.bbox[2]), min(bottom + 1, page.bbox[3])
    if x1 - x0 < 1 or bottom - top < 1:
        return ""
    potong = page.crop((x0, top, x1, bottom), strict=False)
    if di_luar_nama is not None:
        potong = potong.filter(di_luar_nama)
    return _bersih(potong.extract_text() or "")


def sidik_teks(teks):
    """Sidik teks halaman (dinormalkan). Hanya halaman yang cukup panjang, agar halaman kosong/sampul
    yang mirip tidak dianggap kembar. Yang disimpan hanya hash, bukan teks."""
    n = _normal(teks)
    if len(n) < 200:
        return None
    return hashlib.sha1(n.encode("utf-8")).hexdigest()[:20]


MAKS_SIDIK_HALAMAN = 30
MAKS_SIDIK_GAMBAR = 40
LUAS_GAMBAR_MIN = 0.05  # gambar tertanam minimal 5% luas halaman (logo kop tidak dihitung, foto dokumentasi dihitung)
# Strip memanjang (kop surat, footer, garis hias): rendah dan jauh lebih lebar daripada tingginya.
STRIP_TINGGI_MAKS = 0.15  # bagian dari tinggi halaman
STRIP_RASIO_MIN = 6.0     # lebar : tinggi


def _gambar_strip(im, page):
    lebar = im["x1"] - im["x0"]
    tinggi = im["bottom"] - im["top"]
    if tinggi <= 0:
        return True
    return tinggi / float(page.height or 1) < STRIP_TINGGI_MAKS and lebar / tinggi >= STRIP_RASIO_MIN


def sidik_teks_halaman(teks):
    """Hash teks halaman yang dinormalkan, dipakai bersama sidik gambar halaman: dua halaman yang
    gambarnya mirip tetapi teksnya beda (mis. sampul yang hanya beda tahun) tidak dianggap kembar."""
    n = _normal(teks)
    return hashlib.sha1(n.encode("utf-8")).hexdigest()[:20] if len(n) >= 15 else None


class _PenyidikGambar:
    """Sidik gambar untuk PDF berteks: halaman yang hampir tanpa teks (isinya gambar/scan) dan gambar
    besar yang tertanam (tabel yang ditempel sebagai gambar, foto). Halaman dirender hanya bila perlu.
    Bila OpenCV/pypdfium2 tidak tersedia, sidik gambar dilewati tanpa galat."""

    SKALA = 150 / 72

    def __init__(self, path):
        self.path = path
        self._pdf = None
        self._og = None
        self.siap = True
        self.jumlah_gambar = 0

    def _alat(self):
        if self._og is None:
            try:
                import pypdfium2 as pdfium
                import olah_gambar as og  # noqa: WPS433 - dimuat bila perlu (butuh OpenCV)
                og._cv2()
                self._pdf = pdfium.PdfDocument(self.path)
                self._og = og
            except Exception:
                self.siap = False
        return self._og

    def _render(self, idx):
        import numpy as np
        og = self._alat()
        pil = self._pdf[idx].render(scale=self.SKALA).to_pil().convert("RGB")
        return og._cv2().cvtColor(np.array(pil), og._cv2().COLOR_RGB2BGR)

    def sidik(self, idx, page, teks_halaman):
        """Kembalikan daftar entri sidik gambar untuk satu halaman (boleh kosong)."""
        if not self.siap or idx >= MAKS_SIDIK_HALAMAN:
            return []
        luas = float(page.width * page.height) or 1.0
        besar = [im for im in (page.images or [])
                 if (im["x1"] - im["x0"]) * (im["bottom"] - im["top"]) / luas >= LUAS_GAMBAR_MIN
                 and not _gambar_strip(im, page)]
        sedikit_teks = len(_normal(teks_halaman)) < 200
        if not besar and not sedikit_teks:
            return []
        if self._alat() is None:
            return []
        try:
            img = self._render(idx)
        except Exception:
            return []
        keluar = []
        if sedikit_teks:
            s = self._og.sidik_gambar(img)
            if s:
                keluar.append({"halaman": idx + 1, "gambar": s, "bagian": "halaman",
                               "teks_halaman": sidik_teks_halaman(teks_halaman), "foto": self._og.adalah_foto(img)})
        t, l = img.shape[:2]
        sudah = set()
        for im in besar:
            if self.jumlah_gambar >= MAKS_SIDIK_GAMBAR:
                break
            x0 = max(0, int(im["x0"] / page.width * l)); x1 = min(l, int(im["x1"] / page.width * l))
            y0 = max(0, int(im["top"] / page.height * t)); y1 = min(t, int(im["bottom"] / page.height * t))
            if x1 - x0 < 40 or y1 - y0 < 40:
                continue
            potong = img[y0:y1, x0:x1]
            s = self._og.sidik_gambar(potong)
            # Beberapa gambar yang sama ditumpuk di posisi yang sama cukup dicatat sekali.
            if s and s not in sudah:
                sudah.add(s)
                self.jumlah_gambar += 1
                keluar.append({"halaman": idx + 1, "gambar": s, "bagian": "gambar", "foto": self._og.adalah_foto(potong)})
        return keluar


def _kolom_nama(kolom):
    for i, k in enumerate(kolom):
        if k.lower().startswith("nama"):
            return i
    return None


def nama_baris(rows, idx):
    """Nama per baris data (dinormalkan) HANYA untuk dihitung kembarnya; tidak pernah dikeluarkan."""
    hasil = []
    if idx is None:
        return hasil
    bernomor = _tabel_bernomor(rows)
    for baris in rows:
        if not baris or _baris_judul(baris) or _baris_total(baris) or not _baris_terisi(baris):
            continue
        if bernomor and not _bernomor(baris):
            continue
        # Tabel dengan sel gabungan sering bergeser kolomnya: bila sel di bawah judul "Nama" kosong,
        # nama diambil dari sel terisi pertama di sebelah kanannya (paling jauh dua sel).
        sel = [baris[j] for j in range(idx, min(idx + 3, len(baris)))]
        isi = next((c for c in sel if _normal(c) and not re.fullmatch(r"[\d\s.]+", _bersih(c))), "")
        n = _normal(isi)
        if len(n) >= 3:
            hasil.append(hashlib.sha1(n.encode("utf-8")).hexdigest())
    return hasil


# --------------------------------------------------------------------------
# Utama
# --------------------------------------------------------------------------

MIN_KARAKTER_HALAMAN = 30

# Label pengesahan (mis. "Disahkan oleh", "Mengesahkan", "Ditetapkan", "Mengetahui", atau label pendek
# yang diakhiri "oleh") yang di samping/bawahnya ditempel gambar seukuran tanda tangan/cap. Pengesahan
# semacam itu tidak ada di lapisan teks, jadi AI yang hanya menerima teks tidak dapat melihatnya.
_LABEL_PENGESAHAN = re.compile(
    r"^(?:\w*(?:sah|tetap|ketahui|setuju)\w*(?:\s+oleh)?|(?:\S+\s+){0,2}oleh)\s*:?$", re.I)


def pengesahan_bergambar(page):
    """Kembalikan label pengesahan pertama yang disertai gambar tanda tangan/cap di dekatnya, atau None."""
    try:
        kata = page.extract_words()
    except Exception:  # pragma: no cover - PDF rusak sebagian
        return None
    gambar = [im for im in (page.images or [])
              if (im["x1"] - im["x0"]) >= 50 and (im["bottom"] - im["top"]) >= 20
              and (im["x1"] - im["x0"]) * (im["bottom"] - im["top"]) <= 0.2 * float(page.width * page.height)]
    if not gambar:
        return None
    # Kata dikelompokkan per baris, lalu dipisah per sel bila jaraknya lebar (tabel kepala SOP).
    baris = {}
    for k in kata:
        baris.setdefault(round(k["top"] / 3), []).append(k)
    for isi in baris.values():
        isi.sort(key=lambda k: k["x0"])
        segmen = [[isi[0]]]
        for k in isi[1:]:
            (segmen[-1].append(k) if k["x0"] - segmen[-1][-1]["x1"] <= 15 else segmen.append([k]))
        for seg in segmen:
            label = " ".join(k["text"] for k in seg)
            if len(seg) > 4 or not _LABEL_PENGESAHAN.match(label):
                continue
            x0, x1 = seg[0]["x0"], seg[-1]["x1"]
            top, bottom = min(k["top"] for k in seg), max(k["bottom"] for k in seg)
            for im in gambar:
                kanan = (0 <= im["x0"] - x1 + 5 <= 250 and im["top"] <= bottom + 80 and im["bottom"] >= top - 10)
                bawah = (0 <= im["top"] - top and im["top"] - bottom <= 120
                         and im["x0"] <= x1 + 200 and im["x1"] >= x0 - 50)
                if kanan or bawah:
                    return label[:40]
    return None


def ekstrak(path, kata_kunci, maks_kirim, maks_baca, kata_utama=None):
    pdfplumber = _impor_pdfplumber()
    hitung = {"nik": 0, "nip": 0, "telp": 0, "email": 0}
    halaman_out = []
    tabel_out = []
    stabilo_out = []
    sidik_out = []
    pengesahan_out = []
    berteks = 0
    penyidik = _PenyidikGambar(path)

    with pdfplumber.open(path) as pdf:
        total = len(pdf.pages)
        for idx, page in enumerate(pdf.pages[:maks_baca]):
            no = idx + 1
            try:
                tabel_hal = page.find_tables()
            except Exception:  # pragma: no cover - PDF rusak sebagian
                tabel_hal = []

            ringkasan_baris = []
            kotak_nama = []
            for t in tabel_hal:
                try:
                    rows = t.extract()
                except Exception:  # pragma: no cover
                    continue
                kolom, n, ada_judul = ringkas_tabel(rows)
                lebar = max((len(r) for r in rows if r), default=0)
                nomor_awal, nomor_akhir = _nomor_urut(rows)
                sebelumnya = tabel_out[-1] if tabel_out else None
                # Tabel lanjutan dari halaman sebelumnya: lebar kolom sama, halaman berurutan.
                lanjutan = (
                    sebelumnya is not None
                    and sebelumnya["halaman_akhir"] == no - 1
                    and sebelumnya["_lebar"] == lebar
                    and (not ada_judul or kolom == sebelumnya["kolom"])
                )
                # Lanjutan daftar nama tanpa judul: di halaman sebelumnya mungkin ada tabel lain
                # setelah daftar nama, dan jumlah kolom bisa berbeda. Dikenali dari nomor urut
                # yang melanjutkan nomor terakhir daftar nama (mis. 14 -> 15).
                if not lanjutan and not ada_judul and nomor_awal is not None:
                    for calon in reversed(tabel_out):
                        if calon["halaman_akhir"] < no - 1:
                            break
                        if (calon["daftar_nama"] and calon["halaman_akhir"] == no - 1
                                and calon.get("_nomor_akhir") is not None
                                and nomor_awal == calon["_nomor_akhir"] + 1):
                            sebelumnya, lanjutan = calon, True
                            break
                if lanjutan:
                    sebelumnya["halaman_akhir"] = no
                    sebelumnya["baris_terisi"] += n
                    sebelumnya["_nama"].extend(nama_baris(rows, sebelumnya["_idx_nama"]))
                    if nomor_akhir is not None:
                        sebelumnya["_nomor_akhir"] = nomor_akhir
                    entri = sebelumnya
                else:
                    entri = {
                        "halaman_awal": no,
                        "halaman_akhir": no,
                        "baris_terisi": n,
                        "kolom": kolom,
                        "daftar_nama": _daftar_nama(kolom),
                        "_lebar": lebar,
                        "_nomor_akhir": nomor_akhir,
                        "_idx_nama": _kolom_nama(kolom),
                    }
                    entri["_nama"] = nama_baris(rows, entri["_idx_nama"])
                    tabel_out.append(entri)
                if entri["daftar_nama"]:
                    kotak_nama.append(t.bbox)
                    ringkasan_baris.append(entri)

            # Teks halaman tanpa isi tabel daftar nama.
            if kotak_nama:
                def _di_luar(obj, kotak=tuple(kotak_nama)):
                    x = (obj.get("x0", 0) + obj.get("x1", 0)) / 2
                    y = (obj.get("top", 0) + obj.get("bottom", 0)) / 2
                    return not any(b[0] <= x <= b[2] and b[1] <= y <= b[3] for b in kotak)
                sumber = page.filter(_di_luar)
            else:
                sumber = page
            teks = sumber.extract_text() or ""

            mentah = (page.extract_text() or "") if kotak_nama else teks
            if len(mentah.strip()) >= MIN_KARAKTER_HALAMAN:
                berteks += 1
            sidik = sidik_teks(mentah)
            if sidik:
                sidik_out.append({"halaman": no, "teks": sidik})
            sidik_out.extend(penyidik.sidik(idx, page, mentah))

            # Teks yang di-highlight, di luar tabel daftar nama (nama tidak pernah dikeluarkan).
            filter_nama = _di_luar if kotak_nama else None
            for k in kotak_stabilo(page):
                if len(stabilo_out) >= MAKS_STABILO:
                    break
                isi = teks_dalam_kotak(page, k, filter_nama)
                if isi:
                    stabilo_out.append({"halaman": no, "teks": samarkan(isi[:300], hitung)})

            label_sah = pengesahan_bergambar(page)
            if label_sah:
                pengesahan_out.append({"halaman": no, "label": label_sah})
                teks += (f"\n[SISTEM: di samping/bawah label \"{label_sah}\" ada gambar tanda tangan/cap "
                         "yang ditempel; isinya tidak terbaca sebagai teks]")

            for e in {id(x): x for x in ringkasan_baris}.values():
                teks += (
                    f"\n[TABEL DAFTAR NAMA hal. {e['halaman_awal']}-{e['halaman_akhir']}: "
                    f"isi disembunyikan; kolom: {', '.join(e['kolom']) or '-'}]"
                )

            halaman_out.append({"halaman": no, "teks": samarkan(teks.strip(), hitung)})

    dibaca = len(halaman_out)
    for e in tabel_out:
        nama = e.pop("_nama", [])
        e.pop("_idx_nama", None)
        if nama:
            e["baris_ganda"] = len(nama) - len(set(nama))
        e.pop("_lebar", None)
        e.pop("_nomor_akhir", None)
        e["kolom"] = [samarkan(k, {"nik": 0, "nip": 0, "telp": 0, "email": 0}) for k in e["kolom"]]

    # Ringkasan jumlah baris akhir per tabel daftar nama (ditambahkan ke halaman awalnya).
    for e in tabel_out:
        if e["daftar_nama"]:
            for h in halaman_out:
                if h["halaman"] == e["halaman_awal"]:
                    h["teks"] += (
                        f"\n[RINGKASAN TABEL hal. {e['halaman_awal']}-{e['halaman_akhir']}: "
                        f"{e['baris_terisi']} baris terisi]"
                    )

    skor = round(berteks / dibaca, 3) if dibaca else 0.0
    return {
        "ok": True,
        "jumlah_halaman": total,
        "halaman_dibaca": dibaca,
        "halaman_berteks": berteks,
        "terpindai": dibaca > 0 and skor < 0.5,
        "skor_kualitas": skor,
        "halaman": halaman_out,
        "tabel": tabel_out,
        "tersamar": hitung,
        "halaman_terpilih": pilih_halaman(
            [h for h in halaman_out if len(h["teks"]) >= MIN_KARAKTER_HALAMAN] or halaman_out,
            kata_kunci, maks_kirim, kata_utama, [x["halaman"] for x in stabilo_out],
        ),
        "stabilo": stabilo_out,
        "stabilo_berwarna": True,  # PDF berteks menyimpan warna asli
        "sidik": sidik_out,
        "pengesahan_gambar": pengesahan_out,
    }


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("path")
    ap.add_argument("--kata-kunci", default="[]")
    ap.add_argument("--maks-halaman-kirim", type=int, default=15)
    ap.add_argument("--maks-halaman-baca", type=int, default=300)
    ap.add_argument("--kata-utama", default="[]", help="JSON nama inovasi; halamannya didahulukan")
    a = ap.parse_args()

    try:
        kata = json.loads(a.kata_kunci)
        if not isinstance(kata, list):
            kata = []
    except ValueError:
        kata = []

    try:
        try:
            utama = json.loads(a.kata_utama)
            utama = [str(k) for k in utama] if isinstance(utama, list) else []
        except ValueError:
            utama = []
        hasil = ekstrak(a.path, [str(k) for k in kata], a.maks_halaman_kirim, a.maks_halaman_baca, utama)
    except Exception as e:  # PDF rusak / terenkripsi
        hasil = {"ok": False, "galat": f"{type(e).__name__}: {e}"}
    sys.stdout.write(json.dumps(hasil, ensure_ascii=False))


if __name__ == "__main__":
    main()
