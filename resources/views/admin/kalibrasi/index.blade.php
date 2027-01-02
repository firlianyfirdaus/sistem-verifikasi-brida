@extends('layouts.app')

@section('title', 'Statistik Kalibrasi')

@section('content')
@php($t = $data['total'])
<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Statistik Kalibrasi</h1>
        <p class="mt-1 text-sm text-slate-500">
            Seberapa sering keputusan akhir verifikator (Sesuai / Tidak Sesuai) sama dengan usulan screening otomatis.
            Halaman ini hanya menampilkan data; aturan tidak berubah otomatis. Statistik per indikator dianggap cukup
            setelah {{ $data['min_pasangan'] }} pasangan.
        </p>
    </div>

    <form method="GET" action="{{ route('admin.kalibrasi.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div>
            <label for="tahun" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tahun ukur</label>
            <select id="tahun" name="tahun" class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                <option value="">Semua tahun</option>
                @foreach ($daftarTahun as $th)
                    <option value="{{ $th }}" @selected($th === $data['tahun'])>{{ $th }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="h-9 rounded-lg bg-slate-800 px-4 text-sm font-medium text-white hover:bg-slate-700">Terapkan</button>
    </form>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pasangan dinilai</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $t['pasangan'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Sama dengan sistem</p>
            <p class="mt-2 text-2xl font-bold text-green-700">{{ $t['sama'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kesepakatan</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $t['persen'] !== null ? $t['persen'].'%' : '-' }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Diserahkan ke verifikator</p>
            <p class="mt-2 text-2xl font-bold text-slate-600">{{ $t['manual'] }}</p>
            <p class="text-xs text-slate-400">tanpa usulan sistem, tidak dihitung</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-base font-semibold text-slate-800">Per indikator</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 font-semibold text-slate-600">No</th>
                        <th class="px-4 py-3 font-semibold text-slate-600">Indikator</th>
                        <th class="px-3 py-3 text-center font-semibold text-slate-600">Pasangan</th>
                        <th class="px-3 py-3 text-center font-semibold text-slate-600">Sama</th>
                        <th class="px-3 py-3 text-center font-semibold text-slate-600">Kesepakatan</th>
                        <th class="px-3 py-3 text-center font-semibold text-slate-600">Tinjau manual</th>
                        <th class="px-3 py-3 font-semibold text-slate-600">Data</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($data['per_indikator'] as $r)
                        <tr>
                            <td class="px-4 py-3 text-slate-600">{{ $r['nomor'] }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $r['nama'] }}</td>
                            <td class="px-3 py-3 text-center">{{ $r['pasangan'] }}</td>
                            <td class="px-3 py-3 text-center text-green-700">{{ $r['sama'] }}</td>
                            <td class="px-3 py-3 text-center font-semibold">{{ $r['persen'] !== null ? $r['persen'].'%' : '-' }}</td>
                            <td class="px-3 py-3 text-center text-slate-500">{{ $r['manual'] }}</td>
                            <td class="px-3 py-3 text-xs {{ $r['cukup'] ? 'text-green-700' : 'text-amber-700' }}">{{ $r['cukup'] ? 'Cukup' : 'Belum cukup' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada klaim yang punya hasil screening dan keputusan akhir.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-800">Per jenis usulan sistem</h2>
                <p class="mt-0.5 text-xs text-slate-500">Presisi: dari usulan jenis ini, berapa yang disetujui verifikator.</p>
            </div>
            <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr><th class="px-4 py-3 font-semibold text-slate-600">Usulan</th><th class="px-3 py-3 text-center font-semibold text-slate-600">Pasangan</th><th class="px-3 py-3 text-center font-semibold text-slate-600">Presisi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($data['per_usulan'] as $r)
                        <tr><td class="px-4 py-3">{{ $r['label'] }}</td><td class="px-3 py-3 text-center">{{ $r['pasangan'] }}</td><td class="px-3 py-3 text-center font-semibold">{{ $r['persen'] !== null ? $r['persen'].'%' : '-' }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-slate-500">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-800">Selisih terbanyak</h2>
                <p class="mt-0.5 text-xs text-slate-500">Bahan untuk memeriksa apakah aturan perlu diperbaiki (tetap harus sesuai Lampiran II).</p>
            </div>
            <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr><th class="px-4 py-3 font-semibold text-slate-600">No</th><th class="px-3 py-3 font-semibold text-slate-600">Usulan sistem</th><th class="px-3 py-3 font-semibold text-slate-600">Keputusan verifikator</th><th class="px-3 py-3 text-center font-semibold text-slate-600">Jumlah</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($data['selisih'] as $r)
                        <tr><td class="px-4 py-3">{{ $r['nomor'] }}</td><td class="px-3 py-3">{{ $r['usulan'] }}</td><td class="px-3 py-3">{{ $r['keputusan'] }}</td><td class="px-3 py-3 text-center font-semibold">{{ $r['jumlah'] }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Tidak ada selisih.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>

</div>
@endsection
