@extends('layouts.auth')

@section('title', 'Email Terkirim - Sistem Verifikator Dokumen BRIDA')

@section('content')

<div class="w-full max-w-md">

    {{-- Card --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-8">

        {{-- Header --}}
        <div class="text-center">

            <h1 class="text-xl font-semibold text-slate-900">
                Email Terkirim
            </h1>

            <p class="mt-2 text-sm leading-6 text-slate-500">
                Tautan untuk mengatur ulang kata sandi telah dikirim
                ke alamat email yang Anda masukkan.
            </p>

        </div>

        {{-- Information --}}
        <div class="mt-6 rounded-lg border border-slate-200 bg-slate-50 p-4">

            <p class="text-sm leading-6 text-slate-600">
                Silakan periksa kotak masuk email Anda dan ikuti
                tautan yang diberikan untuk mengatur ulang kata sandi.
            </p>

            <p class="mt-2 text-sm leading-6 text-slate-500">
                Jika email belum diterima, periksa folder spam atau
                coba kirim ulang tautan pemulihan.
            </p>

        </div>

        <div class="mt-6">
            <a
                href="{{ route('password.reset') }}"
                class="block w-full rounded-lg bg-[#C62828] px-4 py-3
                    text-center text-sm font-medium text-white
                    hover:bg-[#8E1B1B]
                    transition"
            >
                Lanjutkan ke Reset Kata Sandi
            </a>
        </div>

        {{-- Resend --}}
        <div class="mt-6 text-center">

            <p class="text-sm text-slate-500">
                Belum menerima email?
            </p>

            <button
                type="button"
                class="mt-1 text-sm font-medium text-[#C62828] hover:text-[#8E1B1B] transition"
            >
                Kirim ulang tautan
            </button>

        </div>

        {{-- Back to Login --}}
        <div class="mt-6 pt-6 border-t border-slate-200 text-center">

            <a
                href="{{ route('login') }}"
                class="text-sm font-medium text-slate-600 hover:text-[#C62828] transition"
            >
                ← Kembali ke halaman masuk
            </a>

        </div>

    </div>

</div>

@endsection