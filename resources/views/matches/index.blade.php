@extends('layouts.app')
@section('title', 'Main Bareng')
@section('content')
    <form method="GET" class="row g-2 mb-3">
        <x-filter-select name="level" :options="Format::options(\App\Http\Controllers\MatchController::LEVELS)" all="Semua level" />
        <x-filter-select name="city" :options="$cities" all="Semua kota" />
        <x-filter-select name="mine" :options="[1 => 'Yang saya ikuti']" all="Semua yang terbuka" />
        <div class="col-auto"><button class="btn btn-primary">Tampilkan</button></div>
    </form>
    <div class="row">
        @forelse ($matches as $match)
            <div class="col-md-6 col-xl-4 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2"><x-badge :value="$match->level" /><span>{{ $match->seatsLeft() ? $match->seatsLeft().' tempat lagi' : 'Penuh' }}</span></div>
                        <h2 class="fs-5 mb-1">{{ $match->booking->court->venue->name }}</h2>
                        <p class="mb-1">{{ Format::date($match->booking->booking_date, 'l, d F Y') }}, {{ $match->booking->start_time }}–{{ $match->booking->end_time }}</p>
                        <p class="text-body-secondary mb-0">{{ $match->booking->court->venue->city }} &middot; Tuan rumah: {{ Str::before($match->booking->user->name, ' ') }}</p>
                    </div>
                    <div class="card-footer"><a href="{{ route('matches.show', $match) }}" class="btn btn-sm btn-primary">Lihat</a></div>
                </div>
            </div>
        @empty
            <p class="text-body-secondary">Belum ada main bareng. Buka dari halaman detail booking Anda yang sudah terkonfirmasi.</p>
        @endforelse
    </div>
    {{ $matches->links() }}
@endsection
