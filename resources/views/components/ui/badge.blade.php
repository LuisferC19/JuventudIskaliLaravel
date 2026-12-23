@props(['variant' => 'neutral'])

@php($variant = in_array($variant, ['neutral', 'success', 'warning', 'danger'], true) ? $variant : 'neutral')

<span {{ $attributes->class(['ui-badge', "ui-badge--{$variant}"]) }}>
    {{ $slot }}
</span>
