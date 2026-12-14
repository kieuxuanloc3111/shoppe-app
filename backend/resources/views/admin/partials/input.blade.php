{{-- Labelled text input with old() value, hint and error wired to aria. --}}
@php $id = $id ?? $name; @endphp
<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type ?? 'text' }}" class="input"
           value="{{ ($type ?? 'text') === 'password' ? '' : old($name, $value ?? '') }}"
           @if (!empty($required)) required @endif
           @isset($autocomplete) autocomplete="{{ $autocomplete }}" @endisset
           @foreach ($attrs ?? [] as $k => $v) {{ $k }}="{{ $v }}" @endforeach
           @error($name) aria-invalid="true" @enderror
           aria-describedby="{{ $id }}-hint {{ $id }}-error">
    @isset($hint)<p class="hint" id="{{ $id }}-hint">{{ $hint }}</p>@endisset
    @error($name)<p class="error" id="{{ $id }}-error">{{ $message }}</p>@enderror
</div>
