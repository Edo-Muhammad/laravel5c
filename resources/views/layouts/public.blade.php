<!doctype html>
<html lang="id">
@include('layouts.partials.head')

<body class="bg-body-tertiary">
    <nav class="navbar bg-body border-bottom">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('explore.index') }}">
                <img src="{{ asset('dist/assets/img/logo.svg') }}" alt="" width="30"> Padel Courtside
            </a>
            <div class="d-flex gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar</a>
                @endauth
            </div>
        </div>
    </nav>
    <main class="container py-4">
        @include('layouts.partials.alerts')
        @yield('content')
    </main>
    <footer class="container py-3 text-body-secondary small">Padel Courtside &copy; {{ now()->year }} &middot; Muhammad Ridho Aqsha &middot; 2410010430</footer>
    @include('layouts.partials.scripts')
</body>

</html>
