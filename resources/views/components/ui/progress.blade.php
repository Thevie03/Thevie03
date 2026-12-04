@props(['value' => 0, 'max' => 100, 'threshold' => null])
@php
    $value = (float) $value;
    $max = (float) $max;
    $percent = $max > 0 ? (int) round(min(100, max(0, $value / $max * 100))) : 100;
    $color = match (true) {
        $value <= 0 => 'bg-red-500',
        $threshold !== null && $value <= (float) $threshold => 'bg-amber-500',
        default => 'bg-emerald-500',
    };
@endphp
<div {{ $attributes->merge(['class' => 'h-1.5 w-full overflow-hidden rounded-full bg-slate-100']) }}>
    <div class="h-full rounded-full {{ $color }}" style="width: {{ $percent }}%"></div>
</div>
