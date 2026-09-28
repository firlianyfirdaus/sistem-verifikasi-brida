@extends('layouts.auth')

@section('title', 'Reset Kata Sandi - Sistem Verifikator Dokumen BRIDA')

@section('content')

<div class="w-full max-w-md">

    {{-- Card --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-8">

        {{-- Header --}}
        <div class="text-center">

            <h1 class="text-xl font-semibold text-slate-900">
                Atur Ulang Kata Sandi
            </h1>

            <p class="mt-2 text-sm leading-6 text-slate-500">
                Buat kata sandi baru untuk mengamankan akun Anda.
            </p>

        </div>

        {{-- Form --}}
        <form
            action="#"
            method="POST"
            class="mt-6 space-y-5"
        >

            @csrf

            {{-- Password Baru --}}
            <div>

                <label
                    for="password"
                    class="block text-sm font-medium text-slate-700 mb-2"
                >
                    Kata Sandi Baru
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan kata sandi baru"
                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm
                           text-slate-900 placeholder-slate-400
                           focus:border-[#C62828] focus:ring-2 focus:ring-[#C62828]/10
                           focus:outline-none transition"
                    required
                >

            </div>

            {{-- Konfirmasi Password --}}
            <div>

                <label
                    for="password_confirmation"
                    class="block text-sm font-medium text-slate-700 mb-2"
                >
                    Konfirmasi Kata Sandi
                </label>

                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    placeholder="Masukkan kembali kata sandi"
                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm
                           text-slate-900 placeholder-slate-400
                           focus:border-[#C62828] focus:ring-2 focus:ring-[#C62828]/10
                           focus:outline-none transition"
                    required
                >

            </div>

            {{-- Password Information --}}
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">

                <p class="text-xs font-medium text-slate-700">
                    Persyaratan kata sandi
                </p>

                <ul class="mt-2 space-y-1 text-xs text-slate-500">
                    <li>• Minimal 8 karakter</li>
                    <li>• Gunakan kombinasi huruf dan angka</li>
                    <li>• Pastikan kedua kata sandi sama</li>
                </ul>

            </div>

            {{-- Submit --}}
            <button
                type="submit"
                class="w-full rounded-lg bg-[#C62828] px-4 py-3
                       text-sm font-medium text-white
                       hover:bg-[#8E1B1B]
                       focus:outline-none focus:ring-2
                       focus:ring-[#C62828]/20
                       transition"
            >
                Simpan Kata Sandi
            </button>

        </form>

        {{-- Back --}}
        <div class="mt-6 pt-6 border-t border-slate-200 text-center">

            <a
                href="{{ route('login') }}"
                class="text-sm font-medium text-slate-600
                       hover:text-[#C62828] transition"
            >
                ← Kembali ke halaman masuk
            </a>

        </div>

    </div>

</div>

@endsection