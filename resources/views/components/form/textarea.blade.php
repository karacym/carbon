@props(['name', 'label' => null, 'value' => null, 'help' => null, 'required' => false, 'rows' => 3, 'id' => null])
@php
    $id = $id ?? $name;
    $hasError = $errors->has($name);
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }}@if ($required)<span class="text-rose-500"> *</span>@endif</label>
    @endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @required($required) {{ $attributes->except('class')->merge(['class' => 'textarea'.($hasError ? ' input-error' : '')]) }}>{{ old($name, $value) }}</textarea>
    @if ($help && ! $hasError)
        <p class="help">{{ $help }}</p>
    @endif
    @error($name)
        <p class="field-error">{{ $message }}</p>
    @enderror
</div>
