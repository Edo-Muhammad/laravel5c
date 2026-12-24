@extends('layouts.app')
@section('title', 'Venue')
@section('actions')
    @if (! auth()->user()->isCustomer())
    <a href="{{ route('venues.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Venue</a>
    @endif
@endsection
@section('content')
    <x-data-card :rows="$venues" :columns="['Venue', 'Kota', 'Pemilik', 'Jam buka', 'Lapangan', 'Status', '']" search="Cari nama atau alamat">
        <x-slot:filters>
            <x-filter-select name="city" :options="$cities" all="Semua kota" />
            <x-filter-select name="status" :options="Format::options(['pending', 'active', 'inactive'])" all="Semua status" />
        </x-slot>
        @foreach ($venues as $venue)
            <tr>
                <td>{{ $venue->name }}<br><small class="text-body-secondary">{{ $venue->address }}</small></td>
                <td>{{ $venue->city }}</td>
                <td>{{ $venue->owner->name }}</td>
                <td class="text-nowrap">{{ $venue->open_time }}–{{ $venue->close_time }}</td>
                <td>{{ $venue->courts_count }}</td>
                <td><x-badge :value="$venue->status" /></td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('venues.show', $venue) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                </td>
            </tr>
        @endforeach
    </x-data-card>
@endsection
