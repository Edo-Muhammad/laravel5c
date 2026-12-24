@php
    $user = auth()->user();
    $manager = ! $user->isCustomer();
    $menu = array_filter([
        ['Dashboard', 'dashboard', 'bi-speedometer', 'dashboard'],
        'TRANSAKSI',
        ['Booking', 'bookings.index', 'bi-calendar-check', 'bookings.*'],
        $manager ? ['Check-in', 'checkin.index', 'bi-qr-code-scan', 'checkin.*'] : null,
        ['Pembayaran', 'payments.index', 'bi-credit-card', 'payments.*'],
        ['Ulasan', 'reviews.index', 'bi-star', 'reviews.*'],
        ['Main Bareng', 'matches.index', 'bi-people-fill', 'matches.*'],
        $manager ? 'DATA MASTER' : 'CARI LAPANGAN',
        $manager ? ['Venue', 'venues.index', 'bi-building', 'venues.*'] : ['Cari lapangan', 'explore.index', 'bi-search', 'explore.*'],
        $manager ? ['Lapangan', 'courts.index', 'bi-grid-1x2', 'courts.*'] : null,
        $manager ? ['Jadwal', 'schedules.index', 'bi-clock', 'schedules.*'] : null,
        $manager ? 'PENGELOLAAN' : null,
        $manager ? ['Keuangan', 'finance.index', 'bi-wallet2', 'finance.*'] : null,
        $manager ? ['Laporan', 'reports.index', 'bi-file-earmark-pdf', 'reports.*'] : null,
        $user->isAdmin() ? ['Fasilitas', 'facilities.index', 'bi-cup-hot', 'facilities.*'] : null,
        $user->isAdmin() ? ['Pengguna', 'users.index', 'bi-people', 'users.*'] : null,
    ]);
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
