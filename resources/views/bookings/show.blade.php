@extends('layouts.app')
@section('title', 'Booking #'.$booking->id)
@section('content')
    <div class="row">
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Detail booking</h2></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-4">Status</dt><dd class="col-8"><x-badge :value="$booking->status" /></dd>
                        <dt class="col-4">Customer</dt><dd class="col-8">{{ $booking->user->name }}<br><small class="text-body-secondary">{{ $booking->user->phone }}</small></dd>
                        <dt class="col-4">Venue</dt><dd class="col-8">{{ $booking->court->venue->name }}, {{ $booking->court->venue->city }}</dd>
                        <dt class="col-4">Lapangan</dt><dd class="col-8">{{ $booking->court->name }} <x-badge :value="$booking->court->type" /></dd>
                        <dt class="col-4">Jadwal main</dt><dd class="col-8">{{ Format::date($booking->booking_date, 'l, d F Y') }}, {{ $booking->start_time }}–{{ $booking->end_time }}</dd>
                        <dt class="col-4">Total</dt><dd class="col-8 mb-0 fw-bold">{{ Format::rupiah($booking->total_price) }}</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            @if ($payment = $booking->payment)
                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title">Pembayaran</h2></div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-5">Status</dt><dd class="col-7"><x-badge :value="$payment->status" /></dd>
                            <dt class="col-5">Metode</dt><dd class="col-7">{{ Format::label($payment->method) }}</dd>
                            <dt class="col-5">Jumlah</dt><dd class="col-7">{{ Format::rupiah($payment->amount) }}</dd>
                            <dt class="col-5">Dibayar</dt><dd class="col-7 mb-0">{{ Format::date($payment->paid_at, 'd M Y H:i') }}</dd>
                        </dl>
                    </div>
                </div>
            @endif
            @if ($booking->review)
                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title">Ulasan</h2></div>
                    <div class="card-body"><x-stars :rating="$booking->review->rating" /><p class="mb-0 mt-2">{{ $booking->review->comment }}</p></div>
                </div>
            @endif
        </div>
    </div>
@endsection
