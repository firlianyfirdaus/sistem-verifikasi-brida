<?php

namespace Tests\Feature\Screening;

use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * Dokumen panjang (RKPD 20 halaman, batas kirim 15): halaman yang menyebut nama inovasi
 * tidak boleh terbuang karena kalah jumlah kata umum "program"/"kegiatan".
 */
class PilihHalamanTest extends TestCase
{
    protected function pilih(array $halaman, array $kunci, int $maks, array $utama): array
    {
        $kode = 'import json,sys; sys.path.insert(0, sys.argv[1]); from ekstrak import pilih_halaman; '
            .'d=json.loads(sys.argv[2]); print(json.dumps(pilih_halaman(d["h"], d["k"], d["m"], d["u"])))';
        $hasil = Process::run([config('screening.python_bin', 'python'), '-c', $kode, base_path('scripts/ekstrak_dokumen'),
            json_encode(['h' => $halaman, 'k' => $kunci, 'm' => $maks, 'u' => $utama])]);
        $this->assertTrue($hasil->successful(), $hasil->errorOutput());

        return json_decode($hasil->output(), true);
    }

    public function test_halaman_yang_memuat_nama_inovasi_didahulukan(): void
    {
        $halaman = [];
        for ($i = 1; $i <= 20; $i++) {
            $halaman[] = ['halaman' => $i, 'teks' => str_repeat('program kegiatan rkpd ', $i === 18 ? 1 : 10)
                .($i === 18 ? ' Inovasi Genting anti perundungan' : '')];
        }

        $tanpaUtama = $this->pilih($halaman, ['Genting', 'program', 'kegiatan', 'rkpd'], 15, []);
        $denganUtama = $this->pilih($halaman, ['Genting', 'program', 'kegiatan', 'rkpd'], 15, ['Genting']);

        $this->assertNotContains(18, $tanpaUtama, 'Tanpa prioritas, halaman 18 terbuang (kasus RKPD 2026 Genting).');
        $this->assertContains(18, $denganUtama);
        $this->assertContains(1, $denganUtama, 'Halaman 1 (kop, tahun) selalu ikut.');
        $this->assertCount(15, $denganUtama);
    }
}
