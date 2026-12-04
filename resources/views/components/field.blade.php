@props(['label' => null, 'name', 'type' => 'text', 'value' => null, 'hint' => null])
<div {{ $attributes->only('class') }}>
    @if ($label)<label class="label" for="f-{{ $name }}">{{ $label }}@if ($attributes->has('required'))<span class="text-rose-400"> *</span>@endif</label>@endif
    @if ($type === 'textarea')
        <textarea id="f-{{ $name }}" name="{{ $name }}" rows="{{ $attributes->get('rows', 3) }}" {{ $attributes->except(['class', 'rows'])->merge(['class' => 'input'.($errors->has($name) ? ' is-invalid' : '')]) }}>{{ old($name, $value) }}</textarea>
    @elseif ($type === 'select')
        <select id="f-{{ $name }}" name="{{ $name }}" {{ $attributes->except('class')->merge(['class' => 'input'.($errors->has($name) ? ' is-invalid' : '')]) }}>{{ $slot }}</select>
    @elseif ($type === 'password')
        <input id="f-{{ $name }}" type="password" name="{{ $name }}" {{ $attributes->except('class')->merge(['class' => 'input'.($errors->has($name) ? ' is-invalid' : '')]) }}>
    @else
        <input id="f-{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}" {{ $attributes->except('class')->merge(['class' => 'input'.($errors->has($name) ? ' is-invalid' : '')]) }}>
    @endif
    @if ($hint)<p class="text-xs text-muted mt-1">{{ $hint }}</p>@endif
    @error($name)<p class="err">{{ $message }}</p>@enderror
</div>
