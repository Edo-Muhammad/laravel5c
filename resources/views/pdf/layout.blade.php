<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <style>
        @page { margin: 36px 40px 50px; }
        body { font-size: 10px; color: #1f2937; }
        .kop { border-bottom: 2px solid #0f766e; padding-bottom: 8px; margin-bottom: 14px; }
        .kop b { font-size: 17px; color: #0f766e; }
        h1 { font-size: 14px; text-align: center; margin: 0 0 4px; }
        .sub { text-align: center; margin: 0 0 14px; }
        table { width: 100%; border-collapse: collapse; }
        .data th { background: #0f766e; color: #fff; text-align: left; }
        .data th, .data td { padding: 5px 6px; border: 1px solid #cbd5e1; }
        .right { text-align: right !important; }
        .total td { font-weight: bold; background: #f1f5f9; }
    </style>
</head>
<body>
    <div class="kop"><b>PADEL COURTSIDE</b><br>Marketplace lapangan padel</div>
    @yield('content')
</body>
</html>
