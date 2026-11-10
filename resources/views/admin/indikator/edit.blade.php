@extends('layouts.app')

@section('title', 'Edit Indikator - Admin')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">

    <div>
        <a href="{{ route('admin.indikator.show', $indikator) }}" class="text-sm text-slate-500 hover:text-[#8B2424]">&larr; Kembali ke Detail Indikator</a>
        <h1 class="mt-2 text-xl font-semibold text-slate-800">Edit Indikator</h1>
    </div>

    @include('admin.partials.flash')

    <form method="POST" action="{{ route('admin.indikator.update', $indikator) }}" class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf @method('PUT')
        @include('admin.indikator.form')

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('admin.indikator.show', $indikator) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-[#8B2424] px-5 py-2 text-sm font-semibold text-white hover:bg-[#701C1C]">Simpan Perubahan</button>
        </div>
    </form>

</div>
@endsection
