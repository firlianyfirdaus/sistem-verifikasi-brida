@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi - Sistem Verifikator Dokumen BRIDA')

@section('content')

<div class="mx-auto w-full max-w-[430px]">

    <div class="rounded-xl border border-[#DFDFDF] bg-white p-7 shadow-[0_3px_14px_rgba(0,0,0,0.05)] sm:p-8">

        {{-- BACK --}}
        <a
            href="{{ route('login') }}"
            class="mb-7 inline-flex items-center gap-2 text-xs font-medium text-[#777777] transition hover:text-[#8B2424]"
        >

            <svg
                class="h-4 w-4"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    d="M19 12H5m6 6l-6-6 6-6"
                />
            </svg>

            Kembali ke Login

        </a>


        {{-- HEADER --}}
        <div class="mb-7">

            <h1 class="text-[25px] font-semibold tracking-tight text-[#292929]">
                Lupa Kata Sandi?
            </h1>


            <p class="mt-2 text-sm leading-6 text-[#777777]">
                Masukkan email yang terdaftar. Kami akan
                mengirimkan tautan untuk mengatur ulang
                kata sandi Anda.
            </p>

        </div>


        {{-- PESAN SUKSES GENERIK --}}
        @if (session('status'))
            <div class="mb-5 rounded-md border border-green-200 bg-green-50 px-4 py-3">
                <p class="text-sm text-green-700">{{ session('status') }}</p>
            </div>
        @endif

        {{-- FORM --}}
        <form
            action="{{ route('password.email') }}"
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
                    class="h-11 w-full rounded-md border border-[#D4D4D4] bg-white px-3.5 text-sm text-[#333333] outline-none transition placeholder:text-[#AAAAAA] hover:border-[#B8B8B8] focus:border-[#8B2424] focus:ring-2 focus:ring-[#8B2424]/10"
                >

            </div>


            {{-- BUTTON --}}
            <button
                type="submit"
                class="h-11 w-full rounded-md bg-[#8B2424] px-4 text-sm font-semibold text-white transition hover:bg-[#701C1C] focus:outline-none focus:ring-2 focus:ring-[#8B2424]/30 active:scale-[0.99]"
            >
                Kirim Tautan Pemulihan
            </button>

        </form>


        {{-- INFORMATION --}}
        <div class="mt-6 border-t border-[#EEEEEE] pt-5">

            <div class="flex gap-3">

                <div class="mt-0.5 shrink-0">

                    <svg
                        class="h-4 w-4 text-[#8B2424]"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="1.7"
                            d="M12 9v3m0 4h.01M10.3 3.5h3.4l7 12.1a2 2 0 01-1.73 3H5.03a2 2 0 01-1.73-3l7-12.1z"
                        />
                    </svg>

                </div>

                <p class="text-xs leading-5 text-[#888888]">
                    Jika email terdaftar, sistem akan mengirimkan
                    instruksi pemulihan ke alamat tersebut.
                </p>

            </div>

        </div>

    </div>


    <p class="mt-4 text-center text-xs text-[#999999]">
        Pastikan Anda memiliki akses ke email yang digunakan.
    </p>

</div>

@endsection