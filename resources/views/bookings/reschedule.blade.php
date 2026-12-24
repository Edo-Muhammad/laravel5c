@extends('layouts.app')
@section('title', 'Pindah Jadwal')
@section('content')
    <p>Jadwal sekarang: <strong>{{ $booking->court->name }}, {{ Format::date($booking->booking_date, 'l, d F Y') }}, {{ $booking->start_time }}–{{ $booking->end_time }}</strong></p>
    <p class="text-body-secondary">Pindah jadwal hanya bisa satu kali, paling lambat {{ config('courtside.reschedule_hours') }} jam sebelum main, ke slot dengan harga yang sama ({{ Format::rupiah($booking->total_price) }}) di venue ini.</p>
    <form method="GET" class="card card-body mb-3">
        <div class="d-flex gap-2" style="max-width: 24rem">
            <input type="date" name="date" value="{{ $date->toDateString() }}" min="{{ today()->toDateString() }}" class="form-control" aria-label="Tanggal baru">
            <button class="btn btn-outline-primary">Lihat</button>
        </div>
    </form>
    <form method="POST" action="{{ route('bookings.reschedule.store', $booking) }}" class="card">
        @csrf
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2">
                @forelse ($slots as $slot)
                    <div>
                        <input type="radio" class="btn-check" name="schedule_id" id="slot{{ $slot->id }}" value="{{ $slot->id }}" required>
                        <label class="btn btn-outline-primary" for="slot{{ $slot->id }}">{{ $slot->court->name }}<br>{{ $slot->start_time }}–{{ $slot->end_time }}</label>
                    </div>
                @empty
                    <p class="text-body-secondary mb-0">Tidak ada slot kosong dengan harga yang sama pada tanggal ini.</p>
                @endforelse
            </div>
        </div>
        <div class="card-footer">
            <button class="btn btn-primary" @disabled($slots->isEmpty())>Pindahkan</button>
            <a href="{{ route('bookings.show', $booking) }}" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </form>
@endsection
