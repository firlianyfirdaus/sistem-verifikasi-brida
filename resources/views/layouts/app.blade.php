<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        @yield('title', 'Sistem Verifikator Dokumen BRIDA')
    </title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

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
                    
                    {{-- Notifikasi Bell --}}
                    @php
                        $unreadNotif = \App\Models\Notifikasi::where('id_pengguna', Auth::id())->where('sudah_dibaca', false)->count();
                    @endphp
                    <a href="{{ route('inovator.notifikasi.index') }}" class="relative mt-1 text-slate-500 hover:text-[#8B2424] transition focus:outline-none">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        @if($unreadNotif > 0)
                            <span class="absolute top-0 right-0 block h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"></span>
                        @endif
                    </a>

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

                {{-- Navigation --}}
                <nav class="flex-1 px-4 py-6">

                    <p
                        class="mb-3 px-3 text-xs font-semibold
                               uppercase tracking-wider text-slate-400"
                    >
                        Menu Utama
                    </p>


                    <div class="space-y-1">

                        {{-- Dashboard --}}
                        <a
                            href="{{ route('dashboard') }}"
                            class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('dashboard') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            Dashboard
                        </a>


                        {{-- Inovasi Saya --}}
                        <a
                            href="{{ route('inovator.inovasi.index') }}"
                            class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('inovator.inovasi.*') ? 'bg-red-50 text-[#C62828]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            Inovasi Saya
                        </a>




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