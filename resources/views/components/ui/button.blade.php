@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => null,
    'loading' => false,
    'disabled' => false,
])

@php
    $variant = in_array($variant, ['primary', 'secondary', 'danger', 'ghost'], true) ? $variant : 'primary';
    $size = in_array($size, ['sm', 'md'], true) ? $size : 'md';
    $buttonType = $type ?? ($href ? null : 'button');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class(["ui-btn", "ui-btn--{$variant}", "ui-btn--{$size}"]) }} @if($disabled) aria-disabled="true" tabindex="-1" @endif>
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $buttonType }}"
        x-data="uiSubmitButton(@js($loading))"
        :disabled="loading || @js($disabled)"
        :aria-busy="loading ? 'true' : 'false'"
        @disabled($disabled)
        {{ $attributes->class(["ui-btn", "ui-btn--{$variant}", "ui-btn--{$size}"]) }}
    >
        <span class="ui-btn__spinner" x-cloak x-show="loading" aria-hidden="true"></span>
        <span x-show="!loading">{{ $slot }}</span>
        <span x-cloak x-show="loading">Guardando…</span>
    </button>
@endif
