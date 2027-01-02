@extends('layouts.app')

@section('title', 'Kelola Indikator - Admin')

@section('content')
<div class="space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route('admin.master-data') }}" class="text-sm text-slate-500 hover:text-[#8B2424]">&larr; Master Data</a>
            <h1 class="mt-2 text-xl font-semibold text-slate-800">Kelola Indikator</h1>
            <p class="mt-1 text-sm text-slate-500">Indikator Inovasi Daerah (IID) beserta parameter penilaiannya.</p>
        </div>
        <a href="{{ route('admin.indikator.create') }}" class="flex items-center gap-2 rounded-lg bg-[#8B2424] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C]">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Indikator
        </a>
    </div>

    @include('admin.partials.flash')

    @if ($tahunOptions->isNotEmpty())
    <form method="GET" action="{{ route('admin.indikator.index') }}" class="flex items-center gap-2">
        <label class="text-sm font-medium text-slate-600">Tahun berlaku:</label>
        <select name="tahun" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
            @foreach ($tahunOptions as $t)
                <option value="{{ $t }}" @selected($tahun == $t)>{{ $t }}</option>
            @endforeach
        </select>
    </form>
    @endif

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5 font-medium text-center">No.</th>
                        <th class="px-5 py-3.5 font-medium">Nama Indikator</th>
                        <th class="px-4 py-3.5 font-medium text-center">Bobot</th>
                        <th class="px-4 py-3.5 font-medium text-center">Wajib</th>
                        <th class="px-4 py-3.5 font-medium text-center">Parameter</th>
                        <th class="px-5 py-3.5 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($indikators as $ind)
                        <tr class="transition hover:bg-slate-50">
                            <td class="px-4 py-4 text-center font-medium text-slate-900">{{ $ind->nomor_urut }}</td>
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-900">{{ $ind->nama }}</p>
                                @if ($ind->arketipe_verifikasi)
                                    <p class="text-xs text-slate-500">Arketipe: {{ $ind->arketipe_verifikasi }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-center">{{ $ind->bobot }}</td>
                            <td class="px-4 py-4 text-center">
                                @if ($ind->wajib)
                                    <span class="inline-flex items-center rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-[#8B2424] ring-1 ring-inset ring-red-600/20">Wajib</span>
                                @else
                                    <span class="text-xs text-slate-400">Opsional</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-center">{{ $ind->parameters_count }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.indikator.show', $ind) }}" title="Detail & Parameter" class="rounded-md border border-slate-200 p-1.5 text-slate-500 hover:bg-slate-100 hover:text-[#8B2424]">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>
                                    <a href="{{ route('admin.indikator.edit', ['indikator' => $ind, 'dari' => 'daftar']) }}" title="Edit" class="rounded-md border border-slate-200 p-1.5 text-slate-500 hover:bg-slate-100 hover:text-[#8B2424]">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>
                                    <form method="POST" action="{{ route('admin.indikator.destroy', $ind) }}" data-konfirmasi="Indikator &quot;{{ $ind->nama }}&quot; beserta seluruh parameternya akan dihapus." data-konfirmasi-judul="Hapus indikator?" data-konfirmasi-ya="Ya, hapus" data-bahaya>
                                        @csrf @method('DELETE')
                                        <button type="submit" title="Hapus" class="rounded-md border border-slate-200 p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada indikator untuk tahun ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
