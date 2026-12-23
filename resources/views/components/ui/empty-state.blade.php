@props(['title', 'text' => null])

@php($titleId = $attributes->get('id') ? $attributes->get('id') . '-title' : 'ui-empty-' . \Illuminate\Support\Str::uuid())

<section {{ $attributes->class(['ui-empty-state']) }} aria-labelledby="{{ $titleId }}">
    <div class="ui-empty-state__icon" aria-hidden="true">
        @isset($icon){{ $icon }}@else<span>◇</span>@endisset
    </div>
    <h2 id="{{ $titleId }}">{{ $title }}</h2>
    @if($text)<p>{{ $text }}</p>@endif
    @if(isset($action))<div>{{ $action }}</div>@endif
</section>
