<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        @yield('title', 'Sistem Verifikator Dokumen BRIDA')
    </title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

</head>


<body class="min-h-screen bg-[#F6F6F6] text-[#2B2B2B] antialiased">

    <div class="flex min-h-screen flex-col">


        {{-- =====================================================
             HEADER
        ====================================================== --}}

        <header class="border-b border-[#E5E5E5] bg-white">

            <div class="mx-auto flex h-[76px] max-w-7xl items-center px-6 lg:px-10">

                <a
                    href="{{ route('login') }}"
                    class="flex items-center"
                >

                    <img
                        src="{{ asset('image/logo-brida.png') }}"
                        alt="Logo BRIDA Kota Makassar"
                        class="h-11 w-auto object-contain"
                    >

                </a>


                <div class="ml-4 border-l border-[#E1E1E1] pl-4">

                    <p class="text-sm font-semibold tracking-wide text-[#252525]">
                        SISTEM VERIFIKATOR DOKUMEN
                    </p>

                    <p class="mt-0.5 text-[11px] text-[#777777]">
                        Badan Riset dan Inovasi Daerah
                    </p>

                </div>

            </div>

        </header>


        {{-- =====================================================
             MAIN
        ====================================================== --}}

        <main class="flex flex-1 items-center justify-center px-5 py-12">

            <div class="w-full max-w-[430px]">

                @yield('content')

            </div>

        </main>


        {{-- =====================================================
             FOOTER
        ====================================================== --}}

        <footer class="border-t border-[#E5E5E5] bg-white">

            <div class="flex min-h-[56px] items-center justify-center px-6">

                <p class="text-xs text-[#8A8A8A]">
                    © {{ date('Y') }} BRIDA Kota Makassar
                </p>

            </div>

        </footer>

    </div>


    @include('partials.lihat-sandi')

    @stack('scripts')

</body>

</html>