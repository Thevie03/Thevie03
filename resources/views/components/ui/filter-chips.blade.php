@props(['chips' => []])
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}>
    @foreach ($chips as $chip)
        <a href="{{ $chip['href'] }}" @class([
            'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold transition',
            'bg-slate-900 text-white' => $chip['active'] ?? false,
            'bg-slate-100 text-slate-700 hover:bg-slate-200' => !($chip['active'] ?? false),
        ])>
            {{ $chip['label'] }}
            @isset($chip['count'])<span class="font-mono opacity-70">{{ $chip['count'] }}</span>@endisset
        </a>
    @endforeach
</div>
