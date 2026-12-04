@extends('layouts.tw.app')

@php
    $u = auth()->user();
    $peutMouvement = $u->canAccess('stock', 'create');
    $avecBoutique = $u->isSuperAdmin();
    $filtre = request()->hasAny(['type', 'produit_id', 'date_debut', 'date_fin']);
    $typesMouvement = [
        'entree' => ['Entrée', 'success', 'arrow-down-left'],
        'sortie' => ['Sortie', 'danger', 'arrow-up-right'],
        'ajustement' => ['Ajustement', 'info', 'refresh-cw'],
    ];
    $champ = 'block w-full rounded-xl border-slate-300 py-2.5 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
@endphp

@section('title', 'Historique du stock')

@section('content')
    <x-ui.page-header title="Historique du stock" subtitle="Toutes les entrées, sorties et ajustements de stock.">
        <x-ui.button :href="route('stock.index')" variant="secondary" icon="arrow-left">Retour au stock</x-ui.button>
        @if ($peutMouvement)
            <x-ui.button :href="route('stock.create')" icon="plus">Nouveau mouvement</x-ui.button>
        @endif
    </x-ui.page-header>

    {{-- Filtres --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <form method="GET" action="{{ route('stock.historique') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[180px_minmax(0,1fr)_160px_160px_auto]">
            <div>
                <x-ui.label for="type">Type de mouvement</x-ui.label>
                <select id="type" name="type" class="{{ $champ }} pl-3.5 pr-9">
                    <option value="">Tous les types</option>
                    <option value="entree" @selected(request('type') === 'entree')>Entrées</option>
                    <option value="sortie" @selected(request('type') === 'sortie')>Sorties</option>
                    <option value="ajustement" @selected(request('type') === 'ajustement')>Ajustements</option>
                </select>
            </div>
            <div>
                <x-ui.label for="produit_id">Produit</x-ui.label>
                <select id="produit_id" name="produit_id" class="{{ $champ }} pl-3.5 pr-9">
                    <option value="">Tous les produits</option>
                    @foreach ($produits as $produit)
                        <option value="{{ $produit->id }}" @selected((string) request('produit_id') === (string) $produit->id)>{{ $produit->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-ui.label for="date_debut">Du</x-ui.label>
                <input type="date" id="date_debut" name="date_debut" value="{{ request('date_debut') }}" class="{{ $champ }} px-3.5">
            </div>
            <div>
                <x-ui.label for="date_fin">Au</x-ui.label>
                <input type="date" id="date_fin" name="date_fin" value="{{ request('date_fin') }}" class="{{ $champ }} px-3.5">
            </div>
            <div class="flex items-end gap-2">
                <x-ui.button type="submit" icon="filter" class="flex-1 lg:flex-none">Filtrer</x-ui.button>
                @if ($filtre)
                    <x-ui.button :href="route('stock.historique')" variant="ghost">Effacer</x-ui.button>
                @endif
            </div>
        </form>
    </div>

    <h2 class="mb-3 mt-6 text-sm font-semibold text-slate-900">Mouvements de stock <span class="font-normal text-slate-500">({{ $mouvements->total() }})</span></h2>

    @if ($mouvements->count())
        <x-ui.table>
            <x-slot:head>
                <th>Date</th>
                <th>Produit</th>
                <th>Type</th>
                <th class="!text-right">Quantité</th>
                <th>Motif</th>
                <th>Utilisateur</th>
                @if ($avecBoutique)<th>Boutique</th>@endif
            </x-slot:head>

            @foreach ($mouvements as $mouvement)
                @php [$libelle, $ton, $icone] = $typesMouvement[$mouvement->type] ?? [ucfirst($mouvement->type), 'neutral', 'history']; @endphp
                <tr>
                    <td class="whitespace-nowrap">
                        <p class="font-medium text-slate-900">{{ $mouvement->created_at->format('d/m/Y') }}</p>
                        <p class="font-mono text-xs text-slate-500">{{ $mouvement->created_at->format('H:i:s') }}</p>
                    </td>
                    <td>
                        <div class="min-w-[10rem] max-w-[15rem]">
                            @if ($mouvement->produit)
                                <a href="{{ route('stock.show', $mouvement->produit) }}" class="line-clamp-2 font-semibold leading-snug text-slate-900 hover:text-primary-700">{{ $mouvement->produit->nom }}</a>
                                @if ($mouvement->produit->code_produit)
                                    <p class="font-mono text-xs text-slate-500">{{ $mouvement->produit->code_produit }}</p>
                                @endif
                            @else
                                <span class="text-slate-500">Produit supprimé</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <x-ui.badge :tone="$ton"><i data-lucide="{{ $icone }}" class="h-3.5 w-3.5"></i>{{ $libelle }}</x-ui.badge>
                    </td>
                    <td @class(['whitespace-nowrap text-right font-mono font-semibold', 'text-red-600' => $mouvement->type === 'sortie', 'text-emerald-700' => $mouvement->type !== 'sortie'])>
                        {{ $mouvement->type === 'sortie' ? '-' : '+' }}{{ $mouvement->quantite }}
                    </td>
                    <td class="max-w-xs text-slate-600">{{ $mouvement->motif }}</td>
                    <td>
                        <p class="font-medium text-slate-900">{{ $mouvement->user->name ?? '—' }}</p>
                        @if ($mouvement->user?->email)
                            <p class="text-xs text-slate-500">{{ $mouvement->user->email }}</p>
                        @endif
                    </td>
                    @if ($avecBoutique)
                        <td class="whitespace-nowrap text-slate-600">{{ $mouvement->boutique->nom ?? '—' }}</td>
                    @endif
                </tr>
            @endforeach
        </x-ui.table>

        <div class="mt-4">{{ $mouvements->withQueryString()->links('pagination::tailwind') }}</div>
    @else
        <x-ui.card>
            <x-ui.empty-state icon="history" title="Aucun mouvement trouvé">
                Aucun mouvement de stock ne correspond aux critères de recherche.
            </x-ui.empty-state>
            @if ($peutMouvement)
                <div class="-mt-4 pb-4 text-center">
                    <x-ui.button :href="route('stock.create')" icon="plus">Créer un mouvement</x-ui.button>
                </div>
            @endif
        </x-ui.card>
    @endif
@endsection
