@php
    // $boutiqueActive (ThemeMiddleware) ne contient que id/nom/theme_color/logo : recharger la boutique
    // complète pour ne pas envoyer d'adresse/téléphone/description vides
    $boutiqueTheme = $boutiqueActive ? \App\Models\Boutique::find($boutiqueActive->id) : null;
    // Seuls le propriétaire de la boutique et le super admin peuvent la modifier
    if ($boutiqueTheme && !auth()->user()->isSuperAdmin() && (int) $boutiqueTheme->owner_id !== (int) auth()->id()) {
        $boutiqueTheme = null;
    }
@endphp
@if ($boutiqueTheme)
    <p class="mb-4 text-sm text-slate-500">Choisissez la couleur principale de votre boutique : elle s'applique dès la sélection.</p>

    <form method="POST" action="{{ route('boutiques.update', $boutiqueTheme) }}" id="themeForm">
        @csrf
        @method('PUT')
        <input type="hidden" name="nom" value="{{ $boutiqueTheme->nom }}">
        <input type="hidden" name="description" value="{{ $boutiqueTheme->description }}">
        <input type="hidden" name="adresse" value="{{ $boutiqueTheme->adresse }}">
        <input type="hidden" name="telephone" value="{{ $boutiqueTheme->telephone }}">
        <input type="hidden" name="email" value="{{ $boutiqueTheme->email }}">
        <input type="hidden" name="devise" value="{{ $boutiqueTheme->devise }}">

        @include('boutiques.partials.theme-options', [
            'themeActuel' => old('theme_color', $boutiqueActive->theme_color ?? 'default'),
            'soumissionAuto' => true,
            'colonnes' => 'grid grid-cols-2 gap-2',
        ])
    </form>

    <x-ui.button :href="route('boutiques.edit', $boutiqueTheme)" variant="secondary" icon="settings" class="mt-4 w-full">
        Tous les paramètres de la boutique
    </x-ui.button>
@elseif ($boutiqueActive)
    <div class="flex gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600 ring-1 ring-inset ring-slate-200">
        <i data-lucide="lock" class="mt-0.5 h-4 w-4 shrink-0"></i>
        <p>Seul le propriétaire de la boutique peut modifier son thème.</p>
    </div>
@else
    <div class="flex gap-3 rounded-xl bg-primary-50 px-4 py-3 text-sm text-primary-800 ring-1 ring-inset ring-primary-600/20">
        <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0"></i>
        <div>
            <p class="font-semibold">Aucune boutique active.</p>
            @if (auth()->user()->isAdmin())
                <p class="mt-1">Sélectionnez une boutique depuis le menu pour pouvoir personnaliser son thème.</p>
            @else
                <p class="mt-1">Contactez l'administrateur pour obtenir une boutique assignée.</p>
            @endif
        </div>
    </div>
@endif
