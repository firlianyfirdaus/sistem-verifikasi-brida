"""PDF sintetis laporan BSKDN format lama: judul kolom "Indikator SID" terlipat dua baris
("SID" turun ke baris kedua karena kolom sempit), seperti laporan 2023 beberapa daerah.

Jalankan: python tests/fixtures/generate_laporan_format_lama.py [jenis] [keluar]
Dengan argumen jenis (mis. "Digital"), laporan juga memuat butir "1.6. Jenis Inovasi" (Tahap 8A) dan
disimpan ke berkas lain; tanpa argumen, berkas bawaan tidak berubah.
"""
import sys
import os

from reportlab.lib.pagesizes import A4
from reportlab.pdfgen import canvas

KELUAR = os.path.join(os.path.dirname(__file__), "laporan_format_lama.pdf")
X_NO, X_IND, X_INF, X_BUKTI = 30, 82, 151, 313


def buat(keluar=KELUAR, jenis=None):
    lebar, tinggi = A4
    c = canvas.Canvas(keluar, pagesize=A4, invariant=1)
    c.setFont("Helvetica-Bold", 12)
    c.drawString(40, tinggi - 60, "LAPORAN INOVASI DAERAH")
    c.setFont("Helvetica", 10)
    c.drawString(40, tinggi - 80, "Pemerintah Daerah: Kabupaten Contoh")
    c.drawString(40, tinggi - 96, "Nomor Registrasi: 99.01-123456-2023")
    c.drawString(40, tinggi - 116, "1.1. Nama Inovasi")
    c.drawString(40, tinggi - 130, "INOVASI CONTOH FORMAT LAMA")
    geser = 0
    if jenis:
        c.drawString(40, tinggi - 150, "1.6. Jenis Inovasi")
        c.drawString(40, tinggi - 164, jenis)
        geser = 40
    c.drawString(40, tinggi - 160 - geser, "2. INDIKATOR INOVASI")

    y = 190 + geser
    c.setFont("Helvetica-Bold", 9)
    for x, t in ((X_NO, "No."), (X_IND, "Indikator"), (X_INF, "Informasi"), (X_BUKTI, "Bukti Dukung")):
        c.drawString(x, tinggi - y, t)
    c.drawString(X_IND, tinggi - y - 11, "SID")  # baris kedua judul kolom

    c.setFont("Helvetica", 9)
    baris = [
        ("1.", ["Regulasi", "Inovasi", "Daerah"], "SK Kepala Daerah atau Keputusan", "SK INOVASI CONTOH", "sk"),
        ("2.", ["Ketersediaan", "SDM"], "Lebih dari 30", "SK TIM PENGELOLA", "sdm"),
    ]
    y += 40
    for no, nama, info, bukti, kode in baris:
        c.drawString(X_NO, tinggi - y, no)
        for i, t in enumerate(nama):
            c.drawString(X_IND, tinggi - y - 11 * i, t)
        c.drawString(X_INF, tinggi - y, info)
        c.drawString(X_BUKTI, tinggi - y, bukti)
        top = y - 8
        c.linkURL(f"https://indeks.inovasi.bskdn.kemendagri.go.id/storage/{kode}.pdf",
                  (X_BUKTI, tinggi - top - 12, X_BUKTI + 150, tinggi - top), relative=0)
        y += 50
    c.showPage()
    c.save()


if __name__ == "__main__":
    if len(sys.argv) >= 3:
        buat(sys.argv[2], sys.argv[1])
        print("Generated", sys.argv[2])
    else:
        buat()
        print("Generated", KELUAR)
