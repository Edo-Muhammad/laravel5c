@extends('layouts.app')
@section('title', 'Buat Jadwal')
@section('content')
    <form method="POST" action="{{ route('schedules.store') }}" class="card">
        @csrf
        <div class="card-body">
            <p class="text-body-secondary">Slot dibuat per jam mengikuti jam buka venue. Slot yang sudah ada tidak diubah.</p>
            <div class="row">
                <div class="col-md-6"><x-field name="court_id" label="Lapangan" type="select" :options="$courts" :value="request('court_id')" /></div>
                <div class="col-md-3"><x-field name="from" label="Dari tanggal" type="date" :value="today()->toDateString()" /></div>
                <div class="col-md-3"><x-field name="to" label="Sampai tanggal" type="date" :value="today()->addDays(6)->toDateString()" /></div>
            </div>
        </div>
        <div class="card-footer">
            <button class="btn btn-primary">Buat slot</button>
            <a href="{{ route('schedules.index') }}" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </form>
@endsection
