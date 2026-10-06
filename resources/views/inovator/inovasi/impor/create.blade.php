@extends('layouts.app')

@section('title', 'Impor Laporan - ' . $inovasi->nama_inovasi)

@section('content')
<div class="max-w-3xl mx-auto space-y-6 pb-20">
    <div class="flex items-center gap-4">
        <a href="{{ route('inovator.inovasi.show', $inovasi->id) }}" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-200">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Impor Laporan IID</h1>
            <p class="mt-0.5 text-sm text-slate-500">{{ $inovasi->nama_inovasi }}</p>
        </div>
    </div>

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6">
            <h2 class="text-lg font-medium text-slate-800">Unggah Laporan BSKDN (PDF)</h2>
            <p class="mt-1 text-sm text-slate-500">Sistem akan membaca tabel "Indikator Inovasi" pada laporan untuk mengekstrak indikator dan bukti dukungnya.</p>
        </div>

        <form action="{{ route('inovator.inovasi.impor.store', $inovasi->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6" x-data="{ uploading: false }" @submit="uploading = true">
            @csrf
            
            <div>
                <label class="block text-sm font-medium text-slate-700">Berkas Laporan BSKDN</label>
                <div class="mt-2 flex justify-center rounded-lg border border-dashed border-slate-300 px-6 py-10" x-data="{ fileName: '' }">
                    <div class="text-center">
                        <svg class="mx-auto h-12 w-12 text-slate-300" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M1.5 6a2.25 2.25 0 012.25-2.25h16.5A2.25 2.25 0 0122.5 6v12a2.25 2.25 0 01-2.25 2.25H3.75A2.25 2.25 0 011.5 18V6zM3 16.06V18c0 .414.336.75.75.75h16.5A.75.75 0 0021 18v-1.94l-2.69-2.689a1.5 1.5 0 00-2.12 0l-.88.879.97.97a.75.75 0 11-1.06 1.06l-5.16-5.159a1.5 1.5 0 00-2.12 0L3 16.061zm10.125-7.81a1.125 1.125 0 112.25 0 1.125 1.125 0 01-2.25 0z" clip-rule="evenodd" />
                        </svg>
                        <div class="mt-4 flex text-sm leading-6 text-slate-600 justify-center">
                            <label for="laporan_pdf" class="relative cursor-pointer rounded-md bg-white font-semibold text-[#8B2424] focus-within:outline-none focus-within:ring-2 focus-within:ring-[#8B2424] focus-within:ring-offset-2 hover:text-[#701C1C]">
                                <span>Unggah file PDF</span>
                                <input id="laporan_pdf" name="laporan_pdf" type="file" class="sr-only" accept="application/pdf" @change="fileName = $event.target.files[0].name" required>
                            </label>
                        </div>
                        <p class="text-xs leading-5 text-slate-500">PDF maksimal 25 MB</p>
                        <p x-show="fileName" x-text="'File terpilih: ' + fileName" class="mt-2 text-sm font-medium text-slate-700"></p>
                    </div>
                </div>
                @error('laporan_pdf')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('inovator.inovasi.show', $inovasi->id) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition" :class="{ 'opacity-50 pointer-events-none': uploading }">
                    Batal
                </a>
                <button type="submit" class="flex items-center gap-2 rounded-lg bg-[#8B2424] px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-[#701C1C] transition disabled:opacity-75 disabled:cursor-not-allowed" :disabled="uploading">
                    <span x-show="!uploading">Ekstrak Laporan</span>
                    <span x-show="uploading">Memproses...</span>
                    <svg x-show="uploading" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
