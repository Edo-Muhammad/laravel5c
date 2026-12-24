<!doctype html>
<html lang="id">
@include('layouts.partials.head')

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">
        @include('layouts.partials.nav')
        @include('layouts.partials.sidebar')
        <main class="app-main">
            <div class="app-content-header">
                <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h1 class="mb-0 fs-3">@yield('title')</h1>
                    <div class="d-flex flex-wrap gap-2">@yield('actions')</div>
                </div>
            </div>
            <div class="app-content">
                <div class="container-fluid">
                    @include('layouts.partials.alerts')
                    @yield('content')
                </div>
            </div>
        </main>
        <footer class="app-footer">
            <strong>Padel Courtside</strong> &copy; {{ now()->year }} &middot; Muhammad Ridho Aqsha &middot; 2410010430
        </footer>
    </div>
    @include('layouts.partials.scripts')
    @stack('scripts')
</body>

</html>
