<?php

namespace Tests\Feature;

use App\Models\Parameter;
use App\Services\SlotEvidenService;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * Label bukti yang terpotong pindah halaman pada laporan BSKDN (kasus nyata: indikator
 * Kemudahan Informasi Layanan, label "Hotline" jatuh di halaman berikut dan kotak tautan
 * di halaman lanjutan bergeser).
 */
class LabelBuktiLintasHalamanTest extends TestCase
{
    private function parse(): array
    {
        // Berkas uji sudah ada di repositori; dibuat dari tests/fixtures/generate_laporan_lintas_halaman.py.
        $hasil = Process::run(['python', base_path('scripts/impor_laporan/parse_laporan.py'), base_path('tests/fixtures/laporan_lintas_halaman.pdf')]);

        $data = json_decode($hasil->output(), true);
        $this->assertTrue($data['ok'] ?? false, $hasil->errorOutput());

        return $data;
    }

    public function test_label_terpotong_pindah_halaman_disambung_dan_dipasangkan_benar(): void
    {
        $data = $this->parse();
        $baris = collect($data['baris'])->keyBy('nomor');

        $bukti = collect($baris[11]['bukti'])->mapWithKeys(fn ($b) => [basename($b['url']) => $b['label']]);
        $this->assertSame('Kemudahan Informasi Layanan melalui metode Media Sosial', $bukti['medsos.pdf']);
        $this->assertSame('Kemudahan Informasi Layanan melalui metode Hotline', $bukti['hotline.pdf']);
        $this->assertSame('Kemudahan Informasi Layanan melalui metode Manual', $bukti['manual.pdf']);
        $this->assertSame('', $baris[11]['teks_tanpa_tautan']);

        // Baris lain tidak terpengaruh.
        $this->assertSame('SK Pelaksana Inovasi', $baris[10]['bukti'][0]['label']);
        $this->assertSame('Rekap Pengaduan', $baris[12]['bukti'][0]['label']);
        $this->assertSame(5, $data['jumlah_url_unik']);
    }

    public function test_tiga_metode_media_masuk_tiga_slot_berbeda(): void
    {
        $parameter = new Parameter;
        $parameter->slot_eviden = [
            ['kode' => 'media_tatapmuka', 'label' => 'Tatap Muka', 'format' => ['pdf'], 'min' => 0],
            ['kode' => 'media_hotline', 'label' => 'Hotline', 'format' => ['pdf'], 'min' => 0],
            ['kode' => 'media_medsos', 'label' => 'Media Sosial', 'format' => ['pdf'], 'min' => 0],
            ['kode' => 'media_daring', 'label' => 'Layanan Daring', 'format' => ['pdf'], 'min' => 0],
        ];

        $this->assertSame('media_medsos', SlotEvidenService::tentukanSlot($parameter, 'Kemudahan Informasi Layanan melalui metode Media Sosial'));
        $this->assertSame('media_hotline', SlotEvidenService::tentukanSlot($parameter, 'Kemudahan Informasi Layanan melalui metode Hotline'));
        $this->assertSame('media_tatapmuka', SlotEvidenService::tentukanSlot($parameter, 'Kemudahan Informasi Layanan melalui metode Manual'));
    }

    public function test_judul_kolom_indikator_sid_terlipat_dua_baris_tetap_terbaca(): void
    {
        // Format laporan lama (mis. 2023): "SID" turun ke baris kedua judul kolom.
        $hasil = Process::run(['python', base_path('scripts/impor_laporan/parse_laporan.py'), base_path('tests/fixtures/laporan_format_lama.pdf')]);
        $data = json_decode($hasil->output(), true);

        $this->assertTrue($data['ok'] ?? false, $hasil->output().$hasil->errorOutput());
        $this->assertCount(2, $data['baris']);
        $this->assertSame('Regulasi Inovasi Daerah', $data['baris'][0]['nama']);
        $this->assertSame('Lebih dari 30', $data['baris'][1]['informasi']);
        $this->assertSame('SK TIM PENGELOLA', $data['baris'][1]['bukti'][0]['label']);
        $this->assertSame('Kabupaten Contoh', $data['header']['pemda']);
    }
}
