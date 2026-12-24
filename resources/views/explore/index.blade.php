@extends('layouts.public')
@section('title', 'Cari Lapangan Padel')
@section('content')
    <h1 class="fs-3">Cari lapangan padel</h1>
    <form method="GET" class="card card-body mb-4">
        <div class="row g-2">
            <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama venue atau alamat" aria-label="Nama venue atau alamat"></div>
            <x-filter-select name="city" :options="$cities" all="Semua kota" />
            <x-filter-select name="type" :options="Format::options(['indoor', 'outdoor'])" all="Semua jenis" />
            <x-filter-select name="facility" :options="$facilities" all="Semua fasilitas" />
            @if (auth()->user()?->isCustomer()) <x-filter-select name="favorite" :options="[1 => 'Favorit saya']" all="Semua venue" /> @endif
            <div class="col-6 col-md-auto"><input type="date" name="date" value="{{ $date->toDateString() }}" min="{{ today()->toDateString() }}" class="form-control" aria-label="Tanggal main"></div>
            <div class="col-6 col-md-auto"><button class="btn btn-primary w-100"><i class="bi bi-search"></i> Cari</button></div>
        </div>
    </form>
    <div class="row">
        @forelse ($venues as $venue)
            @php
                $free = $venue->courts->sum('free_count');
                $rating = $venue->averageRating();
            @endphp
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    @if ($cover = $venue->photos->first())
                        <img src="{{ $cover->url() }}" alt="Foto {{ $venue->name }}" class="card-img-top" style="aspect-ratio: 16/9; object-fit: cover">
                    @endif
                    <div class="card-body">
                        <h2 class="fs-5 mb-1">{{ $venue->name }} @if ($favorites->contains($venue->id)) <i class="bi bi-heart-fill text-danger fs-6" role="img" aria-label="Favorit"></i> @endif</h2>
                        <p class="text-body-secondary mb-2"><i class="bi bi-geo-alt"></i> {{ $venue->address }}, {{ $venue->city }}</p>
                        <p class="mb-2">
                            @if ($rating) <x-stars :rating="$rating" /> {{ number_format($rating, 1, ',') }} @else <span class="text-body-secondary">Belum ada ulasan</span> @endif
                        </p>
                        <p class="mb-0">Mulai <strong>{{ Format::rupiah($venue->courts->min('price_per_hour')) }}</strong> per jam</p>
                        @if ($venue->facilities->isNotEmpty()) <p class="mt-2 mb-0"><x-facilities :venue="$venue" /></p> @endif
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <span>{{ $free ? "$free slot kosong" : 'Tidak ada slot tersisa' }}</span>
                        <a href="{{ route('explore.show', ['venue' => $venue, 'date' => $date->toDateString()]) }}" class="btn btn-sm btn-primary">Lihat jadwal</a>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-body-secondary">Tidak ada venue yang cocok. Coba ubah kota atau jenis lapangan.</p>
        @endforelse
    </div>
    {{ $venues->links() }}
@endsection
