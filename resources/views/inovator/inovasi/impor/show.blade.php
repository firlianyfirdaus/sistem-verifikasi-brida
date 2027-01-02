@extends('layouts.app')

@section('title', 'Progres Impor Laporan')

@section('content')

<div class="space-y-6 pb-20">

    {{-- HEADER --}}
    <div class="flex items-center gap-4">
        <a href="{{ route('inovator.inovasi.show', $imporLaporan->id_inovasi) }}" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-200">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
        </a>
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Progres Unduhan Bukti</h1>
            <p class="mt-0.5 text-sm text-slate-500">Impor Laporan - {{ $imporLaporan->nama_berkas }}</p>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4" role="status">
            <p class="text-sm font-medium text-emerald-800">{{ session('success') }}</p>
        </div>
    @endif

    {{-- KARTU PROGRES --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-800">Status Unduhan Latar Belakang</h2>
                <p class="text-sm text-slate-500">Sistem sedang mengunduh bukti secara otomatis. Anda dapat meninggalkan halaman ini dan kembali lagi nanti.</p>
            </div>
            <div class="shrink-0 text-right">
                <div class="text-3xl font-bold text-[#8B2424]">{{ $selesaiBukti }}<span class="text-lg font-medium text-slate-500">/{{ $totalBukti }}</span></div>
                <div class="text-xs font-medium text-slate-600">Bukti Terunduh/Selesai</div>
            </div>
        </div>

        @php
            $progressPersen = $totalBukti > 0 ? round(($selesaiBukti / $totalBukti) * 100) : 0;
            $semuaSelesai = $selesaiBukti === $totalBukti;
            $adaYangBerhasil = ($statusCounts['berhasil'] ?? 0) > 0 || ($statusCounts['tautan_saja'] ?? 0) > 0;
            $adaGagal = (($statusCounts['gagal'] ?? 0) > 0) || (($statusCounts['perlu_login'] ?? 0) > 0);
        @endphp

        <div class="mt-4 flex flex-wrap gap-2 text-sm">
            <span class="inline-flex items-center rounded-md bg-green-50 px-2 py-1 font-medium text-green-700 ring-1 ring-inset ring-green-600/20">{{ $statusCounts['berhasil'] }} Berhasil</span>
            <span class="inline-flex items-center rounded-md bg-emerald-50 px-2 py-1 font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">{{ $statusCounts['tautan_saja'] }} Tautan Saja</span>
            <span class="inline-flex items-center rounded-md bg-orange-50 px-2 py-1 font-medium text-orange-700 ring-1 ring-inset ring-orange-600/20">{{ $statusCounts['perlu_login'] }} Perlu Login</span>
            <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-1 font-medium text-slate-700 ring-1 ring-inset ring-slate-600/20">{{ $statusCounts['duplikat'] ?? 0 }} Duplikat</span>
            <span class="inline-flex items-center rounded-md bg-red-50 px-2 py-1 font-medium text-red-700 ring-1 ring-inset ring-red-600/20">{{ $statusCounts['gagal'] }} Ditolak/Gagal</span>
            
            @if((($statusCounts['gagal'] ?? 0) > 0 || ($statusCounts['perlu_login'] ?? 0) > 0) && $semuaSelesai)
                <form action="{{ route('inovator.impor-laporan.retry-bukti', $imporLaporan->id) }}" method="POST" class="ml-auto">
                    @csrf
                    <button type="submit" class="inline-flex items-center rounded-md bg-blue-600 px-3 py-1 font-medium text-white shadow-sm hover:bg-blue-700">
                        Coba Lagi Semua yang Gagal
                    </button>
                </form>
            @endif
        </div>

        <div class="mt-5 h-3 w-full overflow-hidden rounded-full bg-slate-100">
            <div class="h-full {{ $semuaSelesai ? (($statusCounts['gagal'] ?? 0) > 0 ? 'bg-amber-500' : 'bg-green-500') : 'bg-[#8B2424]' }} transition-all duration-500" style="width: {{ $progressPersen }}%"></div>
        </div>

        <div class="mt-4 flex justify-between items-center text-sm">
            @if($semuaSelesai)
                @if(($statusCounts['gagal'] ?? 0) > 0)
                    @if($adaYangBerhasil || ($statusCounts['duplikat'] ?? 0) > 0)
                        <span class="font-medium text-amber-700 flex items-center gap-1">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            Selesai ({{ $statusCounts['gagal'] }} berkas ditolak/gagal)
                        </span>
                    @else
                        <span class="font-medium text-red-700 flex items-center gap-1">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            Semua Bukti Gagal Diunduh ({{ $statusCounts['gagal'] }} ditolak/gagal)
                        </span>
                    @endif
                @elseif(($statusCounts['perlu_login'] ?? 0) > 0)
                    <span class="font-medium text-orange-700 flex items-center gap-1">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Selesai ({{ $statusCounts['perlu_login'] }} perlu login)
                    </span>
                @else
                    <span class="font-medium text-green-700 flex items-center gap-1">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Selesai
                    </span>
                @endif
                <div class="flex gap-2">
                    <form action="{{ route('inovator.impor-laporan.destroy', $imporLaporan->id) }}" method="POST" data-konfirmasi="Berkas bukti hasil impor ini akan ikut dihapus." data-konfirmasi-judul="Hapus impor laporan?" data-konfirmasi-ya="Ya, hapus" data-bahaya>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded bg-red-100 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-200">Hapus Impor</button>
                    </form>
                    <a href="{{ route('inovator.inovasi.show', $imporLaporan->id_inovasi) }}" class="rounded bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-200">Kembali ke Inovasi</a>
                </div>
            @else
                <span class="font-medium text-blue-700 flex items-center gap-2">
                    <svg class="h-4 w-4 animate-spin text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    Sedang Diproses...
                </span>
                <div class="flex gap-2">
                    <form action="{{ route('inovator.impor-laporan.destroy', $imporLaporan->id) }}" method="POST" data-konfirmasi="Berkas bukti hasil impor ini akan ikut dihapus." data-konfirmasi-judul="Hapus impor laporan?" data-konfirmasi-ya="Ya, hapus" data-bahaya>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded bg-orange-100 px-3 py-1.5 text-sm font-medium text-orange-700 hover:bg-orange-200">Batalkan Impor</button>
                    </form>
                    <button onclick="window.location.reload()" class="rounded bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-200">Segarkan Halaman</button>
                </div>
            @endif
        </div>
    </div>

    {{-- DAFTAR BUKTI --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 bg-slate-50 px-6 py-4">
            <h3 class="text-sm font-semibold text-slate-800">Daftar Bukti Dukung</h3>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($buktis as $bukti)
                @php
                    $indikatorId = $bukti->baris->indikator->id ?? null;
                    $status = $bukti->status_unduh;
                    
                    $warna = match($status) {
                        'menunggu', 'mengunduh' => 'bg-blue-100 text-blue-700',
                        'berhasil' => 'bg-green-100 text-green-700',
                        'tautan_saja' => 'bg-emerald-100 text-emerald-700',
                        'duplikat' => 'bg-slate-100 text-slate-700',
                        'gagal', 'ditolak', 'perlu_login' => 'bg-red-100 text-red-700',
                        default => 'bg-slate-100 text-slate-700'
                    };
                    $labelStatus = match($status) {
                        'menunggu' => 'Menunggu',
                        'mengunduh' => 'Mengunduh...',
                        'berhasil' => 'Terunduh',
                        'tautan_saja' => 'Tautan Disimpan',
                        'duplikat' => 'Duplikat (Diabaikan)',
                        'gagal' => 'Gagal',
                        'ditolak' => 'Ditolak',
                        'perlu_login' => 'Perlu Login',
                        default => ucfirst($status)
                    };
                    $isGagal = in_array($status, ['gagal', 'ditolak', 'perlu_login']);
                    // Macet: masih menunggu/mengunduh lama sekali (job hilang), bisa diulang manual.
                    $isMacet = in_array($status, ['menunggu', 'mengunduh'])
                        && $bukti->updated_at?->lt(now()->subMinutes((int) config('impor_laporan.menit_macet', 10)));
                @endphp
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-6 hover:bg-slate-50">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $warna }}">
                                {{ $labelStatus }}
                            </span>
                            @if($isGagal)
                                <span class="text-xs text-red-600 font-medium">{{ $bukti->pesan }}</span>
                            @endif
                        </div>
                        <h4 class="text-sm font-medium text-slate-900">{{ $bukti->label_bukti }}</h4>
                        <div class="mt-1 text-xs text-slate-500">
                            Indikator: {{ $bukti->baris->indikator->nama ?? 'Tidak diketahui' }}
                        </div>
                        @if($bukti->url_bukti)
                            <a href="{{ $bukti->url_bukti }}" target="_blank" rel="noopener noreferrer" class="mt-1 text-[11px] text-blue-600 hover:underline break-all block">
                                {{ Str::limit($bukti->url_bukti, 100) }}
                            </a>
                        @endif
                    </div>
                    
                    @if(($isGagal || $isMacet) && $indikatorId)
                        <div class="shrink-0 flex flex-col gap-2 items-end">
                            <form action="{{ route('inovator.impor-laporan.retry-bukti', [$imporLaporan->id, $bukti->id]) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full inline-flex justify-center items-center rounded border border-blue-600 bg-white px-3 py-1 text-xs font-medium text-blue-600 shadow-sm hover:bg-blue-600 hover:text-white transition">
                                    Coba Lagi
                                </button>
                            </form>
                            <div>
                                <a href="{{ route('inovator.inovasi.klaim', [$imporLaporan->id_inovasi, $indikatorId]) }}" class="inline-flex items-center rounded border border-[#8B2424] bg-white px-3 py-1.5 text-xs font-medium text-[#8B2424] shadow-sm hover:bg-[#8B2424] hover:text-white transition">
                                    Unggah Manual
                                </a>
                                <div class="text-[10px] text-slate-500 text-right mt-0.5">ke halaman klaim</div>
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-6 text-center text-sm text-slate-500">
                    Tidak ada bukti yang diproses.
                </div>
            @endforelse
        </div>
    </div>
</div>

@if(!$semuaSelesai)
<script>
    setTimeout(() => {
        window.location.reload();
    }, 10000); // reload setiap 10 detik
</script>
@endif

@endsection
