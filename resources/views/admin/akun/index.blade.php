@extends('layouts.app')

@section('title', 'Kelola Akun - Admin')

@section('content')
<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Kelola Akun</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola pengguna, peran, dan status akses sistem.</p>
        </div>
        <a href="{{ route('admin.akun.create') }}" class="flex items-center gap-2 rounded-lg bg-[#8B2424] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C]">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Akun
        </a>
    </div>

    @include('admin.partials.flash')

    {{-- FILTER --}}
    <form method="GET" action="{{ route('admin.kelola-akun') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            <div class="col-span-2">
                <label class="mb-1 block text-xs font-medium text-slate-600">Cari Nama / Email</label>
                <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Ketik kata kunci..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Peran</label>
                <select name="peran" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    <option value="">Semua</option>
                    @foreach ($daftarPeran as $peran)
                        <option value="{{ $peran }}" @selected(request('peran') === $peran)>{{ $peran }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">OPD</label>
                <select name="opd" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    <option value="">Semua</option>
                    @foreach ($opds as $opd)
                        <option value="{{ $opd->id }}" @selected(request('opd') == $opd->id)>{{ \Illuminate\Support\Str::limit($opd->nama_opd, 25) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    <option value="">Semua</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
        </div>
        <div class="mt-3 flex gap-2">
            <button type="submit" class="rounded-lg bg-[#8B2424] px-4 py-2 text-sm font-semibold text-white hover:bg-[#701C1C]">Filter</button>
            <a href="{{ route('admin.kelola-akun') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Reset</a>
        </div>
    </form>

    {{-- TABEL --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5 font-medium">Nama / Email</th>
                        <th class="px-5 py-3.5 font-medium">Peran</th>
                        <th class="px-5 py-3.5 font-medium">OPD</th>
                        <th class="px-4 py-3.5 font-medium text-center">Status</th>
                        <th class="px-5 py-3.5 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($pengguna as $u)
                        <tr x-data="{ confirmDelete: false }" class="transition hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-900">{{ $u->name }}</p>
                                <p class="text-xs text-slate-500">{{ $u->email }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @php $role = $u->getRoleNames()->first(); @endphp
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">{{ $role ?? '—' }}</span>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $u->opd?->singkatan ?? $u->opd?->nama_opd ?? '—' }}</td>
                            <td class="px-4 py-4 text-center">
                                @if ($u->status_aktif)
                                    <span class="inline-flex items-center rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-700 ring-1 ring-inset ring-green-600/20">Aktif</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    {{-- Reset Sandi --}}
                                    <form method="POST" action="{{ route('admin.akun.reset-password', $u) }}" data-konfirmasi="Kata sandi {{ $u->name }} akan diganti dengan sandi sementara yang ditampilkan setelah ini." data-konfirmasi-judul="Reset kata sandi?" data-konfirmasi-ya="Ya, reset">
                                        @csrf @method('PATCH')
                                        <button type="submit" title="Reset Kata Sandi" class="rounded-md border border-slate-200 p-1.5 text-slate-500 hover:bg-amber-50 hover:text-amber-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                        </button>
                                    </form>
                                    {{-- Toggle Status --}}
                                    @if ($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.akun.toggle-status', $u) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" title="{{ $u->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}" class="rounded-md border border-slate-200 p-1.5 text-slate-500 hover:bg-slate-100">
                                            @if ($u->status_aktif)
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                            @else
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7"/></svg>
                                            @endif
                                        </button>
                                    </form>
                                    @endif
                                    {{-- Edit --}}
                                    <a href="{{ route('admin.akun.edit', $u) }}" title="Edit" class="rounded-md border border-slate-200 p-1.5 text-slate-500 hover:bg-slate-100 hover:text-[#8B2424]">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>
                                    {{-- Hapus --}}
                                    @if ($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.akun.destroy', $u) }}" data-konfirmasi="Akun {{ $u->name }} akan dihapus permanen." data-konfirmasi-judul="Hapus akun?" data-konfirmasi-ya="Ya, hapus" data-bahaya>
                                        @csrf @method('DELETE')
                                        <button type="submit" title="Hapus" class="rounded-md border border-slate-200 p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada akun yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $pengguna->links() }}</div>

</div>
@endsection
