@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <div class="row">
        @foreach ($stats as [$label, $value, $icon, $color])
            <div class="col-6 col-lg-3">
                <div class="info-box">
                    <span class="info-box-icon text-bg-{{ $color }} shadow-sm"><i class="bi {{ $icon }}"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ $label }}</span>
                        <span class="info-box-number">{{ $value }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Booking mendatang</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="table align-middle mb-0">
                <tbody>
                    @forelse ($upcoming as $booking)
                        <tr>
                            <td>{{ Format::date($booking->booking_date) }}<br><small class="text-body-secondary">{{ $booking->start_time }}–{{ $booking->end_time }}</small></td>
                            <td>{{ $booking->court->venue->name }}<br><small class="text-body-secondary">{{ $booking->court->name }}</small></td>
                            <td>{{ $booking->user->name }}</td>
                            <td><x-badge :value="$booking->status" /></td>
                            <td class="text-end"><a href="{{ route('bookings.show', $booking) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td class="text-center text-body-secondary py-4">Belum ada booking mendatang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
