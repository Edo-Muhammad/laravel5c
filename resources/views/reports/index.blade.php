@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
    <form method="GET" action="{{ route('reports.bookings') }}" class="card" target="_blank">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4"><x-field name="from" label="Dari tanggal" type="date" :value="today()->startOfMonth()->toDateString()" required /></div>
                <div class="col-md-4"><x-field name="to" label="Sampai tanggal" type="date" :value="today()->endOfMonth()->toDateString()" required /></div>
                <div class="col-md-4"><x-field name="venue_id" label="Venue (kosongkan untuk semua)" type="select" :options="$venues" /></div>
            </div>
        </div>
        <div class="card-footer d-flex flex-wrap gap-2">
            <button class="btn btn-primary"><i class="bi bi-file-earmark-pdf"></i> PDF Booking</button>
            <button class="btn btn-primary" formaction="{{ route('reports.revenue') }}"><i class="bi bi-file-earmark-pdf"></i> PDF Pendapatan</button>
            <button class="btn btn-outline-primary" formaction="{{ route('exports.bookings') }}"><i class="bi bi-filetype-csv"></i> CSV Booking</button>
        </div>
    </form>
@endsection
