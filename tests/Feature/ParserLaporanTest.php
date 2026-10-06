<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class ParserLaporanTest extends TestCase
{
    public function test_parser_mengembalikan_hasil_sesuai_aturan()
    {
        // 1. Generate PDF Sintetis
        Process::run('python tests/fixtures/generate_synthetic_pdf.py');

        // 2. Parse menggunakan script
        $path = base_path('tests/fixtures/sintetis.pdf');
        $scriptPath = base_path('scripts/impor_laporan/parse_laporan.py');
        
        $process = Process::run(['python', $scriptPath, $path]);
        $output = $process->output();
        $data = json_decode($output, true);
        
        $this->assertTrue($data['ok']);
        $this->assertCount(26, $data['baris']);
        $this->assertEquals(47, $data['jumlah_url_unik']);

        $tidakTersedia = 0;
        foreach ($data['baris'] as $baris) {
            if ($baris['informasi'] === 'Tidak Tersedia' || $baris['informasi'] === '-') {
                $tidakTersedia++;
            }
        }
        $this->assertEquals(6, $tidakTersedia);

        // Cari baris Alat Kerja (harusnya ada di baris 4)
        $alatKerja = collect($data['baris'])->firstWhere('nomor', 4);
        $this->assertEquals('Alat Kerja', $alatKerja['nama']);

        // Cari baris YouTube
        $youtube = collect($data['baris'])->firstWhere('nomor', 10);
        $this->assertCount(2, $youtube['bukti']); // ada gambar png di situ
        $this->assertEquals('Video Youtube', $youtube['bukti'][0]['label']);
        $this->assertEquals('https://youtube.com/watch?v=12345', $youtube['bukti'][0]['url']);
    }
}
