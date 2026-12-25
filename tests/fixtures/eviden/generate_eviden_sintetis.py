"""
Membuat berkas eviden SINTETIS untuk tes ekstraksi (tidak memuat data pribadi asli).

    python tests/fixtures/eviden/generate_eviden_sintetis.py

Hasil:
- sk_tim_sintetis.pdf   : SK Kepala Dinas + lampiran tabel 45 nama (lintas 2 halaman),
                          memuat NIP, NIK, nomor HP, email pribadi, dan email .go.id.
- rkpd_panjang_sintetis.pdf : 20 halaman, nama inovasi hanya muncul di halaman 14.
- pindaian_sintetis.pdf : 2 halaman tanpa lapisan teks (hanya gambar kotak).
- daftar_hadir_scan_sintetis.png : "scan" daftar hadir bertabel: 27 baris terisi + 3 kosong.
- daftar_hadir_scan_sintetis.pdf : PDF tanpa lapisan teks, 2 halaman (20 + 12 baris terisi).
- sk_scan_sintetis.png : "scan" SK berisi NIP dan nomor HP (untuk OCR + penyamaran).
- foto_kegiatan_sintetis.jpg : foto sederhana tanpa wajah (uji alur blur).
- arkas_scan_panjang_sintetis.pdf : scan 17 halaman, kegiatan inovasi hanya di halaman 17 (pemilihan halaman scan).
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


def sk_tim_lanjutan():
    """Seperti SK tim nyata: tabel nama hal. 2 diikuti tabel kecil lain, lalu lanjutan
    tanpa judul di hal. 3 dengan jumlah kolom berbeda (nomor melanjutkan 15, 16, ...)."""
    path = os.path.join(DIR, "sk_tim_lanjutan_sintetis.pdf")
    doc = SimpleDocTemplate(path, pagesize=A4)
    st = getSampleStyleSheet()
    grid = TableStyle([("GRID", (0, 0), (-1, -1), 0.5, colors.black)])
    el = [
        Paragraph("KEPUTUSAN KEPALA DINAS PENDIDIKAN KOTA CONTOH", st["Heading3"]),
        Paragraph("TENTANG PEMBENTUKAN TIM INOVASI LANJUTAN SINTETIS TAHUN 2026", st["Normal"]),
        PageBreak(),
        Paragraph("Lampiran I. Nama Inovasi: Lanjutan Sintetis", st["Normal"]),
    ]
    rows = [["No", "Nama Pelaksana", "Jabatan", "Jabatan Dalam TIM", "Unsur"]]
    rows += [[str(i), f"Pelaksana Lanjutan {i}", "Guru", "Anggota", "Pemerintah"] for i in range(1, 15)]
    t = Table(rows, colWidths=[30, 150, 90, 110, 90])
    t.setStyle(grid)
    el += [t, Spacer(1, 10)]
    for kecil in ([["Pengarah", "Kepala Dinas"]], [["Pembina", "Kepala Bidang"], ["Sekretaris", "Kasubag"]]):
        k = Table(kecil, colWidths=[120, 200])
        k.setStyle(grid)
        el += [k, Spacer(1, 6)]
    el.append(PageBreak())
    lanjut = [[str(i), f"Pelaksana Lanjutan {i}", "Guru", "Anggota"] for i in range(15, 34)]
    t2 = Table(lanjut, colWidths=[30, 200, 120, 120])
    t2.setStyle(grid)
    el += [t2, Paragraph("Ditetapkan di Kota Contoh, 5 Agustus 2026", st["Normal"])]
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


def _font(ukuran):
    from PIL import ImageFont
    for nama in ("DejaVuSans.ttf", "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf",
                 "C:/Windows/Fonts/arial.ttf", "Arial.ttf"):
        try:
            return ImageFont.truetype(nama, ukuran)
        except OSError:
            continue
    return ImageFont.load_default(size=ukuran)


def _gambar_daftar(judul, mulai, terisi, kosong):
    from PIL import Image, ImageDraw
    img = Image.new("RGB", (1240, 1754), "white")
    d = ImageDraw.Draw(img)
    d.text((80, 60), judul, fill="black", font=_font(34))
    d.text((80, 110), "Tanggal: 12 Agustus 2025, Aula Dinas Pendidikan", fill="black", font=_font(26))
    x = [80, 170, 620, 930, 1160]
    y0, tinggi = 200, 44
    total = 1 + terisi + kosong
    for i in range(total + 1):
        d.line([(x[0], y0 + i * tinggi), (x[-1], y0 + i * tinggi)], fill="black", width=3)
    for xx in x:
        d.line([(xx, y0), (xx, y0 + total * tinggi)], fill="black", width=3)
    f = _font(24)
    for j, kolom in enumerate(["No", "Nama", "NIK", "Paraf"]):
        d.text((x[j] + 10, y0 + 10), kolom, fill="black", font=f)
    for i in range(terisi):
        n = mulai + i
        yy = y0 + (i + 1) * tinggi + 10
        d.text((x[0] + 10, yy), str(n), fill="black", font=f)
        d.text((x[1] + 10, yy), f"Peserta Sintetis {n}", fill="black", font=f)
        d.text((x[2] + 10, yy), f"7371{n:012d}", fill="black", font=f)
        d.line([(x[3] + 20, yy + 20), (x[3] + 120, yy + 5)], fill="black", width=2)
    for i in range(kosong):  # nomor saja, tanpa isi
        yy = y0 + (terisi + i + 1) * tinggi + 10
        d.text((x[0] + 10, yy), str(mulai + terisi + i), fill="black", font=f)
    return img


def scan_daftar_hadir():
    png = os.path.join(DIR, "daftar_hadir_scan_sintetis.png")
    _gambar_daftar("DAFTAR HADIR BIMTEK INOVASI SINTETIS ANTI-BULLYING 2025", 1, 27, 3).save(png)
    pdf = os.path.join(DIR, "daftar_hadir_scan_sintetis.pdf")
    h1 = _gambar_daftar("DAFTAR HADIR BIMTEK INOVASI SINTETIS ANTI-BULLYING 2025", 1, 20, 0)
    h2 = _gambar_daftar("DAFTAR HADIR (lanjutan)", 21, 12, 2)
    h1.save(pdf, save_all=True, append_images=[h2], resolution=150)
    return png, pdf


def scan_sk():
    from PIL import Image, ImageDraw
    path = os.path.join(DIR, "sk_scan_sintetis.png")
    img = Image.new("RGB", (1240, 900), "white")
    d = ImageDraw.Draw(img)
    baris = [
        "PEMERINTAH KOTA CONTOH",
        "KEPUTUSAN WALI KOTA CONTOH",
        "NOMOR 123 TAHUN 2025",
        "TENTANG PENETAPAN INOVASI SINTETIS ANTI-BULLYING",
        "Ditetapkan di Kota Contoh pada tanggal 1 Agustus 2025",
        "WALI KOTA CONTOH",
        "Narahubung 0812 3456 7890",
        "NIP 19750505 200003 1 002",
    ]
    for i, t in enumerate(baris):
        d.text((80, 80 + i * 90), t, fill="black", font=_font(36))
    img.save(path)
    return path


def foto_kegiatan():
    from PIL import Image, ImageDraw
    path = os.path.join(DIR, "foto_kegiatan_sintetis.jpg")
    img = Image.new("RGB", (800, 600), (120, 160, 200))
    d = ImageDraw.Draw(img)
    d.rectangle([100, 100, 700, 220], fill="white")
    d.text((130, 140), "SOSIALISASI INOVASI SINTETIS", fill="black", font=_font(32))
    img.save(path, quality=90)
    return path


def kemanfaatan_scan():
    import importlib.util
    spec = importlib.util.spec_from_file_location("gks", os.path.join(DIR, "generate_kemanfaatan_scan.py"))
    mod = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(mod)
    return mod.buat(os.path.join(DIR, "kemanfaatan_scan_sintetis.pdf"))


def arkas_scan():
    import importlib.util
    spec = importlib.util.spec_from_file_location("gas", os.path.join(DIR, "generate_arkas_scan.py"))
    mod = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(mod)
    return mod.buat(os.path.join(DIR, "arkas_scan_panjang_sintetis.pdf"))


if __name__ == "__main__":
    for f in (sk_tim, sk_tim_lanjutan, rkpd_panjang, pindaian, scan_daftar_hadir, scan_sk, foto_kegiatan, kemanfaatan_scan, arkas_scan):
        print(f())
