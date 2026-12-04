@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $u = auth()->user();
    // Le contrôleur exige stock.create pour créer un mouvement, produits.create pour créer un produit
    $peutMouvement = $u->canAccess('stock', 'create');
    $peutCreerProduit = $u->canAccess('produits', 'create');
    $avecBoutique = $u->isSuperAdmin();
    $filtre = request()->hasAny(['search', 'stock_status']);
@endphp

@section('title', 'Gestion du stock')

@section('content')
    <x-ui.page-header title="Gestion du stock" subtitle="Niveaux de stock, mouvements et alertes de réapprovisionnement.">
        <x-ui.button :href="route('stock.historique')" variant="secondary" icon="history">Historique</x-ui.button>
        <x-ui.button :href="route('stock.alertes')" variant="secondary" icon="bell">Alertes</x-ui.button>
        @if ($peutMouvement)
            <x-ui.button :href="route('stock.create')" icon="plus">Nouveau mouvement</x-ui.button>
        @endif
    </x-ui.page-header>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Total produits" :value="Montant::format($stats['total_produits'])" icon="package" hint="Selon les filtres appliqués" />
        <x-ui.stat label="Stock faible" :value="Montant::format($stats['stock_faible'])" icon="alert-triangle" tone="warning" hint="Au seuil minimum ou en dessous" />
        <x-ui.stat label="En rupture" :value="Montant::format($stats['rupture'])" icon="archive" tone="danger" hint="Références à 0" />
        <x-ui.stat label="Valeur du stock" :value="Montant::format($stats['valeur_stock'])" unit="FCFA" icon="wallet" tone="success" hint="Au prix d'achat" />
    </div>

    {{-- Filtres --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
        <form method="GET" action="{{ route('stock.index') }}" class="grid gap-3 md:grid-cols-[minmax(0,1fr)_220px_auto]">
            <div class="relative">
                <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nom, catégorie ou code produit…" aria-label="Recherche"
                    class="block w-full rounded-xl border-slate-300 py-2.5 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
            </div>
            <select name="stock_status" aria-label="Statut du stock" class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                <option value="">Tous les statuts</option>
                <option value="disponible" @selected(request('stock_status') === 'disponible')>Disponible</option>
                <option value="faible" @selected(request('stock_status') === 'faible')>Stock faible</option>
                <option value="rupture" @selected(request('stock_status') === 'rupture')>En rupture</option>
            </select>
            <div class="flex gap-2">
                <x-ui.button type="submit" icon="filter" class="flex-1 md:flex-none">Filtrer</x-ui.button>
                @if ($filtre)
                    <x-ui.button :href="route('stock.index')" variant="ghost">Effacer</x-ui.button>
                @endif
            </div>
        </form>
    </div>

    {{-- Tableau --}}
    <div class="mt-6 mb-3 flex items-center justify-between gap-3">
        <h2 class="text-sm font-semibold text-slate-900">État du stock <span class="font-normal text-slate-500">({{ $produits->total() }})</span></h2>
    </div>

    @if ($produits->count())
        <x-ui.table>
            <x-slot:head>
                <th>Produit</th>
                <th>Catégorie</th>
                <th>Niveau de stock</th>
                <th>Statut</th>
                <th class="!text-right">Valeur stock</th>
                @if ($avecBoutique)<th>Boutique</th>@endif
                <th class="!text-right">Actions</th>
            </x-slot:head>

            @foreach ($produits as $produit)
                @php $rupture = $produit->quantite_stock <= 0; @endphp
                <tr @class(['bg-red-50/40' => $rupture])>
                    <td>
                        <div class="min-w-[12rem] max-w-[16rem]">
                            <a href="{{ route('stock.show', $produit) }}" class="line-clamp-2 font-semibold leading-snug text-slate-900 hover:text-primary-700" title="{{ $produit->nom }}">{{ $produit->nom }}</a>
                            @if ($produit->code_produit)
                                <p class="font-mono text-xs text-slate-500">{{ $produit->code_produit }}</p>
                            @endif
                        </div>
                    </td>
                    <td><x-ui.badge tone="info">{{ $produit->categorie ?: '—' }}</x-ui.badge></td>
                    <td>
                        <div class="w-28">
                            <p class="mb-1 flex justify-between gap-2 whitespace-nowrap text-xs">
                                <span class="font-mono font-semibold text-slate-900">{{ $produit->quantite_stock }}</span>
                                <span class="text-slate-500">min {{ $produit->stock_minimum }}</span>
                            </p>
                            <x-ui.progress :value="$produit->quantite_stock" :max="max(1, $produit->stock_minimum * 2)" :threshold="$produit->stock_minimum" />
                        </div>
                    </td>
                    <td>
                        @if ($rupture)
                            <x-ui.badge tone="danger" dot>Rupture</x-ui.badge>
                        @elseif ($produit->isStockFaible())
                            <x-ui.badge tone="warning" dot>Stock faible</x-ui.badge>
                        @else
                            <x-ui.badge tone="success" dot>Disponible</x-ui.badge>
                        @endif
                    </td>
                    <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">
                        {{ Montant::format($produit->quantite_stock * $produit->prix_achat) }} <span class="text-xs font-normal text-slate-500">FCFA</span>
                    </td>
                    @if ($avecBoutique)
                        <td class="whitespace-nowrap text-slate-600">{{ $produit->boutique->nom ?? '—' }}</td>
                    @endif
                    <td>
                        <div class="flex justify-end gap-1">
                            <a href="{{ route('stock.show', $produit) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir l'historique" aria-label="Historique de {{ $produit->nom }}">
                                <i data-lucide="history" class="h-4 w-4"></i>
                            </a>
                            @if ($peutMouvement)
                                <a href="{{ route('stock.create') }}?produit={{ $produit->id }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Ajuster le stock" aria-label="Ajuster le stock de {{ $produit->nom }}">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <div class="mt-4">{{ $produits->withQueryString()->links('pagination::tailwind') }}</div>
    @else
        <x-ui.card>
            <x-ui.empty-state icon="package" title="Aucun produit trouvé">
                @if ($filtre)
                    Aucun produit ne correspond à ces filtres.
                @else
                    Commencez par ajouter des produits à votre inventaire.
                @endif
            </x-ui.empty-state>
            @if (!$filtre && $peutCreerProduit)
                <div class="-mt-4 pb-4 text-center">
                    <x-ui.button :href="route('produits.create')" icon="plus">Ajouter un produit</x-ui.button>
                </div>
            @endif
        </x-ui.card>
    @endif
@endsection
