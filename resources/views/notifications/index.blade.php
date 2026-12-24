@extends('layouts.app')
@section('title', 'Notifikasi')
@section('actions')
    <x-action :action="route('notifications.readAll')" class="btn-outline-primary">Tandai semua dibaca</x-action>
@endsection
@section('content')
    <div class="card">
        <div class="list-group list-group-flush">
            @forelse ($notifications as $notification)
                <a href="{{ route('notifications.open', $notification->id) }}" class="list-group-item list-group-item-action {{ $notification->read_at ? '' : 'fw-bold' }}">
                    @unless ($notification->read_at) <span class="badge text-bg-primary me-1">Baru</span> @endunless
                    {{ $notification->data['message'] }}
                    <small class="d-block fw-normal text-body-secondary">{{ $notification->created_at->locale('id')->diffForHumans() }}</small>
                </a>
            @empty
                <p class="text-body-secondary p-3 mb-0">Belum ada notifikasi.</p>
            @endforelse
        </div>
        @if ($notifications->hasPages()) <div class="card-footer">{{ $notifications->links() }}</div> @endif
    </div>
@endsection
