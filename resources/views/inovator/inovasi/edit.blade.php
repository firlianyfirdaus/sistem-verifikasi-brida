@extends('layouts.app')

@section('title', 'Edit Inovasi - Sistem Verifikator Dokumen BRIDA')

@section('content')

<div class="space-y-6">

    {{-- PAGE HEADER --}}
    <div class="flex items-center gap-4">
        <a href="{{ route('inovator.inovasi.index') }}" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-200">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
        </a>
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Edit Inovasi</h1>
            <p class="mt-0.5 text-sm text-slate-500">Perbarui data inovasi {{ $inovasi->nomor_registrasi }}.</p>
        </div>
    </div>

    {{-- FORM --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        
        <form action="{{ route('inovator.inovasi.update', $inovasi->id) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')
            
            {{-- Nama Inovasi --}}
            <div>
                <label for="nama_inovasi" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Nama Inovasi <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="nama_inovasi"
                    name="nama_inovasi"
                    value="{{ old('nama_inovasi', $inovasi->nama_inovasi) }}"
                    required
                    class="h-10 w-full rounded-lg border border-slate-300 px-3.5 text-sm outline-none transition focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10 @error('nama_inovasi') border-red-400 @enderror"
                >
                @error('nama_inovasi')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Tahun Ukur --}}
                <div>
                    <label for="tahun_ukur" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Tahun Ukur <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="number"
                        id="tahun_ukur"
                        name="tahun_ukur"
                        value="{{ old('tahun_ukur', $inovasi->tahun_ukur) }}"
                        min="2000"
                        max="2099"
                        required
                        class="h-10 w-full rounded-lg border border-slate-300 px-3.5 text-sm outline-none transition focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10 @error('tahun_ukur') border-red-400 @enderror"
                    >
                    @error('tahun_ukur')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Tahapan --}}
                <div>
                    <label for="tahapan" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Tahapan Inovasi <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="tahapan"
                        name="tahapan"
                        required
                        class="h-10 w-full rounded-lg border border-slate-300 px-3.5 text-sm outline-none transition focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10 bg-white @error('tahapan') border-red-400 @enderror"
                    >
                        <option value="Inisiasi" {{ old('tahapan', $inovasi->tahapan) === 'Inisiasi' ? 'selected' : '' }}>Inisiasi</option>
                        <option value="Uji Coba" {{ old('tahapan', $inovasi->tahapan) === 'Uji Coba' ? 'selected' : '' }}>Uji Coba</option>
                        <option value="Implementasi" {{ old('tahapan', $inovasi->tahapan) === 'Implementasi' ? 'selected' : '' }}>Implementasi</option>
                    </select>
                    @error('tahapan')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end pt-4 border-t border-slate-100 mt-2">
                <button
                    type="submit"
                    class="rounded-lg bg-[#8B2424] px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-[#701C1C] focus:outline-none focus:ring-2 focus:ring-[#8B2424]/30 active:scale-[0.99]"
                >
                    Simpan Perubahan
                </button>
            </div>
            
        </form>

    </div>

</div>

@endsection
