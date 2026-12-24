@extends('layouts.app')
@section('title', 'Lapangan')
@section('actions')
    <a href="{{ route('courts.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Lapangan</a>
@endsection
@section('content')
    <x-data-card :rows="$courts" :columns="['Lapangan', 'Venue', 'Jenis', 'Harga per jam', 'Status', '']" search="Cari nama lapangan">
        <x-slot:filters>
            <x-filter-select name="venue_id" :options="$venues" all="Semua venue" />
            <x-filter-select name="type" :options="Format::options(['indoor', 'outdoor'])" all="Semua jenis" />
            <x-filter-select name="status" :options="Format::options(['available', 'maintenance', 'inactive'])" all="Semua status" />
        </x-slot>
        @foreach ($courts as $court)
            <tr>
                <td>{{ $court->name }}</td>
                <td>{{ $court->venue->name }}</td>
                <td><x-badge :value="$court->type" /></td>
                <td>{{ Format::rupiah($court->price_per_hour) }}</td>
                <td><x-badge :value="$court->status" /></td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('schedules.index', ['court_id' => $court->id]) }}" class="btn btn-sm btn-outline-primary">Jadwal</a>
                    <a href="{{ route('courts.edit', $court) }}" class="btn btn-sm btn-outline-secondary">Ubah</a>
                    <x-action :action="route('courts.destroy', $court)" method="DELETE" confirm="Hapus {{ $court->name }}?" class="btn-sm btn-outline-danger">Hapus</x-action>
                </td>
            </tr>
        @endforeach
    </x-data-card>
@endsection
