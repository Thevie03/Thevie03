@props(['name', 'label' => null])
@php
    $id = $attributes->get('id', $name);
    $hasError = isset($errors) && $errors->has($name);
    $classes = 'block w-full rounded-xl bg-white py-2.5 pl-3.5 pr-9 text-sm text-slate-900 shadow-sm focus:ring-4 '
        . ($hasError ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 focus:border-primary-500 focus:ring-primary-100');
@endphp
<div>
    @if ($label)<x-ui.label :for="$id">{{ $label }}</x-ui.label>@endif
    <select name="{{ $name }}" id="{{ $id }}" {{ $attributes->except('id')->merge(['class' => $classes]) }}>{{ $slot }}</select>
    <x-ui.field-error :name="$name" />
</div>
