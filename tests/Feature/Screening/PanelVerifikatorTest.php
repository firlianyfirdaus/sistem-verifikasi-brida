<?php

namespace Tests\Feature\Screening;

use App\Exceptions\GeminiSementaraException;
use App\Jobs\ProcessOcrJob;
use App\Jobs\UnduhBuktiLaporanJob;
use App\Models\HasilEkstraksi;
use App\Models\HasilScreening;
use App\Models\ImporBaris;
use App\Models\ImporBukti;
use App\Models\ImporLaporan;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Models\LogAudit;
use App\Models\Notifikasi;
use App\Models\Parameter;
use App\Models\User;
use App\Services\KlaimService;
use App\Services\PenilaianBintangService;
use App\Services\ScreeningDokumenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

class PanelVerifikatorTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    private User $verifikator;

    private Inovasi $inovasi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inovasi = $this->buatInovasiScreening();
        $this->verifikator = User::factory()->create();
        $this->verifikator->assignRole('Verifikator');
    }

    private function klaimDenganScreening(int $nomor, string $nama, int $bobot, int $bintangKlaim, ?int $bintangSistem, string $status, string $alasan, bool $wajib = false, string $statusKlaim = 'Dalam Verifikasi', ?Inovasi $inovasi = null): KlaimIndikator
    {
        [$ind, $par] = $this->buatIndikatorScreening($nomor, $nama, $bobot, $wajib);
        $klaim = $this->buatKlaimScreening($inovasi ?? $this->inovasi, $ind, $par[$bintangKlaim], $statusKlaim);
        HasilScreening::create([
            'id_klaim' => $klaim->id,
            'bintang_klaim' => $bintangKlaim,
            'bintang_sistem' => $bintangSistem,
            'poin_klaim' => $bintangKlaim * $bobot,
            'poin_sistem' => $bintangSistem ? $bintangSistem * $bobot : null,
            'status_screening' => $status,
            'alasan' => $alasan,
            'aturan' => [['kode' => 'nama_inovasi', 'label' => 'Nama inovasi tertulis di bukti', 'hasil' => 'lulus', 'catatan' => null]],
            'kutipan' => [['teks' => 'Nama Inovasi : Genting', 'halaman' => 2, 'nama_berkas' => 'sk.pdf']],
            'jumlah_dokumen' => 1,
            'dokumen_gagal' => 0,
        ]);

        return $klaim;
    }

    /* ---------------- antrian per inovasi ---------------- */

    public function test_antrian_menampilkan_inovasi_bukan_baris_per_indikator(): void
    {
        $this->klaimDenganScreening(1, 'Regulasi Inovasi Daerah', 3, 3, 1, HasilScreening::TIDAK_COCOK, 'Regulasi penetapan inovasi tertinggi: SK Kepala Perangkat Daerah.', true);
        $this->klaimDenganScreening(18, 'Penyelesaian Layanan Pengaduan', 2, 3, 3, HasilScreening::COCOK, 'Pengaduan selesai 100%.');

        $respon = $this->actingAs($this->verifikator)->get(route('verifikator.klaim.index'));

        $respon->assertOk()
            ->assertSee('Genting (Agen Anti-Bullying)')
            ->assertDontSee('Penyelesaian Layanan Pengaduan')
            ->assertSee('1 cocok')
            ->assertSee('1 beda bintang')
            ->assertSee(route('verifikator.inovasi.show', $this->inovasi->id));
        // poin klaim 3x3 + 3x2 = 15, poin sistem 1x3 + 3x2 = 9
        $this->assertSame(1, substr_count($respon->getContent(), 'Genting (Agen Anti-Bullying)</a>'));
        $respon->assertSeeInOrder(['15', '/', '9']);
    }

    public function test_klaim_belum_dikirim_tidak_tampil_di_antrian(): void
    {
        $this->klaimDenganScreening(1, 'Regulasi Inovasi Daerah', 3, 3, 1, HasilScreening::TIDAK_COCOK, 'x', true, 'Menunggu Eviden');

        $this->actingAs($this->verifikator)->get(route('verifikator.klaim.index'))
            ->assertOk()->assertDontSee('Genting (Agen Anti-Bullying)');
    }

    public function test_inovasi_yang_masih_menunggu_tampil_lebih_dulu(): void
    {
        $lain = $this->buatInovasiScreening('Inovasi Sudah Diputuskan');
        $this->klaimDenganScreening(18, 'Penyelesaian Layanan Pengaduan', 2, 3, 3, HasilScreening::COCOK, 'ok', false, 'Sesuai', $lain);
        $this->klaimDenganScreening(1, 'Regulasi Inovasi Daerah', 3, 3, 1, HasilScreening::TIDAK_COCOK, 'x', true);

        $this->actingAs($this->verifikator)->get(route('verifikator.klaim.index'))
            ->assertSeeInOrder(['Genting (Agen Anti-Bullying)', 'Inovasi Sudah Diputuskan']);
    }

    public function test_halaman_inovasi_menampilkan_indikator_urut_dengan_usulan_sistem(): void
    {
        $this->klaimDenganScreening(18, 'Penyelesaian Layanan Pengaduan', 2, 3, 3, HasilScreening::COCOK, 'Pengaduan selesai 100%.');
        $this->klaimDenganScreening(1, 'Regulasi Inovasi Daerah', 3, 3, null, HasilScreening::TIDAK_SESUAI_KETENTUAN, 'Regulasi di bukti tidak menyebut nama inovasi.', true);

        $this->actingAs($this->verifikator)->get(route('verifikator.inovasi.show', $this->inovasi->id))
            ->assertOk()
            ->assertSeeInOrder(['Regulasi Inovasi Daerah', 'Penyelesaian Layanan Pengaduan'])
            ->assertSee('Syarat Wajib Tidak Terpenuhi')
            ->assertSee('Regulasi di bukti tidak menyebut nama inovasi.')
            ->assertSee('Indikator wajib tidak memenuhi ketentuan')
            ->assertSee('Jalankan ulang screening')
            ->assertDontSee('keyakinan');
    }

    public function test_inovator_tidak_bisa_membuka_halaman_inovasi_verifikator(): void
    {
        $this->actingAs($this->inovasi->pengguna ?? User::find($this->inovasi->id_pengguna))
            ->get(route('verifikator.inovasi.show', $this->inovasi->id))
            ->assertForbidden();
    }

    public function test_dashboard_antrian_prioritas_per_inovasi(): void
    {
        $this->klaimDenganScreening(1, 'Regulasi Inovasi Daerah', 3, 3, 1, HasilScreening::TIDAK_COCOK, 'x', true);
        $this->klaimDenganScreening(18, 'Penyelesaian Layanan Pengaduan', 2, 3, 3, HasilScreening::COCOK, 'ok');

        $this->actingAs($this->verifikator)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2 klaim menunggu')
            ->assertDontSee('Ind. 18:')
            ->assertSee(route('verifikator.inovasi.show', $this->inovasi->id));
    }

    /* ---------------- detail & keputusan ---------------- */

    public function test_detail_klaim_menampilkan_panel_screening(): void
    {
        $klaim = $this->klaimDenganScreening(1, 'Regulasi Inovasi Daerah', 3, 3, 1, HasilScreening::TIDAK_COCOK, 'Regulasi penetapan inovasi tertinggi: SK Kepala Perangkat Daerah.', true);

        $this->actingAs($this->verifikator)->get(route('verifikator.klaim.show', $klaim))
            ->assertOk()
            ->assertSee('Hasil screening otomatis')
            ->assertSee('Usulan sistem')
            ->assertSee('Regulasi penetapan inovasi tertinggi: SK Kepala Perangkat Daerah.')
            ->assertSee('Nama inovasi tertulis di bukti')
            ->assertSee('Nama Inovasi : Genting')
            ->assertSee('Alasan berbeda dari screening')
            ->assertSee('Disetujui')
            ->assertSee('Ditolak (Tidak Sesuai)')
            ->assertSee('Indikator bernilai 0 dan klaim tidak dapat diubah lagi')
            ->assertDontSee('Belum tersedia')
            ->assertDontSee('keyakinan');
    }

    public function test_keputusan_berbeda_dari_sistem_wajib_alasan_internal(): void
    {
        $klaim = $this->klaimDenganScreening(1, 'Regulasi Inovasi Daerah', 3, 3, 1, HasilScreening::TIDAK_COCOK, 'x', true);

        $this->actingAs($this->verifikator)
            ->post(route('verifikator.klaim.putuskan', $klaim), ['keputusan' => 'Sesuai'])
            ->assertSessionHasErrors('alasan_beda_sistem');
        $this->assertSame('Dalam Verifikasi', $klaim->fresh()->status_klaim);

        $this->actingAs($this->verifikator)
            ->post(route('verifikator.klaim.putuskan', $klaim), ['keputusan' => 'Sesuai', 'alasan_beda_sistem' => 'Perda menyebut inovasi di lampiran.'])
            ->assertRedirect(route('verifikator.inovasi.show', $this->inovasi->id));

        $this->assertSame('Sesuai', $klaim->fresh()->status_klaim);
        $log = LogAudit::where('aksi', 'keputusan_verifikator')->where('id_entitas', $klaim->id)->latest('id')->first();
        $meta = is_array($log->metadata) ? $log->metadata : json_decode($log->metadata, true);
        $this->assertSame('Perda menyebut inovasi di lampiran.', $meta['alasan_beda_sistem']);
        $this->assertSame(HasilScreening::TIDAK_COCOK, $meta['status_screening']);
    }

    public function test_keputusan_sejalan_dengan_sistem_tanpa_alasan(): void
    {
        $klaim = $this->klaimDenganScreening(18, 'Penyelesaian Layanan Pengaduan', 2, 3, 3, HasilScreening::COCOK, 'ok');

        $this->actingAs($this->verifikator)
            ->post(route('verifikator.klaim.putuskan', $klaim), ['keputusan' => 'Sesuai'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Sesuai', $klaim->fresh()->status_klaim);
    }

    public function test_tolak_padahal_sistem_cocok_wajib_alasan_dan_tinjau_manual_tidak(): void
    {
        $cocok = $this->klaimDenganScreening(18, 'Penyelesaian Layanan Pengaduan', 2, 3, 3, HasilScreening::COCOK, 'ok');
        $manual = $this->klaimDenganScreening(20, 'Kualitas Inovasi Daerah', 4, 3, null, HasilScreening::PERLU_TINJAU_MANUAL, 'video', true);

        $this->actingAs($this->verifikator)
            ->post(route('verifikator.klaim.putuskan', $cocok), ['keputusan' => 'Tidak Sesuai', 'catatan' => 'Bukti kurang jelas.'])
            ->assertSessionHasErrors('alasan_beda_sistem');
        $this->actingAs($this->verifikator)
            // Sejak 7L indikator 20 disetujui lewat daftar periksa lima unsur video.
            ->post(route('verifikator.klaim.putuskan', $manual), ['keputusan' => 'Sesuai', 'unsur_video' => array_keys(config('screening_aturan.video.unsur'))])
            ->assertSessionHasNoErrors();
    }

    /* ---------------- bintang yang disetujui ---------------- */

    public function test_verifikator_menyetujui_bintang_lebih_rendah_sesuai_usulan_sistem(): void
    {
        // Kasus nyata indikator 1: klaim 3, bukti hanya SK Kepala PD (usulan sistem 1).
        $klaim = $this->klaimDenganScreening(1, 'Regulasi Inovasi Daerah', 3, 3, 1, HasilScreening::TIDAK_COCOK, 'x', true);

        $this->actingAs($this->verifikator)->get(route('verifikator.klaim.show', $klaim))
            ->assertOk()->assertSee('Bintang yang disetujui')->assertSee('usulan sistem');

        $this->actingAs($this->verifikator)
            ->post(route('verifikator.klaim.putuskan', $klaim), ['keputusan' => 'Sesuai', 'bintang_disetujui' => 1])
            ->assertSessionHasErrors('catatan');

        $this->actingAs($this->verifikator)
            ->post(route('verifikator.klaim.putuskan', $klaim), [
                'keputusan' => 'Sesuai', 'bintang_disetujui' => 1,
                'catatan' => 'Bukti penetapan berupa SK Kepala Dinas, disetujui bintang 1.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('verifikator.inovasi.show', $this->inovasi->id));

        $keputusan = $klaim->fresh()->keputusanTerbaru;
        $this->assertSame(1, $keputusan->bintang_disetujui);
        $this->assertSame(Parameter::where('id_indikator', $klaim->id_indikator)->where('level_bintang', 1)->value('id'), $keputusan->id_parameter_disetujui);
        $this->assertSame(3, (int) $klaim->fresh()->parameter->level_bintang, 'klaim inovator tidak diubah');
        $this->assertStringContainsString('disetujui dengan bintang 1 (diklaim bintang 3)', Notifikasi::latest('id')->value('isi'));

        // Poin disetujui = 1 x bobot 3
        $this->actingAs($this->verifikator)->get(route('verifikator.inovasi.show', $this->inovasi->id))
            ->assertSee('disesuaikan ke ★1')->assertSeeInOrder(['Disetujui:', '3']);
        $this->actingAs($this->verifikator)->get(route('verifikator.riwayat.index'))
            ->assertOk()->assertSee('Disetujui, disesuaikan ke ★1');
    }

    public function test_bintang_disetujui_tidak_boleh_melebihi_klaim(): void
    {
        $klaim = $this->klaimDenganScreening(5, 'Integrasi Program Dan Kegiatan Inovasi Dalam RKPD', 2, 1, 2, HasilScreening::TIDAK_COCOK, 'x');

        $this->actingAs($this->verifikator)
            ->post(route('verifikator.klaim.putuskan', $klaim), ['keputusan' => 'Sesuai', 'bintang_disetujui' => 2, 'alasan_beda_sistem' => 'x'])
            ->assertSessionHasErrors('bintang_disetujui');
        $this->assertSame('Dalam Verifikasi', $klaim->fresh()->status_klaim);
    }

    public function test_sesuai_tanpa_pilihan_bintang_memakai_bintang_klaim(): void
    {
        $klaim = $this->klaimDenganScreening(18, 'Penyelesaian Layanan Pengaduan', 2, 3, 3, HasilScreening::COCOK, 'ok');

        $this->actingAs($this->verifikator)
            ->post(route('verifikator.klaim.putuskan', $klaim), ['keputusan' => 'Sesuai'])
            ->assertSessionHasNoErrors();
        $this->assertSame(3, $klaim->fresh()->keputusanTerbaru->bintang_disetujui);
    }

    public function test_beda_bintang_dengan_usulan_sistem_wajib_alasan_internal(): void
    {
        $klaim = $this->klaimDenganScreening(6, 'Keterlibatan Aktor Inovasi', 1, 3, 2, HasilScreening::TIDAK_COCOK, 'x');

        // Setujui 3 padahal sistem mengusulkan 2: alasan internal wajib
        $this->actingAs($this->verifikator)
            ->post(route('verifikator.klaim.putuskan', $klaim), ['keputusan' => 'Sesuai', 'bintang_disetujui' => 3])
            ->assertSessionHasErrors('alasan_beda_sistem');
        // Setujui 2 sesuai usulan sistem: hanya catatan untuk inovator yang wajib
        $this->actingAs($this->verifikator)
            ->post(route('verifikator.klaim.putuskan', $klaim), ['keputusan' => 'Sesuai', 'bintang_disetujui' => 2, 'catatan' => 'Melibatkan 5 aktor.'])
            ->assertSessionHasNoErrors();
    }

    public function test_label_keputusan_konsisten(): void
    {
        $this->assertSame('Disetujui', KlaimIndikator::labelKeputusan('Sesuai', 3, 3));
        $this->assertSame('Disetujui, disesuaikan ke ★1', KlaimIndikator::labelKeputusan('Sesuai', 1, 3));
        $this->assertSame('Ditolak (Tidak Sesuai)', KlaimIndikator::labelKeputusan('Tidak Sesuai'));
        $this->assertSame('Perlu Revisi', KlaimIndikator::labelKeputusan('Perlu Revisi'));
    }

    /* ---------------- antrean screening ---------------- */

    public function test_jalankan_ulang_screening_hanya_untuk_klaim_menunggu(): void
    {
        config(['screening.aktif' => true]);
        Queue::fake();
        $menunggu = $this->klaimDenganScreening(1, 'Regulasi Inovasi Daerah', 3, 3, 1, HasilScreening::TIDAK_COCOK, 'x', true);
        $this->klaimDenganScreening(18, 'Penyelesaian Layanan Pengaduan', 2, 3, 3, HasilScreening::COCOK, 'ok', false, 'Sesuai');

        $this->actingAs($this->verifikator)
            ->post(route('verifikator.inovasi.screening', $this->inovasi->id))
            ->assertSessionHas('success');

        Queue::assertPushed(ProcessOcrJob::class, 1);
        Queue::assertPushed(ProcessOcrJob::class, fn ($job) => $job->klaim->id === $menunggu->id && $job->queue === 'screening');
    }

    public function test_job_screening_memproses_dokumen_lalu_menilai(): void
    {
        config(['screening.aktif' => true, 'screening.gemini.versi_prompt' => 'v3']);
        [$ind, $par] = $this->buatIndikatorScreening(18, 'Penyelesaian Layanan Pengaduan', 2);
        $klaim = $this->buatKlaimScreening($this->inovasi, $ind, $par[3]);
        $baru = $this->buatDokumenScreening($klaim, 'eviden/baru.pdf');
        $sudah = $this->buatDokumenScreening($klaim, 'eviden/sudah.pdf');
        HasilEkstraksi::create(['id_dokumen' => $sudah->id, 'jalur' => HasilEkstraksi::JALUR_TEKS, 'status' => HasilEkstraksi::STATUS_SELESAI, 'versi_prompt' => 'v3', 'fakta' => ['jenis_dokumen' => 'lainnya']]);

        $diproses = [];
        $this->mock(ScreeningDokumenService::class, function ($m) use (&$diproses) {
            $m->shouldReceive('proses')->andReturnUsing(function ($d) use (&$diproses) {
                $diproses[] = $d->id;

                return new HasilEkstraksi;
            });
        });
        $this->mock(PenilaianBintangService::class, fn ($m) => $m->shouldReceive('nilai')->once()->andReturn(new HasilScreening));

        app()->call([new ProcessOcrJob($klaim), 'handle']);

        $this->assertSame([$baru->id], $diproses);
    }

    public function test_job_screening_ditunda_bila_gemini_penuh(): void
    {
        config(['screening.aktif' => true]);
        [$ind, $par] = $this->buatIndikatorScreening(18, 'Penyelesaian Layanan Pengaduan', 2);
        $klaim = $this->buatKlaimScreening($this->inovasi, $ind, $par[3]);
        $this->buatDokumenScreening($klaim, 'eviden/baru.pdf');

        $this->mock(ScreeningDokumenService::class, fn ($m) => $m->shouldReceive('proses')->andThrow(new GeminiSementaraException('penuh', 60)));
        $this->mock(PenilaianBintangService::class, fn ($m) => $m->shouldNotReceive('nilai'));

        $job = \Mockery::mock(ProcessOcrJob::class.'[release]', [$klaim]);
        $job->shouldReceive('release')->once()->with(60);
        app()->call([$job, 'handle']);
    }

    public function test_kirim_klaim_memakai_aturan_siap_kirim_dan_memicu_screening(): void
    {
        Queue::fake();
        [$ind, $par] = $this->buatIndikatorScreening(18, 'Penyelesaian Layanan Pengaduan', 2);
        $tanpaBintang = $this->buatKlaimScreening($this->inovasi, $ind, null, 'Menunggu Eviden');
        $this->buatDokumenScreening($tanpaBintang, 'eviden/a.pdf');
        $this->assertFalse(app(KlaimService::class)->cobaKirim($tanpaBintang));

        [$ind2, $par2] = $this->buatIndikatorScreening(19, 'Monitoring & Evaluasi Inovasi Daerah', 2);
        $siap = $this->buatKlaimScreening($this->inovasi, $ind2, $par2[2], 'Menunggu Eviden');
        $this->buatDokumenScreening($siap, 'eviden/b.pdf');
        $this->assertTrue(app(KlaimService::class)->cobaKirim($siap));
        $this->assertSame('Dalam Verifikasi', $siap->fresh()->status_klaim);
        Queue::assertPushed(ProcessOcrJob::class, 1);
    }

    /* ---------------- impor: parameter bervarian & unduhan macet ---------------- */

    public function test_parameter_ditemukan_walau_kolom_varian_berisi_daftar_json(): void
    {
        [$ind, $par] = $this->buatIndikatorScreening(16, 'Kemanfaatan Inovasi Daerah', 3, true);
        Parameter::whereIn('id', collect($par)->pluck('id'))->update(['varian' => json_encode(['Jumlah Penerima Manfaat', 'Efisiensi Belanja'])]);

        $this->assertSame($par[3]->id, KlaimService::parameterUntuk($ind->id, 3, 'Jumlah Penerima Manfaat'));
    }

    public function test_perintah_perbaiki_parameter_mengisi_bintang_klaim_impor(): void
    {
        [$ind, $par] = $this->buatIndikatorScreening(16, 'Kemanfaatan Inovasi Daerah', 3, true);
        Parameter::whereIn('id', collect($par)->pluck('id'))->update(['varian' => json_encode(['Jumlah Penerima Manfaat'])]);
        $klaim = $this->buatKlaimScreening($this->inovasi, $ind, null, 'Menunggu Eviden');
        $klaim->update(['varian_dipilih' => 'Jumlah Penerima Manfaat']);
        $impor = $this->imporLaporan();
        ImporBaris::forceCreate($this->barisImpor($impor, $ind->id, $klaim->id, 3, 'Jumlah Penerima Manfaat'));

        $this->artisan('impor:perbaiki-parameter', ['--impor' => $impor->id])->assertSuccessful();

        $this->assertSame($par[3]->id, $klaim->fresh()->id_parameter);
    }

    public function test_ulangi_bukti_mengambil_baris_yang_macet_menunggu(): void
    {
        Queue::fake();
        [$ind] = $this->buatIndikatorScreening(1, 'Regulasi Inovasi Daerah', 3, true);
        $impor = $this->imporLaporan();
        $baris = ImporBaris::forceCreate($this->barisImpor($impor, $ind->id, null, null, null) + ['dikonfirmasi' => true]);
        $macet = ImporBukti::forceCreate(['id_impor_baris' => $baris->id, 'url_bukti' => 'https://contoh.go.id/a.pdf', 'label_bukti' => 'Perda', 'status_unduh' => 'menunggu']);
        $baru = ImporBukti::forceCreate(['id_impor_baris' => $baris->id, 'url_bukti' => 'https://contoh.go.id/b.pdf', 'label_bukti' => 'SK', 'status_unduh' => 'menunggu']);
        ImporBukti::whereKey($macet->id)->update(['updated_at' => now()->subMinutes(30)]);

        $this->actingAs(User::find($this->inovasi->id_pengguna))
            ->post(route('inovator.impor-laporan.retry-bukti', $impor->id))
            ->assertSessionHas('success');

        Queue::assertPushed(UnduhBuktiLaporanJob::class, 1);
        $this->assertSame('menunggu', $baru->fresh()->status_unduh);
    }

    private function imporLaporan(): ImporLaporan
    {
        return ImporLaporan::forceCreate([
            'id_inovasi' => $this->inovasi->id,
            'id_pengguna' => $this->inovasi->id_pengguna,
            'nama_berkas' => 'laporan.pdf',
            'path_privat' => 'impor/laporan.pdf',
            'hash_sha256' => hash('sha256', microtime()),
            'status' => 'selesai',
        ]);
    }

    private function barisImpor(ImporLaporan $impor, int $indikatorId, ?int $klaimId, ?int $bintang, ?string $varian): array
    {
        static $nomor = 0;

        return [
            'id_impor' => $impor->id,
            'nomor_baris' => ++$nomor,
            'nama_indikator_laporan' => 'Indikator dari laporan',
            'status_pemetaan' => 'otomatis',
            'id_indikator_terpetakan' => $indikatorId,
            'id_klaim' => $klaimId,
            'bintang_terdeteksi' => $bintang,
            'varian_terdeteksi' => $varian,
        ];
    }
}
