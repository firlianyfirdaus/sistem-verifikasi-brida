<?php

namespace App\Services;

use App\Jobs\ProcessOcrJob;
use App\Models\HasilScreening;
use App\Models\KlaimIndikator;
use Illuminate\Support\Facades\DB;

/**
 * Membaca antrean screening tanpa menjalankannya: klaim mana yang masih menunggu diproses
 * worker, dan jejak hasil screening terbaru. Dipakai halaman verifikator untuk menampilkan
 * "Sedang diproses" dan memperbarui hasil tanpa muat ulang manual.
 */
class AntreanScreeningService
{
    /**
     * ID klaim (dari $idKlaim) yang masih punya tugas ProcessOcrJob di antrean screening.
     * Null bila antrean tidak dapat dibaca (driver selain database), sehingga tampilan
     * kembali ke perilaku lama.
     *
     * @param  iterable<int>  $idKlaim
     * @return array<int>|null
     */
    public function klaimMenunggu(iterable $idKlaim): ?array
    {
        $dicari = [];
        foreach ($idKlaim as $id) {
            if ((int) $id > 0) {
                $dicari[(int) $id] = true;
            }
        }
        if ($dicari === []) {
            return [];
        }

        $koneksi = config('queue.default');
        if (config("queue.connections.{$koneksi}.driver") !== 'database') {
            return null;
        }

        try {
            $muatan = DB::connection(config("queue.connections.{$koneksi}.connection"))
                ->table(config("queue.connections.{$koneksi}.table", 'jobs'))
                ->where('queue', config('screening.antrean', 'screening'))
                ->pluck('payload');
        } catch (\Throwable) {
            return null;
        }

        $pola = '/"'.preg_quote(KlaimIndikator::class, '/').'";s:2:"id";i:(\d+);/';
        $hasil = [];
        foreach ($muatan as $p) {
            $data = json_decode((string) $p, true);
            if (($data['data']['commandName'] ?? null) !== ProcessOcrJob::class) {
                continue;
            }
            if (preg_match($pola, (string) ($data['data']['command'] ?? ''), $m) && isset($dicari[(int) $m[1]])) {
                $hasil[(int) $m[1]] = true;
            }
        }

        $ids = array_keys($hasil);
        sort($ids);

        return $ids;
    }

    /**
     * Status ringkas untuk sekumpulan klaim: yang masih menunggu dan ID hasil screening
     * terbaru per klaim (berubah setiap kali worker menyimpan hasil baru).
     *
     * @param  array<int>  $idKlaim
     * @return array{menunggu: array<int>, antrean_terbaca: bool, terbaru: array<string, int|null>}
     */
    public function status(array $idKlaim): array
    {
        $menunggu = $this->klaimMenunggu($idKlaim);

        $terbaru = array_fill_keys(array_map('strval', $idKlaim), null);
        if ($idKlaim !== []) {
            HasilScreening::query()
                ->whereIn('id_klaim', $idKlaim)
                ->selectRaw('id_klaim, max(id) as terakhir')
                ->groupBy('id_klaim')
                ->get()
                ->each(function ($r) use (&$terbaru) {
                    $terbaru[(string) $r->id_klaim] = (int) $r->terakhir;
                });
        }

        return [
            'menunggu' => $menunggu ?? [],
            'antrean_terbaca' => $menunggu !== null,
            'terbaru' => $terbaru,
        ];
    }
}
