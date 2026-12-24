@props(['name', 'label', 'type' => 'text', 'value' => null, 'options' => []])
@php
    $current = old($name, $value);
    $class = $errors->has($name) ? ' is-invalid' : '';
@endphp
<div class="mb-3">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    @if ($type === 'select')
        <select id="{{ $name }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'form-select'.$class]) }}>
            <option value="">Pilih...</option>
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) $current === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="3" {{ $attributes->merge(['class' => 'form-control'.$class]) }}>{{ $current }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @unless (in_array($type, ['file', 'password'])) value="{{ $current }}" @endunless
            {{ $attributes->merge(['class' => 'form-control'.$class]) }}>
    @endif
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
