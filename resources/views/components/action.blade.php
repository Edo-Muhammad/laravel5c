@props(['action', 'method' => 'PATCH', 'confirm' => null])
<form method="POST" action="{{ $action }}" class="d-inline" @if ($confirm) onsubmit="return confirm(@js($confirm))" @endif>
    @csrf
    @method($method)
    <button {{ $attributes->merge(['class' => 'btn']) }}>{{ $slot }}</button>
</form>
