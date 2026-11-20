@extends('layouts.app')

@section('title', 'Antrian Klaim - Verifikator')

@section('content')
<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Antrian Klaim</h1>
            <p class="mt-1 text-sm text-slate-500">Daftar klaim indikator yang masuk untuk diperiksa dan diverifikasi.</p>
        </div>
    </div>

    @if(session('success'))
    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
        {{ session('success') }}
    </div>
    @endif

    {{-- FILTER --}}
    <form method="GET" action="{{ route('verifikator.klaim.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    <option value="semua" @selected(!request('status') || request('status') === 'semua')>Semua Status</option>
                    <option value="Dalam Verifikasi" @selected(request('status') === 'Dalam Verifikasi')>Menunggu Verifikasi</option>
                    <option value="Sesuai" @selected(request('status') === 'Sesuai')>Sesuai</option>
                    <option value="Tidak Sesuai" @selected(request('status') === 'Tidak Sesuai')>Tidak Sesuai</option>
                    <option value="Perlu Revisi" @selected(request('status') === 'Perlu Revisi')>Perlu Revisi</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Indikator</label>
                <select name="indikator" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    <option value="">Semua Indikator</option>
                    @foreach($indikators as $ind)
                    <option value="{{ $ind->id }}" @selected(request('indikator') == $ind->id)>{{ $ind->nomor_urut }}. {{ Str::limit($ind->nama, 30) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">OPD</label>
                <select name="opd" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    <option value="">Semua OPD</option>
                    @foreach($opds as $opd)
                    <option value="{{ $opd->id }}" @selected(request('opd') == $opd->id)>{{ Str::limit($opd->nama_opd, 30) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 rounded-lg bg-[#8B2424] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C]">
                    Filter
                </button>
                <a href="{{ route('verifikator.klaim.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 transition">Reset</a>
            </div>
        </div>
    </form>

    {{-- TABEL KLAIM --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold text-slate-600">Inovasi / OPD</th>
                        <th class="px-5 py-3.5 font-semibold text-slate-600">Indikator</th>
                        <th class="px-4 py-3.5 font-semibold text-slate-600 text-center">Bintang</th>
                        <th class="px-5 py-3.5 font-semibold text-slate-600">Status</th>
                        <th class="px-5 py-3.5 font-semibold text-slate-600">Masuk</th>
                        <th class="px-5 py-3.5 font-semibold text-slate-600 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($klaims as $klaim)
                    @php
                        $statusMap = [
                            'Dalam Verifikasi' => ['color' => 'blue',   'label' => 'Menunggu Verifikasi'],
                            'Sesuai'           => ['color' => 'green',  'label' => 'Sesuai'],
                            'Tidak Sesuai'     => ['color' => 'red',    'label' => 'Tidak Sesuai'],
                            'Perlu Revisi'     => ['color' => 'orange', 'label' => 'Perlu Revisi'],
                        ];
                        $s = $statusMap[$klaim->status_klaim] ?? ['color' => 'slate', 'label' => $klaim->status_klaim];
                    @endphp
                    <tr class="hover:bg-slate-50 transition {{ $klaim->status_klaim === 'Dalam Verifikasi' ? 'bg-blue-50/30' : '' }}">
                        <td class="px-5 py-4">
                            <p class="font-semibold text-slate-800 line-clamp-1">{{ $klaim->inovasi->nama_inovasi }}</p>
                            <p class="text-xs text-slate-500 mt-0.5">{{ $klaim->inovasi->opd?->nama_opd ?? $klaim->inovasi->opd_pengusul }}</p>
                        </td>
                        @php
                            $indikator = $klaim->indikator ?? $klaim->parameter?->indikator;
                        @endphp
                        <td class="px-5 py-4">
                            <p class="text-slate-700 line-clamp-1">{{ $indikator?->nama ?? 'Indikator' }}</p>
                            @if($indikator?->wajib)
                            <span class="inline-flex items-center rounded-sm bg-[#8B2424]/10 px-1.5 py-0.5 text-[10px] font-semibold text-[#8B2424]">WAJIB</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 text-center">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-amber-50 text-sm font-bold text-amber-700 ring-1 ring-amber-300/50" title="{{ $klaim->parameter ? 'Bintang ' . $klaim->parameter->level_bintang : 'Bintang Belum Dipilih' }}">
                                {{ $klaim->parameter?->level_bintang ?? '-' }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <span class="inline-flex items-center rounded-full bg-{{ $s['color'] }}-50 px-2.5 py-0.5 text-xs font-medium text-{{ $s['color'] }}-700 ring-1 ring-inset ring-{{ $s['color'] }}-600/20">
                                {{ $s['label'] }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-xs text-slate-500">
                            {{ $klaim->updated_at->locale('id')->translatedFormat('d M Y') }}
                        </td>
                        <td class="px-5 py-4 text-right">
                            <a href="{{ route('verifikator.klaim.show', $klaim->id) }}"
                               class="inline-flex items-center gap-1 rounded-lg {{ $klaim->status_klaim === 'Dalam Verifikasi' ? 'bg-[#8B2424] text-white hover:bg-[#701C1C]' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }} px-3 py-1.5 text-xs font-semibold shadow-sm transition">
                                {{ $klaim->status_klaim === 'Dalam Verifikasi' ? 'Verifikasi' : 'Lihat Detail' }}
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-5 py-16 text-center text-slate-500">
                            <svg class="mx-auto h-12 w-12 text-slate-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <p class="font-medium">Tidak ada klaim yang ditemukan.</p>
                            <p class="text-sm mt-1">Coba ubah filter atau tunggu inovator mengirimkan klaim baru.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($klaims->hasPages())
        <div class="border-t border-slate-200 px-5 py-4">
            {{ $klaims->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
