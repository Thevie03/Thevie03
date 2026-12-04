@props(['name', 'title' => null, 'maxWidth' => 'max-w-lg', 'show' => false])
{{-- show : ouverte au chargement (ex. réafficher un formulaire refusé par le serveur) --}}
<div x-data="{ open: {{ $show ? 'true' : 'false' }} }" x-cloak
    x-on:open-modal.window="if ($event.detail === @js($name)) open = true"
    x-on:close-modal.window="if ($event.detail === @js($name)) open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open" class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
    <div x-show="open" x-transition.opacity class="absolute inset-0 bg-slate-900/40" x-on:click="open = false"></div>
    <div x-show="open" x-transition class="relative w-full {{ $maxWidth }} rounded-2xl bg-white shadow-xl">
        @if ($title)
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>
                <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" x-on:click="open = false" aria-label="Fermer">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
        @endif
        <div class="px-5 py-4">{{ $slot }}</div>
        @isset($footer)
            <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">{{ $footer }}</div>
        @endisset
    </div>
</div>
