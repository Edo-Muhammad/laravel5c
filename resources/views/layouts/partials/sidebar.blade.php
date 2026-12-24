@php
    $menu = [
        ['Dashboard', 'dashboard', 'bi-speedometer', 'dashboard'],
        'TRANSAKSI',
        ['Booking', 'bookings.index', 'bi-calendar-check', 'bookings.*'],
        ['Pembayaran', 'payments.index', 'bi-credit-card', 'payments.*'],
        ['Ulasan', 'reviews.index', 'bi-star', 'reviews.*'],
        'DATA MASTER',
        ['Venue', 'venues.index', 'bi-building', 'venues.*'],
        ['Lapangan', 'courts.index', 'bi-grid-1x2', 'courts.*'],
        ['Jadwal', 'schedules.index', 'bi-clock', 'schedules.*'],
    ];
@endphp
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="{{ url('/') }}" class="brand-link">
            <img src="{{ asset('dist/assets/img/logo.svg') }}" alt="" class="brand-image" />
            <span class="brand-text fw-light">Padel Courtside</span>
        </a>
    </div>
    <div class="sidebar-wrapper">
        <nav class="mt-2" aria-label="Menu utama">
            <ul class="nav sidebar-menu flex-column">
                @foreach ($menu as $item)
                    @if (is_string($item))
                        <li class="nav-header">{{ $item }}</li>
                    @else
                        <li class="nav-item">
                            <a href="{{ route($item[1]) }}" class="nav-link {{ request()->routeIs($item[3]) ? 'active' : '' }}">
                                <i class="nav-icon bi {{ $item[2] }}"></i>
                                <p>{{ $item[0] }}</p>
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
        </nav>
    </div>
</aside>
