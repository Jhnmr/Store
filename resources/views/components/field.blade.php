@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'bag' => 'default'])
@php
    $id = $attributes->get('id', 'f-'.str_replace(['[', ']', '.'], '-', $name));
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->getBag($bag)->first($key);
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}"
        @if ($type !== 'password' && $type !== 'file') value="{{ old($key, $value) }}" @endif
        {{ $attributes->except('id')->class(['form-control', 'form-control-color' => $type === 'color', 'is-invalid' => $error]) }}>
    @if ($help)
        <div class="form-text">{{ $help }}</div>
    @endif
    @if ($error)
        <div class="invalid-feedback">{{ $error }}</div>
    @endif
</div>
