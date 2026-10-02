@extends('layouts.app')

@section('title', 'Daftar Inovasi - Sistem Verifikator Dokumen BRIDA')

@section('content')

<div class="space-y-6">

    {{-- PAGE HEADER --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Daftar Inovasi</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola inovasi dari OPD Anda.</p>
        </div>
        <a href="{{ route('inovator.inovasi.create') }}" class="flex items-center gap-2 rounded-lg bg-[#8B2424] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C] focus:outline-none focus:ring-2 focus:ring-[#8B2424]/30">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Inovasi
        </a>
    </div>

    {{-- NOTIFIKASI SUKSES --}}
    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3">
            <p class="text-sm font-medium text-green-700">{{ session('success') }}</p>
        </div>
    @endif

    {{-- TABEL INOVASI --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th scope="col" class="px-6 py-4 font-medium">Nomor Registrasi</th>
                        <th scope="col" class="px-6 py-4 font-medium">Nama Inovasi</th>
                        <th scope="col" class="px-6 py-4 font-medium">Tahun Ukur</th>
                        <th scope="col" class="px-6 py-4 font-medium">Tahapan</th>
                        <th scope="col" class="px-6 py-4 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($inovasis as $inovasi)
                        <tr class="transition hover:bg-slate-50">
                            <td class="whitespace-nowrap px-6 py-4 font-medium text-slate-900">
                                {{ $inovasi->nomor_registrasi }}
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-medium text-slate-900">{{ $inovasi->nama_inovasi }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $inovasi->opd?->nama_opd ?? $inovasi->opd_pengusul }}</p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                {{ $inovasi->tahun_ukur }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                @if ($inovasi->tahapan === 'Inisiasi')
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10">Inisiasi</span>
                                @elseif ($inovasi->tahapan === 'Uji Coba')
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-700/10">Uji Coba</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/10">Implementasi</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-medium">
                                <a href="{{ route('inovator.inovasi.edit', $inovasi->id) }}" class="text-[#8B2424] hover:text-[#701C1C] mr-3">Edit</a>
                                <a href="{{ route('inovator.inovasi.show', $inovasi->id) }}" class="text-slate-600 hover:text-slate-900">Klaim Indikator &rarr;</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-slate-500">
                                Belum ada inovasi yang didaftarkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@endsection
