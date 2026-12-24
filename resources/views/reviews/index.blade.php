@extends('layouts.app')
@section('title', 'Ulasan')
@section('content')
    <x-data-card :rows="$reviews" :columns="['Tanggal', 'Customer', 'Venue', 'Rating', 'Komentar', '']" search="Cari isi komentar">
        <x-slot:filters>
            <x-filter-select name="venue_id" :options="$venues" all="Semua venue" />
            <x-filter-select name="rating" :options="[5 => '5 bintang', 4 => '4 bintang', 3 => '3 bintang', 2 => '2 bintang', 1 => '1 bintang']" all="Semua rating" />
        </x-slot>
        @foreach ($reviews as $review)
            <tr>
                <td class="text-nowrap">{{ Format::date($review->created_at, 'd M Y') }}</td>
                <td>{{ $review->user->name }}</td>
                <td>{{ $review->booking->court->venue->name }}</td>
                <td><x-stars :rating="$review->rating" /></td>
                <td>{{ $review->comment ?? '-' }}</td>
                <td class="text-end text-nowrap"><a href="{{ route('bookings.show', $review->booking_id) }}" class="btn btn-sm btn-outline-primary">Booking</a>
                    @if (auth()->user()->isAdmin() || $review->user_id === auth()->id())
                    <x-action :action="route('reviews.destroy', $review)" method="DELETE" confirm="Hapus ulasan ini?" class="btn-sm btn-outline-danger">Hapus</x-action>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-data-card>
@endsection
