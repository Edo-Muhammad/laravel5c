@extends('layouts.app')
@section('title', 'Booking #'.$booking->id)
@section('actions')
    @if ($booking->status === 'confirmed')
        <a href="{{ route('bookings.ticket', $booking) }}" class="btn btn-primary"><i class="bi bi-qr-code"></i> E-Ticket</a>
    @endif
    @if ($canReschedule)
        <a href="{{ route('bookings.reschedule', $booking) }}" class="btn btn-outline-primary">Pindah Jadwal</a>
    @endif
    <a href="{{ route('bookings.invoice', $booking) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-pdf"></i> Nota PDF</a>
    @if (auth()->user()->can('manage', $booking) && $booking->status === 'confirmed' && $booking->endsAt()->isPast())
        <x-action :action="route('bookings.complete', $booking)" class="btn-success">Tandai Selesai</x-action>
    @endif
@endsection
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
                        @if ($booking->rescheduled_at)
                            <dt class="col-4">Dipindah</dt><dd class="col-8">{{ Format::date($booking->rescheduled_at, 'd M Y H:i') }}</dd>
                        @endif
                        @if ($booking->checked_in_at)
                            <dt class="col-4">Check-in</dt><dd class="col-8">{{ Format::date($booking->checked_in_at, 'd M Y H:i') }}</dd>
                        @endif
                        @if ($booking->cancelled_at)
                            <dt class="col-4">Dibatalkan</dt><dd class="col-8">{{ Format::date($booking->cancelled_at, 'd M Y H:i') }}@if ($booking->cancel_reason)<br><small class="text-body-secondary">{{ $booking->cancel_reason }}</small>@endif</dd>
                        @endif
                        <dt class="col-4">Total</dt><dd class="col-8 mb-0 fw-bold">{{ Format::rupiah($booking->total_price) }}</dd>
                    </dl>
                </div>
            </div>
            @if (in_array($booking->status, ['pending', 'confirmed']) && ! (auth()->user()->isCustomer() && $booking->startsAt()->isPast()))
                <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="card mb-3" onsubmit="return confirm('Batalkan booking ini?')">
                    @csrf
                    @method('PATCH')
                    <div class="card-header"><h2 class="card-title">Batalkan booking</h2></div>
                    <div class="card-body">
                        @if ($booking->payment?->status === 'paid')
                            <p>
                                @if (auth()->user()->isCustomer())
                                    Bila dibatalkan sekarang, refund <strong>{{ $refundPercent }}%</strong> ({{ Format::rupiah($booking->payment->amount * $refundPercent / 100) }}).
                                    Kebijakan: @foreach (config('courtside.refund_policy') as $hours => $percent) {{ $percent }}% sampai {{ $hours }} jam sebelum main, @endforeach setelah itu tidak ada refund.
                                @else
                                    Pembatalan oleh pengelola mengembalikan dana penuh.
                                @endif
                            </p>
                        @endif
                        <x-field name="reason" label="Alasan (opsional)" maxlength="255" />
                        <button class="btn btn-outline-danger">Batalkan booking</button>
                    </div>
                </form>
            @endif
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
                            @if ($payment->refund_amount > 0)
                                <dt class="col-5">Refund</dt><dd class="col-7">{{ Format::rupiah($payment->refund_amount) }}</dd>
                            @endif
                            <dt class="col-5">Dibayar</dt><dd class="col-7 mb-0">{{ Format::date($payment->paid_at, 'd M Y H:i') }}</dd>
                        </dl>
                        @if ($payment->proof)
                            <a href="{{ route('payments.proof', $payment) }}" target="_blank" class="btn btn-sm btn-outline-secondary mt-3"><i class="bi bi-image"></i> Lihat bukti</a>
                        @endif
                        @if ($payment->status === 'pending' && $payment->method !== 'cash' && auth()->user()->can('own', $booking))
                            <form method="POST" action="{{ route('payments.upload', $payment) }}" enctype="multipart/form-data" class="mt-3">
                                @csrf
                                <x-field name="proof" label="Bukti pembayaran (JPG, PNG, atau WebP, maks. 2 MB)" type="file" accept="image/*" />
                                <button class="btn btn-primary btn-sm">Unggah bukti</button>
                            </form>
                        @endif
                        @if ($payment->status === 'pending' && auth()->user()->can('manage', $booking))
                            <hr>
                            <x-action :action="route('payments.confirm', $payment)" class="btn-sm btn-success">Setujui</x-action>
                            <x-action :action="route('payments.reject', $payment)" confirm="Tolak pembayaran ini? Booking akan dibatalkan." class="btn-sm btn-outline-danger">Tolak</x-action>
                        @endif
                    </div>
                </div>
            @endif
            @if ($booking->openMatch)
                <a href="{{ route('matches.show', $booking->openMatch) }}" class="btn btn-outline-primary mb-3"><i class="bi bi-people-fill"></i> Lihat main bareng</a>
            @elseif ($booking->status === 'confirmed' && $booking->startsAt()->isFuture() && auth()->user()->isCustomer())
                <form method="POST" action="{{ route('matches.store', $booking) }}" class="card mb-3">
                    @csrf
                    <div class="card-header"><h2 class="card-title">Cari teman main</h2></div>
                    <div class="card-body">
                        <x-field name="level" label="Level permainan" type="select" :options="Format::options(\App\Http\Controllers\MatchController::LEVELS)" />
                        <x-field name="seats" label="Butuh berapa pemain" type="select" :options="[1 => '1 orang', 2 => '2 orang', 3 => '3 orang']" />
                        <x-field name="note" label="Catatan (opsional)" maxlength="255" />
                        <button class="btn btn-primary">Buka main bareng</button>
                    </div>
                </form>
            @endif
            @if ($booking->review)
                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title">Ulasan</h2></div>
                    <div class="card-body"><x-stars :rating="$booking->review->rating" /><p class="mb-0 mt-2">{{ $booking->review->comment }}</p></div>
                </div>
            @elseif ($booking->status === 'completed' && auth()->user()->can('own', $booking))
                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title">Beri ulasan</h2></div>
                    <form method="POST" action="{{ route('reviews.store', $booking) }}" class="card-body">
                        @csrf
                        <x-field name="rating" label="Rating" type="select" :options="[5 => '5 - Sangat puas', 4 => '4 - Puas', 3 => '3 - Cukup', 2 => '2 - Kurang', 1 => '1 - Buruk']" />
                        <x-field name="comment" label="Komentar (opsional)" type="textarea" />
                        <button class="btn btn-primary">Kirim ulasan</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection
