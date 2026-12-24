@extends('layouts.app')
@section('title', 'Pembayaran')
@section('content')
    <x-data-card :rows="$payments" :columns="['Booking', 'Customer', 'Venue', 'Metode', 'Jumlah', 'Dibayar', 'Status', '']" search="Cari nama customer">
        <x-slot:filters>
            <x-filter-select name="method" :options="Format::options(['transfer', 'e_wallet', 'qris', 'cash'])" all="Semua metode" />
            <x-filter-select name="status" :options="Format::options(['pending', 'paid', 'failed', 'refunded'])" all="Semua status" />
        </x-slot>
        @foreach ($payments as $payment)
            <tr>
                <td>#{{ $payment->booking_id }}</td>
                <td>{{ $payment->booking->user->name }}</td>
                <td>{{ $payment->booking->court->venue->name }}</td>
                <td>{{ Format::label($payment->method) }}</td>
                <td class="text-nowrap">{{ Format::rupiah($payment->amount) }}</td>
                <td class="text-nowrap">{{ Format::date($payment->paid_at, 'd M Y H:i') }}</td>
                <td><x-badge :value="$payment->status" /></td>
                <td class="text-end"><a href="{{ route('bookings.show', $payment->booking_id) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
            </tr>
        @endforeach
    </x-data-card>
@endsection
