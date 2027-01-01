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
  "halaman_terpilih": [1, 2, 3]                        # halaman yang layak dikirim ke AI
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


def ringkas_tabel(rows):
    """Kembalikan (kolom_judul, jumlah_baris_terisi, ada_judul)."""
    kolom = []
    ada_judul = False
    n = 0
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


def pilih_halaman(halaman, kata_kunci, maks, kata_utama=None):
    """Halaman 1 selalu ikut (kop, nomor, tahun). Halaman yang memuat kata utama (nama
    inovasi) didahulukan, baru halaman lain menurut jumlah kemunculan kata kunci; bila tak
    ada yang cocok, ambil halaman awal berurutan. Tanpa prioritas ini, dokumen panjang
    (RKPD, DPA) bisa membuang halaman yang menyebut nama inovasi karena kalah jumlah
    kata umum seperti "program" dan "kegiatan"."""
    nomor = [h["halaman"] for h in halaman]
    if len(nomor) <= maks:
        return nomor
    kunci = [_normal(k) for k in kata_kunci if _normal(k)]
    utama = [_normal(k) for k in (kata_utama or []) if _normal(k)]
    skor = []
    for h in halaman:
        t = _normal(h["teks"])
        skor.append((sum(t.count(k) for k in utama), sum(t.count(k) for k in kunci), h["halaman"]))
    cocok = sorted([s for s in skor if s[0] > 0 or s[1] > 0], key=lambda x: (-x[0], -x[1], x[2]))
    dipilih = {nomor[0]}
    for _, _, n in cocok:
        if len(dipilih) >= maks:
            break
        dipilih.add(n)
    if len(dipilih) == 1:  # tak ada kata kunci yang cocok
        dipilih.update(nomor[:maks])
    return sorted(dipilih)


# --------------------------------------------------------------------------
# Utama
# --------------------------------------------------------------------------

MIN_KARAKTER_HALAMAN = 30


def ekstrak(path, kata_kunci, maks_kirim, maks_baca, kata_utama=None):
    pdfplumber = _impor_pdfplumber()
    hitung = {"nik": 0, "nip": 0, "telp": 0, "email": 0}
    halaman_out = []
    tabel_out = []
    berteks = 0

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
                    }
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

            for e in {id(x): x for x in ringkasan_baris}.values():
                teks += (
                    f"\n[TABEL DAFTAR NAMA hal. {e['halaman_awal']}-{e['halaman_akhir']}: "
                    f"isi disembunyikan; kolom: {', '.join(e['kolom']) or '-'}]"
                )

            halaman_out.append({"halaman": no, "teks": samarkan(teks.strip(), hitung)})

    dibaca = len(halaman_out)
    for e in tabel_out:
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
            kata_kunci, maks_kirim, kata_utama,
        ),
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
