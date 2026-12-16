@extends('layouts.app')

@section('title', 'Laporan & Rekapitulasi - Verifikator')

@section('content')
<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Laporan & Rekapitulasi</h1>
        <p class="mt-1 text-sm text-slate-500">Ringkasan status verifikasi untuk kebutuhan pelaporan internal BRIDA. Sistem ini tidak menghitung skor IID.</p>
    </div>

    {{-- Kartu Statistik Utama --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        @php
            $total = $totalKlaim;
            $selesai = $statPerStatus->get('Sesuai', 0) + $statPerStatus->get('Tidak Sesuai', 0);
            $antrian = $statPerStatus->get('Dalam Verifikasi', 0);
            $revisi = $statPerStatus->get('Perlu Revisi', 0);
        @endphp
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Klaim</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $total }}</p>
        </div>
        <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Menunggu</p>
            <p class="mt-2 text-3xl font-bold text-blue-800">{{ $antrian }}</p>
        </div>
        <div class="rounded-xl border border-green-200 bg-green-50/50 p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-green-600">Selesai (Sesuai)</p>
            <p class="mt-2 text-3xl font-bold text-green-800">{{ $statPerStatus->get('Sesuai', 0) }}</p>
        </div>
        <div class="rounded-xl border border-orange-200 bg-orange-50/50 p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-orange-600">Perlu Revisi</p>
            <p class="mt-2 text-3xl font-bold text-orange-800">{{ $revisi }}</p>
        </div>
    </div>

    {{-- Progress Verifikasi --}}
    @if($totalKlaim > 0)
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <h2 class="text-sm font-semibold text-slate-800">Progress Verifikasi</h2>
            <span class="text-sm font-semibold text-slate-600">{{ round(($totalSelesai / $totalKlaim) * 100) }}%</span>
        </div>
        <div class="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden">
            <div class="h-full rounded-full bg-green-500 transition-all duration-500" style="width: {{ round(($totalSelesai / $totalKlaim) * 100) }}%"></div>
        </div>
        <p class="mt-2 text-xs text-slate-500">{{ $totalSelesai }} dari {{ $totalKlaim }} klaim telah mendapatkan keputusan akhir.</p>
    </div>
    @endif

    {{-- Per Indikator --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-800">Status per Indikator</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3 font-semibold text-slate-600">No</th>
                        <th class="px-5 py-3 font-semibold text-slate-600">Indikator</th>
                        <th class="px-4 py-3 font-semibold text-slate-600 text-center">Bobot</th>
                        <th class="px-4 py-3 font-semibold text-slate-600 text-center">Total</th>
                        <th class="px-4 py-3 font-semibold text-slate-600 text-center text-green-700">Disetujui</th>
                        <th class="px-4 py-3 font-semibold text-slate-600 text-center text-orange-700">Revisi</th>
                        <th class="px-4 py-3 font-semibold text-slate-600 text-center text-blue-700">Antrian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($statPerIndikator as $ind)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="px-5 py-3.5 text-center">
                            <span class="flex h-6 w-6 mx-auto items-center justify-center rounded-full bg-slate-100 text-xs font-bold">{{ $ind['nomor'] }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-slate-800 font-medium">
                            {{ $ind['nama'] }}
                            @if($ind['wajib'])<span class="ml-1.5 inline-flex rounded-sm bg-[#8B2424]/10 px-1 py-0.5 text-[9px] font-bold text-[#8B2424]">WAJIB</span>@endif
                        </td>
                        <td class="px-4 py-3.5 text-center text-slate-600">{{ $ind['bobot'] }}</td>
                        <td class="px-4 py-3.5 text-center font-semibold text-slate-700">{{ $ind['total'] }}</td>
                        <td class="px-4 py-3.5 text-center font-semibold text-green-700">{{ $ind['sesuai'] }}</td>
                        <td class="px-4 py-3.5 text-center font-semibold text-orange-700">{{ $ind['revisi'] }}</td>
                        <td class="px-4 py-3.5 text-center font-semibold text-blue-700">{{ $ind['antrian'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Info SRS --}}
    <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
        <strong>Catatan:</strong> Rekapitulasi ini tidak menghitung skor IID atau kematangan inovasi. Perhitungan tersebut merupakan kewenangan sistem BRIDA/Kemendagri (sesuai SRS UC-11).
    </div>

</div>
@endsection
