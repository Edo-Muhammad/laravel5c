@extends('layouts.app')
@section('title', 'Profil')
@section('content')
    <div class="row">
        <div class="col-lg-6">
            <form method="POST" action="{{ route('profile.update') }}" class="card mb-3">
                @csrf
                @method('PUT')
                <div class="card-header"><h2 class="card-title">Data diri</h2></div>
                <div class="card-body">
                    <x-field name="name" label="Nama" :value="$user->name" />
                    <x-field name="email" label="Email" type="email" :value="$user->email" />
                    <x-field name="phone" label="Nomor telepon" type="tel" :value="$user->phone" />
                </div>
                <div class="card-footer"><button class="btn btn-primary">Simpan</button></div>
            </form>
        </div>
        <div class="col-lg-6">
            <form method="POST" action="{{ route('profile.password') }}" class="card mb-3">
                @csrf
                @method('PUT')
                <div class="card-header"><h2 class="card-title">Ganti password</h2></div>
                <div class="card-body">
                    <x-field name="current_password" label="Password saat ini" type="password" autocomplete="current-password" />
                    <x-field name="password" label="Password baru" type="password" autocomplete="new-password" />
                    <x-field name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" />
                </div>
                <div class="card-footer"><button class="btn btn-primary">Ganti password</button></div>
            </form>
        </div>
    </div>
@endsection
