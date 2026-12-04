@props(['tone' => 'neutral', 'dot' => false])
@php
    $tones = [
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'warning' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'danger' => 'bg-red-50 text-red-700 ring-red-600/20',
        'info' => 'bg-primary-50 text-primary-700 ring-primary-600/20',
        'neutral' => 'bg-slate-100 text-slate-700 ring-slate-500/20',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ' . ($tones[$tone] ?? $tones['neutral'])]) }}>
    @if ($dot)<span class="h-1.5 w-1.5 rounded-full bg-current"></span>@endif
    {{ $slot }}
</span>
