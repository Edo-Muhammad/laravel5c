@extends('pdf.layout')
@section('title', 'Laporan Pendapatan')
@section('content')
    <h1>LAPORAN PENDAPATAN</h1>
    <p class="sub">{{ Format::date($from, 'd F Y') }} – {{ Format::date($to, 'd F Y') }} | {{ $venue->name ?? 'Semua venue' }}</p>
    <table class="data">
        <thead><tr><th>Venue</th><th class="right">Pembayaran</th><th class="right">Pendapatan</th></tr></thead>
        <tbody>
            @forelse ($rows as $name => $row)
                <tr><td>{{ $name }}</td><td class="right">{{ $row['count'] }}</td><td class="right">{{ Format::rupiah($row['total']) }}</td></tr>
            @empty
                <tr><td colspan="3">Tidak ada pembayaran pada periode ini.</td></tr>
            @endforelse
            <tr class="total"><td>Total</td><td class="right">{{ $rows->sum('count') }}</td><td class="right">{{ Format::rupiah($rows->sum('total')) }}</td></tr>
        </tbody>
    </table>
    <p>Pendapatan dihitung setelah dikurangi refund.</p>
@endsection
