@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <div class="row">
        @foreach ($stats as [$label, $value, $icon, $color])
            <div class="col-sm-6 col-xl-3">
                <div class="info-box">
                    <span class="info-box-icon text-bg-{{ $color }} shadow-sm"><i class="bi {{ $icon }}"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text text-wrap">{{ $label }}</span>
                        <span class="info-box-number">{{ $value }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @if ($charts)
        <div class="row">
            <div class="col-lg-6 mb-3"><x-bar-chart title="Pendapatan 6 bulan terakhir" :data="$charts['revenue']" :format="Format::compactRupiah(...)" :full="Format::rupiah(...)" /></div>
            <div class="col-lg-6 mb-3"><x-bar-chart title="Jam main terfavorit (6 bulan)" :data="$charts['hours']" unit="booking" /></div>
            <div class="col-12 mb-3"><x-bar-chart title="Lapangan terlaris (6 bulan)" :data="$charts['courts']" unit="booking" horizontal /></div>
        </div>
    @endif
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
