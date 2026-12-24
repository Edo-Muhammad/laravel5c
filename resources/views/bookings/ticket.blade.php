@extends('layouts.app')
@section('title', 'E-Ticket')
@section('actions')
    <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
    <a href="{{ route('bookings.show', $booking) }}" class="btn btn-outline-secondary">Kembali</a>
@endsection
@section('content')
    <div class="card mx-auto" style="max-width: 24rem">
        <div class="card-body text-center">
            <h2 class="fs-4 mb-0">{{ $booking->court->venue->name }}</h2>
            <p class="text-body-secondary">{{ $booking->court->venue->address }}, {{ $booking->court->venue->city }}</p>
            <div class="d-inline-block bg-white rounded p-1">{!! $qr !!}</div>
            <p class="fs-3 font-monospace mb-3">{{ $booking->code }}</p>
            <p class="mb-1"><strong>{{ $booking->court->name }}</strong> ({{ Format::label($booking->court->type) }})</p>
            <p class="mb-1">{{ Format::date($booking->booking_date, 'l, d F Y') }}</p>
            <p class="fs-5 mb-1">{{ $booking->start_time }}–{{ $booking->end_time }}</p>
            <p class="mb-0">{{ $booking->user->name }}</p>
        </div>
        <div class="card-footer small text-body-secondary text-center">Tunjukkan QR ini kepada petugas. Check-in dibuka {{ config('courtside.checkin_minutes') }} menit sebelum jam main.</div>
    </div>
@endsection
