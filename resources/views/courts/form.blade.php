@extends('layouts.app')
@section('title', $court->exists ? 'Ubah Lapangan' : 'Tambah Lapangan')
@section('content')
    <form method="POST" action="{{ $court->exists ? route('courts.update', $court) : route('courts.store') }}" class="card">
        @csrf
        @if ($court->exists) @method('PUT') @endif
        <div class="card-body">
            <div class="row">
                <div class="col-md-6"><x-field name="venue_id" label="Venue" type="select" :options="$venues" :value="$court->venue_id" /></div>
                <div class="col-md-6"><x-field name="name" label="Nama lapangan" :value="$court->name" /></div>
                <div class="col-md-4"><x-field name="type" label="Jenis" type="select" :options="Format::options(['indoor', 'outdoor'])" :value="$court->type" /></div>
                <div class="col-md-4"><x-field name="price_per_hour" label="Harga per jam (Rp)" type="number" min="1000" :value="$court->price_per_hour ? (int) $court->price_per_hour : null" /></div>
                <div class="col-md-4"><x-field name="status" label="Status" type="select" :options="Format::options(['available', 'maintenance', 'inactive'])" :value="$court->status" /></div>
            </div>
        </div>
        <div class="card-footer">
            <button class="btn btn-primary">Simpan</button>
            <a href="{{ route('courts.index') }}" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </form>
@endsection
