@extends('layouts.app')

@section('title', 'Tugas Unggah Eviden')

@section('content')

<div class="mx-auto max-w-5xl space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Tugas Unggah Dokumen</h1>
            <p class="mt-0.5 text-sm text-slate-500">Daftar klaim yang tertunda atau perlu perbaikan dokumen.</p>
        </div>
    </div>

    @if($klaims->isEmpty())
    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center">
        <svg class="mx-auto h-12 w-12 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <h3 class="mt-4 text-sm font-semibold text-slate-900">Tidak ada tugas unggah</h3>
        <p class="mt-1 text-sm text-slate-500">Semua inovasi Anda sudah memiliki eviden atau belum ada klaim yang dibuat.</p>
    </div>
    @else
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <ul class="divide-y divide-slate-100">
            @foreach($klaims as $klaim)
            <li class="p-6 transition hover:bg-slate-50">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center rounded-md bg-[#8B2424]/10 px-2 py-0.5 text-xs font-semibold text-[#8B2424]">
                                {{ $klaim->inovasi->nomor_registrasi }}
                            </span>
                            <span class="text-xs font-medium text-slate-500">{{ $klaim->inovasi->nama_inovasi }}</span>
                        </div>
                        @php
                            $indikator = $klaim->indikator ?? $klaim->parameter?->indikator;
                        @endphp
                        <h3 class="mt-2 text-base font-semibold text-slate-800">
                            Indikator {{ $indikator?->nomor_urut }}: {{ $indikator?->nama }}
                        </h3>
                        <p class="mt-1 text-sm text-slate-600">
                            Bintang yang diklaim: <span class="font-bold text-slate-800">{{ $klaim->parameter ? 'Level ' . $klaim->parameter->level_bintang : 'Belum Dipilih' }}</span>
                        </p>
                        
                        <div class="mt-2">
                            @if($klaim->status_klaim === 'Perlu Revisi')
                                <span class="inline-flex items-center rounded-full bg-orange-50 px-2.5 py-0.5 text-xs font-medium text-orange-700 ring-1 ring-inset ring-orange-600/20">Perlu Revisi Dokumen</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">Menunggu Unggahan Pertama</span>
                            @endif
                        </div>
                    </div>
                    <div class="ml-4 shrink-0">
                        <a href="{{ route('inovator.inovasi.klaim', [$klaim->inovasi->id, $klaim->id_indikator]) }}" class="inline-flex items-center rounded-lg bg-[#8B2424] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#701C1C]">
                            Lanjutkan Unggah &rarr;
                        </a>
                    </div>
                </div>
            </li>
            @endforeach
        </ul>
    </div>
    @endif

</div>

@endsection
