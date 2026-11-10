@extends('layouts.app')

@section('title', 'Edit Akun - Admin')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">

    <div>
        <a href="{{ route('admin.kelola-akun') }}" class="text-sm text-slate-500 hover:text-[#8B2424]">&larr; Kembali ke Kelola Akun</a>
        <h1 class="mt-2 text-xl font-semibold text-slate-800">Edit Akun</h1>
        <p class="mt-1 text-sm text-slate-500">Perbarui data pengguna, peran, dan OPD.</p>
    </div>

    @include('admin.partials.flash')

    <form method="POST" action="{{ route('admin.akun.update', $akun) }}" class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf @method('PUT')

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Nama Lengkap <span class="text-red-500">*</span></label>
            <input type="text" name="name" value="{{ old('name', $akun->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Email <span class="text-red-500">*</span></label>
            <input type="email" name="email" value="{{ old('email', $akun->email) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Peran <span class="text-red-500">*</span></label>
                <select name="peran" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    @foreach ($daftarPeran as $peran)
                        <option value="{{ $peran }}" @selected(old('peran', $peranSaatIni) === $peran)>{{ $peran }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">OPD</label>
                <select name="id_opd" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    <option value="">— Tanpa OPD —</option>
                    @foreach ($opds as $opd)
                        <option value="{{ $opd->id }}" @selected(old('id_opd', $akun->id_opd) == $opd->id)>{{ $opd->nama_opd }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="rounded-lg bg-slate-50 px-4 py-3 text-xs text-slate-500">
            Status akun: <span class="font-medium">{{ $akun->status_aktif ? 'Aktif' : 'Nonaktif' }}</span>.
            Gunakan tombol di daftar akun untuk mengubah status atau mereset kata sandi.
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('admin.kelola-akun') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-[#8B2424] px-5 py-2 text-sm font-semibold text-white hover:bg-[#701C1C]">Simpan Perubahan</button>
        </div>
    </form>

</div>
@endsection
