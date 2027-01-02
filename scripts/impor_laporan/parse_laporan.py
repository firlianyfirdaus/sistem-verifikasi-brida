#!/usr/bin/env python3
"""
Parser Laporan Inovasi Daerah (PDF BSKDN) untuk Alur B.

Membaca PDF dengan lapisan teks memakai pdfplumber, lalu mencetak JSON ke stdout:

{
  "ok": true,
  "jumlah_halaman": 11,
  "jumlah_url_unik": 44,
  "header": {"pemda": "...", "nomor_registrasi": "...", "nama_inovasi": "...", "tahapan": "...", "jenis": "Digital|Non Digital", "tahun": 2025},
  "baris": [
    {"nomor": 1, "nama": "...", "informasi": "...",
     "bukti": [{"label": "...", "url": "https://...", "halaman": 3}],
     "teks_tanpa_tautan": "..."}
  ]
}

Mengapa berbasis koordinat: teks linear dari PDF ini mengacak kolom "Bukti Dukung"
antar baris, dan satu sel dapat menyambung ke halaman berikutnya. Karena itu baris
ditentukan oleh posisi nomor di kolom "No." (sumbu y), kolom oleh posisi header
(sumbu x), dan tiap tautan (anotasi /URI) dihubungkan ke label lewat kata-kata yang
bertumpuk secara geometris dengan kotak tautannya.

Skrip ini TIDAK mengakses jaringan dan TIDAK mengeksekusi apa pun dari PDF.
"""
import json
import re
import sys

try:
    import pdfplumber
except ImportError:
    # Saat dipanggil dari PHP (terutama di Windows) site-packages pengguna kadang tidak
    # terlihat karena variabel APPDATA tidak ikut. Jalurnya bisa diberikan lewat
    # env PYTHON_USER_SITE (diisi dari .env oleh Laravel), tanpa path yang di-hardcode.
    import os
    import site
    kandidat = [os.environ.get("PYTHON_USER_SITE")]
    try:
        kandidat.append(os.path.expanduser(site.getusersitepackages()))
    except Exception:  # pragma: no cover
        pass
    for jalur in kandidat:
        if jalur and not jalur.startswith("~") and jalur not in sys.path:
            sys.path.append(jalur)
    try:
        import pdfplumber
    except ImportError:  # pragma: no cover
        print(json.dumps({"ok": False, "galat": "pdfplumber belum terpasang (atur PYTHON_USER_SITE di .env)"}))
        sys.exit(2)

NOMOR_RE = re.compile(r"^\d{1,2}\.?$")


def rapikan(teks: str) -> str:
    return re.sub(r"\s+", " ", (teks or "").replace("\ufb01", "fi").replace("\ufb02", "fl")).strip()


def kata_di_band(words, x_awal, x_akhir, y_awal, y_akhir):
    hasil = [
        w for w in words
        if x_awal <= w["x0"] < x_akhir and y_awal <= w["top"] < y_akhir
    ]
    hasil.sort(key=lambda w: (round(w["top"]), w["x0"]))
    return hasil


def blok_label(kata):
    """Kelompokkan kata kolom bukti menjadi blok label: baris-baris yang rapat (jarak antarbaris
    kecil) adalah satu label; jarak yang lebih lebar memisahkan label berikutnya."""
    baris = []
    for w in kata:
        if baris and abs(w["top"] - baris[-1]["top"]) <= 2:
            baris[-1]["kata"].append(w)
            baris[-1]["bottom"] = max(baris[-1]["bottom"], w["bottom"])
        else:
            baris.append({"top": w["top"], "bottom": w["bottom"], "kata": [w]})
    blok = []
    for br in baris:
        tinggi = br["bottom"] - br["top"]
        if blok and br["top"] - blok[-1]["bottom"] <= max(4.0, tinggi * 0.45):
            blok[-1]["kata"] += br["kata"]
            blok[-1]["bottom"] = br["bottom"]
        else:
            blok.append({"top": br["top"], "bottom": br["bottom"], "kata": list(br["kata"])})
    return blok


def label_lintas_halaman(segmen_baris, uris):
    """Label bukti untuk baris yang terpotong pindah halaman.

    Pada laporan BSKDN, kotak tautan di halaman lanjutan bisa bergeser dari teksnya, sehingga
    pencocokan kotak-kata memberi label keliru (kata di halaman berikut lepas dari labelnya).
    Di sini label dibangun dari blok teks lalu dipasangkan berurutan dengan tautan. Hanya dipakai
    bila jumlah blok cocok dengan jumlah tautan (setelah menyambung blok yang terpotong di batas
    halaman); selain itu kembalikan None dan pencocokan kotak-kata tetap dipakai.
    """
    per_seg = []
    for s in segmen_baris:
        h = s["h"]
        kata = kata_di_band(s["words"], h["x_bukti"], 10_000, s["y_awal"], s["y_akhir"])
        per_seg.append((s, blok_label(kata)))

    blok = []
    sambungan = 0
    for i, (s, bl) in enumerate(per_seg):
        if not bl:
            continue
        if blok and i > 0:
            s_lalu, bl_lalu = per_seg[i - 1]
            tinggi_baris = max(8.0, bl[0]["bottom"] - bl[0]["top"])
            dekat_bawah = bl_lalu and (s_lalu["y_akhir"] - bl_lalu[-1]["bottom"]) < max(60.0, tinggi_baris * 6)
            dekat_atas = (bl[0]["top"] - s["y_awal"]) < tinggi_baris * 3
            if dekat_bawah and dekat_atas:
                blok.append({"kata": None, "sambung": True})
                sambungan += 1
        blok += bl

    jumlah_blok = sum(1 for b in blok if b["kata"] is not None)
    if jumlah_blok == len(uris):
        urut = [b for b in blok if b["kata"] is not None]
    elif sambungan and jumlah_blok - sambungan == len(uris):
        urut = []
        sambung_berikut = False
        for b in blok:
            if b["kata"] is None:
                sambung_berikut = True
                continue
            if sambung_berikut and urut:
                urut[-1] = {"kata": urut[-1]["kata"] + b["kata"]}
            else:
                urut.append(b)
            sambung_berikut = False
    else:
        return None

    if len(urut) != len(uris):
        return None
    return [rapikan(" ".join(w["text"] for w in b["kata"])) for b in urut]


def temukan_header(words):
    """Kembalikan dict batas kolom dan bawah header, atau None jika bukan halaman tabel."""
    baris = {}
    for w in words:
        baris.setdefault(round(w["top"] / 3), []).append(w)
    for _, ws in sorted(baris.items()):
        teks = [w["text"].lower() for w in ws]
        # "SID" bisa sebaris dengan "Indikator" atau turun ke baris berikutnya bila kolomnya sempit
        # (format laporan lama), jadi tidak diwajibkan sebaris.
        if "indikator" in teks and "informasi" in teks and "bukti" in teks:
            def x_dari(kata):
                return next(w["x0"] for w in ws if w["text"].lower() == kata)
            no = next((w for w in ws if w["text"].lower().startswith("no")), None)
            bawah = max(w["bottom"] for w in ws)
            x_ind = x_dari("indikator")
            sid = [w for w in words if w["text"].lower() == "sid" and abs(w["x0"] - x_ind) < 30
                   and 0 <= w["top"] - bawah < 15]
            if "sid" not in teks and not sid:
                continue
            if sid:
                bawah = max(bawah, max(w["bottom"] for w in sid))
            return {
                "x_no": (no["x0"] if no else min(w["x0"] for w in ws)) - 6,
                "x_ind": x_ind - 3,
                "x_inf": x_dari("informasi") - 3,
                "x_bukti": x_dari("bukti") - 3,
                "bawah": bawah + 1,
            }
    return None


def baca_header(halaman_awal):
    teks = "\n".join((p.extract_text() or "") for p in halaman_awal)
    baris = [rapikan(b) for b in teks.splitlines()]

    def setelah(pola):
        for i, b in enumerate(baris):
            if re.match(pola, b):
                for lanjut in baris[i + 1:]:
                    if lanjut:
                        return lanjut
        return None

    m = re.search(r"Nomor Registrasi\s*:\s*([0-9A-Za-z.\-/]+)", teks)
    nomor = m.group(1) if m else None
    tahun = None
    if nomor:
        mt = re.search(r"-(\d{4})$", nomor)
        tahun = int(mt.group(1)) if mt else None

    # Pemda pemilik inovasi, mis. "Pemerintah Daerah: Kota Makassar" (ada di semua format laporan BSKDN).
    mp = re.search(r"Pemerintah Daerah\s*:\s*([^\n]+)", teks)
    pemda = rapikan(mp.group(1)) if mp else None
    if pemda:
        # Bila "Nomor Registrasi" terbaca di baris yang sama, buang bagian itu.
        pemda = re.split(r"\s+Nomor Registrasi", pemda)[0].strip() or None

    return {
        "pemda": pemda,
        "nomor_registrasi": nomor,
        "nama_inovasi": setelah(r"^1\.1\.?\s*Nama Inovasi"),
        "tahapan": setelah(r"^1\.3\.?\s*Tahapan Inovasi"),
        "jenis": setelah(r"^1\.6\.?\s*Jenis Inovasi"),
        "tahun": tahun,
    }


def parse(path, maks_halaman):
    with pdfplumber.open(path) as pdf:
        if len(pdf.pages) > maks_halaman:
            return {"ok": False, "galat": f"Laporan terlalu panjang (> {maks_halaman} halaman)."}

        # ---- Kumpulkan halaman tabel ---------------------------------------
        halaman_tabel = []   # (indeks_1based, page, words, header)
        awal_tabel = None
        for idx, page in enumerate(pdf.pages, start=1):
            words = page.extract_words(x_tolerance=2, y_tolerance=3, keep_blank_chars=False)
            header = temukan_header(words)
            if header:
                if awal_tabel is None:
                    awal_tabel = idx
                halaman_tabel.append((idx, page, words, header))

        if not halaman_tabel:
            return {"ok": False, "galat": "Tabel 'Indikator Inovasi' tidak ditemukan. Pastikan ini Laporan Inovasi Daerah BSKDN dengan lapisan teks."}

        header_laporan = baca_header(pdf.pages[: awal_tabel - 1] or pdf.pages[:1])

        # ---- Potong tiap halaman tabel menjadi segmen per baris -------------
        # segmen: {nomor|None, halaman, y_awal, y_akhir, header, words, links}
        segmen = []
        total_mentah = 0
        for idx, page, words, h in halaman_tabel:
            tinggi = float(page.height)
            jangkar = [
                w for w in words
                if h["x_no"] <= w["x0"] < h["x_ind"] and w["top"] >= h["bawah"] and NOMOR_RE.match(w["text"])
            ]
            jangkar.sort(key=lambda w: w["top"])
            links = [l for l in (page.hyperlinks or []) if l.get("uri")]
            total_mentah += len(links)
            batas = [(j["top"] - 2, int(j["text"].rstrip("."))) for j in jangkar]

            if not batas or batas[0][0] > h["bawah"] + 1:
                # konten lanjutan dari baris halaman sebelumnya
                y_akhir = batas[0][0] if batas else tinggi
                segmen.append({"nomor": None, "halaman": idx, "y_awal": h["bawah"], "y_akhir": y_akhir,
                               "h": h, "words": words, "links": links})
            for i, (y_awal, nomor) in enumerate(batas):
                y_akhir = batas[i + 1][0] if i + 1 < len(batas) else tinggi
                segmen.append({"nomor": nomor, "halaman": idx, "y_awal": y_awal, "y_akhir": y_akhir,
                               "h": h, "words": words, "links": links})

        # ---- Gabungkan segmen lanjutan ke baris sebelumnya ------------------
        baris_map = []   # list of {"nomor", "segmen": [...]}
        for s in segmen:
            if s["nomor"] is None:
                if baris_map:
                    baris_map[-1]["segmen"].append(s)
                continue
            baris_map.append({"nomor": s["nomor"], "segmen": [s]})

        # ---- Ekstrak isi tiap baris ---------------------------------------
        semua_url = []
        hasil_baris = []
        for b in baris_map:
            nama_bagian, info_bagian, tanpa_tautan = [], [], []
            per_url = {}       # uri -> {"kata": [...], "halaman": n, "urut": n}
            urut = 0

            for s in b["segmen"]:
                h = s["h"]
                words = s["words"]
                nama_bagian += [w["text"] for w in kata_di_band(words, h["x_ind"], h["x_inf"], s["y_awal"], s["y_akhir"])]
                info_bagian += [w["text"] for w in kata_di_band(words, h["x_inf"], h["x_bukti"], s["y_awal"], s["y_akhir"])]

                kata_bukti = kata_di_band(words, h["x_bukti"], 10_000, s["y_awal"], s["y_akhir"])
                tautan = [l for l in s["links"] if s["y_awal"] - 1 <= l["top"] < s["y_akhir"] and l["x0"] >= h["x_bukti"] - 5]

                tercakup = set()
                for k_idx, w in enumerate(kata_bukti):
                    cx, cy = (w["x0"] + w["x1"]) / 2, (w["top"] + w["bottom"]) / 2
                    kandidat = [
                        l for l in tautan
                        if l["x0"] - 1.5 <= cx <= l["x1"] + 1.5 and l["top"] - 1.5 <= cy <= l["bottom"] + 1.5
                    ]
                    if not kandidat:
                        continue
                    pilih = min(kandidat, key=lambda l: (l["x1"] - l["x0"]) * (l["bottom"] - l["top"]))
                    uri = pilih["uri"]
                    if uri not in per_url:
                        per_url[uri] = {"kata": [], "halaman": s["halaman"], "urut": urut}
                        urut += 1
                    per_url[uri]["kata"].append(w["text"])
                    tercakup.add(k_idx)

                # Tautan yang kotaknya tidak menutup kata mana pun tetap dicatat.
                for l in tautan:
                    if l["uri"] not in per_url:
                        per_url[l["uri"]] = {"kata": [], "halaman": s["halaman"], "urut": urut}
                        urut += 1

                tanpa_tautan += [w["text"] for i, w in enumerate(kata_bukti) if i not in tercakup]

            urutan = sorted(per_url.items(), key=lambda kv: kv[1]["urut"])
            label_blok = None
            if len(b["segmen"]) > 1 and urutan and all(d["kata"] for _, d in urutan):
                label_blok = label_lintas_halaman(b["segmen"], [u for u, _ in urutan])
                if label_blok is not None:
                    tanpa_tautan = []

            bukti = []
            for i, (uri, d) in enumerate(urutan):
                label = (label_blok[i] if label_blok else rapikan(" ".join(d["kata"]))) or "(tanpa label)"
                bukti.append({"label": label, "url": uri, "halaman": d["halaman"]})
                if uri not in semua_url:
                    semua_url.append(uri)

            hasil_baris.append({
                "nomor": b["nomor"],
                "nama": rapikan(" ".join(nama_bagian)),
                "informasi": rapikan(" ".join(info_bagian)),
                "bukti": bukti,
                "teks_tanpa_tautan": rapikan(" ".join(tanpa_tautan)),
            })

        return {
            "ok": True,
            "jumlah_halaman": len(pdf.pages),
            "jumlah_url_unik": len(semua_url),
            "jumlah_anotasi_mentah": total_mentah,
            "header": header_laporan,
            "baris": hasil_baris,
        }


def main():
    if len(sys.argv) < 2:
        print(json.dumps({"ok": False, "galat": "Penggunaan: parse_laporan.py <berkas.pdf> [maks_halaman]"}))
        return 2
    maks = int(sys.argv[2]) if len(sys.argv) > 2 else 60
    try:
        hasil = parse(sys.argv[1], maks)
    except Exception as e:  # PDF rusak / tidak terbaca
        hasil = {"ok": False, "galat": f"PDF tidak dapat dibaca: {type(e).__name__}"}
    sys.stdout.write(json.dumps(hasil, ensure_ascii=True))
    return 0 if hasil.get("ok") else 1


if __name__ == "__main__":
    sys.exit(main())
