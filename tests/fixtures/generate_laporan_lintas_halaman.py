"""PDF sintetis: baris indikator yang label buktinya terpotong pindah halaman.

Meniru pola laporan BSKDN nyata: label bukti ke-2 baris 11 terpotong di batas halaman
(kata terakhir "Hotline" jatuh di halaman berikut), dan kotak tautan di halaman lanjutan
bergeser dari teksnya. Parser harus tetap memberi label utuh untuk ketiga tautan.

Jalankan: python tests/fixtures/generate_laporan_lintas_halaman.py
"""
import os

from reportlab.lib.pagesizes import A4
from reportlab.pdfgen import canvas

KELUAR = os.path.join(os.path.dirname(__file__), "laporan_lintas_halaman.pdf")
X_NO, X_IND, X_INF, X_BUKTI = 30, 62, 224, 400
URL = "https://indeks.inovasi.bskdn.kemendagri.go.id/storage/{}.pdf"


def header(c, y):
    c.setFont("Helvetica-Bold", 9)
    c.drawString(X_NO, y, "No.")
    c.drawString(X_IND, y, "Indikator SID")
    c.drawString(X_INF, y, "Informasi")
    c.drawString(X_BUKTI - 14, y, "Bukti Dukung")
    c.setFont("Helvetica", 9)


def tulis(c, x, y, teks):
    c.drawString(x, y, teks)


def tautan(c, kode, x0, top, x1, bottom, tinggi):
    # Koordinat top/bottom dari atas halaman (seperti pdfplumber); digeser 2 pt agar
    # sejajar dengan puncak huruf baris yang ditulis pada baseline top + 9.
    top, bottom = top + 2, bottom + 2
    c.linkURL(URL.format(kode), (x0, tinggi - bottom, x1, tinggi - top), relative=0)


def buat():
    lebar, tinggi = A4
    c = canvas.Canvas(KELUAR, pagesize=A4, invariant=1)

    # Halaman 1: kop laporan
    c.setFont("Helvetica-Bold", 12)
    c.drawString(40, tinggi - 60, "LAPORAN INOVASI DAERAH")
    c.setFont("Helvetica", 10)
    c.drawString(40, tinggi - 80, "Nomor Registrasi: 73.71-999999-2025")
    c.drawString(40, tinggi - 100, "1.1. Nama Inovasi")
    c.drawString(40, tinggi - 114, "Inovasi Uji Lintas Halaman")
    c.showPage()

    # Halaman 2: tabel; baris 10 utuh, baris 11 terpotong di bawah halaman
    header(c, tinggi - 60)
    tulis(c, X_NO, tinggi - 90, "10.")
    tulis(c, X_IND, tinggi - 90, "Pelaksana Inovasi Daerah")
    tulis(c, X_INF, tinggi - 90, "Ada pelaksana")
    tulis(c, X_BUKTI, tinggi - 90, "SK Pelaksana Inovasi")
    tautan(c, "sk10", X_BUKTI, 80, 500, 92, tinggi)

    y11 = 740
    tulis(c, X_NO, tinggi - y11 - 9, "11.")
    tulis(c, X_IND, tinggi - y11 - 9, "Kemudahan Informasi")
    tulis(c, X_INF, tinggi - y11 - 9, "Melalui 3 atau lebih metode")
    for i, teks in enumerate(["Kemudahan Informasi", "Layanan melalui metode", "Media Sosial"]):
        tulis(c, X_BUKTI, tinggi - (y11 + 12 * i) - 9, teks)
        tautan(c, "medsos", X_BUKTI, y11 + 12 * i - 2, 520, y11 + 12 * i + 10, tinggi)
    for i, teks in enumerate(["Kemudahan Informasi", "Layanan melalui metode"]):
        tulis(c, X_BUKTI, tinggi - (782 + 12 * i) - 9, teks)
        tautan(c, "hotline", X_BUKTI, 782 + 12 * i - 2, 520, 782 + 12 * i + 10, tinggi)
    c.showPage()

    # Halaman 3: header berulang, sisa label ke-2 dan label ke-3; kotak tautan bergeser
    header(c, tinggi - 60)
    tulis(c, X_BUKTI, tinggi - 70 - 9, "Hotline")
    for i, teks in enumerate(["Kemudahan Informasi", "Layanan melalui metode", "Manual"]):
        tulis(c, X_BUKTI, tinggi - (88 + 12 * i) - 9, teks)
        tautan(c, "manual", X_BUKTI, 88 + 12 * i - 2, 520, 88 + 12 * i + 10, tinggi)
    # Pola BSKDN: kotak tautan "Hotline" tergeser ke bawah, menimpa label "Manual"
    tautan(c, "hotline", X_BUKTI, 93, 438, 105, tinggi)
    tulis(c, X_NO, tinggi - 143 - 9, "12.")
    tulis(c, X_IND, tinggi - 143 - 9, "Penyelesaian Layanan Pengaduan")
    tulis(c, X_INF, tinggi - 143 - 9, "lebih dari 91%")
    tulis(c, X_BUKTI, tinggi - 143 - 9, "Rekap Pengaduan")
    tautan(c, "rekap", X_BUKTI, 141, 500, 153, tinggi)
    c.showPage()
    c.save()


if __name__ == "__main__":
    buat()
    print("Generated", KELUAR)
