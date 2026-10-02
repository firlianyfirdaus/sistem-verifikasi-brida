@extends('layouts.app')

@section('title', 'Dashboard - Sistem Verifikator Dokumen BRIDA')

@section('content')

<div class="space-y-6">

    {{-- =====================================================
        PAGE HEADER
    ====================================================== --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">

        <div>

            <h1 class="text-2xl font-semibold text-slate-900">
                Dashboard
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Selamat datang di Sistem Verifikator Dokumen BRIDA Kota Makassar.
            </p>

        </div>

        {{-- Upload Button --}}
        <a
            href="{{ route('upload.dokumen') }}"
            class="inline-flex items-center justify-center rounded-lg
                   bg-[#C62828] px-4 py-2.5
                   text-sm font-medium text-white
                   hover:bg-[#8E1B1B]
                   transition"
        >
            + Upload Dokumen
        </a>

    </div>


    {{-- =====================================================
        SUMMARY CARDS
    ====================================================== --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        {{-- Total Dokumen --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5">

            <p class="text-sm text-slate-500">
                Total Dokumen
            </p>

            <p class="mt-2 text-2xl font-semibold text-slate-900">
                24
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Seluruh dokumen yang diunggah
            </p>

        </div>


        {{-- Menunggu Verifikasi --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5">

            <p class="text-sm text-slate-500">
                Menunggu Verifikasi
            </p>

            <p class="mt-2 text-2xl font-semibold text-slate-900">
                8
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Sedang menunggu pemeriksaan
            </p>

        </div>


        {{-- Terverifikasi --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5">

            <p class="text-sm text-slate-500">
                Terverifikasi
            </p>

            <p class="mt-2 text-2xl font-semibold text-slate-900">
                12
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Dokumen telah disetujui
            </p>

        </div>


        {{-- Perlu Revisi --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5">

            <p class="text-sm text-slate-500">
                Perlu Revisi
            </p>

            <p class="mt-2 text-2xl font-semibold text-slate-900">
                4
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Dokumen perlu diperbaiki
            </p>

        </div>

    </div>


    {{-- =====================================================
        RECENT DOCUMENTS
    ====================================================== --}}
    <div class="rounded-xl border border-slate-200 bg-white">

        {{-- Table Header --}}
        <div class="flex flex-col gap-2 border-b border-slate-200 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">

            <div>

                <h2 class="text-base font-semibold text-slate-900">
                    Dokumen Terbaru
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Dokumen yang terakhir Anda unggah.
                </p>

            </div>

            <a
                href="#"
                class="text-sm font-medium text-[#C62828]
                       hover:text-[#8E1B1B] transition"
            >
                Lihat semua
            </a>

        </div>


        {{-- Table --}}
        <div class="overflow-x-auto">

            <table class="w-full min-w-[760px] text-left text-sm">

                <thead class="border-b border-slate-200 bg-slate-50">

                    <tr>

                        <th class="px-6 py-3 font-medium text-slate-600">
                            Nama Dokumen
                        </th>

                        <th class="px-6 py-3 font-medium text-slate-600">
                            Inovasi
                        </th>

                        <th class="px-6 py-3 font-medium text-slate-600">
                            Indikator
                        </th>

                        <th class="px-6 py-3 font-medium text-slate-600">
                            Tanggal
                        </th>

                        <th class="px-6 py-3 font-medium text-slate-600">
                            Status
                        </th>

                    </tr>

                </thead>


                <tbody class="divide-y divide-slate-100">

                    {{-- Document 1 --}}
                    <tr class="hover:bg-slate-50 transition">

                        <td class="px-6 py-4">

                            <p class="font-medium text-slate-700">
                                SK Inovasi Daerah.pdf
                            </p>

                            <p class="mt-0.5 text-xs text-slate-400">
                                PDF · 2.4 MB
                            </p>

                        </td>

                        <td class="px-6 py-4 text-slate-600">
                            Sistem Pelayanan Digital
                        </td>

                        <td class="px-6 py-4 text-slate-600">
                            Indikator 1
                        </td>

                        <td class="px-6 py-4 text-slate-500">
                            26 Sep 2026
                        </td>

                        <td class="px-6 py-4">

                            <span class="inline-flex rounded-full
                                         bg-green-50 px-2.5 py-1
                                         text-xs font-medium text-green-700">
                                Terverifikasi
                            </span>

                        </td>

                    </tr>


                    {{-- Document 2 --}}
                    <tr class="hover:bg-slate-50 transition">

                        <td class="px-6 py-4">

                            <p class="font-medium text-slate-700">
                                Laporan Inovasi.pdf
                            </p>

                            <p class="mt-0.5 text-xs text-slate-400">
                                PDF · 3.1 MB
                            </p>

                        </td>

                        <td class="px-6 py-4 text-slate-600">
                            Sistem Pelayanan Digital
                        </td>

                        <td class="px-6 py-4 text-slate-600">
                            Indikator 4
                        </td>

                        <td class="px-6 py-4 text-slate-500">
                            25 Sep 2026
                        </td>

                        <td class="px-6 py-4">

                            <span class="inline-flex rounded-full
                                         bg-yellow-50 px-2.5 py-1
                                         text-xs font-medium text-yellow-700">
                                Menunggu Verifikasi
                            </span>

                        </td>

                    </tr>


                    {{-- Document 3 --}}
                    <tr class="hover:bg-slate-50 transition">

                        <td class="px-6 py-4">

                            <p class="font-medium text-slate-700">
                                Daftar Hadir Kegiatan.pdf
                            </p>

                            <p class="mt-0.5 text-xs text-slate-400">
                                PDF · 1.8 MB
                            </p>

                        </td>

                        <td class="px-6 py-4 text-slate-600">
                            Sistem Pelayanan Digital
                        </td>

                        <td class="px-6 py-4 text-slate-600">
                            Indikator 7
                        </td>

                        <td class="px-6 py-4 text-slate-500">
                            24 Sep 2026
                        </td>

                        <td class="px-6 py-4">

                            <span class="inline-flex rounded-full
                                         bg-red-50 px-2.5 py-1
                                         text-xs font-medium text-red-700">
                                Perlu Revisi
                            </span>

                        </td>

                    </tr>


                    {{-- Document 4 --}}
                    <tr class="hover:bg-slate-50 transition">

                        <td class="px-6 py-4">

                            <p class="font-medium text-slate-700">
                                Surat Keputusan.pdf
                            </p>

                            <p class="mt-0.5 text-xs text-slate-400">
                                PDF · 2.1 MB
                            </p>

                        </td>

                        <td class="px-6 py-4 text-slate-600">
                            Inovasi Pelayanan Publik
                        </td>

                        <td class="px-6 py-4 text-slate-600">
                            Indikator 3
                        </td>

                        <td class="px-6 py-4 text-slate-500">
                            23 Sep 2026
                        </td>

                        <td class="px-6 py-4">

                            <span class="inline-flex rounded-full
                                         bg-green-50 px-2.5 py-1
                                         text-xs font-medium text-green-700">
                                Terverifikasi
                            </span>

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

    </div>


    {{-- =====================================================
        QUICK UPLOAD
    ====================================================== --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>

                <h2 class="text-base font-semibold text-slate-900">
                    Upload Bukti Dukung
                </h2>

                <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-500">
                    Unggah dokumen bukti dukung sesuai indikator dan
                    parameter yang ingin diklaim.
                </p>

            </div>


            <a
                href="#"
                class="inline-flex shrink-0 items-center justify-center
                       rounded-lg border border-[#C62828]
                       px-4 py-2.5
                       text-sm font-medium text-[#C62828]
                       hover:bg-red-50 transition"
            >
                Upload Dokumen
            </a>

        </div>

    </div>

</div>

@endsection