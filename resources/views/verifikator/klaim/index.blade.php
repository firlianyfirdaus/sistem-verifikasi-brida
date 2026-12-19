@extends('layouts.app')

@section('title', 'Antrian Klaim - Verifikator')

@section('content')
<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Antrian Klaim</h1>
            <p class="mt-1 text-sm text-slate-500">Daftar inovasi yang klaim indikatornya masuk untuk diverifikasi. Buka inovasi untuk melihat indikatornya.</p>
        </div>
    </div>

    @if(session('success'))
    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
        {{ session('success') }}
    </div>
    @endif

    {{-- FILTER --}}
    <form method="GET" action="{{ route('verifikator.klaim.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Status klaim</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    <option value="semua" @selected(!request('status') || request('status') === 'semua')>Semua Status</option>
                    <option value="Dalam Verifikasi" @selected(request('status') === 'Dalam Verifikasi')>Ada yang Menunggu Verifikasi</option>
                    <option value="Sesuai" @selected(request('status') === 'Sesuai')>Ada yang Disetujui</option>
                    <option value="Tidak Sesuai" @selected(request('status') === 'Tidak Sesuai')>Ada yang Ditolak</option>
                    <option value="Perlu Revisi" @selected(request('status') === 'Perlu Revisi')>Ada yang Perlu Revisi</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">OPD</label>
                <select name="opd" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    <option value="">Semua OPD</option>
                    @foreach($opds as $opd)
                    <option value="{{ $opd->id }}" @selected(request('opd') == $opd->id)>{{ Str::limit($opd->nama_opd, 40) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2 flex items-end gap-2 sm:col-span-1">
                <button type="submit" class="flex-1 rounded-lg bg-[#8B2424] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C]">
                    Filter
                </button>
                <a href="{{ route('verifikator.klaim.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 transition">Reset</a>
            </div>
        </div>
    </form>

    {{-- DAFTAR INOVASI --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold text-slate-600">Inovasi / OPD</th>
                        <th class="px-4 py-3.5 font-semibold text-slate-600 text-center">Klaim menunggu</th>
                        <th class="px-4 py-3.5 font-semibold text-slate-600 text-center">Poin klaim / sistem</th>
                        <th class="px-5 py-3.5 font-semibold text-slate-600">Hasil screening</th>
                        <th class="px-5 py-3.5 font-semibold text-slate-600">Masuk</th>
                        <th class="px-5 py-3.5 font-semibold text-slate-600 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($inovasis as $baris)
                    @php
                        $inv = $baris['inovasi'];
                        $sc = $baris['screening'];
                    @endphp
                    <tr class="hover:bg-slate-50 transition {{ $baris['menunggu'] > 0 ? 'bg-blue-50/30' : '' }}">
                        <td class="px-5 py-4">
                            <a href="{{ route('verifikator.inovasi.show', $inv->id) }}" class="font-semibold text-slate-800 hover:text-[#8B2424] line-clamp-1">{{ $inv->nama_inovasi }}</a>
                            <p class="text-xs text-slate-500 mt-0.5">{{ $inv->opd?->nama_opd ?? $inv->opd_pengusul }}</p>
                            @if($baris['wajib_bermasalah'])
                            <span class="mt-1 inline-flex items-center rounded-sm bg-red-50 px-1.5 py-0.5 text-[10px] font-semibold text-red-700">
                                Indikator wajib bermasalah: {{ implode(', ', $baris['wajib_bermasalah']) }}
                            </span>
                            @endif
                        </td>
                        <td class="px-4 py-4 text-center">
                            <span class="font-semibold {{ $baris['menunggu'] > 0 ? 'text-blue-700' : 'text-slate-400' }}">{{ $baris['menunggu'] }}</span>
                            <span class="text-xs text-slate-500">dari {{ $baris['total'] }}</span>
                        </td>
                        <td class="px-4 py-4 text-center whitespace-nowrap">
                            <span class="font-semibold text-slate-800">{{ rtrim(rtrim(number_format($baris['poin_klaim'], 2, ',', '.'), '0'), ',') }}</span>
                            <span class="text-slate-400">/</span>
                            <span class="font-semibold text-[#8B2424]">{{ rtrim(rtrim(number_format($baris['poin_sistem'], 2, ',', '.'), '0'), ',') }}</span>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex flex-wrap gap-1 text-[11px] font-medium">
                                @if($sc['cocok'])<span class="rounded-full bg-green-50 px-2 py-0.5 text-green-700 ring-1 ring-inset ring-green-600/20">{{ $sc['cocok'] }} cocok</span>@endif
                                @if($sc['tidak_cocok'])<span class="rounded-full bg-amber-50 px-2 py-0.5 text-amber-800 ring-1 ring-inset ring-amber-600/20">{{ $sc['tidak_cocok'] }} beda bintang</span>@endif
                                @if($sc['tidak_sesuai'])<span class="rounded-full bg-red-50 px-2 py-0.5 text-red-700 ring-1 ring-inset ring-red-600/20">{{ $sc['tidak_sesuai'] }} bukti tidak memenuhi</span>@endif
                                @if($sc['perlu_tinjau_manual'])<span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-700 ring-1 ring-inset ring-slate-500/20">{{ $sc['perlu_tinjau_manual'] }} tinjau manual</span>@endif
                                @if($sc['belum'])<span class="rounded-full bg-white px-2 py-0.5 text-slate-500 ring-1 ring-inset ring-slate-300">{{ $sc['belum'] }} belum diperiksa</span>@endif
                            </div>
                        </td>
                        <td class="px-5 py-4 text-xs text-slate-500 whitespace-nowrap">
                            {{ $baris['masuk']?->locale('id')->translatedFormat('d M Y') }}
                        </td>
                        <td class="px-5 py-4 text-right">
                            <a href="{{ route('verifikator.inovasi.show', $inv->id) }}"
                               class="inline-flex items-center gap-1 rounded-lg {{ $baris['menunggu'] > 0 ? 'bg-[#8B2424] text-white hover:bg-[#701C1C]' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }} px-3 py-1.5 text-xs font-semibold shadow-sm transition">
                                {{ $baris['menunggu'] > 0 ? 'Verifikasi' : 'Lihat' }}
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-5 py-16 text-center text-slate-500">
                            <svg class="mx-auto h-12 w-12 text-slate-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <p class="font-medium">Tidak ada inovasi yang ditemukan.</p>
                            <p class="text-sm mt-1">Coba ubah filter atau tunggu inovator mengirimkan klaim baru.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($inovasis->hasPages())
        <div class="border-t border-slate-200 px-5 py-4">
            {{ $inovasis->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
