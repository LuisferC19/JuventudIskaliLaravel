@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'required' => false,
    'maxlength' => null,
])

@php
    $fieldId = $attributes->get('id') ?? 'ui-' . \Illuminate\Support\Str::slug($name);
    $error = optional($errors)->first($name);
    $hintId = $hint ? $fieldId . '-hint' : null;
    $errorId = $error ? $fieldId . '-error' : null;
    $describedBy = trim(implode(' ', array_filter([$attributes->get('aria-describedby'), $hintId, $errorId])));
    $fieldType = in_array($type, ['text', 'email', 'password', 'number', 'tel', 'url', 'search', 'date'], true) ? $type : 'text';
@endphp

<div
    class="ui-field"
    @if($fieldType === 'password' || $maxlength)
        x-data="{ visible: false, length: 0 }"
        @if($maxlength) x-init="length = $refs.control.value.length" @endif
    @endif
>
    <label class="ui-field__label" for="{{ $fieldId }}">
        {{ $label }}@if($required)<span class="ui-field__required" aria-hidden="true">*</span><span class="ui-visually-hidden"> (obligatorio)</span>@endif
    </label>
    <div
        class="ui-field__control-wrap"
    >
        @isset($icon)
            <span class="ui-field__icon" aria-hidden="true">{{ $icon }}</span>
        @endisset
        <input
            x-ref="control"
            id="{{ $fieldId }}"
            name="{{ $name }}"
            type="{{ $fieldType }}"
            value="{{ old($name, $value ?? '') }}"
            @if($maxlength) maxlength="{{ $maxlength }}" @endif
            @if($required) required @endif
            aria-invalid="{{ $error ? 'true' : 'false' }}"
            @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if($fieldType === 'password') :type="visible ? 'text' : 'password'" @endif
            @if($maxlength) @input="length = $event.target.value.length" @endif
            {{ $attributes->except(['id', 'aria-invalid', 'aria-describedby'])->class(['ui-field__control']) }}
        >
        @if($fieldType === 'password')
            <button type="button" class="ui-field__password-toggle" @click="visible = !visible" :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'" :aria-pressed="visible.toString()">
                <svg x-show="!visible" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg x-cloak x-show="visible" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 4-.8"/></svg>
            </button>
        @endif
    </div>
    @if($hint || $error || $maxlength)
        <div class="ui-field__footer">
            @if($error)<span id="{{ $errorId }}" class="ui-field__error">{{ $error }}</span>@endif
            @if($hint)<span id="{{ $hintId }}" class="ui-field__hint">{{ $hint }}</span>@endif
            @if(!$error && !$hint)<span></span>@endif
            @if($maxlength)<span class="ui-field__counter" aria-live="polite"><span x-text="length"></span>/{{ $maxlength }}</span>@endif
        </div>
    @endif
</div>
