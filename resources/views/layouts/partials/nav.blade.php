<nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Buka atau tutup menu"><i class="bi bi-list"></i></a>
            </li>
        </ul>
        <ul class="navbar-nav ms-auto">
            @php $unread = auth()->user()->unreadNotifications()->count(); @endphp
            <li class="nav-item">
                <a class="nav-link" href="{{ route('notifications.index') }}" aria-label="Notifikasi, {{ $unread }} belum dibaca">
                    <i class="bi bi-bell"></i>
                    @if ($unread) <span class="navbar-badge badge text-bg-danger">{{ $unread }}</span> @endif
                </a>
            </li>
            <li class="nav-item dropdown">
                <a class="nav-link" href="#" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Ganti tema">
                    <i class="bi bi-circle-half"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end">
                    @foreach (['light' => 'Terang', 'dark' => 'Gelap', 'auto' => 'Ikuti sistem'] as $theme => $label)
                        <button type="button" class="dropdown-item" data-bs-theme-value="{{ $theme }}">{{ $label }}</button>
                    @endforeach
                </div>
            </li>
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-circle"></i> <span class="d-none d-md-inline">{{ auth()->user()->name }}</span>
                </a>
                <div class="dropdown-menu dropdown-menu-end">
                    <span class="dropdown-item-text"><x-badge :value="auth()->user()->role" /></span>
                    <a class="dropdown-item" href="{{ route('profile.edit') }}">Profil</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="dropdown-item text-danger">Keluar</button>
                    </form>
                </div>
            </li>
        </ul>
    </div>
</nav>
