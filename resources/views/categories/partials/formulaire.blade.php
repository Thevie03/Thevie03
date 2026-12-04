{{--
    Champs communs aux formulaires de création et de modification d'une catégorie.
    Paramètres : $category (null en création), $icones, $couleurs, $boutiques, $boutiqueId, $user
    Les valeurs envoyées (icone « fas fa-… », couleur « primary »…) restent celles attendues par CategoryController.
--}}
@php
    use App\Support\ApparenceCategorie;

    $category = $category ?? null;
    $valeurIcone = old('icone', $category?->icone ?? '');
    $valeurCouleur = old('couleur', $category?->couleur ?? '');
    $valeurBoutique = old('boutique_id', $category ? $category->boutique_id : $boutiqueId);

    // Mêmes teintes que categories/partials/pastille.blade.php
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
    $pastilles = [
        'primary' => 'bg-primary-600',
        'success' => 'bg-emerald-500',
        'info' => 'bg-sky-500',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-red-500',
        'secondary' => 'bg-slate-400',
        'dark' => 'bg-slate-800',
        'light' => 'bg-white ring-1 ring-inset ring-slate-300',
    ];
    $correspondances = collect($icones)->keys()->mapWithKeys(fn ($v) => [$v => ApparenceCategorie::icone($v)]);
    $choix = 'flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 transition hover:border-slate-300 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 has-[:checked]:text-primary-800 has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-primary-100';
@endphp

<div class="space-y-5" x-data="{
        nom: @js(old('nom', $category?->nom ?? '')),
        icone: @js($valeurIcone),
        couleur: @js($valeurCouleur),
        icones: @js($correspondances),
        teintes: @js($teintes),
    }">
    <div class="grid gap-4 sm:grid-cols-2">
        {{-- Boutique : seul le super admin la choisit (le contrôleur impose sa boutique aux autres) --}}
        <div>
            @if ($user->isSuperAdmin())
                <x-ui.select name="boutique_id" label="Boutique *" required>
                    <option value="">Sélectionnez une boutique</option>
                    @foreach ($boutiques as $boutique)
                        <option value="{{ $boutique->id }}" @selected((string) $valeurBoutique === (string) $boutique->id)>{{ $boutique->nom }}</option>
                    @endforeach
                </x-ui.select>
            @else
                <x-ui.label for="boutique_nom">Boutique</x-ui.label>
                <input type="hidden" name="boutique_id" value="{{ $category ? $category->boutique_id : $boutiqueId }}">
                <input type="text" id="boutique_nom" value="{{ $user->boutique?->nom }}" disabled
                    class="block w-full rounded-xl border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-600 shadow-sm">
                <x-ui.field-error name="boutique_id" />
            @endif
        </div>

        <x-ui.input name="nom" label="Nom de la catégorie *" :value="old('nom', $category?->nom)" x-model="nom" required />
    </div>

    {{-- Icône --}}
    <fieldset>
        <legend class="mb-1.5 block text-sm font-medium text-slate-700">Icône <span class="text-red-600">*</span></legend>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
            @foreach ($icones as $valeur => $libelle)
                <label class="{{ $choix }}">
                    <input type="radio" name="icone" value="{{ $valeur }}" @checked($valeurIcone === $valeur) x-model="icone" required class="sr-only">
                    <i data-lucide="{{ ApparenceCategorie::icone($valeur) }}" class="h-4 w-4 shrink-0"></i>
                    <span class="truncate">{{ $libelle }}</span>
                </label>
            @endforeach
        </div>
        <x-ui.field-error name="icone" />
    </fieldset>

    {{-- Couleur --}}
    <fieldset>
        <legend class="mb-1.5 block text-sm font-medium text-slate-700">Couleur <span class="text-red-600">*</span></legend>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
            @foreach ($couleurs as $valeur => $libelle)
                <label class="{{ $choix }}">
                    <input type="radio" name="couleur" value="{{ $valeur }}" @checked($valeurCouleur === $valeur) x-model="couleur" required class="sr-only">
                    <span class="h-4 w-4 shrink-0 rounded-full {{ $pastilles[$valeur] ?? 'bg-slate-400' }}"></span>
                    <span class="truncate">{{ $libelle }}</span>
                </label>
            @endforeach
        </div>
        <x-ui.field-error name="couleur" />
    </fieldset>

    <div class="grid gap-4 sm:grid-cols-2">
        {{-- Aperçu en direct --}}
        <div>
            <p class="mb-1.5 block text-sm font-medium text-slate-700">Aperçu</p>
            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl" :class="teintes[couleur] ?? teintes.secondary">
                    @foreach ($correspondances->unique() as $lucide)
                        <span x-show="(icones[icone] ?? 'tags') === @js($lucide)"
                            @if ($lucide !== ApparenceCategorie::icone($valeurIcone)) style="display: none" @endif><i data-lucide="{{ $lucide }}" class="h-5 w-5"></i></span>
                    @endforeach
                </span>
                <span class="truncate font-semibold text-slate-900" x-text="nom || 'Nom de la catégorie'">{{ old('nom', $category?->nom) ?: 'Nom de la catégorie' }}</span>
            </div>
        </div>

        @if ($category)
            <x-ui.select name="active" label="Statut">
                <option value="1" @selected((bool) old('active', $category->active))>Active</option>
                <option value="0" @selected(!old('active', $category->active))>Inactive</option>
            </x-ui.select>
        @endif
    </div>

    <x-ui.textarea name="description" label="Description" :value="old('description', $category?->description)" placeholder="Décrivez cette catégorie (optionnel)" />
</div>
