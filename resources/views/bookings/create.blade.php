@extends('layouts.app')
@section('title', 'Booking Baru')
@section('content')
    <form method="GET" class="card mb-3">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-6">
                <label for="court" class="form-label">Lapangan</label>
                <select id="court" name="court_id" class="form-select" required>
                    <option value="">Pilih...</option>
                    @foreach ($courts as $id => $label)
                        <option value="{{ $id }}" @selected($court?->id === $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="date" class="form-label">Tanggal main</label>
                <input id="date" type="date" name="date" min="{{ today()->toDateString() }}" value="{{ $date->toDateString() }}" class="form-control">
            </div>
            <div class="col-md-3"><button class="btn btn-outline-primary">Cek jadwal kosong</button></div>
        </div>
    </form>
    @if ($court)
        <form method="POST" action="{{ route('bookings.store') }}" class="card">
            @csrf
            <div class="card-body">
                <h2 class="fs-5">Slot kosong, {{ Format::date($date, 'l, d F Y') }}</h2>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    @forelse ($slots as $slot)
                        <div>
                            <input type="radio" class="btn-check" name="schedule_id" id="slot{{ $slot->id }}" value="{{ $slot->id }}" @checked(old('schedule_id', request('schedule_id')) == $slot->id)>
                            <label class="btn btn-outline-primary" for="slot{{ $slot->id }}">{{ $slot->start_time }}–{{ $slot->end_time }}<br><small>{{ Format::rupiah($slot->price) }}</small></label>
                        </div>
                    @empty
                        <p class="text-body-secondary mb-0">Tidak ada slot kosong pada tanggal ini.</p>
                    @endforelse
                </div>
                @error('schedule_id') <p class="text-danger">{{ $message }}</p> @enderror
                <div class="row">
                    @if ($customers)
                        <div class="col-md-6"><x-field name="user_id" label="Customer" type="select" :options="$customers" /></div>
                    @endif
                    <div class="col-md-6"><x-field name="method" label="Metode pembayaran" type="select" :options="Format::options(['transfer', 'e_wallet', 'qris', 'cash'])" /></div>
                </div>
            </div>
            <div class="card-footer"><button class="btn btn-primary" @disabled($slots->isEmpty())>Buat booking</button></div>
        </form>
    @endif
@endsection
