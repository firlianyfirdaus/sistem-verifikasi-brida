@extends('layouts.app')

@section('title', 'Riwayat Keputusan - Verifikator')

@section('content')
<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Riwayat Keputusan</h1>
        <p class="mt-1 text-sm text-slate-500">Seluruh keputusan verifikasi yang pernah Anda buat. Data bersifat permanen dan tidak dapat diubah.</p>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('verifikator.riwayat.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Keputusan</label>
                <select name="keputusan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    <option value="semua">Semua</option>
                    <option value="Sesuai" @selected(request('keputusan') === 'Sesuai')>Disetujui</option>
                    <option value="Tidak Sesuai" @selected(request('keputusan') === 'Tidak Sesuai')>Ditolak (Tidak Sesuai)</option>
                    <option value="Perlu Revisi" @selected(request('keputusan') === 'Perlu Revisi')>Perlu Revisi</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Bulan</label>
                <select name="bulan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    <option value="">Semua Bulan</option>
                    @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" @selected(request('bulan') == $m)>{{ \Carbon\Carbon::create()->month($m)->locale('id')->translatedFormat('F') }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tahun</label>
                <select name="tahun" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    <option value="">Semua Tahun</option>
                    @for($y = now()->year; $y >= 2024; $y--)
                    <option value="{{ $y }}" @selected(request('tahun') == $y)>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">OPD</label>
                <select name="opd" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    <option value="">Semua OPD</option>
                    @foreach($opds ?? [] as $opd)
                    <option value="{{ $opd->id }}" @selected(request('opd') == $opd->id)>{{ Str::limit($opd->nama_opd, 30) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 rounded-lg bg-[#8B2424] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C]">Filter</button>
                <a href="{{ route('verifikator.riwayat.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Reset</a>
            </div>
        </div>
    </form>

    {{-- Tabel Riwayat --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold text-slate-600">Tanggal</th>
                        <th class="px-5 py-3.5 font-semibold text-slate-600">Inovasi / OPD</th>
                        <th class="px-5 py-3.5 font-semibold text-slate-600">Indikator</th>
                        <th class="px-4 py-3.5 font-semibold text-slate-600 text-center">Bintang</th>
                        <th class="px-5 py-3.5 font-semibold text-slate-600">Keputusan</th>
                        <th class="px-5 py-3.5 font-semibold text-slate-600">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($riwayats as $r)
                    @php
                        $rc = match($r->keputusan) {
                            'Sesuai' => 'green', 'Tidak Sesuai' => 'red', 'Perlu Revisi' => 'orange', default => 'slate'
                        };
                    @endphp
                    <tr class="hover:bg-slate-50 transition">
                        <td class="px-5 py-4 text-xs text-slate-500 whitespace-nowrap">{{ $r->waktu_keputusan->locale('id')->translatedFormat('d M Y H:i') }}</td>
                        <td class="px-5 py-4">
                            <p class="font-medium text-slate-800 line-clamp-1">{{ $r->klaim->inovasi->nama_inovasi }}</p>
                            <p class="text-xs text-slate-500 mt-0.5">{{ $r->klaim->inovasi->opd?->nama_opd ?? $r->klaim->inovasi->opd_pengusul }}</p>
                        </td>
                        @php
                            $rInd = $r->klaim->indikator ?? $r->klaim->parameter?->indikator;
                        @endphp
                        <td class="px-5 py-4 text-slate-700 text-xs">{{ $rInd?->nomor_urut ?? '-' }}. {{ Str::limit($rInd?->nama ?? 'Indikator', 35) }}</td>
                        <td class="px-4 py-4 text-center">
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-amber-50 text-xs font-bold text-amber-700 ring-1 ring-amber-300/50" title="{{ $r->klaim->parameter ? 'Bintang ' . $r->klaim->parameter->level_bintang : 'Bintang Belum Dipilih' }}">{{ $r->klaim->parameter?->level_bintang ?? '-' }}</span>
                            @if($r->bintang_disetujui && $r->bintang_disetujui !== (int) $r->klaim->parameter?->level_bintang)
                            <p class="mt-1 text-[10px] font-medium text-orange-700" title="Bintang yang disetujui verifikator">disetujui ★{{ $r->bintang_disetujui }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            <span class="inline-flex items-center rounded-full bg-{{ $rc }}-50 px-2.5 py-0.5 text-xs font-medium text-{{ $rc }}-700 ring-1 ring-inset ring-{{ $rc }}-600/20">{{ \App\Models\KlaimIndikator::labelKeputusan($r->keputusan, $r->bintang_disetujui, $r->klaim->parameter?->level_bintang ? (int) $r->klaim->parameter->level_bintang : null) }}</span>
                        </td>
                        <td class="px-5 py-4 text-xs text-slate-600 max-w-xs">
                            @if($r->catatan)
                            <p class="line-clamp-2" title="{{ $r->catatan }}">{{ $r->catatan }}</p>
                            @else
                            <span class="text-slate-400 italic">Tidak ada catatan</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-5 py-14 text-center text-slate-500">
                            <p class="font-medium">Belum ada riwayat keputusan.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($riwayats->hasPages())
        <div class="border-t border-slate-200 px-5 py-4">{{ $riwayats->links() }}</div>
        @endif
    </div>

</div>
@endsection
