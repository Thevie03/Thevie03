@props(['icon' => 'inbox', 'title'])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-10 text-center']) }}>
    <span class="grid h-11 w-11 place-items-center rounded-2xl bg-slate-100 text-slate-500">
        <i data-lucide="{{ $icon }}" class="h-5 w-5"></i>
    </span>
    <p class="mt-3 text-sm font-semibold text-slate-900">{{ $title }}</p>
    @if (trim($slot) !== '')<p class="mt-1 text-sm text-slate-500">{{ $slot }}</p>@endif
</div>
