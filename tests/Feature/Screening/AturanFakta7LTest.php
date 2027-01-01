<?php

namespace Tests\Feature\Screening;

use App\Models\HasilEkstraksi;
use App\Models\HasilScreening;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Models\LogAudit;
use App\Models\User;
use App\Services\GeminiService;
use App\Services\PenilaianBintangService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

/**
 * Tahap 7L: fakta dan aturan indikator prioritas sedang/rendah (2, 4, 6, 8, 10, 11, 12, 17),
 * stabilo pada regulasi payung, dan daftar periksa video (indikator 20) di halaman verifikator.
 * Kasus uji memakai berbagai jenis inovasi dan nama fiktif, tidak terikat satu inovasi.
 */
class AturanFakta7LTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    private const INDIKATOR = [
        1 => ['Regulasi Inovasi Daerah', 3, true], 2 => ['Ketersediaan SDM', 2, true],
        4 => ['Bimtek Inovasi', 1, false], 6 => ['Keterlibatan Aktor', 1, false],
        8 => ['Jejaring Inovasi', 1, false], 10 => ['Pedoman Teknis', 1, false],
        11 => ['Kemudahan Informasi Layanan', 1, false], 12 => ['Kemudahan Proses', 2, false],
        17 => ['Kecepatan Penciptaan', 2, true], 20 => ['Video Inovasi Daerah', 4, true],
    ];

    private Inovasi $inovasi;

    private array $indikator = [];

    private bool $dipakai = false;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->inovasi = $this->buatInovasiScreening('Inovasi Contoh Pelayanan');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function klaim(int $nomor, ?int $bintangKlaim, array $daftarFakta): KlaimIndikator
    {
        [$nama, $bobot, $wajib] = self::INDIKATOR[$nomor];
        // Indikator dibuat sekali per nomor; inovasi baru per klaim agar satu tes bisa memuat dua kasus.
        $this->indikator[$nomor] ??= $this->buatIndikatorScreening($nomor, $nama, $bobot, $wajib);
        [$indikator, $parameter] = $this->indikator[$nomor];
        $inovasi = $this->dipakai ? $this->buatInovasiScreening('Inovasi Contoh '.count($this->indikator).uniqid()) : $this->inovasi;
        $this->dipakai = true;
        $klaim = $this->buatKlaimScreening($inovasi, $indikator, $bintangKlaim ? $parameter[$bintangKlaim] : null);
        foreach ($daftarFakta as $i => $fakta) {
            $dokumen = $this->buatDokumenScreening($klaim, "eviden/{$nomor}_{$i}.pdf");
            HasilEkstraksi::create([
                'id_dokumen' => $dokumen->id,
                'jalur' => HasilEkstraksi::JALUR_TEKS,
                'status' => HasilEkstraksi::STATUS_SELESAI,
                'versi_model' => 'gemini-uji',
                'fakta' => $fakta + [
                    'jenis_dokumen' => 'lainnya',
                    'nama_inovasi_ditemukan' => true,
                    'fakta_indikator' => [],
                    'kutipan' => [['fakta' => 'contoh', 'teks' => 'kutipan', 'halaman' => 1, 'terverifikasi' => true]],
                ],
            ]);
        }

        return $klaim->fresh();
    }

    private function fi(array $fakta, array $lain = []): array
    {
        return ['fakta_indikator' => $fakta] + $lain;
    }

    private function nilai(KlaimIndikator $klaim): HasilScreening
    {
        return app(PenilaianBintangService::class)->nilai($klaim);
    }

    private function aturan(HasilScreening $h, string $kode): ?array
    {
        return collect($h->aturan)->firstWhere('kode', $kode);
    }

    /* ---------------- fakta dan versi ---------------- */

    public function test_fakta_pilihan_7l_semuanya_berpenjelasan(): void
    {
        $kunci = [
            1 => ['menetapkan_banyak_inovasi'],
            2 => ['jenis_penetapan', 'peran_tertulis', 'ditandatangani_atas_nama_kepala_daerah'],
            4 => ['jenis_kegiatan', 'jenis_bukti', 'terkait_inovasi'],
            10 => ['bentuk_pedoman', 'tautan_mengarah_ke_pedoman'],
            12 => ['sop_disahkan'],
        ];
        foreach ($kunci as $nomor => $daftar) {
            foreach ($daftar as $k) {
                $teks = config("screening_indikator.{$nomor}.fakta.{$k}");
                $this->assertNotNull($teks, "{$nomor}.{$k}");
                foreach (explode(' | ', $teks) as $pilihan) {
                    $this->assertStringContainsString('(', $pilihan, "Pilihan tanpa penjelasan: {$nomor}.{$k} -> {$pilihan}");
                }
            }
        }
        $this->assertStringContainsString('masyarakat', config('screening_indikator.6.fakta.unsur_aktor'));
        $this->assertStringContainsString('chatbot', config('screening_indikator.11.fakta.media_informasi'));
        $this->assertStringContainsString('hari kalender', config('screening_indikator.12.fakta.durasi_layanan_hari'));
        $this->assertStringContainsString('bukan perangkat daerah', config('screening_indikator.8.fakta.perangkat_daerah_terlibat'));
    }

    public function test_versi_fakta_7l_naik_sehingga_dokumen_diekstrak_ulang(): void
    {
        $this->assertSame('v4+f4', GeminiService::versiPrompt(1));
        foreach ([2, 6, 8, 10, 11, 17] as $n) { // 12 naik lagi di 7N
            $this->assertSame('v4+f2', GeminiService::versiPrompt($n), "indikator {$n}");
        }
        $this->assertSame('v4+f4', GeminiService::versiPrompt(4)); // naik lagi di 7N (memuat_sertifikat)
    }

    public function test_komentar_nomor_lampiran_tidak_lagi_memakai_rumus(): void
    {
        $isi = file_get_contents(config_path('screening_aturan.php'));

        $this->assertStringNotContainsString('nomor_urut + 15', $isi);
        $this->assertStringContainsString('lamp.  16 17 18 20 21 22 23 24 25 26 27 28 30 31 19 33 32 29 34 35', $isi);
    }

    /* ---------------- 1. Regulasi payung ---------------- */

    public function test_regulasi_payung_tanpa_stabilo_diberi_peringatan(): void
    {
        $sk = ['jenis_regulasi' => 'sk_kepala_daerah', 'nama_inovasi_disebut_dalam_regulasi' => 'ya'];
        $payung = $this->nilai($this->klaim(1, 1, [
            $this->fi($sk + ['menetapkan_banyak_inovasi' => 'ya'], ['sistem' => ['stabilo_jumlah' => 0, 'stabilo_berwarna' => true]]),
        ]));
        $tunggal = $this->nilai($this->klaim(1, 1, [
            $this->fi($sk + ['menetapkan_banyak_inovasi' => 'tidak'], ['sistem' => ['stabilo_jumlah' => 0, 'stabilo_berwarna' => true]]),
        ]));

        $this->assertSame(1, $payung->bintang_sistem, 'stabilo hanya peringatan');
        $this->assertNotNull($this->aturan($payung, 'stabilo_payung'));
        $this->assertNull($this->aturan($tunggal, 'stabilo_payung'), 'regulasi satu inovasi tidak perlu stabilo');
    }

    /* ---------------- 2. SDM ---------------- */

    public function test_sdm_tanpa_peran_dan_sk_tanpa_atas_nama_diberi_peringatan(): void
    {
        $h = $this->nilai($this->klaim(2, 3, [
            $this->fi(['jenis_penetapan' => 'sk', 'peran_tertulis' => 'tidak', 'ditandatangani_atas_nama_kepala_daerah' => 'tidak'],
                ['sistem' => ['baris_daftar_nama' => 31, 'sumber_hitung_baris' => 'tabel_pdf']]),
        ]));

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertNotNull($this->aturan($h, 'peran_sdm'));
        $this->assertNotNull($this->aturan($h, 'sdm_bentuk_penetapan'));
        $this->assertStringContainsString('batas 31', $this->aturan($h, 'dekat_batas')['catatan']);
    }

    public function test_surat_penugasan_puskesmas_dengan_peran_tanpa_peringatan(): void
    {
        $h = $this->nilai($this->klaim(2, 2, [
            $this->fi(['jenis_penetapan' => 'surat_tugas', 'peran_tertulis' => 'ya', 'ditandatangani_atas_nama_kepala_daerah' => 'tidak'],
                ['sistem' => ['baris_daftar_nama' => 18, 'sumber_hitung_baris' => 'tabel_pdf']]),
        ]));

        $this->assertSame(2, $h->bintang_sistem);
        $this->assertNull($this->aturan($h, 'peran_sdm'));
        $this->assertNull($this->aturan($h, 'sdm_bentuk_penetapan'), 'surat tugas bukan SK');
        $this->assertNull($this->aturan($h, 'dekat_batas'));
    }

    /* ---------------- 4. Bimtek ---------------- */

    public function test_bukti_tanpa_tanggal_satu_nama_kegiatan_dihitung_sekali(): void
    {
        $keg = ['jenis_kegiatan' => 'bimtek', 'nama_kegiatan' => 'Bimbingan Teknis Layanan Contoh'];
        $h = $this->nilai($this->klaim(4, 2, [
            $this->fi($keg + ['jenis_bukti' => 'undangan']),
            $this->fi($keg + ['jenis_bukti' => 'daftar_hadir']),
            $this->fi(['jenis_kegiatan' => 'training', 'nama_kegiatan' => 'Pelatihan Aplikasi Contoh', 'jenis_bukti' => 'sertifikat']),
        ]));

        $this->assertSame(2, $h->bintang_sistem, $h->alasan);
    }

    public function test_satu_tanggal_dua_nama_kegiatan_dihitung_satu_dengan_peringatan(): void
    {
        $h = $this->nilai($this->klaim(4, 2, [
            $this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2025-03-10', 'nama_kegiatan' => 'Bimtek A', 'jenis_bukti' => 'sertifikat']),
            $this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2025-03-10', 'nama_kegiatan' => 'Bimtek B', 'terkait_inovasi' => 'tidak']),
        ]));

        $this->assertSame(1, $h->bintang_sistem);
        $this->assertNotNull($this->aturan($h, 'kegiatan_satu_tanggal'));
        $this->assertStringContainsString('4_1.pdf', $this->aturan($h, 'bimtek_tidak_terkait')['catatan']);
    }

    /* ---------------- 6. Aktor ---------------- */

    public function test_aktor_masyarakat_dihitung_dan_angka_tulisan_model_tidak_dipakai(): void
    {
        $lima = $this->nilai($this->klaim(6, 3, [
            $this->fi(['unsur_aktor' => 'pemerintah; bisnis; akademisi; media; masyarakat', 'jumlah_unsur_aktor' => '3']),
        ]));
        $tiga = $this->nilai($this->klaim(6, 3, [
            $this->fi(['unsur_aktor' => 'pemerintah; komunitas; masyarakat; koperasi', 'jumlah_unsur_aktor' => '7']),
        ]));

        $this->assertSame(3, $lima->bintang_sistem);
        $this->assertSame(1, $tiga->bintang_sistem, $tiga->alasan);
        $this->assertStringContainsString('koperasi', $this->aturan($tiga, 'unsur_aktor_lain')['catatan']);
    }

    /* ---------------- 8. Jejaring ---------------- */

    public function test_jejaring_hanya_menghitung_perangkat_daerah(): void
    {
        $h = $this->nilai($this->klaim(8, 3, [
            $this->fi([
                'perangkat_daerah_terlibat' => 'Dinas Kesehatan Kabupaten Contoh; Dinas Kesehatan; Badan Perencanaan Pembangunan Daerah; '
                    .'Kecamatan Utara; Inspektorat; UPT Puskesmas Selatan; SMP Negeri 3; Kelurahan Timur',
                'jumlah_perangkat_daerah' => '8',
                'bukan_perangkat_daerah' => 'Universitas Contoh',
            ]),
        ]));

        $this->assertSame(2, $h->bintang_sistem, $h->alasan);
        $this->assertStringContainsString('4 perangkat daerah', $h->alasan);
        $catatan = $this->aturan($h, 'bukan_perangkat_daerah')['catatan'];
        foreach (['puskesmas', 'smp negeri 3', 'kelurahan timur', 'universitas contoh'] as $x) {
            $this->assertStringContainsString($x, $catatan);
        }
    }

    public function test_jejaring_singkatan_dinas_tetap_dihitung(): void
    {
        $h = $this->nilai($this->klaim(8, 3, [
            $this->fi(['perangkat_daerah_terlibat' => 'Disdukcapil; Bappeda; BPBD; Dinas Sosial; Sekretariat Daerah']),
        ]));

        $this->assertSame(3, $h->bintang_sistem, $h->alasan);
        $this->assertNull($this->aturan($h, 'bukan_perangkat_daerah'));
    }

    /* ---------------- 10. Pedoman ---------------- */

    public function test_tautan_yang_tidak_mengarah_ke_pedoman_tidak_menaikkan_bintang(): void
    {
        $bukan = $this->nilai($this->klaim(10, 3, [
            $this->fi(['bentuk_pedoman' => 'elektronik', 'tautan_akses' => 'https://contoh.go.id', 'tautan_mengarah_ke_pedoman' => 'tidak']),
        ]));
        $ya = $this->nilai($this->klaim(10, 3, [
            $this->fi(['bentuk_pedoman' => 'elektronik', 'tautan_akses' => 'https://contoh.go.id/pedoman', 'tautan_mengarah_ke_pedoman' => 'ya']),
        ]));
        $video = $this->nilai($this->klaim(10, 3, [
            $this->fi(['bentuk_pedoman' => 'video_tutorial']),
            $this->fi(['bentuk_pedoman' => 'cetak']),
        ]));

        $this->assertSame(2, $bukan->bintang_sistem);
        $this->assertNotNull($this->aturan($bukan, 'tautan_pedoman'));
        $this->assertSame(3, $ya->bintang_sistem);
        $this->assertSame(1, $video->bintang_sistem);
        $this->assertNotNull($this->aturan($video, 'pedoman_video'));
    }

    /* ---------------- 11. Informasi layanan ---------------- */

    public function test_semua_metode_dari_satu_berkas_diberi_catatan(): void
    {
        $satu = $this->nilai($this->klaim(11, 3, [
            $this->fi(['media_informasi' => 'manual; hotline; aplikasi_web']),
        ]));
        $terpisah = $this->nilai($this->klaim(11, 3, [
            $this->fi(['media_informasi' => 'manual']),
            $this->fi(['media_informasi' => 'hotline']),
            $this->fi(['media_informasi' => 'aplikasi_web']),
        ]));

        $this->assertSame(3, $satu->bintang_sistem);
        $this->assertNotNull($this->aturan($satu, 'metode_satu_berkas'));
        $this->assertSame(3, $terpisah->bintang_sistem);
        $this->assertNull($this->aturan($terpisah, 'metode_satu_berkas'));
    }

    /* ---------------- 12. Kemudahan proses ---------------- */

    public function test_sop_belum_disahkan_diberi_peringatan(): void
    {
        $h = $this->nilai($this->klaim(12, 3, [
            $this->fi(['durasi_layanan_hari' => '1', 'sop_disahkan' => 'tidak']),
        ]));

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertStringContainsString('hari kalender', $h->alasan);
        $this->assertNotNull($this->aturan($h, 'sop_belum_disahkan'));
    }

    /* ---------------- 17. Kecepatan ---------------- */

    public function test_kecepatan_dihitung_sampai_tanggal_penetapan_bila_penerapan_tidak_ada(): void
    {
        $h = $this->nilai($this->klaim(17, 3, [
            $this->fi(['tanggal_mulai_inisiatif' => '2025-05-02', 'tanggal_penetapan' => '2025-07-15'], ['tahun_dokumen' => 2025]),
        ]));

        $this->assertSame(3, $h->bintang_sistem, $h->alasan);
        $this->assertStringContainsString('3 bulan', $h->alasan);
    }

    /* ---------------- 20. Daftar periksa video ---------------- */

    private function klaimVideo(): array
    {
        [$ind, $par] = $this->buatIndikatorScreening(20, 'Video Inovasi Daerah', 4, true);
        $klaim = $this->buatKlaimScreening($this->inovasi, $ind, $par[3]);
        HasilScreening::create([
            'id_klaim' => $klaim->id, 'bintang_klaim' => 3, 'bintang_sistem' => null, 'poin_klaim' => 12, 'poin_sistem' => null,
            'status_screening' => HasilScreening::PERLU_TINJAU_MANUAL, 'alasan' => 'Indikator 20 (video) dinilai manual oleh verifikator.',
            'aturan' => [], 'kutipan' => [], 'jumlah_dokumen' => 1, 'dokumen_gagal' => 0,
        ]);
        $verifikator = User::factory()->create();
        $verifikator->assignRole('Verifikator');

        return [$klaim, $verifikator];
    }

    public function test_halaman_verifikator_video_menampilkan_daftar_periksa(): void
    {
        [$klaim, $verifikator] = $this->klaimVideo();

        $this->actingAs($verifikator)->get(route('verifikator.klaim.show', $klaim))
            ->assertOk()
            ->assertSee('Daftar periksa video')
            ->assertSee('Penjaringan ide')
            ->assertSee('Thumbnail memuat logo Kemendagri');
    }

    public function test_bintang_video_tidak_boleh_melebihi_hasil_daftar_periksa(): void
    {
        [$klaim, $verifikator] = $this->klaimVideo();
        $empat = ['latar_belakang', 'penjaringan_ide', 'pemilihan_ide', 'manfaat'];

        $this->actingAs($verifikator)->post(route('verifikator.klaim.putuskan', $klaim), ['keputusan' => 'Sesuai', 'bintang_disetujui' => 3])
            ->assertSessionHasErrors('unsur_video');
        $this->actingAs($verifikator)->post(route('verifikator.klaim.putuskan', $klaim), [
            'keputusan' => 'Sesuai', 'bintang_disetujui' => 3, 'unsur_video' => $empat,
        ])->assertSessionHasErrors('bintang_disetujui');

        $this->actingAs($verifikator)->post(route('verifikator.klaim.putuskan', $klaim), [
            'keputusan' => 'Sesuai', 'bintang_disetujui' => 2, 'unsur_video' => $empat, 'teknis_video' => ['durasi_maks_5_menit'],
            'catatan' => 'Unsur dampak belum ditampilkan di video.',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $klaim->fresh()->keputusanTerbaru->bintang_disetujui);
        $log = LogAudit::where('entitas', 'KlaimIndikator')->where('id_entitas', $klaim->id)->where('aksi', 'keputusan_verifikator')->latest('id')->first();
        $this->assertSame($empat, $log->metadata['daftar_periksa_video']['unsur'] ?? null);
        $this->assertSame(['durasi_maks_5_menit'], $log->metadata['daftar_periksa_video']['teknis'] ?? null);
    }

    public function test_lima_unsur_video_bintang_tiga_dan_isian_asing_ditolak(): void
    {
        [$klaim, $verifikator] = $this->klaimVideo();

        $this->actingAs($verifikator)->post(route('verifikator.klaim.putuskan', $klaim), [
            'keputusan' => 'Sesuai', 'bintang_disetujui' => 3, 'unsur_video' => ['latar_belakang', 'bukan_unsur'],
        ])->assertSessionHasErrors('unsur_video.1');

        $this->actingAs($verifikator)->post(route('verifikator.klaim.putuskan', $klaim), [
            'keputusan' => 'Sesuai', 'bintang_disetujui' => 3,
            'unsur_video' => array_keys(config('screening_aturan.video.unsur')),
        ])->assertSessionHasNoErrors();

        $this->assertSame(3, $klaim->fresh()->keputusanTerbaru->bintang_disetujui);
    }
}
