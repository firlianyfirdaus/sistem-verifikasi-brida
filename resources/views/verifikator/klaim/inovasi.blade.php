@extends('layouts.app')

@section('title', 'Klaim Inovasi - ' . $inovasi->nama_inovasi)

@php
    $angka = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $lencanaKlaim = [
        'Dalam Verifikasi' => ['Menunggu Verifikasi', 'bg-blue-50 text-blue-700 ring-blue-600/20'],
        'Sesuai'           => ['Disetujui', 'bg-green-50 text-green-700 ring-green-600/20'],
        'Tidak Sesuai'     => ['Ditolak', 'bg-red-50 text-red-700 ring-red-600/20'],
        'Perlu Revisi'     => ['Perlu Revisi', 'bg-orange-50 text-orange-700 ring-orange-600/20'],
    ];
    $lencanaScreening = [
        \App\Models\HasilScreening::COCOK                  => 'bg-green-50 text-green-700 ring-green-600/20',
        \App\Models\HasilScreening::TIDAK_COCOK            => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        \App\Models\HasilScreening::TIDAK_SESUAI           => 'bg-red-50 text-red-700 ring-red-600/20',
        \App\Models\HasilScreening::TIDAK_SESUAI_KETENTUAN => 'bg-red-100 text-red-800 ring-red-700/30',
        \App\Models\HasilScreening::PERLU_TINJAU_MANUAL    => 'bg-slate-100 text-slate-700 ring-slate-500/20',
    ];
    $sc = $ringkasan['screening'];
@endphp

@section('content')
<div class="space-y-6 pb-16">

    {{-- HEADER --}}
    <div class="flex flex-wrap items-center gap-4">
        <a href="{{ route('verifikator.klaim.index') }}" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50" aria-label="Kembali ke antrian">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <div class="min-w-0">
            <h1 class="text-xl font-semibold text-slate-800">{{ $inovasi->nama_inovasi }}</h1>
            <p class="mt-0.5 text-sm text-slate-500">{{ $inovasi->opd?->nama_opd ?? $inovasi->opd_pengusul }} &bull; Tahun ukur {{ $inovasi->tahun_ukur ?? '-' }}</p>
        </div>
        @if(count($screeningMenunggu) > 0)
        <span class="ml-auto inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm font-medium text-blue-800" data-penanda-antrean>
            <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
            Screening berjalan: {{ count($screeningMenunggu) }} klaim menunggu
        </span>
        @elseif($ringkasan['menunggu'] > 0 && auth()->user()->hasRole('Verifikator'))
        <form method="POST" action="{{ route('verifikator.inovasi.screening', $inovasi->id) }}" class="ml-auto">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50"
                    title="Memeriksa ulang dokumen yang belum terbaca dan menghitung ulang bintang usulan sistem">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Jalankan ulang screening
            </button>
        </form>
        @endif
    </div>

    @if(session('success'))
    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    {{-- RINGKASAN --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-4">
            <p class="text-sm font-medium text-blue-800">Menunggu verifikasi</p>
            <p class="mt-1 text-2xl font-bold text-blue-900">{{ $ringkasan['menunggu'] }} <span class="text-sm font-medium text-blue-700">dari {{ $ringkasan['total'] }} klaim</span></p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm font-medium text-slate-600">Poin klaim inovator</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $angka($ringkasan['poin_klaim']) }}</p>
            @if(($ringkasan['per_status']['Sesuai'] ?? 0) > 0)
            <p class="text-xs text-green-700">Disetujui: <strong>{{ $angka($ringkasan['poin_disetujui']) }}</strong> dari {{ $ringkasan['per_status']['Sesuai'] }} klaim disetujui</p>
            @endif
        </div>
        <div class="rounded-xl border border-[#8B2424]/20 bg-[#8B2424]/5 p-4">
            <p class="text-sm font-medium text-[#8B2424]">Poin usulan sistem</p>
            <p class="mt-1 text-2xl font-bold text-[#701C1C]">{{ $angka($ringkasan['poin_sistem']) }}</p>
            <p class="text-xs text-slate-500">Hanya indikator yang dapat dinilai otomatis</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm font-medium text-slate-600">Hasil screening</p>
            <div class="mt-2 flex flex-wrap gap-1 text-[11px] font-medium">
                <span class="rounded-full bg-green-50 px-2 py-0.5 text-green-700 ring-1 ring-inset ring-green-600/20">{{ $sc['cocok'] }} cocok</span>
                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-amber-800 ring-1 ring-inset ring-amber-600/20">{{ $sc['tidak_cocok'] }} beda bintang</span>
                <span class="rounded-full bg-red-50 px-2 py-0.5 text-red-700 ring-1 ring-inset ring-red-600/20">{{ $sc['tidak_sesuai'] }} bukti tidak memenuhi</span>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-700 ring-1 ring-inset ring-slate-500/20">{{ $sc['perlu_tinjau_manual'] }} tinjau manual</span>
                @if($sc['belum'])<span class="rounded-full bg-white px-2 py-0.5 text-slate-500 ring-1 ring-inset ring-slate-300">{{ $sc['belum'] }} belum</span>@endif
            </div>
        </div>
    </div>

    @if($ringkasan['wajib_bermasalah'])
    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <strong>Indikator wajib tidak memenuhi ketentuan menurut screening:</strong> nomor {{ implode(', ', $ringkasan['wajib_bermasalah']) }}. Periksa bukti indikator ini lebih dulu.
    </div>
    @endif

    {{-- FILTER STATUS --}}
    <div class="flex flex-wrap gap-2 text-sm">
        @foreach(['semua' => 'Semua', 'Dalam Verifikasi' => 'Menunggu', 'Sesuai' => 'Disetujui', 'Perlu Revisi' => 'Perlu Revisi', 'Tidak Sesuai' => 'Ditolak'] as $nilai => $label)
            @php $aktif = (request('status', 'semua') === $nilai); @endphp
            <a href="{{ route('verifikator.inovasi.show', [$inovasi->id, 'status' => $nilai]) }}"
               class="rounded-full px-3 py-1 font-medium {{ $aktif ? 'bg-[#8B2424] text-white' : 'border border-slate-300 bg-white text-slate-600 hover:bg-slate-50' }}">
                {{ $label }}
                @if($nilai !== 'semua')<span class="{{ $aktif ? 'text-white/80' : 'text-slate-400' }}">{{ $ringkasan['per_status'][$nilai] ?? 0 }}</span>@endif
            </a>
        @endforeach
    </div>

    {{-- TABEL INDIKATOR --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        <th class="px-4 py-3.5 font-semibold text-slate-600">No</th>
                        <th class="px-4 py-3.5 font-semibold text-slate-600">Indikator</th>
                        <th class="px-3 py-3.5 font-semibold text-slate-600 text-center">Klaim</th>
                        <th class="px-3 py-3.5 font-semibold text-slate-600 text-center">Sistem</th>
                        <th class="px-4 py-3.5 font-semibold text-slate-600">Screening</th>
                        <th class="px-4 py-3.5 font-semibold text-slate-600">Status klaim</th>
                        <th class="px-4 py-3.5 font-semibold text-slate-600 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($klaims as $klaim)
                    @php
                        $ind = $layanan->indikator($klaim);
                        $s = $klaim->screeningTerbaru;
                        [$labelKlaim, $kelasKlaim] = $lencanaKlaim[$klaim->status_klaim] ?? [$klaim->status_klaim, 'bg-slate-50 text-slate-700 ring-slate-500/20'];
                        $bintangKlaim = $klaim->parameter?->level_bintang;
                    @endphp
                    <tr class="align-top hover:bg-slate-50 transition {{ $klaim->status_klaim === 'Dalam Verifikasi' ? 'bg-blue-50/20' : '' }}">
                        <td class="px-4 py-4 font-semibold text-slate-700">{{ $ind?->nomor_urut }}</td>
                        <td class="px-4 py-4">
                            <p class="text-slate-800">{{ $ind?->nama ?? 'Indikator' }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[10px]">
                                @if($ind?->wajib)<span class="rounded-sm bg-[#8B2424]/10 px-1.5 py-0.5 font-semibold text-[#8B2424]">WAJIB</span>@endif
                                <span class="text-slate-400">Bobot {{ $angka($ind?->bobot ?? 0) }}</span>
                            </div>
                        </td>
                        <td class="px-3 py-4 text-center">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-amber-50 text-sm font-bold text-amber-700 ring-1 ring-amber-300/50" title="{{ $bintangKlaim ? 'Bintang ' . $bintangKlaim : 'Bintang belum dipilih' }}">{{ $bintangKlaim ?? '-' }}</span>
                        </td>
                        <td class="px-3 py-4 text-center">
                            @if($s?->bintang_sistem)
                                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full text-sm font-bold ring-1 {{ (int) $s->bintang_sistem === (int) $bintangKlaim ? 'bg-green-50 text-green-700 ring-green-300/60' : 'bg-[#8B2424]/10 text-[#8B2424] ring-[#8B2424]/30' }}">{{ $s->bintang_sistem }}</span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 max-w-sm">
                            @php $diantre = in_array($klaim->id, $screeningMenunggu, true); @endphp
                            @if($diantre && ! $s)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-600/20">
                                    <svg class="h-3 w-3 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                                    Sedang diproses&hellip;
                                </span>
                            @elseif($s)
                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $lencanaScreening[$s->status_screening] ?? 'bg-slate-50 text-slate-600 ring-slate-300' }}">{{ $s->labelStatus() }}</span>
                                @if($diantre)<span class="ml-1 text-[11px] text-blue-700">diperbarui&hellip;</span>@endif
                                <p class="mt-1 text-xs text-slate-500 line-clamp-2" title="{{ $s->alasan }}">{{ $s->alasan }}</p>
                            @else
                                <span class="text-xs text-slate-400">Belum diperiksa</span>
                            @endif
                        </td>
                        <td class="px-4 py-4">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $kelasKlaim }}">{{ $labelKlaim }}</span>
                            @php $disetujui = $layanan->bintangDisetujui($klaim); @endphp
                            @if($disetujui !== null)
                            @if($disetujui < (int) $bintangKlaim)
                            <p class="mt-1 inline-flex rounded-full bg-orange-50 px-2 py-0.5 text-[11px] font-medium text-orange-700 ring-1 ring-inset ring-orange-600/20">disesuaikan ke ★{{ $disetujui }}</p>
                            @else
                            <p class="mt-1 text-[11px] text-green-700">★{{ $disetujui }}</p>
                            @endif
                            @endif
                        </td>
                        <td class="px-4 py-4 text-right">
                            <a href="{{ route('verifikator.klaim.show', $klaim->id) }}"
                               class="inline-flex items-center rounded-lg {{ $klaim->status_klaim === 'Dalam Verifikasi' ? 'bg-[#8B2424] text-white hover:bg-[#701C1C]' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }} px-3 py-1.5 text-xs font-semibold shadow-sm transition">
                                {{ $klaim->status_klaim === 'Dalam Verifikasi' ? 'Verifikasi' : 'Lihat Detail' }}
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-slate-500">Tidak ada klaim dengan status ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="text-xs text-slate-500">Bintang dan status screening adalah usulan sistem berdasarkan aturan Indikator IID 2026. Keputusan akhir tetap pada verifikator, dan hasil screening tidak ditampilkan kepada inovator.</p>
</div>
@if(count($screeningMenunggu) > 0)
@push('scripts')
<script>
    // Perbarui halaman sendiri saat worker menyimpan hasil screening baru (baca-saja, tanpa Gemini).
    (function () {
        const url = @json(route('verifikator.inovasi.status-screening', $inovasi->id));
        let menunggu = @json($screeningMenunggu).join(',');
        let terbaru = null;
        const mulai = Date.now();

        async function cek() {
            if (Date.now() - mulai > 30 * 60 * 1000) return; // berhenti setelah 30 menit
            try {
                const r = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                if (r.ok) {
                    const d = await r.json();
                    const jejak = JSON.stringify(d.terbaru);
                    if (terbaru === null) terbaru = jejak;
                    if (d.menunggu.join(',') !== menunggu || jejak !== terbaru) {
                        window.location.reload();
                        return;
                    }
                }
            } catch (e) { /* jaringan putus sesaat: coba lagi */ }
            setTimeout(cek, 8000);
        }
        setTimeout(cek, 4000);
    })();
</script>
@endpush
@endif

@endsection
