<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Parameter;
use Database\Seeders\IndikatorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Master data mengikuti Lampiran II Surat Kemendagri 400.10.11/1887/BSKDN (29 April 2026).
 */
class MasterBskdn2026Test extends TestCase
{
    use RefreshDatabase;

    protected function param(int $nomor, int $bintang): Parameter
    {
        return Parameter::whereHas('indikator', fn ($q) => $q->where('nomor_urut', $nomor))
            ->where('level_bintang', $bintang)->firstOrFail();
    }

    protected function slot(Parameter $p): array
    {
        return is_string($p->slot_eviden) ? json_decode($p->slot_eviden, true) : ($p->slot_eviden ?? []);
    }

    protected function varian(Parameter $p): array
    {
        return json_decode((string) $p->varian, true) ?: [];
    }

    public function test_seeder_memuat_daftar_wajib_dan_kriteria_bskdn_2026(): void
    {
        $this->seed(IndikatorSeeder::class);

        $wajib = Indikator::where('wajib', true)->orderBy('nomor_urut')->pluck('nomor_urut')->all();
        $this->assertSame([1, 2, 16, 17, 20], $wajib, 'Regulasi, SDM, Kemanfaatan, Kecepatan, Video');

        $this->assertSame('Peraturan Daerah', $this->param(1, 3)->kriteria_teks);
        $this->assertSame('Peraturan Kepala Daerah', $this->param(1, 2)->kriteria_teks);
        $this->assertStringContainsString('atas nama Kepala Daerah', $this->param(1, 1)->kriteria_teks);
        $this->assertStringContainsString('dua tahun berturut-turut', $this->param(3, 2)->kriteria_teks);
        $this->assertStringContainsString('Dalam 3 tahun (T-2, T-1, T-0)', $this->param(4, 1)->kriteria_teks);
        $this->assertStringNotContainsString('FGD', $this->param(4, 1)->kriteria_teks);
        $this->assertSame('Inovasi melibatkan 5 Aktor atau lebih', $this->param(6, 3)->kriteria_teks);
        $this->assertSame('Inovasi melibatkan 2 Perangkat Daerah', $this->param(8, 1)->kriteria_teks);
        $this->assertSame('≥ 91%', $this->param(18, 3)->kriteria_teks);
        $this->assertStringStartsWith('501 Orang atau lebih', $this->param(16, 3)->kriteria_teks);

        foreach ([1, 2, 3] as $b) {
            $kode = array_column($this->slot($this->param(4, $b)), 'kode');
            $this->assertContains('bimtek_sertifikat', $kode, "Bimtek bintang {$b} punya slot sertifikat");
            $this->assertArrayHasKey('Dampak', $this->varian($this->param(16, $b)));
        }
        $sertifikat = collect($this->slot($this->param(4, 3)))->firstWhere('kode', 'bimtek_sertifikat');
        $this->assertSame(0, $sertifikat['min'], 'Sertifikat cukup satu untuk seluruh kegiatan, tidak per slot');
    }

    public function test_seeder_dijalankan_dua_kali_tidak_menggandakan_dan_memperbarui_nilai_lama(): void
    {
        $this->seed(IndikatorSeeder::class);
        Indikator::where('nomor_urut', 8)->update(['wajib' => true]);
        $this->param(6, 3)->update(['kriteria_teks' => 'Inovasi melibatkan lebih dari 5 aktor']);

        $this->seed(IndikatorSeeder::class);

        $this->assertSame(20, Indikator::count());
        $this->assertSame(60, Parameter::count());
        $this->assertFalse((bool) Indikator::where('nomor_urut', 8)->value('wajib'));
        $this->assertSame('Inovasi melibatkan 5 Aktor atau lebih', $this->param(6, 3)->kriteria_teks);
    }

    /** Kembalikan DB ke nilai bawaan sebelum BSKDN 2026 (seperti DB lokal yang sudah dipakai). */
    protected function kembalikanKeNilaiLama(): void
    {
        foreach ([1 => true, 2 => false, 3 => true, 8 => true, 16 => true, 17 => false, 20 => true] as $n => $w) {
            Indikator::where('nomor_urut', $n)->update(['wajib' => $w]);
        }
        Indikator::where('nomor_urut', 2)->update(['definisi_operasional' => 'Jumlah SDM yang mengelola inovasi (tahun terakhir).']);
        $this->param(1, 1)->update(['kriteria_teks' => 'SK Kepala Perangkat Daerah']);
        $this->param(18, 3)->update(['kriteria_teks' => '≥ 86%']);
        $this->param(6, 3)->update(['kriteria_teks' => 'Kriteria kustom admin']);

        foreach ([1, 2, 3] as $b) {
            $p = $this->param(4, $b);
            $lama = array_values(array_filter($this->slot($p), fn ($s) => $s['kode'] !== 'bimtek_sertifikat'));
            $lama = array_map(fn ($s) => ['label' => str_replace('SK Kegiatan/Surat Tugas Kegiatan', 'SK/ST Kegiatan', $s['label'])] + $s, $lama);
            $p->update(['slot_eviden' => $lama]);

            $q = $this->param(16, $b);
            $v = $this->varian($q);
            unset($v['Dampak']);
            $q->update(['varian' => json_encode($v)]);
        }
    }

    public function test_sinkron_mengubah_nilai_lama_melewati_ubahan_admin_dan_idempoten(): void
    {
        $this->seed(IndikatorSeeder::class);
        $this->kembalikanKeNilaiLama();

        $this->artisan('master:sinkron-aturan-2026 --dry-run')
            ->expectsOutputToContain('[PERLU DISINKRONKAN] Indikator 2 wajib')
            ->expectsOutputToContain('[DILEWATI - DIUBAH ADMIN] Indikator 6 bintang 3 kriteria')
            ->assertExitCode(0);
        $this->assertFalse((bool) Indikator::where('nomor_urut', 2)->value('wajib'), 'dry-run tidak mengubah data');

        $this->artisan('master:sinkron-aturan-2026')->assertExitCode(0);

        $this->assertSame([1, 2, 16, 17, 20], Indikator::where('wajib', true)->orderBy('nomor_urut')->pluck('nomor_urut')->all());
        $this->assertStringContainsString('peran masing-masing', Indikator::where('nomor_urut', 2)->value('definisi_operasional'));
        $this->assertStringContainsString('atas nama Kepala Daerah', $this->param(1, 1)->kriteria_teks);
        $this->assertSame('≥ 91%', $this->param(18, 3)->kriteria_teks);
        $this->assertSame('Kriteria kustom admin', $this->param(6, 3)->kriteria_teks, 'ubahan admin tidak ditimpa');
        foreach ([1, 2, 3] as $b) {
            $this->assertContains('bimtek_sertifikat', array_column($this->slot($this->param(4, $b)), 'kode'));
            $this->assertArrayHasKey('Dampak', $this->varian($this->param(16, $b)));
            $this->assertCount(6, $this->varian($this->param(16, $b)));
        }

        $sebelum = Parameter::orderBy('id')->get(['kriteria_teks', 'slot_eviden', 'varian'])->toArray();
        $this->artisan('master:sinkron-aturan-2026')
            ->expectsOutputToContain('Master BSKDN 2026 diperbarui: 0')
            ->assertExitCode(0);
        $this->assertSame($sebelum, Parameter::orderBy('id')->get(['kriteria_teks', 'slot_eviden', 'varian'])->toArray());
    }
}
