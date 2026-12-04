@props(['align' => 'right', 'width' => 'w-64'])
<div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
    <div x-on:click="open = !open">{{ $trigger }}</div>
    <div x-cloak x-show="open" x-transition.origin.top
        class="absolute z-40 mt-2 {{ $width }} {{ $align === 'left' ? 'left-0' : 'right-0' }} rounded-2xl border border-slate-200 bg-white p-1.5 shadow-lg">
        {{ $content }}
    </div>
</div>
