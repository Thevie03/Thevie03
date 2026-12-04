@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    // Mêmes règles que DepenseController::autoriser()
    $u = auth()->user();
    $peutCreer = $u->canAccess('depenses', 'create');
    $peutModifier = $u->canAccess('depenses', 'update');
    $peutSupprimer = $u->canAccess('depenses', 'delete');
    $avecBoutique = $u->isSuperAdmin();

    $filtres = ['search', 'categorie', 'date_debut', 'date_fin', 'montant_min'];
    $filtresActifs = request()->hasAny($filtres);
    $champ = 'block w-full rounded-xl border-slate-300 py-2.5 px-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
@endphp

@section('title', 'Dépenses')

@section('content')
    <div x-data="{ cible: { nom: '', url: '' } }">
        <x-ui.page-header title="Dépenses" subtitle="Suivi des charges et frais de la boutique.">
            @if ($peutCreer)
                <x-ui.button :href="route('depenses.create')" icon="plus">Ajouter une dépense</x-ui.button>
            @endif
        </x-ui.page-header>

        {{-- Chiffres clés (selon les filtres appliqués) --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <x-ui.stat label="Nombre de dépenses" :value="Montant::format($stats['total_depenses'])" icon="receipt" hint="Selon les filtres appliqués" />
            <x-ui.stat label="Montant total" :value="Montant::format($stats['montant_total'])" unit="FCFA" icon="wallet" tone="danger" />
            <x-ui.stat label="Ce mois" :value="Montant::format($stats['moyenne_mensuelle'])" unit="FCFA" icon="calendar" tone="warning" />
            <x-ui.stat label="Catégorie principale" :value="$stats['categorie_principale']->categorie ?? '—'" icon="tags" tone="success"
                :hint="isset($stats['categorie_principale']->total) ? Montant::format($stats['categorie_principale']->total) . ' FCFA' : null" />
        </div>

        {{-- Filtres --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
            <form method="GET" action="{{ route('depenses.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_180px_150px_150px_130px_auto]">
                <div class="relative sm:col-span-2 lg:col-span-1">
                    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Description ou catégorie…" aria-label="Recherche"
                        class="block w-full rounded-xl border-slate-300 py-2.5 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                </div>
                <select name="categorie" aria-label="Catégorie" class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                    <option value="">Toutes les catégories</option>
                    @foreach ($categories as $categorie)
                        <option value="{{ $categorie }}" @selected(request('categorie') === $categorie)>{{ $categorie }}</option>
                    @endforeach
                </select>
                <input type="date" name="date_debut" value="{{ request('date_debut') }}" aria-label="Date de début" title="Date de début" class="{{ $champ }}">
                <input type="date" name="date_fin" value="{{ request('date_fin') }}" aria-label="Date de fin" title="Date de fin" class="{{ $champ }}">
                <input type="number" step="0.01" name="montant_min" value="{{ request('montant_min') }}" placeholder="Montant min" aria-label="Montant minimum" class="{{ $champ }}">
                <div class="flex gap-2">
                    <x-ui.button type="submit" icon="filter" class="flex-1 lg:flex-none">Filtrer</x-ui.button>
                    @if ($filtresActifs)
                        <x-ui.button :href="route('depenses.index')" variant="ghost">Effacer</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tableau --}}
        @if ($depenses->count())
            <x-ui.table class="mt-6">
                <x-slot:head>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Catégorie</th>
                    <th class="!text-right">Montant</th>
                    @if ($avecBoutique)<th>Boutique</th>@endif
                    <th>Saisie par</th>
                    <th class="!text-right">Actions</th>
                </x-slot:head>

                @foreach ($depenses as $depense)
                    <tr>
                        <td class="whitespace-nowrap">
                            <p class="font-medium text-slate-900">{{ $depense->date_depense?->format('d/m/Y') }}</p>
                            <p class="text-xs text-slate-500">{{ $depense->created_at?->format('H:i') }}</p>
                        </td>
                        <td>
                            <div class="min-w-[12rem] max-w-[18rem]">
                                <a href="{{ route('depenses.show', $depense) }}" class="line-clamp-2 font-semibold leading-snug text-slate-900 hover:text-primary-700" title="{{ $depense->description }}">{{ $depense->description }}</a>
                                @if ($depense->notes)
                                    <p class="truncate text-xs text-slate-500">{{ Str::limit($depense->notes, 50) }}</p>
                                @endif
                            </div>
                        </td>
                        <td><x-ui.badge tone="info">{{ $depense->categorie }}</x-ui.badge></td>
                        <td class="whitespace-nowrap text-right font-mono font-semibold text-red-700">{{ Montant::format($depense->montant) }}</td>
                        @if ($avecBoutique)
                            <td class="whitespace-nowrap text-slate-600">{{ $depense->boutique->nom ?? '—' }}</td>
                        @endif
                        <td>
                            <p class="whitespace-nowrap text-slate-900">{{ $depense->user->name ?? 'Utilisateur supprimé' }}</p>
                            @if ($depense->user?->email)
                                <p class="text-xs text-slate-500">{{ $depense->user->email }}</p>
                            @endif
                        </td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('depenses.show', $depense) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir" aria-label="Voir la dépense">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </a>
                                @if ($peutModifier)
                                    <a href="{{ route('depenses.edit', $depense) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Modifier" aria-label="Modifier la dépense">
                                        <i data-lucide="pencil" class="h-4 w-4"></i>
                                    </a>
                                @endif
                                @if ($peutSupprimer)
                                    <button type="button" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600" title="Supprimer" aria-label="Supprimer la dépense"
                                        x-on:click="cible = { nom: @js($depense->description), url: @js(route('depenses.destroy', $depense)) }; $dispatch('open-modal', 'supprimer-depense')">
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $depenses->withQueryString()->links('pagination::tailwind') }}</div>
        @else
            <x-ui.card class="mt-6">
                <x-ui.empty-state icon="receipt" title="Aucune dépense trouvée">
                    @if ($filtresActifs)
                        Aucune dépense ne correspond à ces filtres.
                    @else
                        Commencez par enregistrer vos premières dépenses.
                    @endif
                </x-ui.empty-state>
            </x-ui.card>
        @endif

        {{-- Confirmation de suppression --}}
        @if ($peutSupprimer)
            <x-ui.modal name="supprimer-depense" title="Supprimer la dépense">
                <p class="text-sm text-slate-600">La dépense <span class="font-semibold text-slate-900" x-text="cible.nom"></span> sera définitivement supprimée. Cette action est irréversible.</p>
                <form method="POST" :action="cible.url" class="mt-5 flex justify-end gap-2">
                    @csrf
                    @method('DELETE')
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-depense')">Annuler</x-ui.button>
                    <x-ui.button type="submit" variant="danger">Supprimer</x-ui.button>
                </form>
            </x-ui.modal>
        @endif
    </div>
@endsection
