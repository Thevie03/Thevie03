@props(['name'])
@if (isset($errors) && $errors->has($name))
    <p {{ $attributes->merge(['class' => 'mt-1.5 text-xs font-medium text-red-600']) }}>{{ $errors->first($name) }}</p>
@endif
