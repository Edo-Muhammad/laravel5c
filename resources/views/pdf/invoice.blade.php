@extends('pdf.layout')
@section('title', 'Nota Booking #'.$booking->id)
@section('content')
    <h1>NOTA BOOKING #{{ $booking->id }}</h1>
    <p class="sub">{{ Format::date($booking->created_at, 'd F Y') }}</p>
    <table class="data">
        <tr><td>Customer</td><td>{{ $booking->user->name }}</td></tr>
        <tr><td>Venue</td><td>{{ $booking->court->venue->name }}, {{ $booking->court->venue->address }}, {{ $booking->court->venue->city }}</td></tr>
        <tr><td>Lapangan</td><td>{{ $booking->court->name }} ({{ Format::label($booking->court->type) }})</td></tr>
        <tr><td>Jadwal main</td><td>{{ Format::date($booking->booking_date, 'l, d F Y') }}, {{ $booking->start_time }}–{{ $booking->end_time }}</td></tr>
        <tr><td>Status booking</td><td>{{ Format::label($booking->status) }}</td></tr>
        <tr><td>Pembayaran</td><td>{{ $booking->payment ? Format::label($booking->payment->method).' – '.Format::label($booking->payment->status) : '-' }}</td></tr>
        <tr class="total"><td>Total</td><td>{{ Format::rupiah($booking->total_price) }}</td></tr>
    </table>
@endsection
