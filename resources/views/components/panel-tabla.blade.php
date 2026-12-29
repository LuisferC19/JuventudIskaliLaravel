@props(['caption' => null])
<div class="panel-table-scroll">
  <table class="tabla panel-tabla">
    @if($caption)<caption class="sr">{{ $caption }}</caption>@endif
    {{ $slot }}
  </table>
</div>
