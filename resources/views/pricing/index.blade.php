@extends('layouts.app')
@section('title', 'Aturan Harga – '.$venue->name)
@section('actions')
    <x-action :action="route('pricing.apply', $venue)" method="POST" confirm="Hitung ulang harga semua slot kosong mendatang? Harga yang diubah manual ikut diganti." class="btn-primary">Terapkan ke slot kosong</x-action>
    <a href="{{ route('venues.show', $venue) }}" class="btn btn-outline-secondary">Kembali</a>
@endsection
@section('content')
    <form method="POST" action="{{ route('pricing.store', $venue) }}" class="card mb-3">
        @csrf
        <div class="card-body">
            <p class="text-body-secondary">Contoh: 30 menaikkan harga 30%, -20 memberi diskon 20%. Bila beberapa aturan cocok, persentasenya dijumlahkan.</p>
            <div class="row">
                <div class="col-md-4"><x-field name="name" label="Nama aturan" placeholder="Jam sibuk malam" /></div>
                <div class="col-md-2"><x-field name="days" label="Hari" type="select" :options="Format::options(['all', 'weekday', 'weekend'])" value="all" /></div>
                <div class="col-6 col-md-2"><x-field name="start_time" label="Mulai" type="time" value="18:00" /></div>
                <div class="col-6 col-md-2"><x-field name="end_time" label="Selesai" type="time" value="22:00" /></div>
                <div class="col-md-2"><x-field name="percent" label="Perubahan (%)" type="number" min="-50" max="200" /></div>
            </div>
            <button class="btn btn-primary">Tambah aturan</button>
        </div>
    </form>
    <div class="card">
        <div class="card-body p-0 table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Nama</th><th>Hari</th><th>Jam</th><th>Perubahan</th><th></th></tr></thead>
                <tbody>
                    @forelse ($rules as $rule)
                        <tr>
                            <td>{{ $rule->name }}</td>
                            <td>{{ Format::label($rule->days) }}</td>
                            <td>{{ $rule->start_time }}–{{ $rule->end_time }}</td>
                            <td>{{ $rule->percent > 0 ? '+' : '' }}{{ $rule->percent }}%</td>
                            <td class="text-end"><x-action :action="route('pricing.destroy', $rule)" method="DELETE" confirm="Hapus aturan ini?" class="btn-sm btn-outline-danger">Hapus</x-action></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-body-secondary py-4">Belum ada aturan. Semua slot memakai harga dasar lapangan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
