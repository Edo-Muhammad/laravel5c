@extends('layouts.app')
@section('title', 'Check-in')
@section('content')
    <form method="GET" class="card card-body mb-3">
        <label for="code" class="form-label">Kode tiket</label>
        <div class="d-flex gap-2" style="max-width: 28rem">
            <input id="code" name="code" value="{{ $code }}" class="form-control text-uppercase" maxlength="8" autocomplete="off" autofocus required>
            <button class="btn btn-primary">Cari</button>
        </div>
        <div class="form-text">Pindai QR pada e-ticket dengan kamera ponsel, atau ketik kodenya di sini.</div>
    </form>
    @if ($booking)
        <div class="card">
            <div class="card-body">
                <h2 class="fs-5">{{ $booking->user->name }} <x-badge :value="$booking->status" /></h2>
                <p>{{ $booking->court->venue->name }} – {{ $booking->court->name }}<br>{{ Format::date($booking->booking_date, 'l, d F Y') }}, {{ $booking->start_time }}–{{ $booking->end_time }}</p>
                @if ($booking->checked_in_at)
                    <p class="mb-0"><i class="bi bi-check-circle-fill text-success"></i> Sudah check-in pukul {{ $booking->checked_in_at->format('H:i') }}</p>
                @elseif ($booking->status === 'confirmed')
                    <x-action :action="route('checkin.store', $booking)" class="btn-success">Check-in sekarang</x-action>
                @else
                    <p class="mb-0 text-body-secondary">Booking ini tidak bisa check-in karena belum terkonfirmasi atau sudah berakhir.</p>
                @endif
            </div>
        </div>
    @elseif ($code !== '')
        <div class="alert alert-warning">Tiket dengan kode {{ $code }} tidak ditemukan di venue Anda.</div>
    @endif
@endsection
