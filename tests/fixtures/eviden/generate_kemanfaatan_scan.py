"""PDF scan SINTETIS yang meniru pola daftar penerima manfaat hasil scan nyata (tanpa data asli;
nama = coretan acak): tabel rekap ber-baris JUMLAH, halaman foto berbentuk bangunan, tepi pemindai,
kop bergaris titik-titik, garis tabel tipis putus-putus,
scan beresolusi rendah, halaman miring, baris bernomor tapi kosong, baris terisi tanpa nomor.
Kunci: rekap tertulis 636; daftar nama terisi 22 + 26 + 33 + 18 + 16 + 4 + 14 = 133."""
import os
import random
import sys

import numpy as np
from PIL import Image, ImageDraw, ImageFilter, ImageFont

def f(n):
    for nama in ("DejaVuSerif.ttf", "/usr/share/fonts/truetype/dejavu/DejaVuSerif.ttf",
                 "C:/Windows/Fonts/times.ttf", "C:/Windows/Fonts/arial.ttf"):
        try:
            return ImageFont.truetype(nama, n)
        except OSError:
            continue
    return ImageFont.load_default(size=n)


def coretan(d, x0, y0, x1, y1, rnd, tebal=3):
    """Tulisan tangan tiruan: polyline zig-zag di dalam kotak."""
    n = rnd.randint(8, 16)
    lebar = (x1 - x0) * rnd.uniform(0.35, 0.8)
    pts = []
    for i in range(n):
        x = x0 + 10 + lebar * i / (n - 1)
        y = y0 + (y1 - y0) * rnd.uniform(0.3, 0.75)
        pts.append((x, y))
    d.line(pts, fill=(30, 30, 60), width=tebal)


def daftar(halaman_w, halaman_h, x, y0, tinggi, nomor, terisi, warna_garis=(0, 0, 0), tebal=3, judul=None, rnd=None,
           nomor_kosong=0, tanpa_nomor_terisi=0):
    img = Image.new("RGB", (halaman_w, halaman_h), "white")
    d = ImageDraw.Draw(img)
    d.text((halaman_w // 2 - 300, 60), "PEMERINTAH KOTA CONTOH", fill="black", font=f(40))
    if judul:
        d.text((halaman_w // 2 - 380, y0 - 120), judul, fill="black", font=f(34))
    baris = len(nomor) + nomor_kosong + tanpa_nomor_terisi
    for i in range(baris + 2):
        yy = y0 + i * tinggi
        if tebal == 1:  # garis tipis hasil scan: putus-putus dan pudar
            xx = x[0]
            while xx < x[-1]:
                panjang = rnd.randint(40, 160)
                d.line([(xx, yy), (min(xx + panjang, x[-1]), yy)], fill=warna_garis, width=1)
                xx += panjang + rnd.randint(4, 30)
        else:
            d.line([(x[0], yy), (x[-1], yy)], fill=warna_garis, width=tebal)
    for xx in x:
        d.line([(xx, y0), (xx, y0 + (baris + 1) * tinggi)], fill=warna_garis, width=tebal)
    for j, t in enumerate(["No", "Nama", "Kelas", "TTD"]):
        d.text((x[j] + 12, y0 + 8), t, fill="black", font=f(30))
    for i, n in enumerate(nomor):
        yy = y0 + (i + 1) * tinggi
        d.text((x[0] + 10, yy + 8), f"{n}.", fill="black", font=f(28))
        if i < terisi:
            coretan(d, x[1], yy, x[2], yy + tinggi, rnd)
            coretan(d, x[3], yy, x[4], yy + tinggi, rnd, 2)
    for k in range(tanpa_nomor_terisi):
        yy = y0 + (len(nomor) + k + 1) * tinggi
        coretan(d, x[1], yy, x[2], yy + tinggi, rnd)
    return img


def rekap(rnd):
    img = Image.new("RGB", (2300, 1620), "white")
    d = ImageDraw.Draw(img)
    d.text((520, 200), "DAFTAR PENERIMA MANFAAT KEGIATAN INOVASI CONTOH", fill="black", font=f(36))
    x = [130, 190, 510, 790, 1200, 1710, 2110]
    ys = [355, 465] + [465 + 37 * i for i in range(1, 15)] + [465 + 37 * 15 + 38]
    for y in ys:
        d.line([(0, y), (2300, y)], fill="black", width=3)
    for xx in x:
        d.line([(xx, 355), (xx, ys[-1])], fill="black", width=2)
    for j, t in enumerate(["NO", "PROGRAM", "KELOMPOK", "NAMA PENGURUS", "NAMA PETUGAS", "JUMLAH ANGGOTA"]):
        d.text((x[j] + 8, 370), t, fill="black", font=f(26))
    angka = [18, 28, 28, 28, 28, 32, 33, 39, 36, 38, 38, 45, 40]
    for i in range(14):
        yy = ys[i + 1]
        d.text((x[0] + 10, yy + 4), str(i + 1), fill="black", font=f(26))
        for c in range(1, 5):
            coretan(d, x[c], yy, x[c + 1], yy + 37, rnd, 2)
        d.text((x[5] + 120, yy + 4), str(angka[i] if i < 13 else 205), fill="black", font=f(26))
    d.text((750, ys[-2] + 4), "JUMLAH", fill="black", font=f(28))
    d.text((x[5] + 90, ys[-2] + 4), "636 Orang", fill="black", font=f(28))
    return img


def foto(rnd):
    """Halaman dokumentasi: 4 foto berisi bentuk bangunan (garis atap, tiang) yang mirip garis tabel."""
    img = Image.new("RGB", (1650, 2330), "white")
    d = ImageDraw.Draw(img)
    d.text((480, 180), "DOKUMENTASI PENERIMA MANFAAT", fill="black", font=f(34))
    for x0, y0 in ((190, 365), (780, 365), (190, 1125), (780, 1125)):
        d.rectangle([x0, y0, x0 + 515, y0 + 690], fill=tuple(rnd.randint(150, 230) for _ in range(3)))
        for k in range(rnd.randint(8, 14)):  # lantai/atap/jendela
            yy = y0 + rnd.randint(20, 650)
            d.line([(x0, yy), (x0 + 515, yy + rnd.randint(-4, 4))], fill=(60, 40, 40), width=rnd.choice([2, 3, 5]))
        for k in range(rnd.randint(3, 6)):  # tiang
            xx = x0 + rnd.randint(20, 495)
            d.line([(xx, y0), (xx + rnd.randint(-6, 6), y0 + 690)], fill=(70, 50, 40), width=rnd.choice([3, 5, 8]))
        for k in range(30):  # kerumunan
            cx, cy = x0 + rnd.randint(0, 515), y0 + rnd.randint(350, 690)
            r = rnd.randint(15, 40)
            d.ellipse([cx - r, cy - r, cx + r, cy + r], fill=tuple(rnd.randint(0, 255) for _ in range(3)))
    return img


def tepi_pemindai(img, x=38):
    """Garis abu-abu vertikal sepanjang halaman (tepi kertas/kaca pemindai)."""
    d = ImageDraw.Draw(img)
    d.line([(x, 0), (x, img.size[1])], fill=(170, 170, 170), width=3)
    return img


def kop_titik(img, x0, y0):
    """Isian "Hari/Tanggal : ......" bergaris titik-titik di atas tabel."""
    d = ImageDraw.Draw(img)
    for i, label in enumerate(["Hari/Tanggal", "Waktu", "Tempat"]):
        yy = y0 + i * 70
        d.text((x0, yy - 30), label, fill="black", font=f(30))
        for xx in range(x0 + 300, x0 + 1240, 9):
            d.ellipse([xx, yy, xx + 3, yy + 3], fill="black")
    return img


def pindai(img, rnd):
    a = np.asarray(img).astype(np.int16)
    a = a + np.random.default_rng(rnd.randint(0, 999)).normal(0, 10, a.shape).astype(np.int16)
    return Image.fromarray(np.clip(a, 0, 255).astype(np.uint8)).filter(ImageFilter.GaussianBlur(0.8))


def resolusi_rendah(img, skala=0.35):
    w, h = img.size
    kecil = img.resize((int(w * skala), int(h * skala)), Image.BILINEAR)
    return kecil.resize((w, h), Image.BILINEAR).filter(ImageFilter.GaussianBlur(1.2))


def miring(img, derajat):
    return img.rotate(derajat, resample=Image.BICUBIC, expand=False, fillcolor="white")


def buat(keluar):
    rnd = random.Random(41)
    W, H = 1700, 2200
    hal = [
        rekap(rnd),
        foto(rnd),
        tepi_pemindai(kop_titik(daftar(W, H, [125, 205, 770, 1100, 1415], 695, 45, list(range(1, 24)), 22, judul="DAFTAR HADIR", rnd=rnd), 140, 440), 30),
        pindai(tepi_pemindai(daftar(W, H, [262, 333, 840, 1138, 1420], 450, 52, list(range(1, 27)), 26, warna_garis=(185, 185, 185), tebal=1, rnd=rnd), 40), rnd),
        pindai(tepi_pemindai(daftar(W, H, [238, 308, 840, 1152, 1447], 145, 45.7, list(range(27, 67)), 33, warna_garis=(180, 180, 180), tebal=1, rnd=rnd), 12), rnd),
        resolusi_rendah(daftar(W, H, [295, 405, 890, 1198, 1480], 790, 54, list(range(1, 20)), 18, judul="DAFTAR HADIR PERTEMUAN", rnd=rnd, warna_garis=(110, 110, 110), tebal=2)),
        resolusi_rendah(daftar(W, H, [333, 437, 898, 1190, 1460], 612, 52, list(range(20, 39)), 16, rnd=rnd, warna_garis=(110, 110, 110), tebal=2)),
        resolusi_rendah(miring(daftar(W, H, [330, 435, 887, 1175, 1437], 315, 51, list(range(1, 5)), 4, rnd=rnd, nomor_kosong=10, warna_garis=(90, 90, 90), tebal=2), 1.3)),
        resolusi_rendah(daftar(W, H, [318, 421, 880, 1168, 1432], 336, 52, list(range(1, 14)), 13, rnd=rnd, tanpa_nomor_terisi=1, warna_garis=(110, 110, 110), tebal=2)),
    ]
    hal[0].save(keluar, save_all=True, append_images=hal[1:], resolution=150)
    return keluar


KUNCI = {1: "rekap", 2: 0, 3: 22, 4: 26, 5: 33, 6: 18, 7: 16, 8: 4, 9: 14}

if __name__ == "__main__":
    print(buat(sys.argv[1] if len(sys.argv) > 1 else os.path.join(os.path.dirname(os.path.abspath(__file__)), "kemanfaatan_scan_sintetis.pdf")))
