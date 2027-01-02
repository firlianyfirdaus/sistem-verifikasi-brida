@extends('layouts.app')

@section('title', 'Laporan & Rekapitulasi')

@section('content')
@php
    $status = \App\Services\RekapVerifikasiService::STATUS;
    $warna = ['Menunggu Eviden' => 'text-slate-600', 'Dalam Verifikasi' => 'text-blue-700', 'Perlu Revisi' => 'text-orange-700', 'Sesuai' => 'text-green-700', 'Tidak Sesuai' => 'text-red-700'];
    $filter = array_filter(['tahun' => $data['tahun'], 'opd' => $data['id_opd']]);
    $p = $data['progres'];
@endphp
<div class="space-y-6">

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Laporan & Rekapitulasi</h1>
            <p class="mt-1 text-sm text-slate-500">Tahun ukur {{ $data['tahun'] }} · {{ $data['nama_opd'] ?? 'Semua OPD' }}. Rekapitulasi ini tidak menghitung skor IID.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route($prefiks.'laporan.excel', $filter) }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Ekspor {{ $excelTersedia ? 'Excel' : 'CSV' }}
            </a>
            <a href="{{ route($prefiks.'laporan.cetak', $filter) }}" target="_blank" class="inline-flex items-center rounded-lg bg-[#8B2424] px-3.5 py-2 text-sm font-medium text-white hover:bg-[#6f1c1c]">
                Cetak / Simpan PDF
            </a>
        </div>
    </div>

    @if (session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    {{-- Filter --}}
    <form method="GET" action="{{ route($prefiks.'laporan.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div>
            <label for="tahun" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tahun ukur</label>
            <select id="tahun" name="tahun" class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                @foreach ($daftarTahun as $t)
                    <option value="{{ $t }}" @selected($t === $data['tahun'])>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="opd" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">OPD</label>
            <select id="opd" name="opd" class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                <option value="">Semua OPD</option>
                @foreach ($daftarOpd as $o)
                    <option value="{{ $o->id }}" @selected($o->id === $data['id_opd'])>{{ $o->nama_opd }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="h-9 rounded-lg bg-slate-800 px-4 text-sm font-medium text-white hover:bg-slate-700">Terapkan</button>
    </form>

    {{-- Per status --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total klaim</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $data['total_klaim'] }}</p>
        </div>
        @foreach ($status as $s)
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $s }}</p>
                <p class="mt-2 text-2xl font-bold {{ $warna[$s] }}">{{ $data['per_status'][$s] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Progres dan waktu tinjauan --}}
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-2 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-800">Progres verifikasi</h2>
                <span class="text-sm font-semibold text-slate-600">{{ $p['persen'] }}%</span>
            </div>
            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-green-500" style="width: {{ $p['persen'] }}%"></div>
            </div>
            <p class="mt-2 text-xs text-slate-500">{{ $p['selesai'] }} dari {{ $p['diajukan'] }} klaim yang diajukan sudah diputuskan; sisa {{ $p['sisa'] }} (dalam verifikasi atau perlu revisi).</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-800">Rata-rata waktu tinjauan</h2>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $data['waktu_tinjauan']['rata_jam'] !== null ? $data['waktu_tinjauan']['rata_jam'].' jam' : '-' }}</p>
            <p class="mt-1 text-xs text-slate-500">Dari klaim dikirim sampai keputusan terbaru; dihitung dari {{ $data['waktu_tinjauan']['jumlah'] }} klaim.</p>
        </div>
    </div>

    {{-- Per indikator --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-base font-semibold text-slate-800">Per indikator</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 font-semibold text-slate-600">No</th>
                        <th class="px-4 py-3 font-semibold text-slate-600">Indikator</th>
                        <th class="px-3 py-3 text-center font-semibold text-slate-600">Total</th>
                        @foreach ($status as $s)<th class="px-3 py-3 text-center font-semibold {{ $warna[$s] }}">{{ $s }}</th>@endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($data['per_indikator'] as $r)
                        <tr>
                            <td class="px-4 py-3 text-slate-600">{{ $r['nomor'] }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $r['nama'] }}@if ($r['wajib'])<span class="ml-1.5 rounded-sm bg-[#8B2424]/10 px-1 py-0.5 text-[9px] font-bold text-[#8B2424]">WAJIB</span>@endif</td>
                            <td class="px-3 py-3 text-center font-semibold text-slate-700">{{ $r['total'] }}</td>
                            @foreach ($status as $s)<td class="px-3 py-3 text-center {{ $warna[$s] }}">{{ $r[$s] }}</td>@endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Per inovasi + daftar kelengkapan --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-800">Per inovasi</h2>
            <p class="mt-0.5 text-xs text-slate-500">Kolom kelengkapan menyebut nomor indikator yang klaimnya belum punya eviden atau belum diverifikasi.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 font-semibold text-slate-600">Inovasi</th>
                        <th class="px-3 py-3 text-center font-semibold text-slate-600">Total</th>
                        <th class="px-3 py-3 text-center font-semibold text-green-700">Sesuai</th>
                        <th class="px-3 py-3 text-center font-semibold text-red-700">Tidak Sesuai</th>
                        <th class="px-3 py-3 text-center font-semibold text-orange-700">Revisi</th>
                        <th class="px-3 py-3 text-center font-semibold text-blue-700">Antrian</th>
                        <th class="px-3 py-3 text-center font-semibold text-slate-600">Progres</th>
                        <th class="px-4 py-3 font-semibold text-slate-600">Kelengkapan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($data['per_inovasi'] as $r)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{{ $r['nama'] }}</p>
                                <p class="text-xs text-slate-500">{{ $r['opd'] ?? '-' }} · {{ $r['jenis'] ?? 'Jenis belum diisi' }}</p>
                            </td>
                            <td class="px-3 py-3 text-center font-semibold text-slate-700">{{ $r['total'] }}</td>
                            <td class="px-3 py-3 text-center text-green-700">{{ $r['Sesuai'] }}</td>
                            <td class="px-3 py-3 text-center text-red-700">{{ $r['Tidak Sesuai'] }}</td>
                            <td class="px-3 py-3 text-center text-orange-700">{{ $r['Perlu Revisi'] }}</td>
                            <td class="px-3 py-3 text-center text-blue-700">{{ $r['Dalam Verifikasi'] }}</td>
                            <td class="px-3 py-3 text-center text-slate-700">{{ $r['persen'] }}%</td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                @if ($r['tanpa_eviden'])<p>Tanpa eviden: {{ implode(', ', $r['tanpa_eviden']) }}</p>@endif
                                @if ($r['belum_diverifikasi'])<p>Belum diverifikasi: {{ implode(', ', $r['belum_diverifikasi']) }}</p>@endif
                                @if (! $r['tanpa_eviden'] && ! $r['belum_diverifikasi'])<p class="text-green-700">Lengkap</p>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Belum ada klaim untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Per OPD --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-base font-semibold text-slate-800">Per OPD</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 font-semibold text-slate-600">OPD</th>
                        <th class="px-3 py-3 text-center font-semibold text-slate-600">Inovasi</th>
                        <th class="px-3 py-3 text-center font-semibold text-slate-600">Total klaim</th>
                        <th class="px-3 py-3 text-center font-semibold text-green-700">Selesai</th>
                        <th class="px-3 py-3 text-center font-semibold text-blue-700">Sisa</th>
                        <th class="px-3 py-3 text-center font-semibold text-slate-600">Menunggu Eviden</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($data['per_opd'] as $r)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $r['nama'] }}</td>
                            <td class="px-3 py-3 text-center">{{ $r['jumlah_inovasi'] }}</td>
                            <td class="px-3 py-3 text-center font-semibold">{{ $r['total'] }}</td>
                            <td class="px-3 py-3 text-center text-green-700">{{ $r['selesai'] }}</td>
                            <td class="px-3 py-3 text-center text-blue-700">{{ $r['sisa'] }}</td>
                            <td class="px-3 py-3 text-center text-slate-600">{{ $r['Menunggu Eviden'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada klaim untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
