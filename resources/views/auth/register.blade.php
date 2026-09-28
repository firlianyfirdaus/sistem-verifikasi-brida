@extends('layouts.auth')

@section('title', 'Daftar - Sistem Verifikator Dokumen BRIDA')

@section('content')

<div class="mx-auto w-full max-w-[430px]">

    <div class="rounded-xl border border-[#DFDFDF] bg-white p-7 shadow-[0_3px_14px_rgba(0,0,0,0.05)] sm:p-8">

        {{-- HEADER --}}
        <div class="mb-7">

            <h1 class="text-[25px] font-semibold tracking-tight text-[#292929]">
                Buat Akun
            </h1>

            <p class="mt-2 text-sm leading-6 text-[#777777]">
                Lengkapi informasi berikut untuk membuat akun
                Sistem Verifikator Dokumen BRIDA.
            </p>

        </div>


        {{-- ERROR --}}
        @if ($errors->any())

            <div class="mb-5 rounded-md border border-[#E5B8B8] bg-[#FFF6F6] px-4 py-3">

                <p class="text-sm font-medium text-[#8B2424]">
                    Data belum dapat diproses.
                </p>

                <ul class="mt-1 list-inside list-disc text-xs leading-5 text-[#A06464]">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

            </div>

        @endif


        {{-- FORM --}}
        <form
            action="#"
            method="POST"
            class="space-y-4"
        >

            @csrf


            {{-- NAMA --}}
            <div>

                <label
                    for="name"
                    class="mb-2 block text-sm font-medium text-[#444444]"
                >
                    Nama Lengkap
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    placeholder="Masukkan nama lengkap"
                    autocomplete="name"
                    required
                    class="h-11 w-full rounded-md border border-[#D4D4D4] bg-white px-3.5 text-sm text-[#333333] outline-none transition placeholder:text-[#AAAAAA] hover:border-[#B8B8B8] focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10"
                >

            </div>


            {{-- EMAIL --}}
            <div>

                <label
                    for="email"
                    class="mb-2 block text-sm font-medium text-[#444444]"
                >
                    Email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="nama@email.com"
                    autocomplete="email"
                    required
                    class="h-11 w-full rounded-md border border-[#D4D4D4] bg-white px-3.5 text-sm text-[#333333] outline-none transition placeholder:text-[#AAAAAA] hover:border-[#B8B8B8] focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10"
                >

            </div>


            {{-- INSTANSI --}}
            <div>

                <label
                    for="institution"
                    class="mb-2 block text-sm font-medium text-[#444444]"
                >
                    Instansi / OPD
                </label>

                <input
                    type="text"
                    id="institution"
                    name="institution"
                    value="{{ old('institution') }}"
                    placeholder="Masukkan nama instansi atau OPD"
                    autocomplete="organization"
                    required
                    class="h-11 w-full rounded-md border border-[#D4D4D4] bg-white px-3.5 text-sm text-[#333333] outline-none transition placeholder:text-[#AAAAAA] hover:border-[#B8B8B8] focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10"
                >

            </div>


            {{-- PASSWORD --}}
            <div>

                <label
                    for="password"
                    class="mb-2 block text-sm font-medium text-[#444444]"
                >
                    Kata Sandi
                </label>

                <div class="relative">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        autocomplete="new-password"
                        minlength="8"
                        required
                        class="h-11 w-full rounded-md border border-[#D4D4D4] bg-white px-3.5 pr-24 text-sm text-[#333333] outline-none transition placeholder:text-[#AAAAAA] hover:border-[#B8B8B8] focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10"
                    >

                    <button
                        type="button"
                        id="togglePassword"
                        class="absolute inset-y-0 right-0 px-3 text-xs font-medium text-[#8B2424] hover:text-[#701C1C]"
                    >
                        Tampilkan
                    </button>

                </div>

                {{-- PASSWORD STRENGTH --}}
                <div class="mt-2">

                    <div class="flex h-1 overflow-hidden rounded-full bg-[#EAEAEA]">

                        <div
                            id="strengthBar"
                            class="w-0 rounded-full transition-all duration-300"
                        ></div>

                    </div>

                    <p
                        id="strengthText"
                        class="mt-1 text-[11px] text-[#999999]"
                    ></p>

                </div>

            </div>


            {{-- CONFIRM PASSWORD --}}
            <div>

                <label
                    for="password_confirmation"
                    class="mb-2 block text-sm font-medium text-[#444444]"
                >
                    Konfirmasi Kata Sandi
                </label>

                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    placeholder="Masukkan kembali kata sandi"
                    autocomplete="new-password"
                    minlength="8"
                    required
                    class="h-11 w-full rounded-md border border-[#D4D4D4] bg-white px-3.5 text-sm text-[#333333] outline-none transition placeholder:text-[#AAAAAA] hover:border-[#B8B8B8] focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10"
                >

            </div>


            {{-- TERMS --}}
            <div class="flex items-start gap-2.5 pt-1">

                <input
                    type="checkbox"
                    id="terms"
                    name="terms"
                    required
                    class="mt-0.5 h-4 w-4 rounded border-[#C8C8C8] text-[#8B2424] focus:ring-[#8B2424]"
                >

                <label
                    for="terms"
                    class="text-xs leading-5 text-[#777777]"
                >
                    Saya menyetujui ketentuan penggunaan
                    sistem BRIDA.
                </label>

            </div>


            {{-- BUTTON --}}
            <button
                type="submit"
                class="mt-2 h-11 w-full rounded-md bg-[#8B2424] px-4 text-sm font-semibold text-white transition hover:bg-[#701C1C] focus:outline-none focus:ring-2 focus:ring-[#8B2424]/30 active:scale-[0.99]"
            >
                Buat Akun
            </button>

        </form>


        {{-- LOGIN --}}
        <div class="mt-6 border-t border-[#EEEEEE] pt-6 text-center">

            <p class="text-sm text-[#777777]">

                Sudah memiliki akun?

                <a
                    href="{{ route('login') }}"
                    class="ml-1 font-semibold text-[#8B2424] hover:text-[#701C1C]"
                >
                    Masuk di sini
                </a>

            </p>

        </div>

    </div>


    <p class="mt-4 text-center text-xs text-[#999999]">
        Data akun digunakan untuk keperluan akses sistem.
    </p>

</div>

@endsection


@push('scripts')

<script>

document.addEventListener('DOMContentLoaded', function () {

    const password = document.getElementById('password');
    const toggle = document.getElementById('togglePassword');
    const bar = document.getElementById('strengthBar');
    const text = document.getElementById('strengthText');


    if (!password) {
        return;
    }


    // Tampilkan / sembunyikan password

    if (toggle) {

        toggle.addEventListener('click', function () {

            const hidden = password.type === 'password';

            password.type = hidden ? 'text' : 'password';

            toggle.textContent = hidden
                ? 'Sembunyikan'
                : 'Tampilkan';

        });

    }


    // Password strength

    password.addEventListener('input', function () {

        const value = password.value;

        let score = 0;

        if (value.length >= 8) score++;
        if (/[A-Z]/.test(value)) score++;
        if (/[0-9]/.test(value)) score++;
        if (/[^A-Za-z0-9]/.test(value)) score++;


        if (score === 0) {

            bar.style.width = '0%';
            bar.className = 'w-0 rounded-full transition-all duration-300';
            text.textContent = '';

        } else if (score === 1) {

            bar.style.width = '25%';
            bar.className = 'h-full rounded-full bg-red-400 transition-all duration-300';
            text.textContent = 'Kata sandi lemah';

        } else if (score === 2) {

            bar.style.width = '50%';
            bar.className = 'h-full rounded-full bg-amber-400 transition-all duration-300';
            text.textContent = 'Kata sandi cukup';

        } else if (score === 3) {

            bar.style.width = '75%';
            bar.className = 'h-full rounded-full bg-blue-500 transition-all duration-300';
            text.textContent = 'Kata sandi baik';

        } else {

            bar.style.width = '100%';
            bar.className = 'h-full rounded-full bg-emerald-500 transition-all duration-300';
            text.textContent = 'Kata sandi kuat';

        }

    });

});

</script>

@endpush