@extends('layouts.app')
@section('title', 'Ubah Slot')
@section('content')
    <form method="POST" action="{{ route('schedules.update', $schedule) }}" class="card">
        @csrf
        @method('PUT')
        <div class="card-body">
            <p>{{ $schedule->court->venue->name }} – {{ $schedule->court->name }}, {{ Format::date($schedule->date) }}, {{ $schedule->start_time }}–{{ $schedule->end_time }}</p>
            <div class="row">
                <div class="col-md-6"><x-field name="price" label="Harga (Rp)" type="number" min="1000" :value="(int) $schedule->price" /></div>
                <div class="col-md-6"><x-field name="status" label="Status" type="select" :options="Format::options(['available', 'blocked'])" :value="$schedule->status" /></div>
            </div>
        </div>
        <div class="card-footer">
            <button class="btn btn-primary">Simpan</button>
            <a href="{{ route('schedules.index', ['court_id' => $schedule->court_id]) }}" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </form>
@endsection
