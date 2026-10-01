@extends('layouts.app')

@section('title', 'Profil Saya - Sistem Verifikator Dokumen BRIDA')

@section('content')

<div class="space-y-6 pb-20">

    {{-- PAGE HEADER --}}
    <div class="flex items-center gap-4">
        <a href="{{ route('dashboard') }}" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-200">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
        </a>
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Profil Saya</h1>
            <p class="mt-0.5 text-sm text-slate-500">Kelola informasi akun Anda.</p>
        </div>
    </div>


    {{-- NOTIFIKASI SUKSES --}}
    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3">
            <p class="text-sm font-medium text-green-700">{{ session('success') }}</p>
        </div>
    @endif


    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    {{-- ==============================================================
         KARTU 1: INFORMASI PROFIL (nama + foto)
    =============================================================== --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm h-fit">

        <h2 class="mb-5 text-base font-semibold text-slate-800">Informasi Profil</h2>

        <form
            action="{{ route('profil.update-info') }}"
            method="POST"
            enctype="multipart/form-data"
            class="space-y-5"
        >
            @csrf

            {{-- FOTO PROFIL --}}
            <div class="flex items-center gap-5">

                {{-- Avatar + tombol ganti (klik avatar untuk pilih file) --}}
                <div class="relative group cursor-pointer" onclick="document.getElementById('foto_profil').click()">

                    {{-- Foto atau inisial --}}
                    @if ($user->foto_profil)
                        <img
                            id="foto_preview"
                            src="{{ Storage::url($user->foto_profil) }}"
                            alt="Foto Profil"
                            class="h-24 w-24 rounded-full object-cover ring-2 ring-slate-200"
                        >
                    @else
                        <div
                            id="foto_inisial"
                            class="flex h-24 w-24 items-center justify-center rounded-full bg-[#C62828] text-3xl font-semibold uppercase text-white ring-2 ring-slate-200"
                        >
                            {{ substr($user->name, 0, 1) }}
                        </div>
                        <img
                            id="foto_preview"
                            src=""
                            alt="Foto Profil"
                            class="hidden h-24 w-24 rounded-full object-cover ring-2 ring-slate-200"
                        >
                    @endif

                    {{-- Overlay ikon kamera saat hover --}}
                    <div class="absolute inset-0 flex items-center justify-center rounded-full
                                bg-black/40 opacity-0 transition-opacity group-hover:opacity-100">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 text-white" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M3 9a2 2 0 0 1 2-2h.93a2 2 0 0 0 1.664-.89l.812-1.22A2 2 0 0 1 10.07 4h3.86a2 2 0 0 1 1.664.89l.812 1.22A2 2 0 0 0 18.07 7H19a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9Z" />
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M15 13a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                    </div>

                </div>

                {{-- Info teks --}}
                <div>
                    <p class="text-sm font-medium text-slate-700">Foto Profil</p>
                    <p class="mt-0.5 text-xs text-slate-400">Klik pada foto untuk mengganti.</p>
                    <p class="mt-0.5 text-xs text-slate-400">Format: JPG, JPEG, PNG · Maks 2 MB</p>
                    
                    {{-- Container Error Client-Side (JS) --}}
                    <p id="foto_error_msg" class="mt-1.5 text-xs text-red-600 hidden font-medium"></p>
                    
                    {{-- Error Server-Side (Laravel) --}}
                    @error('foto_profil')
                        <p class="mt-1.5 text-xs text-red-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Input file tersembunyi --}}
                <input
                    type="file"
                    id="foto_profil"
                    name="foto_profil"
                    accept="image/jpg,image/jpeg,image/png"
                    class="hidden"
                >

            </div>


            {{-- NAMA --}}
            <div>
                <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Nama Lengkap <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $user->name) }}"
                    required
                    class="h-10 w-full rounded-lg border border-slate-300 px-3.5 text-sm outline-none
                           transition focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10
                           @error('name') border-red-400 @enderror"
                >
                @error('name')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>


            {{-- READ-ONLY: EMAIL --}}
            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">
                    Email
                </label>
                <div class="flex h-10 items-center rounded-lg border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-500">
                    {{ $user->email }}
                </div>
                <p class="mt-1 text-xs text-slate-400">Email tidak dapat diubah.</p>
            </div>


            {{-- READ-ONLY: PERAN --}}
            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">Peran</label>
                <div class="flex h-10 items-center rounded-lg border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-500">
                    {{ $user->getRoleNames()->first() ?? '-' }}
                </div>
                <p class="mt-1 text-xs text-slate-400">Peran ditentukan oleh Administrator.</p>
            </div>


            {{-- READ-ONLY: OPD --}}
            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">OPD</label>
                <div class="flex h-10 items-center rounded-lg border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-500">
                    {{ $user->opd?->nama_opd ?? 'Belum ditentukan' }}
                </div>
                <p class="mt-1 text-xs text-slate-400">OPD ditentukan oleh Administrator.</p>
            </div>


            <div class="flex justify-end pt-2">
                <button
                    type="submit"
                    class="rounded-lg bg-[#8B2424] px-5 py-2.5 text-sm font-semibold text-white
                           transition hover:bg-[#701C1C] focus:outline-none focus:ring-2
                           focus:ring-[#8B2424]/30 active:scale-[0.99]"
                >
                    Simpan Perubahan
                </button>
            </div>

        </form>

    </div>


    {{-- ==============================================================
         KARTU 2: UBAH KATA SANDI
    =============================================================== --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm h-fit">

        <h2 class="mb-5 text-base font-semibold text-slate-800">Ubah Kata Sandi</h2>

        <form
            action="{{ route('profil.update-password') }}"
            method="POST"
            class="space-y-5"
        >
            @csrf

            {{-- KATA SANDI SAAT INI --}}
            <div>
                <label for="current_password" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Kata Sandi Saat Ini <span class="text-red-500">*</span>
                </label>
                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    required
                    class="h-10 w-full rounded-lg border border-slate-300 px-3.5 text-sm outline-none
                           transition focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10
                           @error('current_password') border-red-400 @enderror"
                >
                @error('current_password')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>


            {{-- KATA SANDI BARU --}}
            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Kata Sandi Baru <span class="text-red-500">*</span>
                </label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    class="h-10 w-full rounded-lg border border-slate-300 px-3.5 text-sm outline-none
                           transition focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10
                           @error('password') border-red-400 @enderror"
                >
                @error('password')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1.5 text-xs text-slate-400">
                    Min. 8 karakter, mengandung huruf besar, huruf kecil, angka, dan simbol.
                </p>
            </div>


            {{-- KONFIRMASI KATA SANDI BARU --}}
            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Konfirmasi Kata Sandi Baru <span class="text-red-500">*</span>
                </label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    required
                    class="h-10 w-full rounded-lg border border-slate-300 px-3.5 text-sm outline-none
                           transition focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10"
                >
            </div>


            <div class="flex justify-end pt-4 border-t border-slate-100 mt-2">
                <button
                    type="submit"
                    class="rounded-lg bg-[#8B2424] px-6 py-2.5 text-sm font-semibold text-white
                           transition hover:bg-[#701C1C] focus:outline-none focus:ring-2
                           focus:ring-[#8B2424]/30 active:scale-[0.99]"
                >
                    Perbarui Kata Sandi
                </button>
            </div>

        </form>

    </div>

    </div>

</div>

@endsection


@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input    = document.getElementById('foto_profil');
    const preview  = document.getElementById('foto_preview');
    const inisial  = document.getElementById('foto_inisial');
    const errorMsg = document.getElementById('foto_error_msg');

    if (!input || !preview) return;

    input.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;

        // Reset pesan error
        if (errorMsg) errorMsg.classList.add('hidden');

        // Validasi ukuran maksimal 2 MB (2 * 1024 * 1024 bytes)
        if (file.size > 2 * 1024 * 1024) {
            if (errorMsg) {
                errorMsg.textContent = 'Ukuran file terlalu besar! Maksimal 2 MB.';
                errorMsg.classList.remove('hidden');
            }
            // Reset input agar tidak disubmit
            this.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            // Tampilkan preview, sembunyikan inisial jika ada
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            if (inisial) inisial.classList.add('hidden');
        };
        reader.readAsDataURL(file);
    });
});
</script>
@endpush
