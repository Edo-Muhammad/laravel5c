@extends('layouts.guest')
@section('title', 'Daftar')
@section('content')
    <h1 class="fs-5 text-center mb-3">Buat akun baru</h1>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <x-field name="name" label="Nama lengkap" autocomplete="name" required />
        <x-field name="email" label="Email" type="email" autocomplete="username" required />
        <x-field name="phone" label="Nomor telepon" type="tel" autocomplete="tel" required />
        <x-field name="role" label="Daftar sebagai" type="select" :options="['customer' => 'Customer (memesan lapangan)', 'owner' => 'Owner (punya venue)']" value="customer" />
        <x-field name="password" label="Password (minimal 8 karakter)" type="password" autocomplete="new-password" required />
        <x-field name="password_confirmation" label="Ulangi password" type="password" autocomplete="new-password" required />
        <button class="btn btn-primary w-100">Daftar</button>
    </form>
    <p class="mt-3 mb-0 text-center">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
