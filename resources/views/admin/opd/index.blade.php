@extends('layouts.app')

@section('title', 'Kelola OPD - Admin')

@section('content')
<div class="space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route('admin.master-data') }}" class="text-sm text-slate-500 hover:text-[#8B2424]">&larr; Master Data</a>
            <h1 class="mt-2 text-xl font-semibold text-slate-800">Kelola OPD</h1>
            <p class="mt-1 text-sm text-slate-500">Organisasi Perangkat Daerah pengusul inovasi.</p>
        </div>
        <a href="{{ route('admin.opd.create') }}" class="flex items-center gap-2 rounded-lg bg-[#8B2424] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C]">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah OPD
        </a>
    </div>

    @include('admin.partials.flash')

    <form method="GET" action="{{ route('admin.opd.index') }}" class="flex gap-2">
        <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari nama atau singkatan OPD..." class="w-full max-w-sm rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
        <button type="submit" class="rounded-lg bg-[#8B2424] px-4 py-2 text-sm font-semibold text-white hover:bg-[#701C1C]">Cari</button>
        @if (request('cari'))
            <a href="{{ route('admin.opd.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Reset</a>
        @endif
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5 font-medium">Nama OPD</th>
                        <th class="px-5 py-3.5 font-medium">Singkatan</th>
                        <th class="px-4 py-3.5 font-medium text-center">Pengguna</th>
                        <th class="px-4 py-3.5 font-medium text-center">Inovasi</th>
                        <th class="px-5 py-3.5 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($opds as $opd)
                        <tr class="transition hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-900">{{ $opd->nama_opd }}</p>
                                @if ($opd->alamat)
                                    <p class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($opd->alamat, 60) }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">{{ $opd->singkatan ?? '—' }}</td>
                            <td class="px-4 py-4 text-center">{{ $opd->pengguna_count }}</td>
                            <td class="px-4 py-4 text-center">{{ $opd->inovasis_count }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.opd.edit', $opd) }}" title="Edit" class="rounded-md border border-slate-200 p-1.5 text-slate-500 hover:bg-slate-100 hover:text-[#8B2424]">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>
                                    <form method="POST" action="{{ route('admin.opd.destroy', $opd) }}" data-konfirmasi="OPD {{ $opd->nama_opd }} akan dihapus." data-konfirmasi-judul="Hapus OPD?" data-konfirmasi-ya="Ya, hapus" data-bahaya>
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
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada data OPD.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $opds->links() }}</div>

</div>
@endsection
