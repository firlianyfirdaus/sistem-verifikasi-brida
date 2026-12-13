"""
Membuat berkas eviden SINTETIS untuk tes ekstraksi (tidak memuat data pribadi asli).

    python tests/fixtures/eviden/generate_eviden_sintetis.py

Hasil:
- sk_tim_sintetis.pdf   : SK Kepala Dinas + lampiran tabel 45 nama (lintas 2 halaman),
                          memuat NIP, NIK, nomor HP, email pribadi, dan email .go.id.
- rkpd_panjang_sintetis.pdf : 20 halaman, nama inovasi hanya muncul di halaman 14.
- pindaian_sintetis.pdf : 2 halaman tanpa lapisan teks (hanya gambar kotak).
"""
import os

from reportlab.lib import colors
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import getSampleStyleSheet
from reportlab.pdfgen import canvas
from reportlab.platypus import PageBreak, Paragraph, SimpleDocTemplate, Spacer, Table, TableStyle

DIR = os.path.dirname(os.path.abspath(__file__))


def sk_tim():
    path = os.path.join(DIR, "sk_tim_sintetis.pdf")
    doc = SimpleDocTemplate(path, pagesize=A4)
    st = getSampleStyleSheet()
    el = [
        Paragraph("PEMERINTAH KOTA CONTOH", st["Title"]),
        Paragraph("DINAS PENDIDIKAN", st["Heading2"]),
        Paragraph("KEPUTUSAN KEPALA DINAS PENDIDIKAN KOTA CONTOH", st["Heading3"]),
        Paragraph("NOMOR: 421.1/999/INOVASI/DP/VII/2025", st["Normal"]),
        Paragraph("TENTANG PENETAPAN TIM INOVASI SINTETIS ANTI-BULLYING TAHUN 2025", st["Normal"]),
        Spacer(1, 12),
        Paragraph("Menetapkan Tim Pelaksana Inovasi Sintetis Anti-Bullying sebagaimana tercantum dalam lampiran.", st["Normal"]),
        Paragraph("Narahubung: Budi, HP 0812-3456-7890, email budi.contoh@gmail.com, "
                  "layanan resmi: disdik@contohkota.go.id, telepon kantor (0411) 123456.", st["Normal"]),
        Paragraph("Ditetapkan di Kota Contoh pada tanggal 15 Juli 2025", st["Normal"]),
        Paragraph("KEPALA DINAS PENDIDIKAN, Dr. Kepala Contoh, NIP 19800101 200501 1 001", st["Normal"]),
        PageBreak(),
        Paragraph("LAMPIRAN KEPUTUSAN KEPALA DINAS PENDIDIKAN", st["Heading3"]),
    ]
    rows = [["No", "Nama", "NIP/NIK", "Jabatan dalam Tim"]]
    for i in range(1, 46):
        if i % 3 == 0:
            ident = f"73710{i:011d}"  # 16 digit = NIK
        else:
            ident = f"1985{i:04d} 2010{i:02d} 1 {i:03d}"  # 18 digit = NIP
        rows.append([str(i), f"Anggota Sintetis {i}", ident, "Anggota" if i > 1 else "Ketua"])
    rows.append(["", "Jumlah", "45 orang", ""])
    t = Table(rows, repeatRows=1, colWidths=[30, 170, 170, 120])
    t.setStyle(TableStyle([("GRID", (0, 0), (-1, -1), 0.5, colors.black)]))
    el.append(t)
    doc.build(el)
    return path


def rkpd_panjang():
    path = os.path.join(DIR, "rkpd_panjang_sintetis.pdf")
    c = canvas.Canvas(path, pagesize=A4)
    for p in range(1, 21):
        c.setFont("Helvetica", 11)
        c.drawString(72, 800, f"RENCANA KERJA PEMERINTAH DAERAH KOTA CONTOH TAHUN 2026 - halaman {p}")
        for j in range(30):
            c.drawString(72, 770 - j * 20, f"Program rutin daerah nomor {p}-{j} dengan kegiatan pendukung umum.")
        if p == 14:
            c.drawString(72, 120, "Program Inovasi Sintetis Anti-Bullying pada Dinas Pendidikan, pagu Rp 150.000.000")
        c.showPage()
    c.save()
    return path


def pindaian():
    path = os.path.join(DIR, "pindaian_sintetis.pdf")
    c = canvas.Canvas(path, pagesize=A4)
    for _ in range(2):
        c.setFillColor(colors.lightgrey)
        c.rect(72, 400, 400, 300, fill=1, stroke=0)
        c.showPage()
    c.save()
    return path


if __name__ == "__main__":
    for f in (sk_tim, rkpd_panjang, pindaian):
        print(f())
