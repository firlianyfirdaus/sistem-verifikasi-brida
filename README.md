<p align="center">
  <strong>Sistem Verifikator Dokumen</strong><br>
  Badan Riset dan Inovasi Daerah (BRIDA) Kota Makassar
</p>

<p align="center">
  Sistem berbasis web untuk membantu proses pengelolaan dan verifikasi dokumen bukti dukung inovasi daerah.
</p>

📌 Tentang Sistem

Sistem Verifikator Dokumen BRIDA merupakan aplikasi berbasis web yang dikembangkan untuk membantu Badan Riset dan Inovasi Daerah (BRIDA) Kota Makassar dalam mengelola dan melakukan verifikasi dokumen bukti dukung inovasi daerah.
Sistem ini dirancang untuk membantu mengurangi proses pemeriksaan dokumen secara manual dengan menyediakan proses pengunggahan, pengelolaan, pemeriksaan awal dokumen, serta verifikasi oleh verifikator.
Dokumen yang diunggah oleh pengguna akan diperiksa berdasarkan indikator, parameter, dan persyaratan bukti dukung yang telah ditentukan. Hasil pemeriksaan selanjutnya dapat digunakan oleh verifikator sebagai dasar dalam melakukan validasi akhir.

🎯 Tujuan
Sistem ini dikembangkan dengan tujuan untuk:
- Mempermudah proses pengumpulan dokumen bukti dukung inovasi daerah.
- Membantu BRIDA dalam mengelola dokumen dari berbagai OPD.
- Mengurangi proses pemeriksaan dokumen secara manual.
- Membantu verifikator melakukan pemeriksaan dan validasi dokumen.
- Menampilkan status verifikasi dokumen secara terstruktur.
- Menyediakan riwayat dan audit proses verifikasi.
- Membantu menghasilkan rekapitulasi dokumen berdasarkan indikator dan status verifikasi.

👥 Role Pengguna
Sistem memiliki beberapa jenis pengguna dengan hak akses yang berbeda.
| Role | Deskripsi |
|---|---|
| **Inovator** | Mengunggah dokumen bukti dukung dan melihat status verifikasi dokumen. |
| **Verifikator** | Memeriksa dokumen, melakukan validasi, memberikan catatan, dan menentukan hasil verifikasi. |
| **Admin** | Mengelola pengguna, indikator, parameter, serta konfigurasi sistem. |

✨ Fitur Utama
👤 Inovator
- Login dan autentikasi pengguna
- Melihat dashboard
- Memilih inovasi dan indikator
- Upload dokumen bukti dukung
- Melihat daftar dokumen yang telah diunggah
- Melihat status verifikasi
- Melihat catatan dari verifikator
🔍 Verifikator
- Dashboard verifikasi dokumen
- Melihat dokumen yang masuk
- Melihat informasi indikator dan parameter
- Melakukan pemeriksaan dokumen
- Melakukan validasi manual
- Memberikan keputusan:
  - Sesuai
  - Tidak Sesuai
- Memberikan catatan verifikasi
- Melihat riwayat verifikasi
- Melihat rekapitulasi hasil verifikasi
⚙️ Admin
- Pengelolaan akun pengguna
- Pengelolaan role dan hak akses
- Pengelolaan OPD
- Pengelolaan indikator
- Pengelolaan parameter/tingkatan
- Pengelolaan persyaratan bukti dukung
- Pengelolaan data master
- Audit log
- Export data

📋 Indikator Inovasi
Sistem menggunakan indikator inovasi daerah sebagai dasar dalam menentukan dokumen bukti dukung yang diperlukan.
Beberapa indikator yang digunakan antara lain:
1. Regulasi Inovasi Daerah
2. Ketersediaan SDM terhadap Inovasi Daerah
3. Dukungan Anggaran
4. Bimtek Inovasi
5. Integrasi Program dan Kegiatan Inovasi dalam RKPD
6. Keterlibatan Aktor Inovasi
7. Pelaksana Inovasi Daerah
8. Jejaring Inovasi Daerah
9. Sosialisasi Inovasi Daerah
10. Pedoman Teknis
11. Kuantitas/Jumlah Media Informasi Layanan
12. Kemudahan Proses Inovasi yang Dihasilkan
13. Integrasi Layanan
14. Replikasi
15. Alat Kerja
16. Kemanfaatan Inovasi Daerah
17. Kecepatan Penciptaan Inovasi Daerah
18. Penyelesaian Layanan Pengaduan
19. Monitoring dan Evaluasi Inovasi Daerah
20. Kualitas Inovasi Daerah
Setiap indikator memiliki parameter dan persyaratan bukti dukung yang berbeda.

🛠️ Teknologi yang Digunakan
Frontend
- Laravel Blade
- Tailwind CSS
- Alpine.js
- Vite
Backend
- Laravel
- PHP
Database
- PostgreSQL / SQLite untuk pengembangan
Document Processing & AI
- Python
- FastAPI
- OCR
- PDF Text Extraction
- AI/NLP
