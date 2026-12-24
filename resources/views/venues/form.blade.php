@extends('layouts.app')
@section('title', $venue->exists ? 'Ubah Venue' : 'Tambah Venue')
@section('content')
    <form method="POST" action="{{ $venue->exists ? route('venues.update', $venue) : route('venues.store') }}" class="card">
        @csrf
        @if ($venue->exists) @method('PUT') @endif
        <div class="card-body">
            <div class="row">
                <div class="col-md-6"><x-field name="name" label="Nama venue" :value="$venue->name" /></div>
                @if (auth()->user()->isAdmin())
                    <div class="col-md-6"><x-field name="owner_id" label="Pemilik" type="select" :options="$owners" :value="$venue->owner_id" /></div>
                @endif
                <div class="col-md-8"><x-field name="address" label="Alamat" :value="$venue->address" /></div>
                <div class="col-md-4"><x-field name="city" label="Kota" :value="$venue->city" /></div>
                <div class="col-6 col-md-3"><x-field name="open_time" label="Jam buka" type="time" step="3600" :value="$venue->open_time" /></div>
                <div class="col-6 col-md-3"><x-field name="close_time" label="Jam tutup" type="time" step="3600" :value="$venue->close_time" /></div>
                <div class="col-6 col-md-3"><x-field name="latitude" label="Lintang (opsional)" :value="$venue->latitude" /></div>
                <div class="col-6 col-md-3"><x-field name="longitude" label="Bujur (opsional)" :value="$venue->longitude" /></div>
                <div class="col-md-4"><x-field name="status" label="Status" type="select" :options="Format::options(\App\Http\Controllers\VenueController::statuses(auth()->user(), $venue))" :value="$venue->status" /></div>
                <div class="col-12">
                    <span class="form-label d-block">Fasilitas</span>
                    @foreach ($facilities as $facility)
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="facilities[]" value="{{ $facility->id }}" id="facility{{ $facility->id }}"
                                @checked(in_array($facility->id, old('facilities', $venue->facilities->modelKeys())))>
                            <label class="form-check-label" for="facility{{ $facility->id }}">{{ $facility->name }}</label>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button class="btn btn-primary">Simpan</button>
            <a href="{{ route('venues.index') }}" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </form>
@endsection
