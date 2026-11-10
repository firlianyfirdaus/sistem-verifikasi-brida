@extends('layouts.app')

@section('title', 'Master Data - Admin')

@section('content')
<div class="space-y-6">

    {{-- HEADER --}}
    <div>
        <h1 class="text-xl font-semibold text-slate-800">Master Data</h1>
        <p class="mt-1 text-sm text-slate-500">Kelola data acuan sistem: OPD, indikator penilaian, dan audit aktivitas.</p>
    </div>

    @include('admin.partials.flash')

    {{-- RINGKASAN --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total OPD</p>
            <p class="mt-1 text-2xl font-semibold text-slate-800">{{ $statistik['opd'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total Indikator</p>
            <p class="mt-1 text-2xl font-semibold text-slate-800">{{ $statistik['indikator'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total Pengguna</p>
            <p class="mt-1 text-2xl font-semibold text-slate-800">{{ $statistik['pengguna'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Versi Data (Tahun)</p>
            <p class="mt-1 text-2xl font-semibold text-slate-800">{{ $statistik['tahunData'] }}</p>
        </div>
    </div>

    {{-- MENU KELOLA --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

        <a href="{{ route('admin.opd.index') }}" class="group rounded-xl border border-slate-200 bg-white p-6 shadow-sm transition hover:border-[#8B2424]/40 hover:shadow-md">
            <div class="flex items-center gap-4">
                <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-red-50 text-[#8B2424]">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0H5m14 0h2M5 21H3m4-16h1m-1 4h1m-1 4h1m4-8h1m-1 4h1m-1 4h1"/></svg>
                </div>
                <div>
                    <p class="font-semibold text-slate-800 group-hover:text-[#8B2424]">Kelola OPD</p>
                    <p class="text-xs text-slate-500">Organisasi Perangkat Daerah</p>
                </div>
            </div>
        </a>

        <a href="{{ route('admin.indikator.index') }}" class="group rounded-xl border border-slate-200 bg-white p-6 shadow-sm transition hover:border-[#8B2424]/40 hover:shadow-md">
            <div class="flex items-center gap-4">
                <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-red-50 text-[#8B2424]">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </div>
                <div>
                    <p class="font-semibold text-slate-800 group-hover:text-[#8B2424]">Kelola Indikator</p>
                    <p class="text-xs text-slate-500">Indikator & parameter penilaian</p>
                </div>
            </div>
        </a>

        <a href="{{ route('admin.kelola-akun') }}" class="group rounded-xl border border-slate-200 bg-white p-6 shadow-sm transition hover:border-[#8B2424]/40 hover:shadow-md">
            <div class="flex items-center gap-4">
                <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-red-50 text-[#8B2424]">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
                <div>
                    <p class="font-semibold text-slate-800 group-hover:text-[#8B2424]">Kelola Akun</p>
                    <p class="text-xs text-slate-500">Pengguna & hak akses</p>
                </div>
            </div>
        </a>

        <a href="{{ route('admin.log-audit.index') }}" class="group rounded-xl border border-slate-200 bg-white p-6 shadow-sm transition hover:border-[#8B2424]/40 hover:shadow-md">
            <div class="flex items-center gap-4">
                <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-red-50 text-[#8B2424]">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div>
                    <p class="font-semibold text-slate-800 group-hover:text-[#8B2424]">Log Audit</p>
                    <p class="text-xs text-slate-500">Jejak aktivitas sistem</p>
                </div>
            </div>
        </a>

    </div>

</div>
@endsection
