@props([
  'name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'help' => null,
  'options' => null, 'vacio' => null, 'rows' => 4,
])
@php
  $id = 'id_'.$name;
  $actual = old($name, $value);
  $hayError = $errors->has($name);
@endphp
<div @class(['field', 'has-error' => $hayError, 'field-check' => $type === 'checkbox'])>
  @if($type === 'checkbox')
    <input type="checkbox" name="{{ $name }}" id="{{ $id }}" value="on" class="checkbox" @checked($actual) {{ $attributes }}>
    <label for="{{ $id }}">{{ $label }}</label>
  @else
    <label for="{{ $id }}">{{ $label }}@if($required) <span class="req" title="Obligatorio">*</span>@endif</label>
    @if($options !== null)
      <select name="{{ $name }}" id="{{ $id }}" class="select" @required($required) @if($hayError) aria-invalid="true" @endif {{ $attributes }}>
        @if($vacio !== null)<option value="">{{ $vacio }}</option>@endif
        @foreach($options as $v => $l)
          <option value="{{ $v }}" @selected((string) $actual === (string) $v)>{{ $l }}</option>
        @endforeach
      </select>
    @elseif($type === 'textarea')
      <textarea name="{{ $name }}" id="{{ $id }}" class="textarea" rows="{{ $rows }}" @if($hayError) aria-invalid="true" @endif {{ $attributes }}>{{ $actual }}</textarea>
    @else
      <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" class="input" @if($type !== 'password') value="{{ $actual }}" @endif @required($required) @if($hayError) aria-invalid="true" @endif {{ $attributes }}>
    @endif
  @endif
  @if($help)<span class="help">{{ $help }}</span>@endif
  @if($hayError)
    <ul class="error-text" role="alert">@foreach($errors->get($name) as $e)<li><x-icon name="circle-alert" class="icon--xs"/> {{ $e }}</li>@endforeach</ul>
  @endif
</div>
