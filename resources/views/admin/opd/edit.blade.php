@extends('layouts.app')

@section('title', 'Edit OPD - Admin')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">

    <div>
        <a href="{{ route('admin.opd.index') }}" class="text-sm text-slate-500 hover:text-[#8B2424]">&larr; Kembali ke Kelola OPD</a>
        <h1 class="mt-2 text-xl font-semibold text-slate-800">Edit OPD</h1>
    </div>

    @include('admin.partials.flash')

    <form method="POST" action="{{ route('admin.opd.update', $opd) }}" class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf @method('PUT')

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Nama OPD <span class="text-red-500">*</span></label>
            <input type="text" name="nama_opd" value="{{ old('nama_opd', $opd->nama_opd) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Singkatan</label>
            <input type="text" name="singkatan" value="{{ old('singkatan', $opd->singkatan) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Alamat</label>
            <textarea name="alamat" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">{{ old('alamat', $opd->alamat) }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('admin.opd.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-[#8B2424] px-5 py-2 text-sm font-semibold text-white hover:bg-[#701C1C]">Simpan Perubahan</button>
        </div>
    </form>

</div>
@endsection
