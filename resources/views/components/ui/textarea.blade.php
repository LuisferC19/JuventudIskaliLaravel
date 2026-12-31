@props([
    'name',
    'label',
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
    $initialValue = old($name, $value ?? trim((string) $slot));
@endphp

<div class="ui-field" @if($maxlength) x-data="{ length: 0 }" x-init="length = $refs.control.value.length" @endif>
    <label class="ui-field__label" for="{{ $fieldId }}">
        {{ $label }}@if($required)<span class="ui-field__required" aria-hidden="true">*</span><span class="ui-visually-hidden"> (obligatorio)</span>@endif
    </label>
    <textarea
        x-ref="control"
        id="{{ $fieldId }}"
        name="{{ $name }}"
        @if($maxlength) maxlength="{{ $maxlength }}" @input="length = $event.target.value.length" @endif
        @if($required) required @endif
        aria-invalid="{{ $error ? 'true' : 'false' }}"
        @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->except(['id', 'aria-invalid', 'aria-describedby'])->class(['ui-field__textarea']) }}
    >{{ $initialValue }}</textarea>
    @if($hint || $error || $maxlength)
        <div class="ui-field__footer">
            @if($error)
                <span id="{{ $errorId }}" class="ui-field__error">{{ $error }}</span>
            @elseif($hint)
                <span id="{{ $hintId }}" class="ui-field__hint">{{ $hint }}</span>
            @else
                <span></span>
            @endif
            @if($maxlength)<span class="ui-field__counter" aria-live="polite"><span x-text="length"></span>/{{ $maxlength }}</span>@endif
        </div>
    @endif
</div>
