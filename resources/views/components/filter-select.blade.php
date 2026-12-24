@props(['name', 'options', 'all'])
<div class="col-6 col-md-auto">
    <select name="{{ $name }}" class="form-select" aria-label="{{ $all }}">
        <option value="">{{ $all }}</option>
        @foreach ($options as $value => $label)
            <option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ $label }}</option>
        @endforeach
    </select>
</div>
