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
import sys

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


def _gambar_daftar(judul, mulai, terisi, kosong, acak=None):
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
        if acak is None:
            d.line([(x[3] + 20, yy + 20), (x[3] + 120, yy + 5)], fill="black", width=2)
        else:  # paraf tulisan tangan: bentuk berbeda tiap orang
            titik = [(x[3] + 15 + acak.randint(0, 40), yy + acak.randint(0, 24))]
            for _ in range(acak.randint(3, 6)):
                titik.append((min(x[4] - 15, titik[-1][0] + acak.randint(15, 45)), yy + acak.randint(0, 24)))
            d.line(titik, fill="black", width=2)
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


def daftar_hadir_kembar():
    """Tahap 7K: dua lembar daftar hadir dari formulir yang sama tetapi berbeda isi, dan
    satu salinan hasil pindai ulang lembar pertama (bergeser, berbintik, sedikit kabur)."""
    import random
    from PIL import Image, ImageFilter
    judul = "DAFTAR HADIR KEGIATAN INOVASI SINTETIS"
    a = _gambar_daftar(judul, 1, 25, 3, acak=random.Random(11))
    b = _gambar_daftar(judul, 101, 25, 3, acak=random.Random(12))
    rnd = random.Random(5)
    c = a.rotate(0.6, resample=Image.BICUBIC, fillcolor="white").transform(a.size, 0, (1, 0, -6, 0, 1, -4), fillcolor="white")
    piksel = c.load()
    for _ in range(4000):
        piksel[rnd.randrange(c.width), rnd.randrange(c.height)] = (110, 110, 110)
    c = c.filter(ImageFilter.GaussianBlur(0.8))
    keluar = []
    for nama, img in (("daftar_hadir_lembar_a_sintetis.png", a), ("daftar_hadir_lembar_b_sintetis.png", b),
                      ("daftar_hadir_lembar_a_pindai_ulang_sintetis.jpg", c)):
        path = os.path.join(DIR, nama)
        img.convert("RGB").save(path, quality=85) if nama.endswith(".jpg") else img.save(path)
        keluar.append(path)
    return keluar


def stabilo_scan():
    """Tahap 7K: scan berwarna dengan dua baris di-highlight (kuning, merah muda) dan kepala tabel biru muda."""
    from PIL import Image, ImageDraw
    img = Image.new("RGB", (1240, 900), "white")
    d = ImageDraw.Draw(img)
    d.text((70, 20), "RENCANA KEGIATAN DAN ANGGARAN CONTOH TAHUN 2025", fill="black", font=_font(30))
    d.rectangle([60, 80, 1180, 122], fill=(200, 225, 250))
    d.text((70, 86), "URAIAN KEGIATAN ANGGARAN", fill="black", font=_font(26))
    baris = ["Kertas HVS 70 gram 5 rim", "Perlengkapan Kegiatan Inovasi Contoh",
             "Spidol Permanen 2 kotak", "Honor Narasumber Sosialisasi"]
    for i, t in enumerate(baris):
        y = 170 + i * 70
        if i in (1, 3):
            d.rectangle([60, y - 6, 900, y + 36], fill=(255, 240, 90) if i == 1 else (250, 170, 210))
        d.text((70, y), t, fill="black", font=_font(28))
    path = os.path.join(DIR, "stabilo_scan_sintetis.png")
    img.save(path)
    return path


def stabilo_teks():
    """Tahap 7K: PDF berteks dengan satu baris berlatar kuning (highlight) dan kepala tabel biru muda."""
    path = os.path.join(DIR, "stabilo_teks_sintetis.pdf")
    c = canvas.Canvas(path, pagesize=A4)
    c.setFont("Helvetica-Bold", 13)
    c.drawString(60, 800, "RENCANA KERJA PERANGKAT DAERAH CONTOH TAHUN 2025")
    c.setFillColor(colors.Color(0.78, 0.88, 0.98))
    c.rect(55, 760, 480, 22, stroke=0, fill=1)
    c.setFillColor(colors.black)
    c.setFont("Helvetica", 11)
    c.drawString(60, 767, "PROGRAM / KEGIATAN / SUB KEGIATAN")
    for i, t in enumerate(["Penyediaan Administrasi Perkantoran", "Pengembangan Layanan Inovasi Contoh",
                           "Pemeliharaan Sarana Kantor"]):
        y = 730 - i * 26
        if i == 1:
            c.setFillColor(colors.Color(1, 0.95, 0.3))
            c.rect(55, y - 5, 330, 18, stroke=0, fill=1)
            c.setFillColor(colors.black)
        c.drawString(60, y, t)
    c.save()
    return path


def daftar_ganda():
    """Tahap 7K: daftar penerima PDF berteks, 12 baris, dua nama tertulis dua kali."""
    path = os.path.join(DIR, "daftar_ganda_sintetis.pdf")
    doc = SimpleDocTemplate(path, pagesize=A4)
    st = getSampleStyleSheet()
    rows = [["No", "Nama", "Unit"]]
    nama = [f"Penerima Sintetis {i}" for i in range(1, 11)] + ["Penerima Sintetis 3", "penerima  sintetis 7"]
    for i, n in enumerate(nama, 1):
        rows.append([str(i), n, "Kelurahan Contoh"])
    t = Table(rows, colWidths=[30, 220, 160])
    t.setStyle(TableStyle([("GRID", (0, 0), (-1, -1), 0.5, colors.black)]))
    doc.build([Paragraph("DAFTAR PENERIMA MANFAAT LAYANAN CONTOH 2025", st["Heading3"]), t])
    return path


def tabel_sama_kop_beda():
    """Tahap 7N: dua PDF berteks dengan kop/judul berbeda (kegiatan dan tahun lain) tetapi gambar
    tabel daftar hadir yang sama persis ditempel di halaman 2; PDF ketiga memakai tabel lain."""
    import random
    from reportlab.lib.utils import ImageReader
    tabel_a = _gambar_daftar("", 1, 18, 2, acak=random.Random(21)).crop((60, 180, 1180, 1160))
    tabel_b = _gambar_daftar("", 1, 18, 2, acak=random.Random(22)).crop((60, 180, 1180, 1160))
    keluar = []
    for nama, judul, tgl, tabel, lebar in (
        ("bimtek_tabel_sama_a_sintetis.pdf", "UNDANGAN BIMBINGAN TEKNIS LAYANAN CONTOH", "16 Desember 2024", tabel_a, 440),
        ("bimtek_tabel_sama_b_sintetis.pdf", "UNDANGAN PELATIHAN INTERNAL UNIT CONTOH", "11 September 2025", tabel_a, 470),
        ("bimtek_tabel_lain_sintetis.pdf", "UNDANGAN PELATIHAN INTERNAL UNIT CONTOH", "5 Mei 2026", tabel_b, 470),
    ):
        path = os.path.join(DIR, nama)
        c = canvas.Canvas(path, pagesize=A4)
        c.setFont("Helvetica-Bold", 13)
        c.drawString(60, 800, judul)
        c.setFont("Helvetica", 11)
        for i, baris in enumerate([f"Hari/Tanggal : {tgl}", "Tempat : Aula Unit Contoh",
                                   "Dengan hormat, bersama ini kami mengundang Bapak/Ibu untuk mengikuti kegiatan",
                                   "peningkatan kapasitas pelaksana layanan. Atas perhatiannya kami ucapkan terima kasih."]):
            c.drawString(60, 770 - i * 18, baris)
        c.showPage()
        c.setFont("Helvetica-Bold", 13)
        c.drawString(60, 800, "DAFTAR HADIR PESERTA " + judul.split(" ", 1)[1])
        # Gambar dikirim langsung dari memori (tanpa berkas sementara: di Windows berkas yang masih
        # terbuka tidak dapat dihapus).
        tinggi = lebar * tabel.height / tabel.width
        c.drawImage(ImageReader(tabel), 60, 780 - tinggi - 20, width=lebar, height=tinggi)
        c.save()
        keluar.append(path)
    return keluar


def sampul_beda_tahun():
    """Tahap 7N: dua PDF hasil pindai (tanpa lapisan teks) yang sampulnya hanya beda tahun anggaran,
    dengan halaman isi yang berbeda."""
    from PIL import Image, ImageDraw
    keluar = []
    for tahun, isi in ((2024, ["Belanja ATK 5 rim", "Honor narasumber"]), (2025, ["Sewa tenda kegiatan", "Konsumsi rapat 40 kotak", "Cetak spanduk"])):
        sampul = Image.new("RGB", (1240, 1754), "white")
        d = ImageDraw.Draw(sampul)
        for i, t in enumerate(["ARKAS", "UNIT CONTOH SINTETIS", f"TA {tahun}"]):
            d.text((380, 600 + i * 120), t, fill="black", font=_font(80))
        hal2 = Image.new("RGB", (1240, 1754), "white")
        d = ImageDraw.Draw(hal2)
        d.text((80, 80), f"RINCIAN BELANJA TAHUN {tahun}", fill="black", font=_font(36))
        for i, t in enumerate(isi):
            d.rectangle([80, 180 + i * 70, 1160, 240 + i * 70], outline="black", width=2)
            d.text((100, 195 + i * 70), t, fill="black", font=_font(30))
        path = os.path.join(DIR, f"arkas_sampul_{tahun}_sintetis.pdf")
        sampul.save(path, save_all=True, append_images=[hal2], resolution=150)
        keluar.append(path)
    return keluar


def foto_salinan():
    """Tahap 7N: salinan foto kegiatan yang diperkecil dan disimpan ulang sebagai PNG."""
    from PIL import Image
    asal = Image.open(os.path.join(DIR, "foto_kegiatan_sintetis.jpg"))
    path = os.path.join(DIR, "foto_kegiatan_salinan_sintetis.png")
    asal.resize((600, 450)).save(path)
    return path


def ornamen_berulang():
    """Tahap 7O: PDF panduan berteks dengan strip footer bergambar di setiap halaman dan ilustrasi yang
    sama dipakai di dua langkah; surat lain memakai kop dan footer bergambar yang sama. Bukan pemakaian
    ulang bukti, jadi tidak boleh diberi peringatan halaman kembar."""
    from PIL import Image, ImageDraw
    from reportlab.lib.utils import ImageReader
    footer = Image.new("RGB", (1600, 170), (240, 240, 240))
    d = ImageDraw.Draw(footer)
    d.rectangle([0, 0, 1599, 14], fill=(30, 80, 160))
    d.text((40, 60), "Unit Contoh Sintetis  |  Jalan Contoh No. 1  |  layanan.contoh", fill="black", font=_font(34))
    kop = Image.new("RGB", (1600, 200), "white")
    d = ImageDraw.Draw(kop)
    d.ellipse([20, 20, 180, 180], outline="black", width=6)
    d.text((220, 40), "PEMERINTAH KOTA CONTOH", fill="black", font=_font(50))
    d.text((220, 110), "UNIT CONTOH SINTETIS", fill="black", font=_font(44))
    d.line([0, 195, 1599, 195], fill="black", width=5)
    ilustrasi = Image.new("RGB", (900, 560), "white")
    d = ImageDraw.Draw(ilustrasi)
    d.rectangle([0, 0, 899, 559], outline="black", width=4)
    d.rectangle([0, 0, 899, 60], fill=(60, 120, 200))
    d.text((20, 12), "Aplikasi Layanan Contoh", fill="white", font=_font(32))
    for i in range(5):
        d.rectangle([40, 100 + i * 80, 860, 150 + i * 80], outline="black", width=2)
        d.text((60, 110 + i * 80), f"Menu contoh {i + 1}", fill="black", font=_font(26))

    def footer_di(c):
        c.drawImage(ImageReader(footer), 30, 20, width=535, height=535 * 170 / 1600)

    keluar = []
    path = os.path.join(DIR, "pedoman_ornamen_berulang_sintetis.pdf")
    c = canvas.Canvas(path, pagesize=A4)
    for hlm, langkah in enumerate(["Langkah 1: buka aplikasi dan pilih menu layanan.",
                                   "Langkah 2: isi formulir pada menu yang sama lalu kirim.",
                                   "Langkah 3: simpan bukti pengajuan dan tunggu pemberitahuan."]):
        c.setFont("Helvetica-Bold", 13)
        c.drawString(60, 800, "PANDUAN PENGGUNAAN LAYANAN CONTOH")
        c.setFont("Helvetica", 11)
        c.drawString(60, 775, langkah)
        c.drawString(60, 757, "Ikuti petunjuk berikut secara berurutan agar pengajuan dapat diproses dengan baik.")
        if hlm < 2:
            c.drawImage(ImageReader(ilustrasi), 90, 420, width=420, height=420 * 560 / 900)
        footer_di(c)
        c.showPage()
    c.save()
    keluar.append(path)

    path = os.path.join(DIR, "surat_kop_sama_sintetis.pdf")
    c = canvas.Canvas(path, pagesize=A4)
    c.drawImage(ImageReader(kop), 30, 842 - 30 - 535 * 200 / 1600, width=535, height=535 * 200 / 1600)
    c.setFont("Helvetica", 11)
    for i, baris in enumerate(["Nomor : 000/UCS/2025", "Perihal : Pemberitahuan layanan contoh",
                               "Dengan hormat, bersama ini kami sampaikan bahwa layanan contoh telah tersedia",
                               "dan dapat digunakan oleh masyarakat mulai bulan ini. Terima kasih."]):
        c.drawString(60, 720 - i * 18, baris)
    footer_di(c)
    c.showPage()
    c.drawImage(ImageReader(kop), 30, 842 - 30 - 535 * 200 / 1600, width=535, height=535 * 200 / 1600)
    c.drawString(60, 720, "Lampiran surat pemberitahuan layanan contoh, halaman kedua dengan kop yang sama.")
    footer_di(c)
    c.showPage()
    c.save()
    keluar.append(path)
    return keluar


def sop_pengesahan():
    """Tahap 7P: SOP berteks yang pengesahannya (tanda tangan + cap) ditempel sebagai gambar di samping
    label "Disahkan Oleh" pada kepala tabel, dan SOP serupa yang kolom pengesahannya kosong."""
    from PIL import Image, ImageDraw
    from reportlab.lib.utils import ImageReader
    ttd = Image.new("RGB", (480, 180), "white")
    d = ImageDraw.Draw(ttd)
    d.ellipse([10, 20, 160, 170], outline=(60, 60, 160), width=5)
    d.ellipse([40, 50, 130, 140], outline=(60, 60, 160), width=3)
    d.line([(150, 120), (220, 60), (260, 130), (320, 50), (360, 110), (420, 70)], fill="black", width=5)
    d.text((170, 140), "Pejabat Contoh, S.Pd.", fill="black", font=_font(22))
    keluar = []
    for nama, pakai_ttd in (("sop_pengesahan_gambar_sintetis.pdf", True), ("sop_tanpa_pengesahan_sintetis.pdf", False)):
        path = os.path.join(DIR, nama)
        c = canvas.Canvas(path, pagesize=A4)
        c.setFont("Helvetica-Bold", 12)
        c.drawString(40, 800, "UNIT CONTOH SINTETIS")
        c.setFont("Helvetica", 8)
        for i, (label, nilai) in enumerate([("Nomor SOP", ": 000/SOP/UCS/2026"), ("Tanggal Pembuatan", ": 6 Juli 2026"),
                                             ("Tanggal Efektif", ": 10 Juli 2026"), ("Disahkan Oleh", ""),
                                             ("Nama SOP", ": Layanan Contoh")]):
            y = 800 - i * 16 - (40 if i == 4 else 0)
            c.rect(300, y - 4, 90, 16)
            c.rect(390, y - 4, 170, 16 if i != 3 else 56)
            c.drawString(304, y, label)
            if nilai:
                c.drawString(394, y, nilai)
        if pakai_ttd:
            c.drawImage(ImageReader(ttd), 400, 700, width=150, height=150 * 180 / 480)
        c.setFont("Helvetica", 10)
        for i, langkah in enumerate(["1. Pemohon mengisi formulir layanan contoh (10 menit).",
                                     "2. Petugas memeriksa kelengkapan berkas (30 menit).",
                                     "3. Hasil layanan diserahkan kepada pemohon pada hari yang sama."]):
            c.drawString(40, 640 - i * 18, langkah)
        c.save()
        keluar.append(path)
    return keluar


def sk_sel_gabungan():
    """Tahap 7Q: SK berteks yang lampiran timnya memakai sel gabungan. Nama sebagian baris bergeser ke
    kolom sebelah, gelar yang terpotong pindah ke baris tanpa nomor, dan dua nama tertulis dua kali.
    Isinya 12 baris bernomor = 10 orang."""
    nama = ["Peserta Sintetis Satu", "Peserta Sintetis Dua", "Peserta Sintetis Tiga", "Peserta Sintetis Empat",
            "Peserta Sintetis Lima", "Peserta Sintetis Enam", "Peserta Sintetis Tujuh", "Peserta Sintetis Dua",
            "Peserta Sintetis Delapan", "Peserta Sintetis Sembilan", "Peserta Sintetis Lima", "Peserta Sintetis Sepuluh"]
    data = [["No", "Nama Pelaksana", "", "Jabatan", "Jabatan Dalam Tim"]]
    gaya = [("GRID", (0, 0), (-1, -1), 0.5, colors.black), ("SPAN", (1, 0), (2, 0)), ("FONTSIZE", (0, 0), (-1, -1), 8)]
    for i, n in enumerate(nama, 1):
        geser = i % 3 == 0  # setiap baris ketiga namanya tertulis di sel sebelah kanan
        data.append([str(i), "" if geser else n, n if geser else "", "Pelaksana Unit Contoh", "Anggota"])
        if i in (2, 7):  # gelar terpotong ke baris berikutnya tanpa nomor
            data.append(["", "S.Pd.", "", "", ""])
    path = os.path.join(DIR, "sk_sel_gabungan_sintetis.pdf")
    doc = SimpleDocTemplate(path, pagesize=A4)
    st = getSampleStyleSheet()
    tabel = Table(data, colWidths=[30, 120, 90, 130, 90])
    tabel.setStyle(TableStyle(gaya))
    doc.build([Paragraph("LAMPIRAN KEPUTUSAN KEPALA UNIT CONTOH SINTETIS", st["Title"]),
               Paragraph("Tim Pelaksana Inovasi Contoh Tahun 2026", st["Normal"]), Spacer(1, 12), tabel])
    return path


if __name__ == "__main__":
    for f in (sk_tim, sk_tim_lanjutan, rkpd_panjang, pindaian, scan_daftar_hadir, scan_sk, foto_kegiatan, kemanfaatan_scan, arkas_scan,
              daftar_hadir_kembar, stabilo_scan, stabilo_teks, daftar_ganda,
              tabel_sama_kop_beda, sampul_beda_tahun, foto_salinan, ornamen_berulang, sop_pengesahan, sk_sel_gabungan):
        # Satu fixture yang gagal tidak menghentikan fixture lain; galatnya ditulis ke stderr.
        try:
            print(f())
        except Exception as e:  # pragma: no cover - bergantung lingkungan
            print(f"GAGAL {f.__name__}: {type(e).__name__}: {e}", file=sys.stderr)
