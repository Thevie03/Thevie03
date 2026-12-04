{{--
    Choix de la couleur de thème (champ theme_color).
    Paramètres : $themeActuel (valeur cochée), $soumissionAuto (bool : soumet le formulaire au changement),
    $colonnes (classes de grille complètes).
--}}
@php
    $optionsTheme = [
        'default' => ['label' => 'Indigo (défaut)', 'pastille' => 'bg-indigo-600'],
        'blue' => ['label' => 'Bleu', 'pastille' => 'bg-blue-600'],
        'green' => ['label' => 'Vert', 'pastille' => 'bg-emerald-700'],
        'purple' => ['label' => 'Violet', 'pastille' => 'bg-violet-600'],
        'orange' => ['label' => 'Orange', 'pastille' => 'bg-orange-700'],
        'abaya' => ['label' => 'Rouge', 'pastille' => 'bg-red-600'],
    ];
    $soumissionAuto = $soumissionAuto ?? false;
@endphp
<div class="{{ $colonnes ?? 'grid grid-cols-2 gap-2 sm:grid-cols-3' }}" role="radiogroup" aria-label="Couleur du thème">
    @foreach ($optionsTheme as $valeur => $option)
        <label class="cursor-pointer">
            <input type="radio" name="theme_color" value="{{ $valeur }}" @checked($themeActuel === $valeur) class="peer sr-only"
                @if ($soumissionAuto) x-data="" x-on:change="$el.form.submit()" @endif>
            <span class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-300 peer-checked:border-primary-500 peer-checked:ring-4 peer-checked:ring-primary-100 peer-focus-visible:ring-4 peer-focus-visible:ring-primary-100">
                <span class="{{ $option['pastille'] }} h-5 w-5 shrink-0 rounded-full ring-2 ring-white shadow"></span>
                {{ $option['label'] }}
            </span>
        </label>
    @endforeach
</div>
