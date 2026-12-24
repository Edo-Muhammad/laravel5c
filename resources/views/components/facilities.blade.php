@props(['venue'])
@forelse ($venue->facilities as $facility)
    <span class="badge text-bg-light border me-1"><i class="bi {{ $facility->icon }}"></i> {{ $facility->name }}</span>
@empty
    <span class="text-body-secondary">-</span>
@endforelse
