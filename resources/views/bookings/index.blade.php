@extends('layouts.app')
@section('title', 'Booking')
@section('actions')
    @if (! auth()->user()->isOwner())
    <a href="{{ route('bookings.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Booking Baru</a>
    @endif
@endsection
@section('content')
    <x-data-card :rows="$bookings" :columns="['No', 'Jadwal main', 'Lapangan', 'Customer', 'Total', 'Status', 'Pembayaran', '']" search="Cari nama customer">
        <x-slot:filters>
            <x-filter-select name="venue_id" :options="$venues" all="Semua venue" />
            <x-filter-select name="status" :options="Format::options(['pending', 'confirmed', 'completed', 'cancelled'])" all="Semua status" />
        </x-slot>
        @foreach ($bookings as $booking)
            <tr>
                <td>#{{ $booking->id }}</td>
                <td class="text-nowrap">{{ Format::date($booking->booking_date) }}<br><small class="text-body-secondary">{{ $booking->start_time }}–{{ $booking->end_time }}</small></td>
                <td>{{ $booking->court->venue->name }}<br><small class="text-body-secondary">{{ $booking->court->name }}</small></td>
                <td>{{ $booking->user->name }}</td>
                <td class="text-nowrap">{{ Format::rupiah($booking->total_price) }}</td>
                <td><x-badge :value="$booking->status" /></td>
                <td>@if ($booking->payment) <x-badge :value="$booking->payment->status" /> @else - @endif</td>
                <td class="text-end"><a href="{{ route('bookings.show', $booking) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
            </tr>
        @endforeach
    </x-data-card>
@endsection
