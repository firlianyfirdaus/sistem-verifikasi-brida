@extends('layouts.app')

@section('title', 'Dashboard - Sistem Verifikator Dokumen BRIDA')

@section('content')

@if(Auth::user()->hasRole('Inovator'))
    <div class="space-y-6">

        {{-- =====================================================
            PAGE HEADER
        ====================================================== --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900">Dashboard Inovator</h1>
                <p class="mt-1 text-sm text-slate-500">Selamat datang, {{ Auth::user()->name }}. Kelola dan pantau progres verifikasi inovasi Anda.</p>
            </div>
            
            <a href="{{ route('inovator.inovasi.create') }}" class="inline-flex items-center justify-center rounded-lg bg-[#C62828] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#8E1B1B] transition shadow-sm">
                + Tambah Inovasi
            </a>
        </div>

        @if($inovasis->isEmpty())
            {{-- KEADAAN KOSONG (EMPTY STATE) --}}
            <div class="flex flex-col items-center justify-center rounded-xl border border-slate-200 bg-white py-20 px-4 text-center shadow-sm">
                <svg class="h-16 w-16 text-slate-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                <h3 class="text-lg font-medium text-slate-900">Belum ada inovasi</h3>
                <p class="mt-1 text-sm text-slate-500">Mulai dengan menambah inovasi pertama Anda dari OPD.</p>
                <a href="{{ route('inovator.inovasi.create') }}" class="mt-6 inline-flex items-center justify-center rounded-lg bg-[#8B2424] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#701C1C]">
                    + Tambah Inovasi
                </a>
            </div>
        @else

            {{-- =====================================================
                SUMMARY CARDS (KLAIM)
            ====================================================== --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {{-- Sedang Diperiksa --}}
                <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-5 cursor-pointer hover:bg-blue-50 transition">
                    <p class="text-sm font-medium text-blue-700">Sedang Diperiksa</p>
                    <p class="mt-2 text-3xl font-bold text-blue-900">{{ $countSedangDiperiksa }}</p>
                    <p class="mt-1 text-xs text-blue-600">Total klaim menunggu proses</p>
                </div>

                {{-- Sesuai --}}
                <div class="rounded-xl border border-green-200 bg-green-50/50 p-5 cursor-pointer hover:bg-green-50 transition">
                    <p class="text-sm font-medium text-green-700">Disetujui</p>
                    <p class="mt-2 text-3xl font-bold text-green-900">{{ $countSesuai }}</p>
                    <p class="mt-1 text-xs text-green-600">Total klaim disetujui</p>
                </div>

                {{-- Tidak Sesuai --}}
                <div class="rounded-xl border border-red-200 bg-red-50/50 p-5 cursor-pointer hover:bg-red-50 transition">
                    <p class="text-sm font-medium text-red-700">Ditolak</p>
                    <p class="mt-2 text-3xl font-bold text-red-900">{{ $countTidakSesuai }}</p>
                    <p class="mt-1 text-xs text-red-600">Total klaim ditolak</p>
                </div>

                {{-- Perlu Revisi --}}
                <div class="rounded-xl border border-orange-200 bg-orange-50/50 p-5 cursor-pointer hover:bg-orange-50 transition">
                    <p class="text-sm font-medium text-orange-700">Perlu Revisi</p>
                    <p class="mt-2 text-3xl font-bold text-orange-900">{{ $countPerluRevisi }}</p>
                    <p class="mt-1 text-xs text-orange-600">Total klaim perlu perbaikan</p>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                
                {{-- KIRI: PERLU TINDAKAN & INOVASI SAYA --}}
                <div class="xl:col-span-2 space-y-6">
                    
                    {{-- PANEL PERLU TINDAKAN --}}
                    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                        <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
                            <h2 class="text-base font-semibold text-slate-800">Perlu Tindakan</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Klaim yang membutuhkan unggahan lanjutan atau perbaikan.</p>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @forelse($perluTindakan as $klaim)
                                @php
                                    $indikator = $klaim->indikator ?? $klaim->parameter?->indikator;
                                    $bintangLabel = $klaim->parameter ? 'Bintang ' . $klaim->parameter->level_bintang : 'Bintang Belum Dipilih';
                                @endphp
                                <div class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 transition hover:bg-slate-50/50">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">{{ $klaim->inovasi->nama_inovasi }}</p>
                                        <p class="text-sm text-slate-600">{{ $indikator?->nama ?? 'Indikator' }} ({{ $bintangLabel }})</p>
                                        @if($klaim->status_klaim === 'Perlu Revisi' && $klaim->keputusanTerbaru)
                                            <div class="mt-2 rounded bg-orange-50 p-2 text-xs text-orange-800 border border-orange-100">
                                                <strong>Catatan BRIDA:</strong> {{ $klaim->keputusanTerbaru->catatan ?? 'Tidak ada catatan.' }}
                                            </div>
                                        @endif
                                    </div>
                                    <a href="{{ route('inovator.inovasi.klaim', [$klaim->id_inovasi, $klaim->id_indikator]) }}" class="shrink-0 inline-flex items-center justify-center rounded-lg border border-{{ $klaim->status_klaim === 'Perlu Revisi' ? 'orange' : 'slate' }}-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                                        {{ $klaim->status_klaim === 'Perlu Revisi' ? 'Unggah Ulang' : 'Lanjutkan Unggah' }}
                                    </a>
                                </div>
                            @empty
                                <div class="p-8 text-center text-slate-500 text-sm">
                                    Tidak ada tindakan yang diperlukan.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- TABEL INOVASI SAYA (RINGKAS) --}}
                    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                            <h2 class="text-base font-semibold text-slate-800">Inovasi Saya</h2>
                            <a href="{{ route('inovator.inovasi.index') }}" class="text-sm font-medium text-[#C62828] hover:text-[#8E1B1B] transition">Lihat semua &rarr;</a>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="border-b border-slate-100 bg-slate-50">
                                    <tr>
                                        <th class="px-5 py-3 font-medium text-slate-500">Nama Inovasi</th>
                                        <th class="px-5 py-3 font-medium text-slate-500">Tahapan</th>
                                        <th class="px-5 py-3 font-medium text-slate-500">Progres</th>
                                        <th class="px-5 py-3 text-right font-medium text-slate-500">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @php
                                        $totalIndikator = \App\Models\Indikator::count();
                                        $totalWajib = \App\Models\Indikator::where('wajib', true)->count();
                                    @endphp
                                    @forelse($recentInovasis as $inovasi)
                                        @php
                                            $terisi = $inovasi->klaimIndikators->where('status_klaim', '!=', 'Menunggu Eviden')->count();
                                            $wajibTerisi = $inovasi->klaimIndikators->filter(function($k) {
                                                $ind = $k->indikator ?? $k->parameter?->indikator;
                                                return $ind && $ind->wajib && $k->status_klaim !== 'Menunggu Eviden';
                                            })->count();
                                        @endphp
                                        <tr class="hover:bg-slate-50 transition">
                                            <td class="px-5 py-4 font-medium text-slate-800">{{ $inovasi->nama_inovasi }}</td>
                                            <td class="px-5 py-4 text-slate-600">{{ $inovasi->tahapan }}</td>
                                            <td class="px-5 py-4">
                                                <p class="text-xs font-semibold text-slate-700">{{ $terisi }}/{{ $totalIndikator }} Indikator</p>
                                                <p class="text-[11px] text-slate-500">{{ $wajibTerisi }}/{{ $totalWajib }} Wajib</p>
                                            </td>
                                            <td class="px-5 py-4 text-right">
                                                <a href="{{ route('inovator.inovasi.show', $inovasi->id) }}" class="text-[#8B2424] hover:text-[#701C1C] font-medium">Detail</a>
                                            </td>
                                        </tr>
                                    @empty
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>

                {{-- KANAN: DOKUMEN TERBARU --}}
                <div class="xl:col-span-1">
                    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden sticky top-24">
                        <div class="border-b border-slate-200 px-5 py-4">
                            <h2 class="text-base font-semibold text-slate-800">Dokumen Terbaru</h2>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @forelse($dokumenTerbaru as $dok)
                                @php
                                    $status = $dok->klaim->status_klaim;
                                    if($status === 'Dalam Verifikasi') $statusColor = 'blue';
                                    elseif($status === 'Sesuai') $statusColor = 'green';
                                    elseif($status === 'Tidak Sesuai') $statusColor = 'red';
                                    elseif($status === 'Perlu Revisi') $statusColor = 'orange';
                                    else $statusColor = 'slate';
                                    
                                    $labelStatus = $status === 'Dalam Verifikasi' ? 'Sedang Diperiksa' : $status;
                                @endphp
                                <div class="p-4 hover:bg-slate-50 transition">
                                    <p class="text-sm font-semibold text-slate-800 line-clamp-1" title="{{ $dok->nama_berkas }}">{{ $dok->nama_berkas }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500 line-clamp-1">{{ $dok->klaim->inovasi->nama_inovasi }}</p>
                                    @php
                                        $dokIndikator = $dok->klaim->indikator ?? $dok->klaim->parameter?->indikator;
                                    @endphp
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $dokIndikator?->nama ?? 'Indikator' }}</p>
                                    
                                    <div class="mt-3 flex items-center justify-between">
                                        <span class="text-[10px] text-slate-400">{{ $dok->created_at->format('d M Y') }}</span>
                                        <span class="inline-flex rounded-md bg-{{ $statusColor }}-50 px-2 py-0.5 text-[10px] font-medium text-{{ $statusColor }}-700 ring-1 ring-inset ring-{{ $statusColor }}-600/20">
                                            {{ $labelStatus }}
                                        </span>
                                    </div>
                                </div>
                            @empty
                                <div class="p-8 text-center text-slate-500 text-sm">
                                    Belum ada dokumen yang diunggah.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

            </div>

        @endif
    </div>
@elseif(Auth::user()->hasRole('Verifikator'))
    {{-- ============================================================
        DASHBOARD VERIFIKATOR (SKPL-08)
    ============================================================= --}}
    <div class="space-y-6">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900">Dashboard Verifikator</h1>
                <p class="mt-1 text-sm text-slate-500">Selamat datang, {{ Auth::user()->name }}. Berikut ringkasan antrian verifikasi hari ini.</p>
            </div>
            <a href="{{ route('verifikator.klaim.index') }}" class="inline-flex items-center justify-center rounded-lg bg-[#8B2424] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#701C1C] transition shadow-sm">
                Lihat Semua Antrian &rarr;
            </a>
        </div>

        {{-- KARTU STATISTIK --}}
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-5 shadow-sm">
                <p class="text-sm font-medium text-blue-700">Menunggu Verifikasi</p>
                <p class="mt-2 text-3xl font-bold text-blue-900">{{ $countMenunggu }}</p>
                <p class="mt-1 text-xs text-blue-600">Klaim dalam antrean</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-600">Diverifikasi Hari Ini</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ $diverifikasiHariIni }}</p>
                <p class="mt-1 text-xs text-slate-500">Total keputusan hari ini</p>
            </div>
            <div class="rounded-xl border border-green-200 bg-green-50/50 p-5 shadow-sm">
                <p class="text-sm font-medium text-green-700">Disetujui</p>
                <p class="mt-2 text-3xl font-bold text-green-900">{{ $countSesuai }}</p>
                <p class="mt-1 text-xs text-green-600">Total klaim disetujui</p>
            </div>
            <div class="rounded-xl border border-orange-200 bg-orange-50/50 p-5 shadow-sm">
                <p class="text-sm font-medium text-orange-700">Perlu Revisi</p>
                <p class="mt-2 text-3xl font-bold text-orange-900">{{ $countRevisi }}</p>
                <p class="mt-1 text-xs text-orange-600">Dikembalikan ke inovator</p>
            </div>
        </div>

        {{-- TABEL ANTRIAN PRIORITAS --}}
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Antrian Prioritas</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Inovasi yang klaimnya paling lama menunggu, siap untuk diperiksa.</p>
                </div>
                <a href="{{ route('verifikator.klaim.index', ['status' => 'Dalam Verifikasi']) }}" class="text-sm font-medium text-[#8B2424] hover:text-[#701C1C]">Lihat semua &rarr;</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($antrianPrioritas as $baris)
                @php $inv = $baris['inovasi']; @endphp
                <div class="flex items-center justify-between gap-4 px-5 py-4 hover:bg-slate-50 transition">
                    <div class="flex items-center gap-3 overflow-hidden">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-50 text-sm font-bold text-blue-700 ring-1 ring-blue-300/50" title="Klaim menunggu verifikasi">
                            {{ $baris['menunggu'] }}
                        </span>
                        <div class="overflow-hidden">
                            <p class="font-semibold text-slate-800 truncate">{{ $inv->nama_inovasi }}</p>
                            <p class="text-xs text-slate-500 truncate">
                                {{ $baris['menunggu'] }} klaim menunggu &bull; {{ $inv->opd?->nama_opd ?? $inv->opd_pengusul }}
                                @if($baris['wajib_bermasalah'])
                                    &bull; <span class="text-red-600">indikator wajib bermasalah: {{ implode(', ', $baris['wajib_bermasalah']) }}</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <span class="text-xs text-slate-400 hidden sm:block">{{ $baris['masuk']?->locale('id')->diffForHumans() }}</span>
                        <a href="{{ route('verifikator.inovasi.show', $inv->id) }}"
                           class="inline-flex items-center gap-1 rounded-lg bg-[#8B2424] px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-[#701C1C]">
                            Verifikasi
                        </a>
                    </div>
                </div>
                @empty
                <div class="px-5 py-12 text-center text-slate-500">
                    <svg class="mx-auto h-10 w-10 text-green-400 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <p class="font-medium text-slate-700">Tidak ada klaim yang menunggu.</p>
                    <p class="text-sm mt-1">Semua klaim telah diproses. Kerja bagus!</p>
                </div>
                @endforelse
            </div>
        </div>

    </div>
@else
    {{-- UNTUK ADMIN --}}
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Selamat datang, {{ Auth::user()->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">Ringkasan dan kelola data acuan sistem BRIDA.</p>
        </div>

        @isset($adminStats)
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Pengguna</p>
                <p class="mt-1 text-2xl font-semibold text-slate-800">{{ $adminStats['pengguna'] }}</p>
                <p class="text-xs text-slate-400">{{ $adminStats['penggunaAktif'] }} aktif</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">OPD</p>
                <p class="mt-1 text-2xl font-semibold text-slate-800">{{ $adminStats['opd'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Indikator</p>
                <p class="mt-1 text-2xl font-semibold text-slate-800">{{ $adminStats['indikator'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Inovasi</p>
                <p class="mt-1 text-2xl font-semibold text-slate-800">{{ $adminStats['inovasi'] }}</p>
            </div>
            <div class="flex flex-col justify-center gap-2 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <a href="{{ route('admin.master-data') }}" class="rounded-lg bg-[#8B2424] px-3 py-2 text-center text-sm font-semibold text-white hover:bg-[#701C1C]">Master Data</a>
                <a href="{{ route('admin.kelola-akun') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-center text-sm font-medium text-slate-600 hover:bg-slate-50">Kelola Akun</a>
            </div>
        </div>
        @endisset

        @isset($logTerbaru)
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                <h2 class="font-semibold text-slate-800">Aktivitas Terbaru</h2>
                <a href="{{ route('admin.log-audit.index') }}" class="text-sm text-[#8B2424] hover:underline">Lihat semua</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($logTerbaru as $log)
                    <div class="flex items-center justify-between px-6 py-3 text-sm">
                        <div>
                            <span class="font-medium text-slate-700">{{ $log->aktor?->name ?? 'Sistem' }}</span>
                            <span class="text-slate-500"> — {{ $log->aksi }} ({{ $log->entitas }})</span>
                        </div>
                        <span class="text-xs text-slate-400">{{ $log->waktu?->diffForHumans() }}</span>
                    </div>
                @empty
                    <div class="px-6 py-8 text-center text-sm text-slate-400">Belum ada aktivitas tercatat.</div>
                @endforelse
            </div>
        </div>
        @endisset
    </div>
@endif

@endsection