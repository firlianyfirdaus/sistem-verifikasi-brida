<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        @yield('title', 'Sistem Verifikator Dokumen BRIDA')
    </title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    {{-- Alpine.js --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    {{-- SweetAlert2 --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        [x-cloak]{display:none!important}
        /* Menu samping dapat diciutkan menjadi ikon saja di layar lebar; pilihan diingat per peramban */
        #sidebar-utama{transition-property:translate,transform,width}
        main{transition:padding-left .2s ease-out}
        @media (min-width:1024px){
            html.menu-ciut #sidebar-utama{width:4.5rem}
            html.menu-ciut main{padding-left:4.5rem}
            html.menu-ciut #sidebar-utama .label-menu,
            html.menu-ciut #sidebar-utama .judul-menu{display:none}
            html.menu-ciut #sidebar-utama nav{padding-left:.75rem;padding-right:.75rem}
            html.menu-ciut #sidebar-utama nav a{justify-content:center;padding-left:0;padding-right:0}
        }
        /* Dialog SweetAlert2 mengikuti gaya aplikasi */
        .swal2-popup{border-radius:1rem;font-family:inherit;padding:1.5rem 1.25rem 1.25rem}
        .swal2-title{font-size:1.125rem;font-weight:600;color:#1e293b}
        .swal2-html-container{font-size:.875rem;line-height:1.6;color:#475569}
        .swal2-styled{border-radius:.5rem!important;font-size:.875rem!important;font-weight:500!important;padding:.6rem 1.1rem!important}
        .swal2-styled:focus{box-shadow:0 0 0 3px rgba(139,36,36,.25)!important}
        .swal2-icon{transform:scale(.8);margin:.5rem auto .25rem}
    </style>

    <script>
        // Terapkan pilihan menu ciut sebelum halaman digambar agar tidak berkedip.
        try { if (localStorage.getItem('menuCiut') === '1') document.documentElement.classList.add('menu-ciut'); } catch (e) {}
        window.ciutkanMenu = function () {
            const ciut = document.documentElement.classList.toggle('menu-ciut');
            try { localStorage.setItem('menuCiut', ciut ? '1' : '0'); } catch (e) {}
        };
        document.addEventListener('DOMContentLoaded', function () {
            // Saat menu ciut, nama menu tampil sebagai keterangan ketika kursor diarahkan ke ikon.
            document.querySelectorAll('#sidebar-utama nav a').forEach(function (a) {
                const label = a.querySelector('.label-menu');
                if (label && !a.title) a.title = label.textContent.trim();
            });
        });

        // Warna tombol bawaan semua dialog SweetAlert2 disamakan dengan warna aplikasi.
        if (window.Swal) {
            window.Swal = window.Swal.mixin({
                confirmButtonColor: '#8B2424',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Batal',
            });
        }
    </script>

    @stack('styles')
</head>

<body class="min-h-screen bg-slate-50 text-slate-800"
      x-data="{ menuTerbuka: false }"
      x-on:keydown.escape.window="menuTerbuka = false"
      x-bind:class="menuTerbuka ? 'max-lg:overflow-hidden' : ''">

    <div class="min-h-screen">

        {{-- =====================================================
            NAVBAR
        ====================================================== --}}
        <header
            class="fixed top-0 right-0 left-0 z-50 h-16
                   border-b border-slate-200 bg-white"
        >

            <div class="flex h-full items-center justify-between gap-3 px-3 sm:px-6">

                <div class="flex min-w-0 items-center gap-1 sm:gap-2">

                {{-- Tombol menu (hamburger) untuk layar kecil --}}
                <button
                    type="button"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                    x-on:click="window.matchMedia('(min-width: 1024px)').matches ? window.ciutkanMenu() : (menuTerbuka = ! menuTerbuka)"
                    title="Tampilkan / sembunyikan menu"
                    x-bind:aria-expanded="menuTerbuka.toString()"
                    aria-controls="sidebar-utama"
                    aria-label="Buka menu"
                >
                    <svg x-show="! menuTerbuka" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-show="menuTerbuka" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>

                {{-- Logo & System Name --}}
                <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3 transition hover:opacity-80">

                    <img
                        src="{{ asset('image/logo-brida.png') }}"
                        alt="Logo BRIDA"
                        class="h-9 w-auto sm:h-10"
                    >

                    <div class="hidden sm:block">

                        <p class="text-sm font-semibold text-slate-900">
                            Sistem Verifikator Dokumen
                        </p>

                        <p class="text-xs text-slate-500">
                            BRIDA Kota Makassar
                        </p>

                    </div>

                </a>

                </div>


                <div class="flex shrink-0 items-center gap-3 md:gap-6">
                    
        {{-- Notifikasi Bell (Kondisional per Role) --}}
                    @php
                        $unreadNotif = \App\Models\Notifikasi::where('id_pengguna', Auth::id())->where('sudah_dibaca', false)->count();
                        $notifRoute = Auth::user()->hasRole('Inovator') ? route('inovator.notifikasi.index') : '#';
                    @endphp
                    @if(Auth::user()->hasRole('Inovator'))
                    <a href="{{ $notifRoute }}" class="relative mt-1 text-slate-500 hover:text-[#8B2424] transition focus:outline-none">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        @if($unreadNotif > 0)
                            <span class="absolute top-0 right-0 block h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"></span>
                        @endif
                    </a>
                    @endif

                    {{-- =================================================
                        USER MENU
                    ================================================== --}}
                    <div class="relative">

                    {{-- User Button --}}
                    <button
                        id="user-menu-button"
                        type="button"
                        aria-expanded="false"
                        class="flex items-center gap-3 rounded-lg px-2 py-1.5
                               transition hover:bg-slate-50"
                    >

                        {{-- User Information --}}
                        <div class="hidden text-right sm:block">

                            <p class="text-sm font-medium text-slate-800">
                                {{ Auth::user()->name }}
                            </p>

                            <p class="text-xs text-slate-500">
                                {{ Auth::user()->getRoleNames()->first() ?? 'Belum ada peran' }}
                            </p>

                        </div>


                        {{-- Avatar --}}
                        @if (Auth::user()->foto_profil)
                            <img
                                src="{{ Storage::url(Auth::user()->foto_profil) }}"
                                alt="Avatar"
                                class="h-9 w-9 rounded-full object-cover ring-2 ring-slate-100"
                            >
                        @else
                            <div
                                class="flex h-9 w-9 items-center justify-center
                                       rounded-full bg-[#C62828]
                                       text-sm font-semibold text-white uppercase"
                            >
                                {{ substr(Auth::user()->name, 0, 1) }}
                            </div>
                        @endif

                    </button>


                    {{-- Dropdown --}}
                    <div
                        id="user-menu"
                        class="absolute right-0 top-12 hidden w-56
                               overflow-hidden rounded-lg
                               border border-slate-200 bg-white
                               shadow-lg"
                    >

                        {{-- User Information --}}
                        <div class="border-b border-slate-200 px-4 py-3">

                            <p class="text-sm font-semibold text-slate-800">
                                {{ Auth::user()->name }}
                            </p>

                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ Auth::user()->getRoleNames()->first() ?? 'Belum ada peran' }}
                            </p>

                        </div>


                        {{-- Profile --}}
                        <a
                            href="{{ route('profil.show') }}"
                            class="block px-4 py-3 text-sm text-slate-600
                                   hover:bg-slate-50 hover:text-slate-900
                                   transition"
                        >
                            Profil
                        </a>


                        {{-- Logout --}}
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="block w-full text-left border-t border-slate-100
                                       px-4 py-3 text-sm text-slate-600
                                       hover:bg-red-50 hover:text-[#C62828]
                                       transition"
                            >
                                Keluar
                            </button>
                        </form>

                    </div>

                </div>
                </div>

            </div>

        </header>


        {{-- =====================================================
            SIDEBAR
        ====================================================== --}}
        {{-- Latar gelap saat menu terbuka di layar kecil --}}
        <div
            x-show="menuTerbuka"
            x-cloak
            x-transition.opacity
            x-on:click="menuTerbuka = false"
            class="fixed inset-0 top-16 z-30 bg-slate-900/40 lg:hidden"
            aria-hidden="true"
        ></div>

        <aside
            id="sidebar-utama"
            class="fixed left-0 top-16 bottom-0 z-40
                   w-72 max-w-[85vw] border-r border-slate-200 bg-white
                   -translate-x-full transition-transform duration-200 ease-out
                   lg:w-64 lg:translate-x-0"
            x-bind:style="menuTerbuka ? 'translate: 0 0; transform: none' : ''"
        >

            <div class="flex h-full flex-col">

                <nav class="flex-1 overflow-y-auto px-4 py-6" x-on:click="if ($event.target.closest('a')) menuTerbuka = false">

                    <p class="judul-menu mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
                        Menu Utama
                    </p>

                    <div class="space-y-1">

                        {{-- Dashboard (semua role) --}}
                        <a
                            href="{{ route('dashboard') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('dashboard') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                            <span class="label-menu truncate">Dashboard</span>
                        </a>

                        {{-- ================================================
                            MENU INOVATOR
                        ================================================= --}}
                        @if(Auth::user()->hasRole('Inovator'))

                        <a
                            href="{{ route('inovator.inovasi.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('inovator.inovasi.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            <span class="label-menu truncate">Inovasi Saya</span>
                        </a>

                        @endif

                        {{-- ================================================
                            MENU VERIFIKATOR
                        ================================================= --}}
                        @if(Auth::user()->hasRole('Verifikator'))

                        <a
                            href="{{ route('verifikator.klaim.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('verifikator.klaim.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                            <span class="label-menu truncate">Antrian Klaim</span>
                        </a>

                        <a
                            href="{{ route('verifikator.riwayat.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('verifikator.riwayat.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span class="label-menu truncate">Riwayat Keputusan</span>
                        </a>

                        <a
                            href="{{ route('verifikator.laporan.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('verifikator.laporan.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span class="label-menu truncate">Laporan & Rekapitulasi</span>
                        </a>

                        <a
                            href="{{ route('verifikator.pengajuan-hapus.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('verifikator.pengajuan-hapus.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            <span class="label-menu truncate">Pengajuan Hapus</span>
                        </a>

                        @endif

                        {{-- ================================================
                            MENU ADMIN
                        ================================================= --}}
                        @if(Auth::user()->hasRole('Admin'))

                        <a
                            href="{{ route('admin.master-data') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.master-data*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/></svg>
                            <span class="label-menu truncate">Master Data</span>
                        </a>

                        <a
                            href="{{ route('admin.opd.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.opd.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0H5m14 0h2M5 21H3"/></svg>
                            <span class="label-menu truncate">Kelola OPD</span>
                        </a>

                        <a
                            href="{{ route('admin.indikator.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.indikator.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <span class="label-menu truncate">Kelola Indikator</span>
                        </a>

                        <a
                            href="{{ route('admin.kelola-akun') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.kelola-akun*') || request()->routeIs('admin.akun.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            <span class="label-menu truncate">Kelola Akun</span>
                        </a>

                        <a
                            href="{{ route('admin.log-audit.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.log-audit.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span class="label-menu truncate">Log Audit</span>
                        </a>

                        <a
                            href="{{ route('verifikator.klaim.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('verifikator.klaim.*') || request()->routeIs('verifikator.inovasi.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <span class="label-menu truncate">Klaim & Dokumen (lihat)</span>
                        </a>

                        <a
                            href="{{ route('admin.laporan.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.laporan.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            <span class="label-menu truncate">Laporan & Rekapitulasi</span>
                        </a>

                        <a
                            href="{{ route('admin.kalibrasi.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.kalibrasi.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            <span class="label-menu truncate">Statistik Kalibrasi</span>
                        </a>

                        <a
                            href="{{ route('admin.api-token.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.api-token.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                            <span class="label-menu truncate">Token API & Ekspor</span>
                        </a>

                        @endif

                    </div>

                </nav>

            </div>

        </aside>


        {{-- =====================================================
            MAIN CONTENT
        ====================================================== --}}
        <main class="pt-16 lg:pl-64">

            <div class="min-h-[calc(100vh-4rem)] p-4 sm:p-6 lg:p-8">

                @yield('content')

            </div>

        </main>

    </div>


    {{-- =========================================================
        USER DROPDOWN SCRIPT
    ========================================================== --}}
    <script>

        const userMenuButton = document.getElementById('user-menu-button');
        const userMenu = document.getElementById('user-menu');

        if (userMenuButton && userMenu) {

            userMenuButton.addEventListener('click', function (event) {

                event.stopPropagation();

                userMenu.classList.toggle('hidden');

                const isOpen = !userMenu.classList.contains('hidden');

                userMenuButton.setAttribute(
                    'aria-expanded',
                    isOpen
                );

            });


            document.addEventListener('click', function () {

                userMenu.classList.add('hidden');

                userMenuButton.setAttribute(
                    'aria-expanded',
                    'false'
                );

            });


            userMenu.addEventListener('click', function (event) {

                event.stopPropagation();

            });

        }

    </script>


    {{-- =========================================================
        DIALOG KONFIRMASI (menggantikan kotak confirm bawaan peramban)
        Pakai: <form data-konfirmasi="Pesan" data-konfirmasi-judul="Judul"
                     data-konfirmasi-ya="Ya, hapus" data-bahaya> ... </form>
        atau di skrip: konfirmasi('Pesan', { judul, ya, bahaya }).then(ok => ...)
    ========================================================== --}}
    <script>
        window.konfirmasi = function (pesan, opsi) {
            opsi = opsi || {};
            if (typeof Swal === 'undefined') {
                return Promise.resolve(window.confirm(pesan));
            }
            return Swal.fire({
                title: opsi.judul || 'Konfirmasi',
                text: pesan,
                icon: opsi.ikon || (opsi.bahaya ? 'warning' : 'question'),
                showCancelButton: true,
                confirmButtonText: opsi.ya || 'Ya, lanjutkan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#8B2424',
                cancelButtonColor: '#64748b',
                reverseButtons: true,
                focusCancel: !!opsi.bahaya,
            }).then(function (hasil) { return hasil.isConfirmed; });
        };

        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-konfirmasi')) return;
            if (form.dataset.terkonfirmasi === '1') { delete form.dataset.terkonfirmasi; return; }
            e.preventDefault();
            const tombol = e.submitter || null;
            window.konfirmasi(form.dataset.konfirmasi, {
                judul: form.dataset.konfirmasiJudul,
                ya: form.dataset.konfirmasiYa,
                bahaya: form.hasAttribute('data-bahaya'),
            }).then(function (ok) {
                if (!ok) return;
                form.dataset.terkonfirmasi = '1';
                if (typeof form.requestSubmit === 'function') {
                    tombol ? form.requestSubmit(tombol) : form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        }, true);
    </script>

    @include('partials.lihat-sandi')

    @stack('scripts')

</body>

</html>