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

    <style>[x-cloak]{display:none!important}</style>

    @stack('styles')
</head>

<body class="min-h-screen bg-slate-50 text-slate-800">

    <div class="min-h-screen">

        {{-- =====================================================
            NAVBAR
        ====================================================== --}}
        <header
            class="fixed top-0 right-0 left-0 z-50 h-16
                   border-b border-slate-200 bg-white"
        >

            <div class="flex h-full items-center justify-between px-6">

                {{-- Logo & System Name --}}
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 transition hover:opacity-80">

                    <img
                        src="{{ asset('image/logo-brida.png') }}"
                        alt="Logo BRIDA"
                        class="h-10 w-auto"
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


                <div class="flex items-center gap-4 md:gap-6">
                    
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
        <aside
            class="fixed left-0 top-16 bottom-0 z-40
                   hidden w-64 border-r border-slate-200
                   bg-white lg:block"
        >

            <div class="flex h-full flex-col">

                <nav class="flex-1 px-4 py-6">

                    <p class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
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
                            Dashboard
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
                            Inovasi Saya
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
                            Antrian Klaim
                        </a>

                        <a
                            href="{{ route('verifikator.riwayat.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('verifikator.riwayat.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Riwayat Keputusan
                        </a>

                        <a
                            href="{{ route('verifikator.laporan.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('verifikator.laporan.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Laporan & Rekapitulasi
                        </a>

                        <a
                            href="{{ route('verifikator.pengajuan-hapus.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('verifikator.pengajuan-hapus.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Pengajuan Hapus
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
                            Master Data
                        </a>

                        <a
                            href="{{ route('admin.opd.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.opd.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0H5m14 0h2M5 21H3"/></svg>
                            Kelola OPD
                        </a>

                        <a
                            href="{{ route('admin.indikator.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.indikator.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            Kelola Indikator
                        </a>

                        <a
                            href="{{ route('admin.kelola-akun') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.kelola-akun*') || request()->routeIs('admin.akun.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            Kelola Akun
                        </a>

                        <a
                            href="{{ route('admin.log-audit.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.log-audit.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Log Audit
                        </a>

                        <a
                            href="{{ route('verifikator.klaim.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('verifikator.klaim.*') || request()->routeIs('verifikator.inovasi.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Klaim & Dokumen (lihat)
                        </a>

                        <a
                            href="{{ route('admin.laporan.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.laporan.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            Laporan & Rekapitulasi
                        </a>

                        <a
                            href="{{ route('admin.kalibrasi.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.kalibrasi.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            Statistik Kalibrasi
                        </a>

                        <a
                            href="{{ route('admin.api-token.index') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.api-token.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                            Token API & Ekspor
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

            <div class="min-h-[calc(100vh-4rem)] p-6 lg:p-8">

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


    @stack('scripts')

</body>

</html>