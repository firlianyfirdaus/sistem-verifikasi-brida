<?php

namespace Tests\Feature\Screening;

use App\Models\HasilEkstraksi;
use App\Models\HasilScreening;
use App\Models\ImporLaporan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

class SkemaScreeningTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    public function test_relasi_hasil_ekstraksi_dan_screening_mengambil_baris_terbaru(): void
    {
        $inovasi = $this->buatInovasiScreening();
        [$indikator, $param] = $this->buatIndikatorScreening(1, 'Regulasi Inovasi Daerah', 3, true);
        $klaim = $this->buatKlaimScreening($inovasi, $indikator, $param[3]);
        $dok = $this->buatDokumenScreening($klaim, 'eviden/sk.pdf');

        HasilEkstraksi::create(['id_dokumen' => $dok->id, 'jalur' => 'teks_pdf', 'status' => 'gagal_ai']);
        HasilEkstraksi::create([
            'id_dokumen' => $dok->id, 'jalur' => 'teks_pdf', 'status' => 'selesai',
            'fakta' => ['jenis_dokumen' => 'perda'], 'tersamar' => ['nip' => 2],
        ]);

        HasilScreening::create(['id_klaim' => $klaim->id, 'status_screening' => HasilScreening::PERLU_TINJAU_MANUAL]);
        HasilScreening::create([
            'id_klaim' => $klaim->id, 'status_screening' => HasilScreening::COCOK,
            'bintang_klaim' => 3, 'bintang_sistem' => 3, 'poin_sistem' => 9,
            'aturan' => [['kode' => 'jenis', 'hasil' => 'lulus']],
        ]);

        $dok->refresh();
        $klaim->refresh();

        $this->assertSame('selesai', $dok->ekstraksiTerbaru->status);
        $this->assertSame(['jenis_dokumen' => 'perda'], $dok->ekstraksiTerbaru->fakta);
        $this->assertTrue($dok->ekstraksiTerbaru->berhasil());
        $this->assertCount(2, $dok->hasilEkstraksis);

        $this->assertSame(HasilScreening::COCOK, $klaim->screeningTerbaru->status_screening);
        $this->assertSame('Cocok', $klaim->screeningTerbaru->labelStatus());
        $this->assertSame('green', $klaim->screeningTerbaru->warnaStatus());
        $this->assertSame(9.0, $klaim->screeningTerbaru->poin_sistem);
        $this->assertCount(2, $klaim->hasilScreenings);
    }

    public function test_label_status_tidak_sesuai_ketentuan(): void
    {
        $h = new HasilScreening(['status_screening' => HasilScreening::TIDAK_SESUAI_KETENTUAN]);
        $this->assertSame('Tidak Sesuai dengan Ketentuan Indikator', $h->labelStatus());
        $this->assertSame(1, $h->prioritas());
    }

    public function test_impor_laporan_buktis_tidak_error_dan_status_membaca_dianggap_berjalan(): void
    {
        $inovasi = $this->buatInovasiScreening();
        $impor = ImporLaporan::create([
            'id_inovasi' => $inovasi->id,
            'id_pengguna' => $inovasi->id_pengguna,
            'nama_berkas' => 'laporan.pdf',
            'path_privat' => 'impor/laporan.pdf',
            'hash_sha256' => str_repeat('a', 64),
            'status' => 'membaca',
        ]);

        $this->assertTrue($impor->sedangBerjalan());
        $this->assertCount(0, $impor->buktis()->get());
    }
}
