<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Tahap 3B: pemanggilan Gemini untuk MENGEKSTRAK fakta dari satu dokumen bukti.
 *
 * - Gemini tidak memberi bintang; bintang dihitung aturan sistem (PenilaianBintangService).
 * - Keluaran dipaksa JSON sesuai skema (responseSchema), temperature 0.
 * - Pembatas laju per menit/hari sesuai kuota (config screening.gemini.rpm/rpd).
 * - Isi dokumen dan API key TIDAK pernah ditulis ke log.
 *
 * Hasil selalu berupa array:
 *   ok, fakta, token_masuk, token_keluar, model, kode, galat, tunggu_detik
 * kode: null (berhasil) | tanpa_key | batas_laju | sementara | ditolak | json_invalid | gagal
 */
class GeminiService
{
    public const KUNCI_LIMIT_MENIT = 'gemini-menit';
    public const KUNCI_LIMIT_HARI = 'gemini-hari';

    /** Jenis dokumen yang boleh dipilih model. */
    public const JENIS_DOKUMEN = [
        'perda', 'perkada', 'sk_kepala_daerah', 'sk_kepala_perangkat_daerah', 'surat_tugas',
        'dokumen_anggaran', 'rkpd', 'sop', 'mou_pks', 'surat_pernyataan_replikasi', 'laporan_monev',
        'laporan_skm', 'buku_pedoman', 'daftar_hadir', 'undangan', 'daftar_penerima_manfaat',
        'tangkapan_layar', 'foto', 'berita', 'laporan_kegiatan', 'sertifikat', 'lainnya',
    ];

    /**
     * Versi prompt yang dicatat per indikator: versi template (config screening.gemini.versi_prompt)
     * ditambah versi daftar fakta indikator bila ada, mis. "v3+f2". Dokumen yang tersimpan dengan
     * versi lain dianggap perlu diekstrak ulang.
     */
    public static function versiPrompt(?int $nomorIndikator): string
    {
        $dasar = (string) config('screening.gemini.versi_prompt', 'v1');
        $fakta = $nomorIndikator ? config("screening_indikator.{$nomorIndikator}.versi_fakta") : null;

        return $fakta ? "{$dasar}+{$fakta}" : $dasar;
    }

    public function aktif(): bool
    {
        return (bool) config('screening.aktif') && filled(config('screening.gemini.api_key'));
    }

    /**
     * Susun prompt dari template resources/prompts/screening/{versi}.txt.
     *
     * @param  array{nama_inovasi:string, nama_lain?:?string, opd:string, tahun_ukur:int, nomor_indikator:int, nama_indikator:string, slot:?string}  $konteks
     */
    public function susunPrompt(array $konteks, ?string $isiDokumen): string
    {
        $versi = config('screening.gemini.versi_prompt', 'v1');
        $template = file_get_contents(resource_path("prompts/screening/{$versi}.txt"));

        $fakta = config('screening_indikator.'.$konteks['nomor_indikator'].'.fakta', []);
        $daftar = collect($fakta)->map(fn ($ket, $kunci) => "- {$kunci}: {$ket}")->implode("\n") ?: '- (tidak ada fakta khusus)';
        $tahun = (int) $konteks['tahun_ukur'];

        return strtr($template, [
            '{{nama_inovasi}}' => $konteks['nama_inovasi'],
            '{{nama_lain}}' => $konteks['nama_lain'] ?? '' ?: '-',
            '{{opd}}' => $konteks['opd'] ?: '-',
            '{{tahun_ukur}}' => (string) $tahun,
            '{{tahun_t1}}' => (string) ($tahun - 1),
            '{{tahun_t2}}' => (string) ($tahun - 2),
            '{{nomor_indikator}}' => (string) $konteks['nomor_indikator'],
            '{{nama_indikator}}' => $konteks['nama_indikator'],
            '{{slot}}' => $konteks['slot'] ?: '-',
            '{{daftar_fakta}}' => $daftar,
            '{{isi_dokumen}}' => $isiDokumen ?? '(Dokumen terlampir sebagai berkas gambar/PDF. Baca langsung dari berkas.)',
        ]);
    }

    /**
     * Kirim prompt (dan opsional satu berkas) lalu kembalikan fakta terstruktur.
     */
    public function ekstrakFakta(string $prompt, ?string $pathBerkas = null, ?string $mime = null): array
    {
        $model = (string) config('screening.gemini.model');
        $dasar = ['ok' => false, 'fakta' => null, 'token_masuk' => null, 'token_keluar' => null, 'model' => $model, 'kode' => null, 'galat' => null, 'tunggu_detik' => null];

        if (! $this->aktif()) {
            return array_merge($dasar, ['kode' => 'tanpa_key', 'galat' => 'GEMINI_API_KEY belum diisi atau screening dinonaktifkan.']);
        }

        if ($batas = $this->cekBatasLaju()) {
            return array_merge($dasar, $batas);
        }

        $parts = [['text' => $prompt]];
        if ($pathBerkas !== null) {
            $maks = (int) config('screening.gemini.maks_berkas_utuh_mb', 15) * 1024 * 1024;
            if (! is_file($pathBerkas) || filesize($pathBerkas) > $maks) {
                return array_merge($dasar, ['kode' => 'gagal', 'galat' => 'Berkas tidak ada atau melebihi batas ukuran kirim.']);
            }
            $parts[] = ['inline_data' => ['mime_type' => $mime ?: 'application/octet-stream', 'data' => base64_encode(file_get_contents($pathBerkas))]];
        }

        $hasil = $this->kirim($model, $parts, 'lama');
        if (($hasil['kode'] ?? null) === 'format_ditolak') {
            // Server tidak mengenal responseMimeType/responseSchema: coba format responseFormat.
            $hasil = $this->kirim($model, $parts, 'baru');
        }
        if (($hasil['kode'] ?? null) === 'json_invalid') {
            $hasil = $this->kirim($model, $parts, $hasil['format'] ?? 'lama'); // satu kali coba ulang
        }
        unset($hasil['format']);

        return array_merge($dasar, $hasil);
    }

    /** Skema JSON keluaran (subset OpenAPI yang didukung Gemini). */
    public static function skema(bool $hurufKecil = false): array
    {
        $t = fn (string $tipe) => $hurufKecil ? strtolower($tipe) : $tipe;
        $string = fn () => ['type' => $t('STRING')];

        return [
            'type' => $t('OBJECT'),
            'properties' => [
                'jenis_dokumen' => ['type' => $t('STRING'), 'enum' => self::JENIS_DOKUMEN],
                'nomor_dokumen' => $string(),
                'tahun_dokumen' => ['type' => $t('INTEGER')],
                'tanggal_dokumen' => $string(),
                'penetap_jabatan' => $string(),
                'penetap_tingkat' => ['type' => $t('STRING'), 'enum' => ['kepala_daerah', 'kepala_perangkat_daerah', 'lainnya', 'tidak_ada']],
                'instansi_penerbit' => $string(),
                'nama_inovasi_ditemukan' => ['type' => $t('BOOLEAN')],
                // Prompt v4: tulisan tambahan penyusun berkas dan letak nama inovasi (ya | tidak).
                'ada_tambahan_penyusun' => $string(),
                'nama_inovasi_di_isi_resmi' => $string(),
                'fakta_indikator' => [
                    'type' => $t('ARRAY'),
                    'items' => [
                        'type' => $t('OBJECT'),
                        'properties' => ['kunci' => $string(), 'nilai' => $string()],
                        'required' => ['kunci', 'nilai'],
                    ],
                ],
                'kutipan' => [
                    'type' => $t('ARRAY'),
                    'items' => [
                        'type' => $t('OBJECT'),
                        'properties' => ['fakta' => $string(), 'teks' => $string(), 'halaman' => ['type' => $t('INTEGER')]],
                        'required' => ['fakta', 'teks', 'halaman'],
                    ],
                ],
                'keyakinan' => ['type' => $t('NUMBER')],
                'catatan' => $string(),
            ],
            'required' => ['jenis_dokumen', 'nama_inovasi_ditemukan', 'fakta_indikator', 'kutipan', 'keyakinan'],
        ];
    }

    protected function kirim(string $model, array $parts, string $format): array
    {
        $konfigurasi = ['temperature' => 0, 'maxOutputTokens' => (int) config('screening.gemini.maks_token_keluar', 1500)];
        if ($format === 'lama') {
            $konfigurasi += ['responseMimeType' => 'application/json', 'responseSchema' => self::skema()];
        } else {
            $konfigurasi += ['responseFormat' => ['text' => ['mimeType' => 'application/json', 'schema' => self::skema(true)]]];
        }

        $url = rtrim((string) config('screening.gemini.endpoint'), '/')."/models/{$model}:generateContent";

        try {
            $respon = Http::withHeaders(['x-goog-api-key' => (string) config('screening.gemini.api_key')])
                ->acceptJson()
                ->timeout((int) config('screening.gemini.timeout', 90))
                ->post($url, ['contents' => [['role' => 'user', 'parts' => $parts]], 'generationConfig' => $konfigurasi]);
        } catch (ConnectionException $e) {
            return ['kode' => 'sementara', 'galat' => 'Koneksi ke Gemini gagal: '.$this->ringkas($e->getMessage()), 'tunggu_detik' => 30];
        }

        $this->catatPemakaian();

        if ($respon->status() === 429 || $respon->status() >= 500) {
            return ['kode' => 'sementara', 'galat' => "Gemini HTTP {$respon->status()}: ".$this->pesanGalat($respon->json()), 'tunggu_detik' => 60];
        }
        if ($respon->status() === 400 && $format === 'lama' && str_contains(strtolower($this->pesanGalat($respon->json())), 'unknown name')) {
            return ['kode' => 'format_ditolak', 'galat' => $this->pesanGalat($respon->json())];
        }
        if (! $respon->successful()) {
            return ['kode' => 'ditolak', 'galat' => "Gemini HTTP {$respon->status()}: ".$this->pesanGalat($respon->json())];
        }

        $json = $respon->json();
        $teks = collect(data_get($json, 'candidates.0.content.parts', []))->pluck('text')->filter()->implode('');
        $fakta = json_decode($this->buangPagar($teks), true);
        $token = ['token_masuk' => data_get($json, 'usageMetadata.promptTokenCount'), 'token_keluar' => data_get($json, 'usageMetadata.candidatesTokenCount')];

        if (! is_array($fakta) || ! array_key_exists('jenis_dokumen', $fakta) || ! array_key_exists('fakta_indikator', $fakta)) {
            $alasan = data_get($json, 'candidates.0.finishReason') ?: 'keluaran bukan JSON sesuai skema';

            return $token + ['kode' => 'json_invalid', 'galat' => "Jawaban Gemini tidak valid ({$alasan}).", 'format' => $format];
        }

        return $token + ['ok' => true, 'fakta' => $this->rapikan($fakta)];
    }

    /** Ubah fakta_indikator [{kunci, nilai}] menjadi peta kunci => nilai, buang nilai kosong. */
    protected function rapikan(array $fakta): array
    {
        $peta = [];
        foreach ($fakta['fakta_indikator'] ?? [] as $item) {
            $kunci = trim((string) ($item['kunci'] ?? ''));
            $nilai = trim((string) ($item['nilai'] ?? ''));
            if ($kunci !== '' && $nilai !== '') {
                $peta[$kunci] = $nilai;
            }
        }
        $fakta['fakta_indikator'] = $peta;
        $fakta['keyakinan'] = max(0.0, min(1.0, (float) ($fakta['keyakinan'] ?? 0)));
        // Skema tidak mengizinkan null untuk angka; model memakai 0 untuk 'tidak diketahui'.
        $tahun = (int) ($fakta['tahun_dokumen'] ?? 0);
        $fakta['tahun_dokumen'] = $tahun >= 1990 && $tahun <= 2100 ? $tahun : null;
        $fakta['kutipan'] = array_values(array_filter($fakta['kutipan'] ?? [], fn ($k) => filled($k['teks'] ?? null)));

        return $fakta;
    }

    protected function cekBatasLaju(): ?array
    {
        $rpm = max(1, (int) config('screening.gemini.rpm', 15));
        $rpd = max(1, (int) config('screening.gemini.rpd', 500));

        if (RateLimiter::tooManyAttempts(self::KUNCI_LIMIT_HARI, $rpd)) {
            return ['kode' => 'batas_laju', 'galat' => "Kuota harian Gemini ({$rpd} permintaan) habis.", 'tunggu_detik' => RateLimiter::availableIn(self::KUNCI_LIMIT_HARI)];
        }
        if (RateLimiter::tooManyAttempts(self::KUNCI_LIMIT_MENIT, $rpm)) {
            return ['kode' => 'batas_laju', 'galat' => "Batas {$rpm} permintaan per menit tercapai.", 'tunggu_detik' => RateLimiter::availableIn(self::KUNCI_LIMIT_MENIT)];
        }

        return null;
    }

    protected function catatPemakaian(): void
    {
        RateLimiter::hit(self::KUNCI_LIMIT_MENIT, 60);
        RateLimiter::hit(self::KUNCI_LIMIT_HARI, 86400);
    }

    protected function pesanGalat($json): string
    {
        return $this->ringkas((string) (data_get($json, 'error.message') ?? 'tanpa pesan'));
    }

    protected function ringkas(string $pesan): string
    {
        // Jangan sampai API key ikut tercatat bila muncul di pesan galat.
        $key = (string) config('screening.gemini.api_key');
        if ($key !== '') {
            $pesan = str_replace($key, '***', $pesan);
        }

        return mb_substr($pesan, 0, 300);
    }

    protected function buangPagar(string $teks): string
    {
        $teks = trim($teks);
        if (str_starts_with($teks, '```')) {
            $teks = preg_replace('/^```(?:json)?\s*|\s*```$/', '', $teks);
        }

        return (string) $teks;
    }
}
