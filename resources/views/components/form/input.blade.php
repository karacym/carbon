@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'help' => null, 'required' => false, 'id' => null])
@php
    $id = $id ?? str_replace(['[', ']'], ['_', ''], $name);
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $hasError = $errors->has($key);
@endphp
<div {{ $attributes->only('class')->merge(['class' => '']) }}>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }}@if ($required)<span class="text-rose-500"> *</span>@endif</label>
    @endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           @if ($type !== 'password' && $type !== 'file') value="{{ old($key, $value) }}" @endif
           @required($required)
           {{ $attributes->except('class')->merge(['class' => 'input'.($hasError ? ' input-error' : '')]) }}>
    @if ($help && ! $hasError)
        <p class="help">{{ $help }}</p>
    @endif
    @error($key)
        <p class="field-error">{{ $message }}</p>
    @enderror
</div>
