# Batasan Sistem dan Keputusan yang Masih Diperlukan

Sistem adalah alat bantu: usulan bintang dan peringatan membantu verifikator, keputusan akhir tetap pada
verifikator. Daftar ini berlaku per Tahap 8E (Januari 2027).

## Batasan pemeriksaan otomatis

| Bagian | Batasan | Yang dilakukan sistem |
| --- | --- | --- |
| Gemini | Membaca satu dokumen per panggilan; tidak melihat warna, tata letak, atau gambar pada PDF berteks | Perbandingan antardokumen, stabilo, tanda tangan, dan pengesahan bergambar dibaca lokal lalu diberikan sebagai data sistem |
| Stabilo | Hanya terbaca pada PDF berteks dan scan berwarna; lingkaran atau garis bawah tidak terbaca | Scan hitam-putih ditandai tidak dapat diperiksa dan diserahkan ke verifikator |
| Daftar nama hasil scan | Hitungan dari garis tabel adalah perkiraan; sebagian scan tidak dikenali sebagai daftar nama | Hitungan PDF berteks didahulukan; hasil scan diberi label perkiraan |
| Tanda tangan penerima | Dihitung hanya bila kepala kolom bertuliskan tanda tangan/TTD/paraf | Bila tidak dikenali, memakai fakta yang dibaca Gemini dan diberi peringatan |
| Pengesahan bergambar | Dikenali bila ada label pengesahan pendek ("Disahkan oleh", "Mengetahui", label berakhiran "oleh") dengan gambar di dekatnya; pola jabatan tanpa label belum dikenali | Peringatan "belum disahkan" tetap muncul untuk diperiksa verifikator |
| Halaman kembar | Hanya dalam satu klaim; strip kop/footer, gambar minim detail, dan gambar berulang dalam satu dokumen diabaikan | Hasilnya peringatan, bukan penurunan bintang |
| Tulisan tambahan penyusun | Judul tambahan yang mirip isi resmi masih mungkin lolos | Kutipan dan halaman ditampilkan untuk diperiksa |
| Kuota Gemini | Pembacaan ulang memakai kuota | Perintah `--sistem-saja` dan penilaian ulang tidak memanggil Gemini |

## Penyimpangan dari SRS yang disengaja

- **Admin tidak mengunggah eviden** (SRS Tabel 21 menyebut "Ya"). Eviden dipegang inovator pemilik inovasi
  agar jejak pengunggahan jelas; admin dapat melihat seluruh dokumen. Bila BRIDA memerlukan admin
  mengunggah atas nama OPD, fitur ini dapat ditambahkan.
- **Perubahan ambang otomatis (UC-14 langkah 4–5) tidak dibuat.** Halaman Statistik Kalibrasi hanya
  menampilkan data; perubahan aturan dilakukan lewat kode yang diuji agar tetap sesuai Lampiran II.
- **Ekspor PDF** memakai halaman cetak peramban (Simpan sebagai PDF), tanpa pustaka PDF di server.
- **Webhook API (UC-13 alur 2b)** belum tersedia; mitra memakai parameter `sejak` untuk mengambil perubahan.

## Keputusan yang perlu dari BRIDA atau verifikator

Selama belum diputuskan, sistem memakai pilihan di kolom kanan dan memberi peringatan.

| Pertanyaan | Pilihan sistem saat ini |
| --- | --- |
| Regulasi catatan d: SK harus terbit di tahun penerapan awal, atau cukup di tahun inovasi masih diterapkan? | Peringatan bila tahun berbeda, bintang tidak diubah |
| Daftar hadir identik pada dua kegiatan bimtek: dihitung satu kegiatan, atau keduanya tidak dihitung? | Keduanya dihitung, dengan peringatan halaman kembar |
| Bukti anggaran atau RKPD tanpa stabilo: ditolak, atau cukup diberi catatan? | Catatan/peringatan |
| Aktor: Lampiran II "5 aktor atau lebih" vs Kick Off "lebih dari 5"? | Lampiran II (5 atau lebih) |
| Surat replikasi dengan kesalahan isi (pemilik inovasi atau nama daerah keliru): tetap dihitung? | Dihitung, dengan peringatan |
| Jenis kegiatan bimtek: apakah sharing atau FGD ikut dihitung? | Hanya bimtek/training/TOT |

## Pengujian dengan inovasi lain

Aturan sudah diuji dengan fixture sintetis dan satu inovasi nyata. Sebelum dipakai luas, uji satu inovasi
nyata lain dari OPD berbeda: isi kunci jawaban manual (bintang per indikator) lebih dulu, jalankan screening
setelah persetujuan kuota Gemini, lalu bandingkan. Perbedaan diperbaiki hanya bila aturan menyimpang dari
Lampiran II, tidak dengan pengecualian untuk satu inovasi.
