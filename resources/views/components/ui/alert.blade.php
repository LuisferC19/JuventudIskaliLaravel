@props(['variant' => 'info'])

@php($variant = in_array($variant, ['info', 'success', 'warning', 'danger'], true) ? $variant : 'info')

<div {{ $attributes->class(['ui-alert', "ui-alert--{$variant}"]) }} role="{{ $variant === 'danger' ? 'alert' : 'status' }}" aria-live="{{ $variant === 'danger' ? 'assertive' : 'polite' }}">
    <span aria-hidden="true">{{ $variant === 'success' ? '✓' : ($variant === 'warning' ? '!' : ($variant === 'danger' ? '!' : 'i')) }}</span>
    <div>{{ $slot }}</div>
</div>
