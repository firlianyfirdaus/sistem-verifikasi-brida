"""Scan sintetis kertas kerja anggaran sekolah (ARKAS) yang panjang.

Meniru bukti anggaran nyata: baris kegiatan inovasi terletak di halaman 17 dari 17,
di luar 15 halaman pertama. Dulu halaman scan yang
dikirim ke AI hanya 15 halaman pertama, sehingga baris ini tidak pernah terlihat; kini
halaman dipilih menurut kata kunci. Semua isi fiktif.

Jalankan: python tests/fixtures/eviden/generate_arkas_scan.py
"""
import os
import random

from PIL import Image, ImageDraw, ImageFont

DIR = os.path.dirname(os.path.abspath(__file__))
KELUAR = os.path.join(DIR, "arkas_scan_panjang_sintetis.pdf")
HALAMAN = 17
HALAMAN_INOVASI = 17


def _font(ukuran):
    for nama in ("DejaVuSans.ttf", "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf",
                 "C:/Windows/Fonts/arial.ttf", "Arial.ttf"):
        try:
            return ImageFont.truetype(nama, ukuran)
        except OSError:
            continue
    return ImageFont.load_default(size=ukuran)


def _halaman(no, acak):
    img = Image.new("RGB", (1240, 560), "white")  # potongan halaman, 150 dpi (OCR cepat)
    d = ImageDraw.Draw(img)
    d.text((60, 40), f"KERTAS KERJA PER TAHAP - SEKOLAH CONTOH - TAHUN 2024 - Halaman {no}", fill="black", font=_font(18))
    f = _font(15)
    if no == 1:
        # Halaman sampul seperti dokumen asli: kop dan identitas, tanpa tabel.
        for i, t in enumerate(["RENCANA KEGIATAN DAN ANGGARAN SEKOLAH", "SEKOLAH DASAR CONTOH",
                               "TAHUN ANGGARAN 2024", "Sumber dana: BOSP Reguler"]):
            d.text((300, 120 + i * 60), t, fill="black", font=_font(26))
        return img.convert("L").point(lambda v: 255 if v > 150 else 0).convert("1")
    y = 110
    for i in range(10):
        nomor = (no - 1) * 10 + i + 1
        uraian = acak.choice(["Kertas HVS 70 gram", "Spidol Permanen", "Ballpoint Standar",
                              "Honor Tenaga Kebersihan", "Pembelian Alat Pemeliharaan Kelas",
                              "Konsumsi Rapat Guru", "Pengadaan Buku Teks Utama"])
        if no == HALAMAN_INOVASI and i == 6:
            uraian = "Perlengkapan MPLS (Selendang Genting)"
        d.line([(50, y - 6), (1200, y - 6)], fill="black", width=1)
        d.text((60, y), f"{nomor}.", fill="black", font=f)
        d.text((130, y), "5.1.02.01.01", fill="black", font=f)
        d.text((290, y), "05.08.07.", fill="black", font=f)
        d.text((400, y), uraian, fill="black", font=f)
        d.text((900, y), "1 paket", fill="black", font=f)
        d.text((1040, y), f"{acak.randint(10, 900) * 1000:,}".replace(",", "."), fill="black", font=f)
        y += 40
    # Hitam-putih (1 bit) seperti hasil pindai dokumen, supaya berkas uji tetap kecil.
    return img.convert("L").point(lambda v: 255 if v > 150 else 0).convert("1")


def buat(path=KELUAR):
    acak = random.Random(2024)
    halaman = [_halaman(no, acak) for no in range(1, HALAMAN + 1)]
    halaman[0].save(path, save_all=True, append_images=halaman[1:], resolution=150)
    return path


if __name__ == "__main__":
    print(buat())
