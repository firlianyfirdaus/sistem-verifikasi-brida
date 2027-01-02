@extends('layouts.app')

@section('title', 'Klaim Indikator - ' . $inovasi->nama_inovasi)

@section('content')

<div class="space-y-6 pb-20">

    {{-- HEADER --}}
    <div class="flex items-center gap-4">
        <a href="{{ route('inovator.inovasi.index') }}" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-200">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
        </a>
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Detail & Klaim Inovasi</h1>
            <p class="mt-0.5 text-sm text-slate-500">{{ $inovasi->nomor_registrasi }}</p>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4" role="status">
            <p class="text-sm font-medium text-emerald-800">{{ session('success') }}</p>
        </div>
    @endif
    @if (session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 p-4" role="alert">
            <p class="text-sm font-medium text-red-800">{{ session('error') }}</p>
        </div>
    @endif

    {{-- BANNER INISIASI/UJI COBA --}}
    @if(in_array($inovasi->tahapan, ['Inisiasi', 'Uji Coba']))
    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
        <div class="flex items-start">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-amber-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                  <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="ml-3">
                <h3 class="text-sm font-medium text-amber-800">Perhatian: Tahapan {{ $inovasi->tahapan }}</h3>
                <div class="mt-2 text-sm text-amber-700">
                    <p>Inovasi pada tahap ini dilaporkan tetapi <strong>tidak diukur</strong> dalam IID. Anda tetap dapat mengunggah bukti dukung, namun BRIDA mungkin tidak akan menilainya untuk pemberian skor IID kota.</p>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- INFO INOVASI --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="grid gap-6 sm:grid-cols-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Inovasi</p>
                <p class="mt-1 text-base font-medium text-slate-900">{{ $inovasi->nama_inovasi }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tahun Ukur</p>
                <p class="mt-1 text-base font-medium text-slate-900">{{ $inovasi->tahun_ukur }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tahapan</p>
                <div class="mt-1">
                    @if ($inovasi->tahapan === 'Inisiasi')
                        <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-sm font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10">Inisiasi</span>
                    @elseif ($inovasi->tahapan === 'Uji Coba')
                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-sm font-medium text-amber-700 ring-1 ring-inset ring-amber-700/10">Uji Coba</span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-sm font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/10">Implementasi</span>
                    @endif
                </div>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jenis Inovasi</p>
                <p class="mt-1 text-base font-medium {{ $inovasi->jenis_inovasi ? 'text-slate-900' : 'text-amber-700' }}">{{ $inovasi->jenis_inovasi ?? 'Belum diisi' }}</p>
            </div>
        </div>
    </div>

    {{-- =========================================================
        TAHAP 6: REKAPITULASI & CEKLIS INDIKATOR
    ========================================================== --}}
    @php
        $totalIndikator = $indikators->count();
        $indikatorWajib = $indikators->where('wajib', true);
        $totalWajib = $indikatorWajib->count();

        $totalTerisi = $klaimPerIndikator->filter(fn($k) => $k->isTerisi())->count();
        $wajibTerisi = 0;

        foreach($indikatorWajib as $iw) {
            $klm = $klaimPerIndikator->get($iw->id);
            if($klm && $klm->isTerisi()) {
                $wajibTerisi++;
            }
        }
        
        $progressPersen = $totalIndikator > 0 ? round(($totalTerisi / $totalIndikator) * 100) : 0;
        $siapKirimCount = $klaimPerIndikator->filter(fn($k) => $k->isSiapKirim())->count();
    @endphp

    <div class="mb-8 grid grid-cols-1 md:grid-cols-3 gap-6">
        {{-- Kartu Progres Keseluruhan --}}
        <div class="col-span-1 md:col-span-1 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-800">Progres Kelengkapan</h3>
            <p class="mt-1 text-xs text-slate-500">Ringkasan kelengkapan eviden</p>
            
            <div class="mt-4 flex items-end justify-between">
                <span class="text-3xl font-bold text-[#8B2424]">{{ $totalTerisi }}<span class="text-lg font-medium text-slate-500">/{{ $totalIndikator }}</span></span>
                <span class="text-xs font-medium text-slate-600">Indikator Terisi</span>
            </div>
            
            <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full bg-[#8B2424] transition-all duration-500" style="width: {{ $progressPersen }}%"></div>
            </div>
            
            <div class="mt-4 border-t border-slate-100 pt-3">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-600">Wajib Terpenuhi:</span>
                    <span class="font-semibold {{ $wajibTerisi === $totalWajib ? 'text-green-600' : 'text-orange-600' }}">
                        {{ $wajibTerisi }} dari {{ $totalWajib }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Panel Ceklis 5 Indikator Wajib --}}
        <div class="col-span-1 md:col-span-2 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-800">Status Indikator Wajib (Mandatory)</h3>
            <p class="mt-1 text-xs text-slate-500">Lima indikator yang wajib dipenuhi sebagai prasyarat utama.</p>
            
            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-3">
                @foreach($indikatorWajib as $wajib)
                    @php
                        $klaimW = $klaimPerIndikator->get($wajib->id);
                        $statusKlaimW = $klaimW ? $klaimW->status_klaim : null;
                        $terisi = $klaimW && $klaimW->isTerisi();
                        
                        $isVerified = in_array($statusKlaimW, ['Sesuai', 'Tidak Sesuai', 'Perlu Revisi']);
                        $isWarning = in_array($statusKlaimW, ['Tidak Sesuai', 'Perlu Revisi']);
                    @endphp
                    <div class="flex items-start gap-3 rounded-lg border {{ $isWarning ? 'border-red-200 bg-red-50' : 'border-slate-100 bg-slate-50' }} p-3">
                        @php
                            $isSesuai = $statusKlaimW === 'Sesuai';
                        @endphp
                        <div class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full {{ $isSesuai ? 'bg-green-100 text-green-600' : ($terisi ? 'bg-blue-100 text-blue-600' : 'bg-slate-200 text-slate-400') }}">
                            @if($isSesuai)
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            @elseif($terisi)
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            @else
                                <span class="text-[10px] font-bold">!</span>
                            @endif
                        </div>
                        
                        {{-- Detail --}}
                        <div>
                            <p class="text-xs font-semibold text-slate-800 line-clamp-1" title="{{ $wajib->nama }}">
                                {{ $wajib->nama }}
                            </p>
                            <div class="mt-1 flex flex-wrap gap-2 text-[10px]">
                                <span class="rounded px-1.5 py-0.5 font-medium {{ $terisi ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-500' }}">
                                    {{ $terisi ? 'Terisi' : 'Belum Terisi' }}
                                </span>
                                
                                @if($terisi && $isVerified)
                                    <span class="rounded px-1.5 py-0.5 font-medium {{ $isWarning ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                                        {{ $statusKlaimW }}
                                    </span>
                                @elseif($terisi)
                                    <span class="rounded px-1.5 py-0.5 font-medium bg-slate-200 text-slate-500">
                                        Belum Diverifikasi
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- RIWAYAT IMPOR LAPORAN --}}
    @if($riwayatImpor->isNotEmpty())
    <div x-data="{ open: false }" class="mb-8 rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <button @click="open = !open" type="button" class="w-full flex items-center justify-between bg-white px-5 py-4 hover:bg-slate-50 transition focus:outline-none">
            <div class="text-left">
                <h3 class="text-sm font-semibold text-slate-800">Riwayat Impor Laporan</h3>
                <p class="mt-1 text-xs text-slate-500">Daftar laporan yang pernah Anda impor ({{ $riwayatImpor->count() }} riwayat).</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-slate-100 text-xs font-medium text-slate-600">
                    {{ $riwayatImpor->count() }}
                </span>
                <svg class="h-5 w-5 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </div>
        </button>
        <div x-show="open" style="display: none;" class="border-t border-slate-100 px-5 pb-5">
            <div class="divide-y divide-slate-100 mt-2">
                @foreach($riwayatImpor as $impor)
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 py-3 hover:bg-slate-50 rounded-lg px-3 -mx-3 transition">
                    <div>
                        <h4 class="text-sm font-medium text-slate-900">{{ $impor->nama_berkas }}</h4>
                        <p class="text-xs text-slate-500">{{ $impor->created_at->format('d M Y H:i') }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        @if($impor->status === 'selesai' || $impor->status === 'gagal' || $impor->status === 'dibatalkan' || $impor->status === 'memproses')
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium 
                                {{ $impor->status === 'selesai' ? 'bg-green-100 text-green-700' : 
                                   ($impor->status === 'gagal' ? 'bg-red-100 text-red-700' : 
                                   ($impor->status === 'dibatalkan' ? 'bg-slate-100 text-slate-700' : 'bg-blue-100 text-blue-700')) }}">
                                {{ ucfirst($impor->status) }}
                            </span>
                            <a href="{{ route('inovator.impor-laporan.show', $impor->id) }}" class="rounded bg-slate-100 border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-200 transition shadow-sm">
                                Lihat Detail
                            </a>
                        @elseif($impor->status === 'menunggu_konfirmasi')
                            <span class="inline-flex items-center rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-medium text-orange-700">
                                Menunggu Konfirmasi
                            </span>
                            <a href="{{ route('inovator.impor-laporan.konfirmasi', $impor->id) }}" class="rounded bg-[#8B2424] px-3 py-1.5 text-xs font-medium text-white hover:bg-[#701C1C] transition shadow-sm">
                                Lanjutkan
                            </a>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- DAFTAR INDIKATOR --}}
    <div x-data="{ filter: 'semua', dropdownOpen: false, filterLabel: 'Semua Indikator' }">
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h2 class="text-lg font-semibold text-slate-800">Daftar Indikator (IID {{ $inovasi->tahun_ukur }})</h2>
            
            <div class="flex items-center gap-3">
                @if($siapKirimCount > 0)
                <form action="{{ route('inovator.inovasi.kirim-semua-klaim', $inovasi->id) }}" method="POST" data-konfirmasi="{{ $siapKirimCount }} klaim yang siap akan dikirim ke verifikator." data-konfirmasi-judul="Kirim klaim?" data-konfirmasi-ya="Ya, kirim">
                    @csrf
                    <button type="submit" class="flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 shadow-sm transition">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        Kirim Semua yang Siap ({{ $siapKirimCount }})
                    </button>
                </form>
                @endif

                <a href="{{ route('inovator.inovasi.impor.create', $inovasi->id) }}" class="flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 shadow-sm transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Impor dari Laporan IID
                </a>
                
                {{-- DROPDOWN FILTER --}}
                <div class="relative" @click.outside="dropdownOpen = false">
                <button 
                    @click="dropdownOpen = !dropdownOpen" 
                    type="button"
                    class="flex items-center justify-between gap-2 w-48 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#8B2424]/20"
                >
                    <span x-text="filterLabel">Semua Indikator</span>
                    <svg class="h-4 w-4 text-slate-400 transition-transform" :class="dropdownOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <div 
                    x-show="dropdownOpen" 
                    x-transition.opacity.duration.200ms
                    class="absolute right-0 top-full mt-2 w-56 rounded-lg border border-slate-200 bg-white py-1 shadow-lg z-10"
                    style="display: none;"
                >
                    <button @click="filter = 'semua'; filterLabel = 'Semua Indikator'; dropdownOpen = false" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 hover:text-[#8B2424]">Semua Indikator</button>
                    
                    <div class="border-t border-slate-100 my-1"></div>
                    <button @click="filter = 'wajib'; filterLabel = 'Indikator Wajib'; dropdownOpen = false" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 hover:text-[#8B2424]">Indikator Wajib</button>
                    
                    <div class="border-t border-slate-100 my-1"></div>
                    <p class="px-4 py-1 text-[10px] font-semibold text-slate-400 uppercase tracking-wider">Status Pengisian</p>
                    <button @click="filter = 'sudah-diisi'; filterLabel = 'Sudah Diisi'; dropdownOpen = false" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 hover:text-[#8B2424]">Sudah Diisi</button>
                    <button @click="filter = 'belum-diisi'; filterLabel = 'Belum Diisi'; dropdownOpen = false" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 hover:text-[#8B2424]">Belum Diisi</button>
                    
                    <div class="border-t border-slate-100 my-1"></div>
                    <p class="px-4 py-1 text-[10px] font-semibold text-slate-400 uppercase tracking-wider">Bobot Indikator</p>
                    <button @click="filter = 'bobot-1'; filterLabel = 'Bobot 1'; dropdownOpen = false" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 hover:text-[#8B2424]">Bobot 1</button>
                    <button @click="filter = 'bobot-2'; filterLabel = 'Bobot 2'; dropdownOpen = false" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 hover:text-[#8B2424]">Bobot 2</button>
                    <button @click="filter = 'bobot-3'; filterLabel = 'Bobot 3'; dropdownOpen = false" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 hover:text-[#8B2424]">Bobot 3</button>
                    <button @click="filter = 'bobot-4'; filterLabel = 'Bobot 4'; dropdownOpen = false" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 hover:text-[#8B2424]">Bobot 4</button>
                </div>
                </div>
            </div>
        </div>
        

        <div class="space-y-4">
            @foreach ($indikators as $indikator)
                @php
                    $klaim = $klaimPerIndikator->get($indikator->id);
                    $status = $klaim ? $klaim->status_klaim : null;
                    $jmlBerkas = $klaim ? $klaim->dokumenEvidens->count() : 0;
                    $logs = $klaim ? ($logAudits[$klaim->id] ?? collect()) : collect();
                    $isTerisi = ($klaim && $klaim->isTerisi()) ? 'true' : 'false';
                @endphp
                <div 
                    x-data="{ isWajib: {{ $indikator->wajib ? 'true' : 'false' }}, bobot: {{ $indikator->bobot }}, terisi: {{ $isTerisi }} }"
                    x-show="
                        filter === 'semua' || 
                        (filter === 'wajib' && isWajib) || 
                        (filter === 'sudah-diisi' && terisi) || 
                        (filter === 'belum-diisi' && !terisi) || 
                        (filter === 'bobot-1' && bobot === 1) || 
                        (filter === 'bobot-2' && bobot === 2) || 
                        (filter === 'bobot-3' && bobot === 3) || 
                        (filter === 'bobot-4' && bobot === 4)
                    " 
                    x-transition
                    class="rounded-xl border {{ $status ? 'border-blue-200 bg-blue-50/20' : 'border-slate-200 bg-white' }} p-5 shadow-sm transition hover:border-slate-300"
                >
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        
                        {{-- Judul & Deskripsi --}}
                        <div class="flex-1">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-bold text-slate-600">
                                    {{ $indikator->nomor_urut }}
                                </span>
                                <h3 class="text-base font-semibold text-slate-800">
                                    {{ $indikator->nama }}
                                </h3>
                                @if ($indikator->wajib)
                                    <span class="inline-flex items-center rounded-md bg-[#8B2424]/10 px-2 py-0.5 text-xs font-semibold text-[#8B2424]">
                                        WAJIB
                                    </span>
                                @endif
                                <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
                                    Bobot: {{ $indikator->bobot }}
                                </span>
                            </div>
                            <p class="mt-2 text-sm text-slate-600">
                                {{ $indikator->definisi_operasional }}
                            </p>

                            @if($klaim)
                            <div class="mt-3 flex items-center gap-3 text-sm">
                                @if($klaim->isBintangDipilih())
                                    <span class="font-medium text-slate-700">Diklaim: Bintang {{ $klaim->parameter->level_bintang }}</span>
                                @else
                                    <span class="font-medium text-amber-600 inline-flex items-center gap-1">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        Bintang Belum Dipilih
                                    </span>
                                @endif
                                <span class="text-slate-300">|</span>
                                <span class="text-slate-600">{{ $jmlBerkas }} Berkas Terunggah</span>
                            </div>
                            
                            {{-- Riwayat (Jejak Audit) --}}
                            <details class="mt-4 group cursor-pointer text-sm text-slate-600">
                                <summary class="flex items-center gap-1 font-medium hover:text-[#8B2424] outline-none">
                                    <svg class="h-4 w-4 transition-transform group-open:rotate-90" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    Riwayat Aktivitas
                                </summary>
                                <div class="mt-3 pl-5 border-l-2 border-slate-200 space-y-3 pb-2 cursor-auto">
                                    @forelse($logs as $log)
                                        @php
                                            $judulAksi = match($log->aksi) {
                                                'unggah_berkas' => 'Berkas Diunggah',
                                                'unggah_revisi' => 'Berkas Revisi Diunggah',
                                                'kirim_klaim' => 'Klaim Dikirim',
                                                'keputusan_verifikator' => 'Keputusan Verifikator',
                                                'revisi_diminta' => 'Permintaan Revisi',
                                                default => 'Aktivitas'
                                            };
                                        @endphp
                                    <div class="relative">
                                        <div class="absolute -left-[25px] top-1.5 h-2 w-2 rounded-full bg-slate-300"></div>
                                        <p class="text-xs font-semibold text-slate-800">{{ $judulAksi }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $log->waktu->locale('id')->translatedFormat('d M Y H:i') }} WITA</p>
                                        @if(!empty($log->metadata['keterangan']))
                                            <p class="mt-0.5 text-xs text-slate-600">{{ $log->metadata['keterangan'] }}</p>
                                        @endif
                                        @if(!empty($log->metadata['catatan_verifikator']))
                                            <div class="mt-1 rounded bg-orange-50 border border-orange-100 p-2 text-xs text-orange-800">
                                                <strong>Catatan BRIDA:</strong> {{ $log->metadata['catatan_verifikator'] }}
                                            </div>
                                        @endif
                                    </div>
                                    @empty
                                    <p class="text-xs italic text-slate-400">Belum ada aktivitas.</p>
                                    @endforelse
                                </div>
                            </details>
                            @endif
                        </div>

                        {{-- Status & Aksi --}}
                        <div class="flex shrink-0 flex-col items-end gap-2 sm:w-56">
                            @if (!$klaim)
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/10">Belum Diklaim</span>
                                
                                <a href="{{ route('inovator.inovasi.klaim', [$inovasi->id, $indikator->id]) }}" class="mt-1 flex w-full justify-center rounded-lg bg-[#8B2424] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C]">
                                    Klaim Indikator
                                </a>
                            @else
                                {{-- Jika Siap Kirim --}}
                                @if ($klaim->isSiapKirim())
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        <svg class="h-3 w-3 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        Siap Dikirim
                                    </span>
                                    <form action="{{ route('inovator.klaim.kirim', $klaim->id) }}" method="POST" class="w-full">
                                        @csrf
                                        <button type="submit" class="mt-1 flex w-full justify-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                                            Kirim Klaim
                                        </button>
                                    </form>
                                    <a href="{{ route('inovator.inovasi.klaim', [$inovasi->id, $indikator->id]) }}" class="text-xs text-slate-500 hover:text-[#8B2424] underline">
                                        Ubah / Tambah Eviden
                                    </a>
                                @elseif ($status === 'Menunggu Eviden')
                                    @if (!$klaim->isBintangDipilih())
                                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">Bintang Belum Dipilih</span>
                                        <p class="text-right text-[11px] text-amber-600">{{ $klaim->alasanTidakBisaKirim() }}</p>
                                        <a href="{{ route('inovator.inovasi.klaim', [$inovasi->id, $indikator->id]) }}" class="mt-1 flex w-full justify-center rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-700">
                                            Pilih Bintang & Eviden
                                        </a>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">Menunggu Eviden</span>
                                        <p class="text-right text-[11px] text-slate-500">{{ $klaim->alasanTidakBisaKirim() }}</p>
                                        <a href="{{ route('inovator.inovasi.klaim', [$inovasi->id, $indikator->id]) }}" class="mt-1 flex w-full justify-center rounded-lg border border-[#8B2424] bg-white px-4 py-2 text-sm font-semibold text-[#8B2424] shadow-sm transition hover:bg-slate-50">
                                            Lanjutkan Unggah
                                        </a>
                                    @endif
                                @elseif ($status === 'Dalam Verifikasi')
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10">Sedang Diperiksa</span>
                                @elseif ($status === 'Sesuai')
                                    <span class="inline-flex items-center rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-700 ring-1 ring-inset ring-green-600/20">{{ $klaim->labelKeputusanKlaim() }}</span>
                                @elseif ($status === 'Tidak Sesuai')
                                    <span class="inline-flex items-center rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-600/10">Ditolak (Tidak Sesuai)</span>
                                @elseif ($status === 'Perlu Revisi')
                                    <span class="inline-flex items-center rounded-full bg-orange-50 px-2.5 py-0.5 text-xs font-medium text-orange-700 ring-1 ring-inset ring-orange-600/20">Perlu Revisi</span>
                                    <a href="{{ route('inovator.inovasi.klaim', [$inovasi->id, $indikator->id]) }}" class="mt-1 flex w-full justify-center rounded-lg border border-[#8B2424] bg-white px-4 py-2 text-sm font-semibold text-[#8B2424] shadow-sm transition hover:bg-slate-50">
                                        Perbaiki Eviden
                                    </a>
                                @endif
                            @endif
                        </div>

                    </div>
                </div>
            @endforeach
        </div>
    </div>

</div>

@endsection
