@props(['label', 'value', 'unit' => null, 'icon' => null, 'tone' => 'primary', 'hint' => null, 'trend' => null])
@php
    $tones = [
        'primary' => 'bg-primary-50 text-primary-600',
        'success' => 'bg-emerald-50 text-emerald-600',
        'warning' => 'bg-amber-50 text-amber-600',
        'danger' => 'bg-red-50 text-red-600',
    ];
    $hintColor = match ($trend) {
        'up' => 'text-emerald-700',
        'down' => 'text-red-600',
        default => 'text-slate-500',
    };
@endphp
<div {{ $attributes->merge(['class' => 'min-w-0 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</p>
        @if ($icon)
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl {{ $tones[$tone] ?? $tones['primary'] }}">
                <i data-lucide="{{ $icon }}" class="h-[18px] w-[18px]"></i>
            </span>
        @endif
    </div>
    <p class="mt-3 flex min-w-0 flex-wrap items-baseline gap-x-1.5">
        <span class="max-w-full truncate font-mono text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl" title="{{ $value }}">{{ $value }}</span>
        @if ($unit)<span class="shrink-0 text-xs font-medium text-slate-500">{{ $unit }}</span>@endif
    </p>
    @if ($hint)
        <p class="mt-2 flex items-center gap-1 text-xs font-medium {{ $hintColor }}">
            @if ($trend)<i data-lucide="{{ $trend === 'down' ? 'trending-down' : 'trending-up' }}" class="h-3.5 w-3.5"></i>@endif
            {{ $hint }}
        </p>
    @endif
</div>
