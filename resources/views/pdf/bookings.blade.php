@extends('pdf.layout')
@section('title', 'Laporan Booking')
@section('content')
    <h1>LAPORAN BOOKING</h1>
    <p class="sub">{{ Format::date($from, 'd F Y') }} – {{ Format::date($to, 'd F Y') }} | {{ $venue->name ?? 'Semua venue' }}</p>
    <table class="data">
        <thead><tr><th>No</th><th>Tanggal main</th><th>Jam</th><th>Venue</th><th>Lapangan</th><th>Customer</th><th>Status</th><th>Pembayaran</th><th class="right">Total</th></tr></thead>
        <tbody>
            @forelse ($bookings as $booking)
                <tr>
                    <td>#{{ $booking->id }}</td>
                    <td>{{ Format::date($booking->booking_date, 'd M Y') }}</td>
                    <td>{{ $booking->start_time }}–{{ $booking->end_time }}</td>
                    <td>{{ $booking->court->venue->name }}</td>
                    <td>{{ $booking->court->name }}</td>
                    <td>{{ $booking->user->name }}</td>
                    <td>{{ Format::label($booking->status) }}</td>
                    <td>{{ $booking->payment ? Format::label($booking->payment->status) : '-' }}</td>
                    <td class="right">{{ Format::rupiah($booking->total_price) }}</td>
                </tr>
            @empty
                <tr><td colspan="9">Tidak ada booking pada periode ini.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="8">{{ $bookings->where('status', '!=', 'cancelled')->count() }} booking (tidak termasuk yang dibatalkan)</td>
                <td class="right">{{ Format::rupiah($bookings->where('status', '!=', 'cancelled')->sum('total_price')) }}</td>
            </tr>
        </tbody>
    </table>
@endsection
