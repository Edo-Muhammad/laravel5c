@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
    <h1 class="fs-5 text-center mb-3">Masuk ke akun Anda</h1>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="username" required autofocus />
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
            <label class="form-check-label" for="remember">Ingat saya</label>
        </div>
        <button class="btn btn-primary w-100">Masuk</button>
    </form>
    <p class="mt-3 mb-0 text-center">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
@endsection
