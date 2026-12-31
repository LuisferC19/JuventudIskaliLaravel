@props([
    'name',
    'label',
    'options' => [],
    'value' => null,
    'hint' => null,
    'required' => false,
])

@php
    $fieldId = $attributes->get('id') ?? 'ui-' . \Illuminate\Support\Str::slug($name);
    $error = optional($errors)->first($name);
    $hintId = $hint ? $fieldId . '-hint' : null;
    $errorId = $error ? $fieldId . '-error' : null;
    $describedBy = trim(implode(' ', array_filter([$attributes->get('aria-describedby'), $hintId, $errorId])));
    $selectedValue = old($name, $value ?? '');
@endphp

<div class="ui-field">
    <label class="ui-field__label" for="{{ $fieldId }}">
        {{ $label }}@if($required)<span class="ui-field__required" aria-hidden="true">*</span><span class="ui-visually-hidden"> (obligatorio)</span>@endif
    </label>
    <select
        x-data="{}"
        id="{{ $fieldId }}"
        name="{{ $name }}"
        @if($required) required @endif
        aria-invalid="{{ $error ? 'true' : 'false' }}"
        @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        x-init="$el.value = @js((string) $selectedValue)"
        {{ $attributes->except(['id', 'aria-invalid', 'aria-describedby'])->class(['ui-field__select']) }}
    >
        @if(count($options))
            @foreach($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $selectedValue === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        @else
            {{ $slot }}
        @endif
    </select>
    @if($error)<span id="{{ $errorId }}" class="ui-field__error">{{ $error }}</span>@endif
    @if($hint)<span id="{{ $hintId }}" class="ui-field__hint">{{ $hint }}</span>@endif
</div>
