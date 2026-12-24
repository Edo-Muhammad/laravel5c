@extends('layouts.app')
@section('title', 'Jadwal')
@section('content')
    <x-data-card :rows="$schedules" :columns="['Tanggal', 'Jam', 'Lapangan', 'Harga', 'Status', '']">
        <x-slot:filters>
            <div class="col-6 col-md-auto">
                <input type="date" name="date" value="{{ request('date') }}" class="form-control" aria-label="Tanggal">
            </div>
            <x-filter-select name="court_id" :options="$courts" all="Semua lapangan" />
            <x-filter-select name="status" :options="Format::options(['available', 'booked', 'blocked'])" all="Semua status" />
        </x-slot>
        @foreach ($schedules as $schedule)
            <tr>
                <td class="text-nowrap">{{ Format::date($schedule->date) }}</td>
                <td class="text-nowrap">{{ $schedule->start_time }}–{{ $schedule->end_time }}</td>
                <td>{{ $schedule->court->venue->name }} – {{ $schedule->court->name }}</td>
                <td>{{ Format::rupiah($schedule->price) }}</td>
                <td><x-badge :value="$schedule->status" /></td>
                <td class="text-end text-nowrap"></td>
            </tr>
        @endforeach
    </x-data-card>
@endsection
