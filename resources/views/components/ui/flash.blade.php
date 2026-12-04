@php
    $messages = [
        'success' => ['bg-emerald-50 text-emerald-800 ring-emerald-600/20', 'check'],
        'status' => ['bg-emerald-50 text-emerald-800 ring-emerald-600/20', 'check'],
        'info' => ['bg-primary-50 text-primary-900 ring-primary-600/20', 'info'],
        'warning' => ['bg-amber-50 text-amber-900 ring-amber-600/20', 'alert-triangle'],
        'error' => ['bg-red-50 text-red-800 ring-red-600/20', 'alert-triangle'],
    ];
@endphp
@foreach ($messages as $key => [$classes, $icon])
    @if (session($key))
        <div x-data="{ show: true }" x-show="show" class="mb-4 flex items-start gap-3 rounded-xl px-4 py-3 text-sm ring-1 ring-inset {{ $classes }}">
            <i data-lucide="{{ $icon }}" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <p class="flex-1">{{ session($key) }}</p>
            <button type="button" x-on:click="show = false" class="opacity-60 hover:opacity-100" aria-label="Fermer">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>
    @endif
@endforeach
