@php $ind = $indikator ?? null; @endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">Nomor Urut <span class="text-red-500">*</span></label>
        <input type="number" name="nomor_urut" min="1" max="50" value="{{ old('nomor_urut', $ind?->nomor_urut) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">Kode Indikator</label>
        <input type="text" name="kode_indikator" value="{{ old('kode_indikator', $ind?->kode_indikator) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">Tahun Berlaku <span class="text-red-500">*</span></label>
        <input type="number" name="tahun_berlaku" min="2000" max="2099" value="{{ old('tahun_berlaku', $ind?->tahun_berlaku ?? date('Y')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
    </div>
</div>

<div>
    <label class="mb-1 block text-sm font-medium text-slate-700">Nama Indikator <span class="text-red-500">*</span></label>
    <input type="text" name="nama" value="{{ old('nama', $ind?->nama) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
</div>

<div>
    <label class="mb-1 block text-sm font-medium text-slate-700">Definisi Operasional</label>
    <textarea name="definisi_operasional" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">{{ old('definisi_operasional', $ind?->definisi_operasional) }}</textarea>
</div>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">Bobot <span class="text-red-500">*</span></label>
        <input type="number" name="bobot" min="0" max="100" value="{{ old('bobot', $ind?->bobot ?? 0) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">Arketipe Verifikasi</label>
        <input type="text" name="arketipe_verifikasi" value="{{ old('arketipe_verifikasi', $ind?->arketipe_verifikasi) }}" placeholder="teks / tabel / video / manual" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
    </div>
    <div class="flex items-end">
        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
            <input type="hidden" name="wajib" value="0">
            <input type="checkbox" name="wajib" value="1" @checked(old('wajib', $ind?->wajib)) class="h-4 w-4 rounded border-slate-300 text-[#8B2424] focus:ring-[#8B2424]">
            Indikator Wajib
        </label>
    </div>
</div>
