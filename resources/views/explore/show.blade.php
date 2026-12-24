@extends('layouts.public')
@section('title', $venue->name)
@section('content')
    <a href="{{ route('explore.index', ['date' => $date->toDateString()]) }}">&larr; Semua venue</a>
    <h1 class="fs-3 mt-2 mb-1">{{ $venue->name }}</h1>
    <p class="text-body-secondary">
        {{ $venue->address }}, {{ $venue->city }} &middot; Buka {{ $venue->open_time }}–{{ $venue->close_time }}
        @if ($rating) &middot; <x-stars :rating="$rating" /> {{ number_format($rating, 1, ',') }} @endif
    </p>
    @if (auth()->user()?->isCustomer())
        <p><x-action :action="route('favorites.toggle', $venue)" method="POST" class="btn-sm btn-outline-danger"><i class="bi {{ $isFavorite ? 'bi-heart-fill' : 'bi-heart' }}"></i> {{ $isFavorite ? 'Hapus dari favorit' : 'Simpan ke favorit' }}</x-action></p>
    @endif
    @if ($venue->facilities->isNotEmpty()) <p><x-facilities :venue="$venue" /></p> @endif
    @if ($venue->photos->isNotEmpty())
        <div class="row g-2 mb-4">
            @foreach ($venue->photos as $photo)
                <div class="col-6 col-md-4"><img src="{{ $photo->url() }}" alt="Foto {{ $venue->name }}" class="img-fluid rounded" style="aspect-ratio: 4/3; object-fit: cover; width: 100%"></div>
            @endforeach
        </div>
    @endif
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h2 class="card-title">{{ Format::date($date, 'l, d F Y') }}</h2>
            <div class="d-flex flex-wrap gap-1 ms-auto">
                @for ($i = 0; $i < 7; $i++)
                    @php $day = today()->addDays($i); @endphp
                    <a href="{{ route('explore.show', ['venue' => $venue, 'date' => $day->toDateString()]) }}"
                        class="btn btn-sm {{ $day->isSameDay($date) ? 'btn-primary' : 'btn-outline-secondary' }}">{{ Format::date($day, 'D d') }}</a>
                @endfor
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            @if ($hours->isEmpty())
                <p class="text-body-secondary p-3 mb-0">Jadwal untuk tanggal ini belum dibuka.</p>
            @else
                <table class="table table-bordered align-middle text-center mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Jam</th>
                            @foreach ($courts as $court)
                                <th scope="col">{{ $court->name }}<br><small class="fw-normal text-body-secondary">{{ Format::label($court->type) }}</small></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hours as $hour)
                            <tr>
                                <th scope="row">{{ $hour }}</th>
                                @foreach ($courts as $court)
                                    @php $slot = $court->schedules->firstWhere('start_time', $hour); @endphp
                                    <td>
                                        @if (! $slot)
                                            -
                                        @elseif (! $slot->isBookable())
                                            <span class="text-body-secondary">{{ $slot->status === 'available' ? 'Lewat' : 'Terisi' }}</span>
                                            @if ($slot->status === 'booked' && $slot->startsAt()->isFuture() && auth()->user()?->isCustomer())
                                                <x-action :action="route('waitlist.toggle', $slot)" method="POST" class="btn-sm btn-link">{{ $waiting->contains($slot->id) ? 'Batal menunggu' : 'Kabari bila kosong' }}</x-action>
                                            @endif
                                        @elseif (auth()->user()?->isOwner())
                                            {{ Format::rupiah($slot->price) }}
                                        @else
                                            <a class="btn btn-sm btn-outline-success" href="{{ route('bookings.create', ['court_id' => $court->id, 'date' => $date->toDateString(), 'schedule_id' => $slot->id]) }}"
                                                aria-label="Pesan {{ $court->name }} jam {{ $hour }}">{{ Format::rupiah($slot->price) }}</a>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Ulasan terbaru</h2></div>
        <ul class="list-group list-group-flush">
            @forelse ($reviews as $review)
                <li class="list-group-item"><x-stars :rating="$review->rating" /> <strong class="ms-2">{{ Str::before($review->user->name, ' ') }}</strong><br>{{ $review->comment }}</li>
            @empty
                <li class="list-group-item text-body-secondary">Belum ada ulasan.</li>
            @endforelse
        </ul>
    </div>
@endsection
