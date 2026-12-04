@props(['name', 'label' => null, 'value' => null])
@php
    $id = $attributes->get('id', $name);
    $hasError = isset($errors) && $errors->has($name);
    $classes = 'block w-full rounded-xl bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:ring-4 '
        . ($hasError ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 focus:border-primary-500 focus:ring-primary-100');
@endphp
<div>
    @if ($label)<x-ui.label :for="$id">{{ $label }}</x-ui.label>@endif
    <textarea name="{{ $name }}" id="{{ $id }}" rows="3" {{ $attributes->except('id')->merge(['class' => $classes]) }}>{{ $value }}</textarea>
    <x-ui.field-error :name="$name" />
</div>
