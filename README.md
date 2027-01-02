<p align="center">
  <strong>Sistem Verifikator Dokumen</strong><br>
  Badan Riset dan Inovasi Daerah (BRIDA) Kota Makassar
</p>

<p align="center">
  Aplikasi web untuk mengumpulkan, memeriksa awal, dan memverifikasi dokumen bukti dukung (eviden) indikator
  Satuan Inovasi Daerah (SID) Indeks Inovasi Daerah (IID) 2026.
</p>

## Tentang sistem

Inovator mengunggah eviden per indikator (atau mengimpor laporan BSKDN beserta tautan buktinya). Sistem
memeriksa eviden secara otomatis dan mengusulkan bintang, lalu verifikator menetapkan keputusan akhir.
Acuan penilaian: **Lampiran II Surat Kemendagri 400.10.11/1887/BSKDN (29 April 2026)**, diperjelas slide
Kick Off Penilaian Inovasi Daerah dan IGA 2026. Sistem tidak menghitung skor IID; itu kewenangan
BRIDA/Kemendagri.

## Peran dan hak akses

Sesuai SRS Tabel 21 (diuji di `tests/Feature/MatriksHakAksesTest.php`):

| Fungsi | Inovator | Verifikator | Admin |
| --- | --- | --- | --- |
| Unggah eviden | Ya, inovasi OPD-nya | Tidak | Tidak (lihat `docs/BATASAN.md`) |
| Melihat dokumen | Hanya milik OPD-nya | Seluruh | Seluruh (lihat saja) |
| Melihat skor & alasan screening | Tidak | Ya | Ya |
| Menetapkan keputusan akhir | Tidak | Ya | Tidak |
| Mengubah master data indikator | Tidak | Tidak | Ya |
| Statistik kalibrasi | Tidak | Tidak | Ya |
| Melihat rekapitulasi | Hanya inovasinya | Ya | Ya |
| Mengelola akun | Tidak | Tidak | Ya |
| Menerbitkan/mencabut token API | Tidak | Tidak | Ya |
| Menghapus jejak audit | Tidak | Tidak | Tidak |

## Fitur

**Inovator**
- Profil inovasi: nama, tahun ukur, tahapan, **jenis inovasi (Digital/Non Digital)**, nomor registrasi BSKDN.
- Impor laporan inovasi BSKDN (PDF): baris indikator, bintang, jenis inovasi, pemda, dan tautan bukti dibaca otomatis; bukti diunduh ke slot eviden.
- Unggah eviden per indikator dan slot, kirim klaim, notifikasi status, catatan verifikator, rekap kelengkapan per inovasi.

**Verifikator**
- Antrian klaim per inovasi, detail klaim dengan pratinjau berkas, hasil screening (bintang usulan, alasan, peringatan, kutipan).
- Keputusan Sesuai / Tidak Sesuai / Perlu Revisi dengan bintang yang disetujui; alasan wajib bila berbeda dari usulan sistem; daftar periksa lima unsur untuk Video Inovasi Daerah.
- Riwayat keputusan, Laporan & Rekapitulasi (filter tahun ukur dan OPD, per status/indikator/inovasi/OPD, progres, rata-rata waktu tinjauan, daftar kelengkapan, ekspor Excel, halaman cetak/simpan PDF), pengajuan hapus inovasi.

**Admin**
- Akun dan peran, OPD, indikator dan parameter (master data), log audit.
- Laporan & Rekapitulasi, melihat klaim dan dokumen (tanpa menetapkan keputusan).
- Statistik kalibrasi: kesepakatan usulan sistem dan keputusan verifikator per indikator.
- Token API baca-saja untuk sistem mitra dan ekspor hasil verifikasi CSV/JSON (`docs/API.md`).

## Indikator SID 2026

| No sistem | No Lampiran II | Indikator | Bobot | Wajib |
| --- | --- | --- | --- | --- |
| 1 | 16 | Regulasi Inovasi Daerah | 3 | Ya |
| 2 | 17 | Ketersediaan dan Peran SDM terhadap Inovasi Daerah | 2 | Ya |
| 3 | 18 | Dukungan Anggaran | 2 | |
| 4 | 20 | Bimtek Inovasi | 1 | |
| 5 | 21 | Integrasi Program dan Kegiatan Inovasi dalam RKPD | 2 | |
| 6 | 22 | Keterlibatan Aktor Inovasi | 1 | |
| 7 | 23 | Pelaksana Inovasi Daerah | 1 | |
| 8 | 24 | Jejaring Inovasi Daerah | 1 | |
| 9 | 25 | Sosialisasi Inovasi Daerah | 1 | |
| 10 | 26 | Pedoman Teknis | 1 | |
| 11 | 27 | Kemudahan Informasi Layanan | 1 | |
| 12 | 28 | Kemudahan Proses Inovasi yang Dihasilkan | 2 | |
| 13 | 30 | Layanan Terintegrasi | 2 | |
| 14 | 31 | Replikasi | 3 | |
| 15 | 19 | Alat Kerja | 2 | |
| 16 | 33 | Kemanfaatan Inovasi Daerah | 3 | Ya |
| 17 | 32 | Kecepatan Penciptaan Inovasi Daerah | 2 | Ya |
| 18 | 29 | Penyelesaian Layanan Pengaduan | 1 | |
| 19 | 34 | Monitoring dan Evaluasi Inovasi Daerah | 2 | |
| 20 | 35 | Video Inovasi Daerah (dinilai verifikator) | 4 | Ya |

Database lama disesuaikan dengan `php artisan master:sinkron-aturan-2026` (nilai yang sudah diubah admin tidak ditimpa).

## Cara kerja screening

1. **Ekstraksi lokal** (Python): PDF berteks dibaca langsung, scan dibaca dengan OCR lokal, foto disamarkan wajahnya. Sistem juga membaca hal yang tidak terlihat oleh AI teks: stabilo, baris daftar nama dan tanda tangan, nama ganda, halaman/tabel/gambar yang dipakai ulang antarbukti, dan pengesahan berupa gambar tanda tangan/cap. Daftar nama, NIK, NIP, telepon, dan email disamarkan sebelum apa pun dikirim.
2. **Gemini hanya membaca fakta** dari satu dokumen per panggilan (prompt `resources/prompts/screening/v4.txt`, daftar fakta `config/screening_indikator.php`). Gemini tidak memberi bintang.
3. **Aturan bintang** (`app/Services/PenilaianBintangService.php`, `config/screening_aturan.php`) menggabungkan fakta semua dokumen dalam satu klaim menurut Lampiran II, lalu memberi usulan bintang, status, dan peringatan.
4. **Verifikator** memeriksa usulan, peringatan, dan kutipan, lalu memutuskan. Bila ragu, sistem menyerahkan ke verifikator, bukan menebak.

Aturan berlaku umum untuk semua inovasi: kode tidak memuat nama inovasi, sekolah, daerah, atau angka milik inovasi tertentu.

## Teknologi

- Laravel 13, PHP 8.3+ (dikembangkan dengan 8.4), Blade, Tailwind CSS, Alpine.js, Vite
- SQLite (pengembangan) / PostgreSQL
- Python 3: pdfplumber, pypdfium2, OpenCV (`opencv-python`), NumPy, pytesseract + Tesseract OCR; reportlab dan Pillow untuk berkas uji
- Google Gemini API untuk membaca fakta dokumen
- Ekstensi PHP `zip` untuk ekspor Excel (tanpa zip, ekspor otomatis menjadi CSV)

## Instalasi

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
pip install pdfplumber pypdfium2 opencv-python numpy pytesseract reportlab pillow
```

Isi `.env`: `GEMINI_API_KEY` (jangan pernah di-commit), `IMPOR_PYTHON_BIN`, `TESSERACT_BIN` bila Tesseract tidak ada di PATH,
dan `QUEUE_CONNECTION=database`.

Impor bukti dan screening dikerjakan di latar belakang. Selama aplikasi dipakai, biarkan satu worker menyala
di terminal terpisah (di server dipasang sebagai layanan, mis. Supervisor atau Task Scheduler):

```bash
php artisan queue:work --queue=screening,impor,default --timeout=600
```

Tanpa worker, klaim yang dikirim tetap tercatat, tetapi halaman verifikator menampilkan "Sedang diproses"
sampai worker berjalan. Halaman verifikator memperbarui hasil screening sendiri tanpa muat ulang manual.
Setelah mengubah tampilan (berkas Blade atau CSS), jalankan `npm run build` lagi.

## Perintah penting

| Perintah | Kegunaan |
| --- | --- |
| `php artisan screening:nilai --inovasi=ID` | Hitung ulang bintang usulan tanpa memanggil Gemini |
| `php artisan screening:nilai --inovasi=ID --sistem-saja` | Hitung ulang data lokal (sidik, stabilo, baris, tanda tangan) tanpa Gemini |
| `php artisan screening:nilai --inovasi=ID --ulang` | Baca ulang dokumen yang versi faktanya berubah (memanggil Gemini) |
| `php artisan screening:rekap --inovasi=ID` | Ringkasan waktu, token Gemini, dan selisih klaim vs sistem |
| `php artisan master:sinkron-aturan-2026 [--dry-run]` | Sesuaikan master data dengan pedoman BSKDN 2026 |
| `php artisan test` | Seluruh tes otomatis (tanpa memanggil Gemini) |

## Dokumen lain

- `docs/API.md`: API baca-saja untuk sistem mitra dan ekspor serah terima.
- `docs/PANDUAN-UJI.md`: daftar uji manual per peran.
- `docs/BATASAN.md`: batasan sistem dan keputusan yang masih perlu dari BRIDA.

## Perlindungan data

Berkas eviden tidak dapat diakses lewat URL publik; setiap pratinjau/unduhan diperiksa hak aksesnya. Daftar nama
tidak dikirim ke Gemini, nama orang tidak ditampilkan di hasil screening, API tidak memuat nama orang atau isi
dokumen, dan setiap keputusan, ekspor, serta panggilan API tercatat di log audit.
