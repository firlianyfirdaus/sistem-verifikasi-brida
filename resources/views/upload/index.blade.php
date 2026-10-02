@extends('layouts.app')

@section('content')

<div class="max-w-6xl mx-auto">

    {{-- Header halaman --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">

        <div>
            <h1 class="text-3xl font-semibold text-slate-900">
                Upload Dokumen
            </h1>

            <p class="mt-2 text-slate-500">
                Unggah bukti dukung untuk melengkapi indikator inovasi.
            </p>
        </div>

        <a href="{{ route('dashboard') }}"
           class="inline-flex items-center justify-center px-5 py-3
                  border border-slate-300 rounded-lg
                  text-slate-700 bg-white
                  hover:bg-slate-50 transition">
            Kembali ke Dashboard
        </a>

    </div>


    {{-- Informasi Dokumen --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm mb-6">

        <div class="px-6 py-5 border-b border-slate-200">
            <h2 class="text-lg font-semibold text-slate-900">
                Informasi Dokumen
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Tentukan inovasi dan indikator yang berkaitan dengan dokumen.
            </p>
        </div>


        <div class="p-6">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- Inovasi --}}
                <div>
                    <label for="inovasi"
                           class="block text-sm font-medium text-slate-700 mb-2">
                        Inovasi <span class="text-red-600">*</span>
                    </label>

                    <select id="inovasi"
                            name="inovasi"
                            class="w-full rounded-lg border border-slate-300
                                   px-4 py-3 text-slate-700
                                   focus:border-red-600 focus:ring-1 focus:ring-red-600">

                        <option value="">
                            Pilih inovasi
                        </option>

                        <option value="pelayanan-digital">
                            Sistem Pelayanan Digital
                        </option>

                        <option value="pelayanan-publik">
                            Inovasi Pelayanan Publik
                        </option>

                    </select>
                </div>


                {{-- Indikator --}}
                <div>
                    <label for="indikator"
                           class="block text-sm font-medium text-slate-700 mb-2">
                        Indikator <span class="text-red-600">*</span>
                    </label>

                    <select id="indikator"
                            name="indikator"
                            class="w-full rounded-lg border border-slate-300
                                   px-4 py-3 text-slate-700
                                   focus:border-red-600 focus:ring-1 focus:ring-red-600">

                        <option value="">
                            Pilih indikator
                        </option>

                        <option value="indikator-1">
                            Indikator 1
                        </option>

                        <option value="indikator-2">
                            Indikator 2
                        </option>

                        <option value="indikator-3">
                            Indikator 3
                        </option>

                        <option value="indikator-4">
                            Indikator 4
                        </option>

                        <option value="indikator-5">
                            Indikator 5
                        </option>

                    </select>
                </div>


                {{-- Parameter / Tingkatan --}}
                <div>
                    <label for="parameter"
                           class="block text-sm font-medium text-slate-700 mb-2">
                        Parameter / Tingkatan <span class="text-red-600">*</span>
                    </label>

                    <select id="parameter"
                            name="parameter"
                            class="w-full rounded-lg border border-slate-300
                                   px-4 py-3 text-slate-700
                                   focus:border-red-600 focus:ring-1 focus:ring-red-600">

                        <option value="">
                            Pilih parameter / tingkatan
                        </option>

                        <option value="level-1">
                            Level 1
                        </option>

                        <option value="level-2">
                            Level 2
                        </option>

                        <option value="level-3">
                            Level 3
                        </option>

                        <option value="level-4">
                            Level 4
                        </option>

                    </select>
                </div>


                {{-- Tahun Bukti --}}
                <div>
                    <label for="tahun"
                           class="block text-sm font-medium text-slate-700 mb-2">
                        Tahun Bukti
                    </label>

                    <select id="tahun"
                            name="tahun"
                            class="w-full rounded-lg border border-slate-300
                                   px-4 py-3 text-slate-700
                                   focus:border-red-600 focus:ring-1 focus:ring-red-600">

                        <option value="2026">
                            2026
                        </option>

                        <option value="2025">
                            2025
                        </option>

                        <option value="2024">
                            2024
                        </option>

                    </select>
                </div>

            </div>

        </div>
    </div>


    {{-- Upload Bukti Dukung --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm mb-6">

        <div class="px-6 py-5 border-b border-slate-200">

            <h2 class="text-lg font-semibold text-slate-900">
                Bukti Dukung
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Unggah dokumen yang digunakan sebagai bukti pendukung indikator.
            </p>

        </div>


        <div class="p-6">

            <label for="dokumen"
                   class="block w-full cursor-pointer">

                <div class="border-2 border-dashed border-slate-300
                            rounded-xl p-10 text-center
                            hover:border-red-400 hover:bg-red-50/30
                            transition">

                    <div class="mx-auto w-14 h-14 rounded-full
                                bg-red-50 flex items-center justify-center">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke-width="1.5"
                             stroke="currentColor"
                             class="w-7 h-7 text-red-600">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M12 16.5V3.75m0 0L7.5 8.25M12 3.75l4.5 4.5M6.75 12.75v5.625A2.625 2.625 0 009.375 21h5.25a2.625 2.625 0 002.625-2.625V12.75" />

                        </svg>

                    </div>


                    <h3 class="mt-4 text-base font-medium text-slate-800">
                        Pilih dokumen untuk diunggah
                    </h3>

                    <p class="mt-2 text-sm text-slate-500">
                        Klik area ini untuk memilih file dari komputer.
                    </p>

                    <p class="mt-3 text-xs text-slate-400">
                        Format yang didukung: PDF, JPG, JPEG, PNG, MP4, MOV
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        Ukuran file akan divalidasi oleh sistem.
                    </p>

                </div>

                <input
                    id="dokumen"
                    name="dokumen"
                    type="file"
                    class="hidden"
                    accept=".pdf,.jpg,.jpeg,.png,.mp4,.mov"
                >

            </label>


            {{-- Nama file yang dipilih --}}
            <div id="file-name"
                 class="hidden mt-4 p-4 rounded-lg
                        bg-slate-50 border border-slate-200">

                <div class="flex items-center justify-between">

                    <div>
                        <p class="text-sm font-medium text-slate-800">
                            File yang dipilih
                        </p>

                        <p id="selected-file"
                           class="mt-1 text-sm text-slate-500">
                        </p>
                    </div>

                    <span class="text-sm text-slate-500">
                        Siap diunggah
                    </span>

                </div>

            </div>

        </div>

    </div>


    {{-- Tombol --}}
    <div class="flex items-center justify-end gap-3 pb-8">

        <a href="{{ route('dashboard') }}"
           class="px-5 py-3 rounded-lg
                  border border-slate-300
                  bg-white text-slate-700
                  hover:bg-slate-50 transition">
            Batal
        </a>

        <button type="button"
                onclick="alert('Fitur upload akan dihubungkan ke backend pada tahap berikutnya.')"
                class="px-6 py-3 rounded-lg
                       bg-red-700 text-white
                       font-medium
                       hover:bg-red-800 transition">
            Upload Dokumen
        </button>

    </div>

</div>


{{-- Menampilkan nama file yang dipilih --}}
<script>

    const inputFile = document.getElementById('dokumen');
    const fileNameContainer = document.getElementById('file-name');
    const selectedFile = document.getElementById('selected-file');

    inputFile.addEventListener('change', function () {

        if (this.files.length > 0) {

            selectedFile.textContent = this.files[0].name;

            fileNameContainer.classList.remove('hidden');

        } else {

            fileNameContainer.classList.add('hidden');

        }

    });

</script>

@endsection