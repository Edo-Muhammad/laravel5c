<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="color-scheme" content="light dark" />
    <title>@yield('title', 'Beranda') | Padel Courtside</title>
    <link rel="icon" href="{{ asset('dist/assets/img/logo.svg') }}" type="image/svg+xml" />
    <script>
        // Pasang tema sebelum halaman tampil agar tidak berkedip.
        (() => {
            let theme = null;
            try { theme = localStorage.getItem('lte-theme'); } catch {}
            if (theme !== 'dark' && theme !== 'light') {
                theme = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-bs-theme', theme);
            document.documentElement.setAttribute('data-lte-theme-resolved', '');
        })();
    </script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="{{ asset('dist/css/adminlte.min.css') }}" />
    @stack('styles')
</head>
