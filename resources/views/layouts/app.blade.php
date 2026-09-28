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
                <div class="flex items-center gap-3">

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

                </div>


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
                                Firliany F
                            </p>

                            <p class="text-xs text-slate-500">
                                Inovator
                            </p>

                        </div>


                        {{-- Avatar --}}
                        <div
                            class="flex h-9 w-9 items-center justify-center
                                   rounded-full bg-[#C62828]
                                   text-sm font-semibold text-white"
                        >
                            F
                        </div>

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
                                Firliany F
                            </p>

                            <p class="mt-0.5 text-xs text-slate-500">
                                Inovator
                            </p>

                        </div>


                        {{-- Profile --}}
                        <a
                            href="#"
                            class="block px-4 py-3 text-sm text-slate-600
                                   hover:bg-slate-50 hover:text-slate-900
                                   transition"
                        >
                            Profil
                        </a>


                        {{-- Logout --}}
                        <a
                            href="#"
                            class="block border-t border-slate-100
                                   px-4 py-3 text-sm text-slate-600
                                   hover:bg-red-50 hover:text-[#C62828]
                                   transition"
                        >
                            Keluar
                        </a>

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
                            class="flex items-center rounded-lg
                                   bg-red-50 px-3 py-2.5
                                   text-sm font-medium text-[#C62828]"
                        >
                            Dashboard
                        </a>


                        {{-- Dokumen Saya --}}
                        <a
                            href="#"
                            class="flex items-center rounded-lg
                                   px-3 py-2.5
                                   text-sm font-medium text-slate-600
                                   hover:bg-slate-50
                                   hover:text-slate-900
                                   transition"
                        >
                            Dokumen Saya
                        </a>


                        {{-- Upload Dokumen --}}
                        <a
                            href="#"
                            class="flex items-center rounded-lg
                                   px-3 py-2.5
                                   text-sm font-medium text-slate-600
                                   hover:bg-slate-50
                                   hover:text-slate-900
                                   transition"
                        >
                            Upload Dokumen
                        </a>


                        {{-- Riwayat Pengajuan --}}
                        <a
                            href="#"
                            class="flex items-center rounded-lg
                                   px-3 py-2.5
                                   text-sm font-medium text-slate-600
                                   hover:bg-slate-50
                                   hover:text-slate-900
                                   transition"
                        >
                            Riwayat Pengajuan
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