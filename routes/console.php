<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

Artisan::command('impor:cleanup', function () {
    $batas = now()->subHours(config('impor_laporan.laporan_umur_jam', 24));
    $impors = \App\Models\ImporLaporan::where('created_at', '<', $batas)
        ->whereIn('status', ['menunggu_konfirmasi', 'gagal'])
        ->get();
        
    foreach ($impors as $impor) {
        if (\Illuminate\Support\Facades\Storage::disk(config('impor_laporan.disk_laporan', 'local'))->exists($impor->path_privat)) {
            \Illuminate\Support\Facades\Storage::disk(config('impor_laporan.disk_laporan', 'local'))->delete($impor->path_privat);
        }
        $impor->delete();
    }
})->purpose('Membersihkan laporan impor yang tertunda atau gagal lebih dari 24 jam');

Schedule::command('impor:cleanup')->daily();
