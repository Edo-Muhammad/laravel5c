<!doctype html>
<html lang="id">
@include('layouts.partials.head')

<body class="login-page bg-body-secondary">
    <div class="login-box">
        <div class="login-logo"><img src="{{ asset('dist/assets/img/logo.svg') }}" alt="" width="48"> <b>Padel</b> Courtside</div>
        @include('layouts.partials.alerts')
        <div class="card">
            <div class="card-body login-card-body">@yield('content')</div>
        </div>
    </div>
    @include('layouts.partials.scripts')
</body>

</html>
