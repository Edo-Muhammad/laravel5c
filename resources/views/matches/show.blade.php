@extends('layouts.app')
@section('title', 'Main Bareng')
@section('content')
    @php
        $booking = $match->booking;
        $active = $booking->status === 'confirmed' && $booking->startsAt()->isFuture();
    @endphp
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="fs-4">{{ $booking->court->venue->name }} – {{ $booking->court->name }}</h2>
                    <p>{{ $booking->court->venue->address }}, {{ $booking->court->venue->city }}<br>{{ Format::date($booking->booking_date, 'l, d F Y') }}, {{ $booking->start_time }}–{{ $booking->end_time }}</p>
                    <p><x-badge :value="$match->level" /> @if (! $active) <span class="badge text-bg-secondary">Berakhir atau dibatalkan</span> @elseif ($match->status === 'closed') <span class="badge text-bg-secondary">Pendaftaran ditutup</span> @endif</p>
                    <p>Perkiraan patungan: <strong>{{ Format::rupiah(ceil($booking->total_price / ($match->seats + 1))) }}</strong> per orang bila penuh. Pembayaran diatur langsung dengan tuan rumah.</p>
                    @if ($match->note) <p class="mb-0">{{ $match->note }}</p> @endif
                </div>
                @if ($active)
                    <div class="card-footer">
                        @if ($isHost)
                            <x-action :action="route('matches.toggle', $match)" class="btn-outline-secondary">{{ $match->status === 'open' ? 'Tutup pendaftaran' : 'Buka pendaftaran' }}</x-action>
                        @elseif ($isPlayer)
                            <x-action :action="route('matches.leave', $match)" method="DELETE" confirm="Keluar dari main bareng ini?" class="btn-outline-danger">Keluar</x-action>
                        @elseif ($match->status === 'open' && $match->seatsLeft() && auth()->user()->isCustomer())
                            <x-action :action="route('matches.join', $match)" method="POST" class="btn-primary">Gabung</x-action>
                            <small class="text-body-secondary d-block mt-2">Nama dan nomor telepon Anda akan terlihat oleh tuan rumah.</small>
                        @endif
                    </div>
                @endif
            </div>
        </div>
        <div class="col-lg-6 mb-3">
            <div class="card h-100">
                <div class="card-header"><h2 class="card-title">Pemain ({{ $match->players->count() + 1 }}/{{ $match->seats + 1 }})</h2></div>
                <ul class="list-group list-group-flush">
                    {{-- Kontak hanya untuk yang terlibat: pemain melihat tuan rumah, tuan rumah melihat pemain. --}}
                    <li class="list-group-item d-flex justify-content-between"><span>{{ $isHost || $isPlayer ? $booking->user->name : Str::before($booking->user->name, ' ') }} (tuan rumah)</span><span>{{ $isPlayer ? $booking->user->phone : '' }}</span></li>
                    @foreach ($match->players as $player)
                        <li class="list-group-item d-flex justify-content-between"><span>{{ $isHost ? $player->name : Str::before($player->name, ' ') }}</span><span>{{ $isHost ? $player->phone : '' }}</span></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endsection
