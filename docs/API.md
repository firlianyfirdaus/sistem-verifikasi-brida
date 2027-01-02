# API Hasil Verifikasi (v1)

API baca-saja untuk sistem mitra (mis. SIGAP Inovasi) mengambil hasil verifikasi dari Sistem Verifikasi
Dokumen BRIDA (SRS UC-13). API tidak memberi hak mengubah data, tidak mengirim isi dokumen, dan tidak
memuat nama orang.

## Autentikasi

1. Admin membuka menu **Token API & Ekspor**, mengisi nama sistem pemakai dan masa berlaku (hari), lalu
   menekan **Terbitkan token**. Teks token (diawali `svb_`) hanya ditampilkan sekali; sistem hanya
   menyimpan hash-nya.
2. Sistem mitra mengirim token di setiap permintaan:

```
Authorization: Bearer svb_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
Accept: application/json
```

3. Admin dapat **mencabut** token kapan saja. Token yang dicabut atau kedaluwarsa langsung ditolak.

Gunakan HTTPS di lingkungan produksi.

## Batas laju

Setiap token dibatasi **60 permintaan per menit** (atur lewat `API_MITRA_BATAS_PER_MENIT` di `.env`).
Permintaan yang melewati batas dijawab `429` dengan header `Retry-After` (detik).

## Bentuk respons

Semua respons berformat JSON berversi:

```json
{ "versi": "1.0", "data": ..., "meta": { ... } }
```

Galat autentikasi dan batas laju:

```json
{ "versi": "1.0", "galat": { "kode": "token_kedaluwarsa", "pesan": "Token API sudah kedaluwarsa; minta token baru kepada admin." } }
```

| Status | Kode | Arti |
| --- | --- | --- |
| 401 | `token_tidak_ada` | Header `Authorization: Bearer` tidak dikirim |
| 401 | `token_tidak_dikenal` | Token salah |
| 401 | `token_dicabut` | Token sudah dicabut admin |
| 401 | `token_kedaluwarsa` | Masa berlaku token habis |
| 429 | `batas_laju` | Terlalu banyak permintaan |
| 422 | (validasi Laravel) | Parameter kueri tidak valid; rinciannya di `errors` |

Versi skema ada di kolom `versi`. Perubahan yang tidak kompatibel akan memakai jalur baru (`/api/v2`);
jalur `/api/v1` tetap dipertahankan.

## Endpoint

### `GET /api/v1/status`

Memeriksa token dan koneksi.

```json
{ "versi": "1.0", "data": { "sistem": "Sistem Verifikasi Dokumen BRIDA", "token": { "nama": "SIGAP Inovasi", "cakupan": "baca", "berlaku_sampai": "2027-04-03T00:00:00+08:00" }, "waktu_server": "2027-01-03T10:00:00+08:00" }, "meta": {} }
```

### `GET /api/v1/hasil-verifikasi`

Satu baris per klaim indikator yang sudah diajukan inovator (klaim berstatus "Menunggu Eviden" tidak ikut).

| Parameter | Wajib | Keterangan |
| --- | --- | --- |
| `tahun` | tidak | Tahun ukur inovasi, mis. `2026` |
| `opd` | tidak | ID OPD |
| `sejak` | tidak | Hanya klaim yang berubah sejak tanggal/waktu ini (ISO 8601), untuk sinkronisasi bertahap |
| `hanya_diputuskan` | tidak | `1` = hanya klaim yang sudah diputuskan (Sesuai, Tidak Sesuai, Perlu Revisi) |
| `halaman` | tidak | Nomor halaman, mulai 1 |
| `per_halaman` | tidak | 1–100 (bawaan 100) |

Contoh:

```
GET /api/v1/hasil-verifikasi?tahun=2026&hanya_diputuskan=1&halaman=1
```

```json
{
  "versi": "1.0",
  "data": [
    {
      "id_klaim": 12,
      "inovasi": { "id": 2, "nomor_registrasi_bskdn": "99.01-123456-2025", "nama": "Inovasi Contoh", "opd": "Unit Contoh", "pemda": "Kota Contoh", "jenis": "Non Digital", "tahun_ukur": 2026 },
      "indikator": { "nomor": 2, "nama": "Ketersediaan dan Peran SDM terhadap Inovasi Daerah" },
      "varian": null,
      "bintang_klaim": 3,
      "status_klaim": "Sesuai",
      "keputusan": { "keputusan": "Sesuai", "bintang_disetujui": 3, "catatan": null, "waktu": "2027-01-02T10:00:00+08:00" },
      "screening": { "status": "cocok", "label": "Cocok", "bintang_sistem": 3, "waktu": "2027-01-02T09:00:00+08:00" },
      "diperbarui": "2027-01-02T10:00:00+08:00"
    }
  ],
  "meta": { "halaman": 1, "per_halaman": 100, "total": 1, "halaman_terakhir": 1 }
}
```

`keputusan` bernilai `null` bila klaim belum diputuskan; `screening` bernilai `null` bila belum diperiksa
otomatis. `catatan` adalah catatan verifikator untuk inovator; alasan internal verifikator tidak dikirim.

### `GET /api/v1/rekap`

Rekapitulasi satu tahun ukur (sama dengan menu Laporan & Rekapitulasi, tanpa rincian per inovasi).
Parameter: `tahun` (bawaan: tahun ukur terbaru), `opd` (opsional). Isi `data`: `total_klaim`,
`per_status`, `progres`, `waktu_tinjauan`, `per_indikator`, `per_opd`. Rekapitulasi tidak menghitung skor IID.

## Jejak audit

Setiap panggilan (berhasil maupun ditolak dengan token yang dikenal) dicatat di **Log Audit** dengan
entitas `ApiToken`, aksi `panggilan_api`, status HTTP, endpoint, parameter kueri, jumlah data, dan alamat IP.
Penerbitan dan pencabutan token juga dicatat.

## Tanpa integrasi langsung

Admin dapat mengunduh hasil verifikasi satu tahun ukur sebagai **CSV** atau **JSON** di menu
**Token API & Ekspor** (bagian Ekspor hasil verifikasi). JSON memakai bentuk baris yang sama dengan
`/api/v1/hasil-verifikasi`; CSV berisi kolom datar berikut:

`id_klaim, nomor_registrasi_bskdn, inovasi, opd, pemda, jenis_inovasi, tahun_ukur, nomor_indikator, indikator,
varian, bintang_klaim, status_klaim, keputusan, bintang_disetujui, waktu_keputusan, usulan_sistem, bintang_sistem, diperbarui`

## Di luar cakupan versi ini

Webhook pemberitahuan perubahan status (SRS UC-13 alur 2b) belum tersedia; mitra dapat memakai
parameter `sejak` untuk mengambil perubahan secara berkala.
