@extends('layouts.auth')


@section('title', 'Masuk - Sistem Verifikator Dokumen BRIDA')


@section('content')

    <div>

        {{-- =================================================
             CARD
        ================================================== --}}

        <div class="rounded-xl border border-[#E1E1E1] bg-white px-7 py-8 shadow-[0_2px_10px_rgba(0,0,0,0.04)] sm:px-9 sm:py-9">


            {{-- HEADER CARD --}}

            <div class="mb-8">

                <h1 class="text-[26px] font-semibold tracking-tight text-[#252525]">
                    Selamat Datang
                </h1>

                <p class="mt-2 text-sm leading-6 text-[#777777]">
                    Silakan masuk ke akun Anda untuk melanjutkan.
                </p>

            </div>


            {{-- ERROR --}}

            @if ($errors->any())

                <div class="mb-6 rounded-md border border-[#E7B4B4] bg-[#FFF5F5] px-4 py-3">

                    <p class="text-sm font-medium text-[#8B2424]">
                        Email atau kata sandi tidak valid.
                    </p>

                    <p class="mt-1 text-xs text-[#A65A5A]">
                        Periksa kembali data yang Anda masukkan.
                    </p>

                </div>

            @endif


            {{-- FORM --}}

            <form
                action="{{ route('login') }}"
                method="POST"
                class="space-y-5"
            >

                @csrf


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
                        class="h-11 w-full rounded-md border border-[#D6D6D6] bg-white px-3.5 text-sm text-[#333333] outline-none transition placeholder:text-[#A5A5A5] hover:border-[#B8B8B8] focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10"
                    >

                </div>


                {{-- PASSWORD --}}

                <div>

                    <div class="mb-2 flex items-center justify-between">

                        <label
                            for="password"
                            class="text-sm font-medium text-[#444444]"
                        >
                            Kata Sandi
                        </label>

                        <a
                            href="{{ route('password.request') }}"
                            class="text-xs font-medium text-[#8B2424] hover:text-[#701C1C]"
                        >
                            Lupa kata sandi?
                        </a>

                    </div>


                    <div class="relative">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan kata sandi"
                            autocomplete="current-password"
                            required
                            class="h-11 w-full rounded-md border border-[#D6D6D6] bg-white px-3.5 pr-12 text-sm text-[#333333] outline-none transition placeholder:text-[#A5A5A5] hover:border-[#B8B8B8] focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10"
                        >


                        <button
                            type="button"
                            id="togglePassword"
                            class="absolute inset-y-0 right-0 flex items-center px-3.5 text-[#999999] hover:text-[#555555]"
                            aria-label="Tampilkan kata sandi"
                        >

                            <svg
                                id="eyeOpen"
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="1.7"
                                stroke="currentColor"
                                class="h-5 w-5"
                            >

                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12 18 18.75 12 18.75 2.25 12 2.25 12Z"
                                />

                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"
                                />

                            </svg>


                            <svg
                                id="eyeClosed"
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="1.7"
                                stroke="currentColor"
                                class="hidden h-5 w-5"
                            >

                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M3 3l18 18"
                                />

                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M10.58 10.58a2 2 0 0 0 2.84 2.84"
                                />

                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M9.88 5.09A10.8 10.8 0 0 1 12 4.75c6 0 9.75 7.25 9.75 7.25a18.4 18.4 0 0 1-3.04 3.93"
                                />

                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M6.23 6.23C3.73 8.05 2.25 12 2.25 12s3.75 7.25 9.75 7.25a9.9 9.9 0 0 0 4.03-.86"
                                />

                            </svg>

                        </button>

                    </div>

                </div>


                {{-- REMEMBER --}}

                <div class="flex items-center">

                    <input
                        type="checkbox"
                        id="remember"
                        name="remember"
                        class="h-4 w-4 rounded border-[#C8C8C8] text-[#8B2424] focus:ring-[#8B2424]"
                    >

                    <label
                        for="remember"
                        class="ml-2 text-sm text-[#777777]"
                    >
                        Ingat saya
                    </label>

                </div>


                {{-- BUTTON --}}

                <button
                    type="submit"
                    class="h-11 w-full rounded-md bg-[#8B2424] px-4 text-sm font-semibold text-white transition hover:bg-[#701C1C] focus:outline-none focus:ring-2 focus:ring-[#8B2424]/30 active:scale-[0.99]"
                >
                    Masuk
                </button>

            </form>


            {{-- REGISTER --}}

            <div class="mt-7 border-t border-[#EEEEEE] pt-6 text-center">

                <p class="text-sm text-[#777777]">

                    Belum memiliki akun?

                    <a
                        href="{{ route('register') }}"
                        class="ml-1 font-semibold text-[#8B2424] hover:text-[#701C1C]"
                    >
                        Daftar sekarang
                    </a>

                </p>

            </div>

        </div>


        {{-- BOTTOM TEXT --}}

        <p class="mt-5 text-center text-xs text-[#999999]">
            Gunakan akun yang telah terdaftar untuk mengakses sistem.
        </p>

    </div>

@endsection


@push('scripts')

<script>

document.addEventListener('DOMContentLoaded', function () {

    const password = document.getElementById('password');

    const toggle = document.getElementById('togglePassword');

    const eyeOpen = document.getElementById('eyeOpen');

    const eyeClosed = document.getElementById('eyeClosed');


    if (!password || !toggle) {
        return;
    }


    toggle.addEventListener('click', function () {

        const isHidden = password.type === 'password';


        password.type = isHidden
            ? 'text'
            : 'password';


        eyeOpen.classList.toggle(
            'hidden',
            isHidden
        );


        eyeClosed.classList.toggle(
            'hidden',
            !isHidden
        );


        toggle.setAttribute(
            'aria-label',
            isHidden
                ? 'Sembunyikan kata sandi'
                : 'Tampilkan kata sandi'
        );

    });

});

</script>

@endpush