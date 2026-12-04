{{-- Pastille icône + couleur d'une catégorie. Paramètres : $icone, $couleur, $taille (sm|md|lg) --}}
@php
    // Les mêmes teintes sont reprises dans categories/partials/formulaire.blade.php (aperçu en direct)
    $teintes = [
        'primary' => 'bg-primary-50 text-primary-600',
        'success' => 'bg-emerald-50 text-emerald-700',
        'info' => 'bg-sky-50 text-sky-700',
        'warning' => 'bg-amber-50 text-amber-700',
        'danger' => 'bg-red-50 text-red-600',
        'secondary' => 'bg-slate-100 text-slate-600',
        'dark' => 'bg-slate-800 text-white',
        'light' => 'bg-white text-slate-500 ring-1 ring-inset ring-slate-200',
    ];
    $tailles = [
        'sm' => ['h-8 w-8 rounded-lg', 'h-4 w-4'],
        'md' => ['h-10 w-10 rounded-xl', 'h-5 w-5'],
        'lg' => ['h-12 w-12 rounded-2xl', 'h-6 w-6'],
    ];
    [$boite, $taillIcone] = $tailles[$taille ?? 'md'] ?? $tailles['md'];
@endphp
<span class="grid shrink-0 place-items-center {{ $boite }} {{ $teintes[$couleur ?? ''] ?? $teintes['secondary'] }}">
    <i data-lucide="{{ \App\Support\ApparenceCategorie::icone($icone ?? null) }}" class="{{ $taillIcone }}"></i>
</span>
