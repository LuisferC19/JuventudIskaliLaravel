@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'full' => false,
    'help' => null,
    'options' => [],
])
<label class="panel-field {{ $full ? 'panel-field--full' : '' }}">
  <span>{{ $label }} @if($required)<em>*</em>@endif</span>
  @if($type === 'select')
    <select id="{{ $name }}" name="{{ $name }}" @required($required)>
      {{ $slot }}
    </select>
  @elseif($type === 'textarea')
    <textarea id="{{ $name }}" name="{{ $name }}" @required($required) {{ $attributes }}>{{ old($name, $value) }}</textarea>
  @else
    <input
      id="{{ $name }}"
      name="{{ $name }}"
      type="{{ $type }}"
      value="{{ old($name, $value) }}"
      @required($required)
      {{ $attributes }}
    >
  @endif
  @if($help)<small class="panel-field__help">{{ $help }}</small>@endif
  @error($name)<small class="panel-field__error">{{ $message }}</small>@enderror
</label>
