@extends('layouts.app')

@section('title', 'Detail Indikator - Admin')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    <div>
        <nav aria-label="Jejak halaman" class="flex flex-wrap items-center gap-1.5 text-sm text-slate-500">
            <a href="{{ route('admin.master-data') }}" class="hover:text-[#8B2424]">Master Data</a>
            <span class="text-slate-300">/</span>
            <a href="{{ route('admin.indikator.index') }}" class="hover:text-[#8B2424]">Kelola Indikator</a>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700">{{ $indikator->nama }}</span>
        </nav>
    </div>

    @include('admin.partials.flash')

    {{-- INFO INDIKATOR --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Indikator No. {{ $indikator->nomor_urut }} &middot; Tahun {{ $indikator->tahun_berlaku }}</p>
                <h1 class="mt-1 text-xl font-semibold text-slate-800">{{ $indikator->nama }}</h1>
                @if ($indikator->definisi_operasional)
                    <p class="mt-2 max-w-2xl text-sm text-slate-500">{{ $indikator->definisi_operasional }}</p>
                @endif
            </div>
            <a href="{{ route('admin.indikator.edit', $indikator) }}" class="shrink-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Edit Indikator</a>
        </div>
        <div class="mt-4 flex flex-wrap gap-4 text-sm">
            <span class="text-slate-500">Bobot: <span class="font-medium text-slate-800">{{ $indikator->bobot }}</span></span>
            <span class="text-slate-500">Status: <span class="font-medium text-slate-800">{{ $indikator->wajib ? 'Wajib' : 'Opsional' }}</span></span>
            @if ($indikator->arketipe_verifikasi)
                <span class="text-slate-500">Arketipe: <span class="font-medium text-slate-800">{{ $indikator->arketipe_verifikasi }}</span></span>
            @endif
        </div>
    </div>

    {{-- PARAMETER --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="font-semibold text-slate-800">Parameter Penilaian (Level Bintang)</h2>
            <p class="text-xs text-slate-500">Kriteria dan jenis eviden untuk tiap level bintang.</p>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($indikator->parameters as $param)
                <div x-data="{ edit: false }" class="px-6 py-4">
                    <div x-show="!edit" class="flex items-start justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">{{ $param->level_bintang }} Bintang</span>
                                <span class="text-xs text-slate-400">Min. {{ $param->jumlah_eviden_minimum }} eviden &middot; {{ $param->jenis_eviden }}</span>
                            </div>
                            <p class="mt-2 text-sm text-slate-600">{{ $param->kriteria_teks }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <button type="button" @click="edit = true" title="Edit" class="rounded-md border border-slate-200 p-1.5 text-slate-500 hover:bg-slate-100 hover:text-[#8B2424]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <form method="POST" action="{{ route('admin.indikator.parameter.destroy', [$indikator, $param]) }}" data-konfirmasi="Parameter bintang {{ $param->level_bintang }} akan dihapus." data-konfirmasi-judul="Hapus parameter?" data-konfirmasi-ya="Ya, hapus" data-bahaya>
                                @csrf @method('DELETE')
                                <button type="submit" title="Hapus" class="rounded-md border border-slate-200 p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-600">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Form edit inline --}}
                    <form x-show="edit" x-cloak method="POST" action="{{ route('admin.indikator.parameter.update', [$indikator, $param]) }}" class="space-y-3">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Jenis Eviden</label>
                                <input type="text" name="jenis_eviden" value="{{ $param->jenis_eviden }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Jumlah Eviden Minimum</label>
                                <input type="number" name="jumlah_eviden_minimum" min="1" max="20" value="{{ $param->jumlah_eviden_minimum }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Kriteria</label>
                            <textarea name="kriteria_teks" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">{{ $param->kriteria_teks }}</textarea>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="edit = false" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Batal</button>
                            <button type="submit" class="rounded-lg bg-[#8B2424] px-4 py-1.5 text-sm font-semibold text-white hover:bg-[#701C1C]">Simpan</button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-400">Belum ada parameter. Tambahkan di bawah.</div>
            @endforelse
        </div>

        {{-- Form tambah parameter --}}
        <div class="border-t border-slate-200 bg-slate-50 px-6 py-5">
            <h3 class="mb-3 text-sm font-semibold text-slate-700">Tambah Parameter</h3>
            <form method="POST" action="{{ route('admin.indikator.parameter.store', $indikator) }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Level Bintang</label>
                        <select name="level_bintang" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                            <option value="1">1 Bintang</option>
                            <option value="2">2 Bintang</option>
                            <option value="3">3 Bintang</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Jenis Eviden</label>
                        <input type="text" name="jenis_eviden" value="{{ old('jenis_eviden') }}" required placeholder="SK, Perda, Foto..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Jumlah Eviden Minimum</label>
                        <input type="number" name="jumlah_eviden_minimum" min="1" max="20" value="{{ old('jumlah_eviden_minimum', 1) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Kriteria</label>
                    <textarea name="kriteria_teks" rows="2" required placeholder="Narasi kriteria yang harus dipenuhi..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">{{ old('kriteria_teks') }}</textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-[#8B2424] px-4 py-2 text-sm font-semibold text-white hover:bg-[#701C1C]">Tambah Parameter</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
