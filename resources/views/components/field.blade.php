@props(['name', 'label', 'type' => 'text'])
<div class="field">
  <label for="{{ $name }}">{{ $label }}</label>
  <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
    @if ($type !== 'password') value="{{ old($name, $attributes->get('value')) }}" @endif
    aria-describedby="{{ $name }}-error{{ $attributes->has('data-rules') ? ' password-rules' : '' }}"
    @error($name) aria-invalid="true" @enderror
    {{ $attributes->except('value') }}>
  {{ $slot }}
  <p class="error" id="{{ $name }}-error" role="alert">{{ $errors->first($name) }}</p>
</div>
