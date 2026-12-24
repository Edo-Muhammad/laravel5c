@extends('layouts.app')
@section('title', $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')
@section('content')
    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <div class="card-body">
            <div class="row">
                <div class="col-md-6"><x-field name="name" label="Nama" :value="$user->name" /></div>
                <div class="col-md-6"><x-field name="email" label="Email" type="email" :value="$user->email" /></div>
                <div class="col-md-6"><x-field name="phone" label="Nomor telepon" type="tel" :value="$user->phone" /></div>
                <div class="col-md-6"><x-field name="role" label="Peran" type="select" :options="Format::options(['customer', 'owner', 'admin'])" :value="$user->role" /></div>
                <div class="col-md-6"><x-field name="password" :label="$user->exists ? 'Password baru (kosongkan bila tetap)' : 'Password'" type="password" autocomplete="new-password" /></div>
                <div class="col-md-6"><x-field name="password_confirmation" label="Ulangi password" type="password" autocomplete="new-password" /></div>
            </div>
        </div>
        <div class="card-footer">
            <button class="btn btn-primary">Simpan</button>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </form>
@endsection
