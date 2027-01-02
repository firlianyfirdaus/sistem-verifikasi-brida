# Panduan Uji Manual per Peran

Dipakai sebelum demo atau serah terima, setelah `php artisan test` lulus. Siapkan satu akun per peran
(Inovator, Verifikator, Admin) dan satu inovasi uji. Tandai setiap baris; catat nomor langkah yang gagal.
Sebelum mulai, jalankan `npm run build` dan biarkan worker menyala di terminal terpisah:
`php artisan queue:work --queue=screening,impor,default --timeout=600`.

## Semua peran

- [ ] Di layar lebar, tombol menu (tiga garis) menciutkan menu samping menjadi ikon saja dan pilihan itu tetap saat pindah halaman. Perkecil jendela (lebar ponsel): menu samping tersembunyi, tombol yang sama membuka dan menutupnya; tabel lebar dapat digeser ke samping.
- [ ] Setiap tindakan hapus, cabut, reset, atau kirim menampilkan dialog konfirmasi bergaya aplikasi (bukan kotak bawaan peramban); tombol Batal membatalkan tindakan.

## Inovator

- [ ] Login, lalu tambah inovasi: isi nama, tahun ukur, tahapan, dan jenis inovasi (Digital/Non Digital).
- [ ] Impor laporan BSKDN (PDF). Periksa layar konfirmasi: baris indikator, bintang terdeteksi, pemda, dan jenis inovasi terisi di profil bila sebelumnya kosong.
- [ ] Proses baris terpilih dan unduh bukti; pantau status unduhan sampai selesai.
- [ ] Buka satu klaim, unggah eviden tambahan ke slot yang benar, lalu kirim klaim. Status menjadi "Dalam Verifikasi".
- [ ] Buka halaman inovasi: rekap kelengkapan per indikator tampil; tidak ada skor atau alasan screening.
- [ ] Coba buka `/verifikator/klaim` dan `/admin/kelola-akun`: harus ditolak (403).
- [ ] Setelah verifikator memutuskan: notifikasi masuk dan catatan verifikator terlihat.

## Verifikator

- [ ] Login, buka Antrian Klaim, pilih inovasi uji.
- [ ] Tepat setelah inovator mengirim klaim, buka halaman inovasi: klaim yang belum diperiksa bertanda "Sedang diproses" dan hasilnya muncul sendiri setelah worker selesai, tanpa muat ulang manual. Bila sudah mulai mengisi keputusan, halaman tidak dimuat ulang; muncul tombol "Tampilkan".
- [ ] Buka detail klaim: pratinjau berkas jalan; hasil screening menampilkan bintang usulan, alasan, peringatan, dan kutipan.
- [ ] Putuskan satu klaim sama dengan usulan sistem (tanpa alasan tambahan).
- [ ] Putuskan satu klaim berbeda dari usulan sistem: sistem meminta alasan internal.
- [ ] Untuk Video Inovasi Daerah: keputusan Sesuai wajib mencentang daftar periksa lima unsur; bintang tidak boleh melebihi hasil centang.
- [ ] Buka Riwayat Keputusan: keputusan tadi tercatat.
- [ ] Buka Laporan & Rekapitulasi: ganti filter tahun ukur dan OPD; angka berubah sesuai filter.
- [ ] Ekspor Excel: berkas .xlsx terbuka dengan 4 lembar (Ringkasan, Per Indikator, Per Inovasi, Per OPD).
- [ ] Cetak / Simpan PDF: halaman cetak terbuka dan dapat disimpan sebagai PDF dari peramban.
- [ ] Coba buka `/admin/master-data`: harus ditolak (403).

## Admin

- [ ] Kelola akun: tambah, ubah peran, nonaktifkan, reset kata sandi. Perubahan tercatat di Log Audit.
- [ ] Master data indikator: nama indikator sesuai Lampiran II 2026 (mis. Video Inovasi Daerah, Layanan Terintegrasi).
- [ ] Klaim & Dokumen (lihat): detail klaim terbuka, berkas dapat dipratinjau, tetapi tidak ada formulir keputusan dan tidak ada tombol jalankan ulang screening.
- [ ] Laporan & Rekapitulasi dan ekspor Excel berjalan.
- [ ] Statistik Kalibrasi: setelah verifikator memutuskan beberapa klaim, kesepakatan per indikator terisi.
- [ ] Token API & Ekspor: terbitkan token uji (tersalin sekali), panggil `GET /api/v1/status` dengan header `Authorization: Bearer <token>`, lalu cabut token dan pastikan panggilan berikutnya ditolak 401.
- [ ] Ekspor hasil verifikasi CSV dan JSON untuk satu tahun ukur.
- [ ] Log Audit: tercatat keputusan, ekspor, penerbitan/pencabutan token, dan panggilan API.

## Screening (dijalankan pengembang)

- [ ] `php artisan screening:nilai --inovasi=ID` berjalan tanpa memanggil Gemini dan hasilnya sama dengan sebelumnya.
- [ ] Untuk inovasi baru, jalankan screening penuh hanya setelah persetujuan pemakaian kuota Gemini, lalu bandingkan dengan kunci jawaban manual (lihat `docs/BATASAN.md`).
