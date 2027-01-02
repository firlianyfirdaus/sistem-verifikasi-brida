@extends('layouts.app')

@section('title', 'Token API & Ekspor')

@section('content')
<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Token API & Ekspor Hasil Verifikasi</h1>
        <p class="mt-1 text-sm text-slate-500">
            Token baca-saja untuk sistem mitra (mis. SIGAP Inovasi) memanggil API <code>/api/v1</code>. Token tidak memberi hak mengubah data.
            Panduan lengkap ada di <code>docs/API.md</code> di repositori.
        </p>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if (session('token_baru'))
        <div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <p class="font-semibold">Token baru (hanya ditampilkan sekali):</p>
            <code class="mt-1 block break-all rounded bg-white px-2 py-1 font-mono text-xs">{{ session('token_baru') }}</code>
        </div>
    @endif

    {{-- Terbitkan token --}}
    <form method="POST" action="{{ route('admin.api-token.store') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        @csrf
        <div class="min-w-64 flex-1">
            <label for="nama" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Nama sistem pemakai</label>
            <input id="nama" name="nama" required maxlength="100" value="{{ old('nama') }}" class="h-9 w-full rounded-lg border border-slate-300 px-3 text-sm" placeholder="mis. SIGAP Inovasi">
            @error('nama')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="hari_berlaku" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Masa berlaku (hari)</label>
            <input id="hari_berlaku" name="hari_berlaku" type="number" min="1" max="730" value="{{ old('hari_berlaku', 90) }}" class="h-9 w-32 rounded-lg border border-slate-300 px-3 text-sm">
            @error('hari_berlaku')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="h-9 rounded-lg bg-[#8B2424] px-4 text-sm font-medium text-white hover:bg-[#6f1c1c]">Terbitkan token</button>
    </form>

    {{-- Daftar token --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-base font-semibold text-slate-800">Token</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 font-semibold text-slate-600">Nama</th>
                        <th class="px-3 py-3 font-semibold text-slate-600">Awalan</th>
                        <th class="px-3 py-3 font-semibold text-slate-600">Berlaku sampai</th>
                        <th class="px-3 py-3 font-semibold text-slate-600">Terakhir dipakai</th>
                        <th class="px-3 py-3 font-semibold text-slate-600">Status</th>
                        <th class="px-3 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tokens as $t)
                        @php($alasan = $t->alasanTidakSah())
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $t->nama }}</td>
                            <td class="px-3 py-3 font-mono text-xs text-slate-600">{{ $t->awalan }}…</td>
                            <td class="px-3 py-3 text-slate-600">{{ $t->berlaku_sampai?->format('d-m-Y') ?? 'Tanpa batas' }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $t->terakhir_dipakai?->format('d-m-Y H:i') ?? '-' }}</td>
                            <td class="px-3 py-3 text-xs">
                                @if ($alasan === 'token_dicabut')<span class="text-red-700">Dicabut</span>
                                @elseif ($alasan === 'token_kedaluwarsa')<span class="text-amber-700">Kedaluwarsa</span>
                                @else <span class="text-green-700">Aktif</span> @endif
                            </td>
                            <td class="px-3 py-3 text-right">
                                @unless ($t->dicabut_pada)
                                    <form method="POST" action="{{ route('admin.api-token.destroy', $t) }}" data-konfirmasi="Sistem mitra tidak dapat memakai token ini lagi." data-konfirmasi-judul="Cabut token?" data-konfirmasi-ya="Ya, cabut" data-bahaya>
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-red-700 hover:underline">Cabut</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada token.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Ekspor serah terima --}}
    <form method="GET" action="{{ route('admin.ekspor-hasil') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="w-full">
            <h2 class="text-base font-semibold text-slate-800">Ekspor hasil verifikasi</h2>
            <p class="text-xs text-slate-500">Untuk serah terima manual tanpa integrasi langsung: satu baris per klaim, tanpa nama orang dan isi dokumen.</p>
        </div>
        <div>
            <label for="tahun" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tahun ukur</label>
            <select id="tahun" name="tahun" class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                @foreach ($daftarTahun as $th)<option value="{{ $th }}">{{ $th }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="opd" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">OPD</label>
            <select id="opd" name="opd" class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                <option value="">Semua OPD</option>
                @foreach ($daftarOpd as $o)<option value="{{ $o->id }}">{{ $o->nama_opd }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="format" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Format</label>
            <select id="format" name="format" class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                <option value="csv">CSV</option>
                <option value="json">JSON</option>
            </select>
        </div>
        <button type="submit" class="h-9 rounded-lg bg-slate-800 px-4 text-sm font-medium text-white hover:bg-slate-700">Unduh</button>
    </form>

</div>
@endsection
