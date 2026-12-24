@extends('layouts.app')
@section('title', $venue->name)
@section('actions')
    @can('manage', $venue)
    <a href="{{ route('courts.create', ['venue_id' => $venue->id]) }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Lapangan</a>
    <a href="{{ route('venues.edit', $venue) }}" class="btn btn-outline-primary">Ubah</a>
    <x-action :action="route('venues.destroy', $venue)" method="DELETE" confirm="Hapus venue ini beserta lapangan dan jadwalnya?" class="btn-outline-danger">Hapus</x-action>
    @endcan
@endsection
@section('content')
    <div class="row">
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Informasi venue</h2></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-4">Status</dt><dd class="col-8"><x-badge :value="$venue->status" /></dd>
                        <dt class="col-4">Pemilik</dt><dd class="col-8">{{ $venue->owner->name }}</dd>
                        <dt class="col-4">Alamat</dt><dd class="col-8">{{ $venue->address }}, {{ $venue->city }}</dd>
                        <dt class="col-4">Jam buka</dt><dd class="col-8">{{ $venue->open_time }}–{{ $venue->close_time }}</dd>
                        <dt class="col-4">Rating</dt>
                        <dd class="col-8">
                            @if ($rating) <x-stars :rating="$rating" /> {{ number_format($rating, 1, ',') }} @else Belum ada ulasan @endif
                        </dd>
                        @if ($venue->latitude && $venue->longitude)
                            <dt class="col-4">Lokasi</dt>
                            <dd class="col-8 mb-0"><a href="https://www.openstreetmap.org/?mlat={{ $venue->latitude }}&mlon={{ $venue->longitude }}#map=16/{{ $venue->latitude }}/{{ $venue->longitude }}" target="_blank" rel="noopener">Buka peta</a></dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Lapangan</h2></div>
                <div class="card-body p-0 table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Nama</th><th>Jenis</th><th>Harga per jam</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($venue->courts as $court)
                                <tr>
                                    <td>{{ $court->name }}</td>
                                    <td><x-badge :value="$court->type" /></td>
                                    <td>{{ Format::rupiah($court->price_per_hour) }}</td>
                                    <td><x-badge :value="$court->status" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-body-secondary py-4">Belum ada lapangan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
