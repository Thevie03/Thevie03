@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $u = auth()->user();
    // Mêmes règles que CategoryController::autoriser()
    $peutCreer = $u->canAccess('categories', 'create');
    $peutModifier = $u->canAccess('categories', 'update');
    $peutSupprimer = $u->canAccess('categories', 'delete');
    // Filtre par boutique : super admin uniquement (le contrôleur ne fournit les boutiques qu'à lui)
    $avecFiltreBoutique = isset($boutiques) && $boutiques->isNotEmpty();
    $boutiqueAffichee = request('boutique_id', $boutiqueId);
    $colonneBoutique = $avecFiltreBoutique && !$boutiqueAffichee;
@endphp

@section('title', 'Catégories')

@section('content')
    <div x-data="{ cible: { nom: '', url: '' } }">
        <x-ui.page-header title="Catégories" subtitle="Organisez vos produits par catégories.">
            @if ($peutCreer)
                <x-ui.button :href="route('categories.create')" icon="plus">Nouvelle catégorie</x-ui.button>
            @endif
        </x-ui.page-header>

        {{-- Chiffres clés --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
            <x-ui.stat label="Total catégories" :value="Montant::format($stats['total'])" icon="tags" />
            <x-ui.stat label="Actives" :value="Montant::format($stats['actives'])" icon="circle-check" tone="success" />
            <x-ui.stat label="Avec produits" :value="Montant::format($stats['avec_produits'])" icon="package" tone="warning" class="col-span-2 xl:col-span-1" />
        </div>

        {{-- Filtres --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
            <form method="GET" action="{{ route('categories.index') }}" @class([
                'grid gap-3',
                'md:grid-cols-[minmax(0,1fr)_220px_auto]' => $avecFiltreBoutique,
                'md:grid-cols-[minmax(0,1fr)_auto]' => !$avecFiltreBoutique,
            ])>
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Rechercher une catégorie…" aria-label="Recherche"
                        class="block w-full rounded-xl border-slate-300 py-2.5 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                </div>
                @if ($avecFiltreBoutique)
                    <select name="boutique_id" aria-label="Boutique affichée" onchange="this.form.submit()"
                        class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                        <option value="">Toutes les boutiques</option>
                        @foreach ($boutiques as $boutique)
                            <option value="{{ $boutique->id }}" @selected((string) $boutiqueAffichee === (string) $boutique->id)>{{ $boutique->nom }}</option>
                        @endforeach
                    </select>
                @elseif (request()->filled('boutique_id') || $boutiqueId)
                    <input type="hidden" name="boutique_id" value="{{ $boutiqueAffichee }}">
                @endif
                <div class="flex gap-2">
                    <x-ui.button type="submit" icon="filter" class="flex-1 md:flex-none">Filtrer</x-ui.button>
                    @if (request('search'))
                        <x-ui.button :href="route('categories.index', array_filter(['boutique_id' => $boutiqueAffichee]))" variant="ghost">Effacer</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        <h2 class="mb-3 mt-6 text-sm font-semibold text-slate-900">Liste des catégories <span class="font-normal text-slate-500">({{ $categories->total() }})</span></h2>

        @if ($categories->count())
            <x-ui.table>
                <x-slot:head>
                    <th>Catégorie</th>
                    @if ($colonneBoutique)<th>Boutique</th>@endif
                    <th>Description</th>
                    <th>Produits</th>
                    <th>Statut</th>
                    <th class="!text-right">Actions</th>
                </x-slot:head>

                @foreach ($categories as $category)
                    <tr>
                        <td>
                            <div class="flex min-w-[12rem] items-center gap-3">
                                @include('categories.partials.pastille', ['icone' => $category->icone_formatee, 'couleur' => $category->couleur_formatee, 'taille' => 'md'])
                                <div class="min-w-0">
                                    <a href="{{ route('categories.show', $category) }}" class="font-semibold text-slate-900 hover:text-primary-700">{{ $category->nom }}</a>
                                    <p class="text-xs text-slate-500">Créée le {{ $category->created_at?->format('d/m/Y') }}</p>
                                </div>
                            </div>
                        </td>
                        @if ($colonneBoutique)
                            <td class="whitespace-nowrap text-slate-600">{{ $category->boutique->nom ?? 'Non affectée' }}</td>
                        @endif
                        <td class="max-w-xs text-slate-600">{{ $category->description ? Str::limit($category->description, 50) : 'Aucune description' }}</td>
                        <td><x-ui.badge tone="info">{{ $category->produits_count }} {{ $category->produits_count > 1 ? 'produits' : 'produit' }}</x-ui.badge></td>
                        <td>
                            @if ($category->active)
                                <x-ui.badge tone="success" dot>Active</x-ui.badge>
                            @else
                                <x-ui.badge tone="neutral" dot>Inactive</x-ui.badge>
                            @endif
                        </td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('categories.show', $category) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir" aria-label="Voir {{ $category->nom }}">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </a>
                                @if ($peutModifier)
                                    <a href="{{ route('categories.edit', $category) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Modifier" aria-label="Modifier {{ $category->nom }}">
                                        <i data-lucide="pencil" class="h-4 w-4"></i>
                                    </a>
                                    <form method="POST" action="{{ route('categories.toggle', $category) }}">
                                        @csrf
                                        <button type="submit" @class(['grid h-8 w-8 place-items-center rounded-lg text-slate-500',
                                            'hover:bg-amber-50 hover:text-amber-700' => $category->active, 'hover:bg-emerald-50 hover:text-emerald-700' => !$category->active])
                                            title="{{ $category->active ? 'Désactiver' : 'Activer' }}" aria-label="{{ $category->active ? 'Désactiver' : 'Activer' }} {{ $category->nom }}">
                                            <i data-lucide="power" class="h-4 w-4"></i>
                                        </button>
                                    </form>
                                @endif
                                @if ($peutSupprimer)
                                    <button type="button" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600" title="Supprimer" aria-label="Supprimer {{ $category->nom }}"
                                        x-on:click="cible = { nom: @js($category->nom), url: @js(route('categories.destroy', $category)) }; $dispatch('open-modal', 'supprimer-categorie')">
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $categories->withQueryString()->links('pagination::tailwind') }}</div>
        @else
            <x-ui.card>
                <x-ui.empty-state icon="tags" title="Aucune catégorie trouvée">
                    @if (request('search'))
                        Aucune catégorie ne correspond à cette recherche.
                    @else
                        Commencez par créer votre première catégorie.
                    @endif
                </x-ui.empty-state>
                @if ($peutCreer && !request('search'))
                    <div class="-mt-4 pb-4 text-center">
                        <x-ui.button :href="route('categories.create')" icon="plus">Ajouter une catégorie</x-ui.button>
                    </div>
                @endif
            </x-ui.card>
        @endif

        {{-- Confirmation de suppression --}}
        @if ($peutSupprimer)
            <x-ui.modal name="supprimer-categorie" title="Supprimer la catégorie">
                <p class="text-sm text-slate-600">La catégorie <span class="font-semibold text-slate-900" x-text="cible.nom"></span> sera définitivement supprimée. Cette action est irréversible ; une catégorie qui contient des produits ne peut pas être supprimée.</p>
                <form method="POST" :action="cible.url" class="mt-5 flex justify-end gap-2">
                    @csrf
                    @method('DELETE')
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-categorie')">Annuler</x-ui.button>
                    <x-ui.button type="submit" variant="danger">Supprimer</x-ui.button>
                </form>
            </x-ui.modal>
        @endif
    </div>
@endsection
