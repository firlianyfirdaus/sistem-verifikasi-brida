{{-- Tombol "lihat sandi" untuk setiap kolom kata sandi yang belum punya tombol sendiri.
     Kolom yang sudah punya tombol (mis. halaman masuk) dilewati; data-tanpa-lihat melewati kolom tertentu. --}}
<script>
    (function () {
        const MATA = '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12 18 18.75 12 18.75 2.25 12 2.25 12Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>';
        const MATA_TUTUP = '<path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>';

        function pasang(input) {
            if (input.dataset.lihatSandi || input.hasAttribute('data-tanpa-lihat')) return;
            const induk = input.parentElement;
            if (induk && induk.classList.contains('relative') && induk.querySelector('button[type="button"]')) return;
            input.dataset.lihatSandi = '1';

            const bungkus = document.createElement('div');
            bungkus.className = 'relative';
            induk.insertBefore(bungkus, input);
            bungkus.appendChild(input);
            input.style.paddingRight = '2.75rem';

            const tombol = document.createElement('button');
            tombol.type = 'button';
            tombol.className = 'absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600';
            tombol.setAttribute('aria-label', 'Tampilkan kata sandi');
            tombol.title = 'Tampilkan kata sandi';
            tombol.innerHTML = '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">' + MATA + '</svg>';
            tombol.addEventListener('click', function () {
                const tersembunyi = input.type === 'password';
                input.type = tersembunyi ? 'text' : 'password';
                const label = tersembunyi ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
                tombol.setAttribute('aria-label', label);
                tombol.title = label;
                tombol.querySelector('svg').innerHTML = tersembunyi ? MATA_TUTUP : MATA;
            });
            bungkus.appendChild(tombol);
        }

        function pasangSemua() {
            document.querySelectorAll('input[type="password"]').forEach(pasang);
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', pasangSemua);
        } else {
            pasangSemua();
        }
    })();
</script>
