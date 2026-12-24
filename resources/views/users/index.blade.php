@extends('layouts.app')
@section('title', 'Pengguna')
@section('actions')
    <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Pengguna</a>
@endsection
@section('content')
    <x-data-card :rows="$users" :columns="['Nama', 'Email', 'Telepon', 'Peran', '']" search="Cari nama atau email">
        <x-slot:filters>
            <x-filter-select name="role" :options="Format::options(['customer', 'owner', 'admin'])" all="Semua peran" />
        </x-slot>
        @foreach ($users as $user)
            <tr>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ $user->phone ?? '-' }}</td>
                <td><x-badge :value="$user->role" /></td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-secondary">Ubah</a>
                    @unless ($user->is(auth()->user()))
                        <x-action :action="route('users.destroy', $user)" method="DELETE" confirm="Hapus pengguna ini?" class="btn-sm btn-outline-danger">Hapus</x-action>
                    @endunless
                </td>
            </tr>
        @endforeach
    </x-data-card>
@endsection
