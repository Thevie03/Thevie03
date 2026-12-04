@extends('layouts.tw.app')

@php
    use App\Support\Montant;
    use Illuminate\Support\Str;

    $categories = $stats['categories'] ?? collect();
    // Comparaison colonne à colonne (l'ancienne vue comparait à la chaîne « stock_minimum »)
    $produitsFaibles = $produits->filter(fn ($p) => $p->quantite_stock > 0 && $p->quantite_stock <= $p->stock_minimum);
    $produitsRupture = $produits->filter(fn ($p) => $p->quantite_stock <= 0);
    $avecBoutique = auth()->user()->isSuperAdmin();
    $paramsExport = request()->except(['export_pdf', 'export_excel']);
    $filtres = array_filter(request()->only(['categorie', 'stock_faible']));
@endphp

@section('title', 'Rapport du stock')

@section('content')
    <x-ui.page-header title="Rapport du stock" subtitle="État actuel du stock et alertes.">
        <x-ui.button :href="route('rapports.index')" variant="ghost" icon="arrow-left">Retour</x-ui.button>
        <x-ui.button variant="secondary" icon="printer" onclick="window.print()">Imprimer</x-ui.button>
        <x-ui.button :href="route('rapports.stock', $paramsExport + ['export_pdf' => 1])" variant="secondary" icon="file-down">Export PDF</x-ui.button>
        {{-- Export Excel désactivé dans l'ancienne vue : route('rapports.stock', $paramsExport + ['export_excel' => 1]) --}}
    </x-ui.page-header>

    @if ($filtres)
        <div class="mb-4 flex flex-wrap items-center gap-2 text-sm text-slate-600">
            <i data-lucide="filter" class="h-4 w-4 text-slate-400"></i>
            @if (!empty($filtres['categorie']))<x-ui.badge tone="info">{{ $filtres['categorie'] }}</x-ui.badge>@endif
            @if (!empty($filtres['stock_faible']))<x-ui.badge tone="warning">Stock faible seulement</x-ui.badge>@endif
            <a href="{{ route('rapports.stock') }}" class="text-sm font-semibold text-primary-600 hover:text-primary-700">Tout afficher</a>
        </div>
    @endif

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Produits / articles" :value="Montant::format($stats['total_produits'] ?? 0)" icon="package" />
        <x-ui.stat label="Valeur du stock" :value="Montant::format($stats['valeur_stock'] ?? 0)" unit="FCFA" icon="wallet" tone="success" hint="Au prix d'achat" />
        <x-ui.stat label="Stock faible" :value="Montant::format($stats['produits_faibles'] ?? 0)" icon="alert-triangle" tone="warning" hint="Au seuil minimum ou en dessous" />
        <x-ui.stat label="Ruptures" :value="Montant::format($stats['produits_rupture'] ?? 0)" icon="archive" tone="danger" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Par catégorie --}}
        <x-ui.card title="Stock par catégorie" :padding="false">
            @if ($categories->count())
                <x-ui.table class="!rounded-none !border-0">
                    <x-slot:head><th>Catégorie</th><th class="!text-right">Quantité</th><th class="!text-right">Valeur</th></x-slot:head>
                    @foreach ($categories as $categorie => $data)
                        <tr>
                            <td><x-ui.badge tone="info">{{ $categorie ?: '—' }}</x-ui.badge></td>
                            <td class="text-right font-mono">{{ Montant::format($data['quantite']) }}</td>
                            <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($data['valeur']) }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @else
                <x-ui.empty-state icon="tags" title="Aucune catégorie trouvée" />
            @endif
        </x-ui.card>

        {{-- Alertes --}}
        <x-ui.card title="Alertes de stock">
            @if ($produitsFaibles->count() || $produitsRupture->count())
                <div class="space-y-4">
                    @if ($produitsFaibles->count())
                        <div class="rounded-xl bg-amber-50 p-4 ring-1 ring-inset ring-amber-600/20">
                            <p class="flex items-center gap-2 text-sm font-semibold text-amber-900"><i data-lucide="alert-triangle" class="h-4 w-4"></i> Produits en stock faible</p>
                            <ul class="mt-2 space-y-1 text-sm text-amber-900">
                                @foreach ($produitsFaibles->take(5) as $produit)
                                    <li class="flex justify-between gap-3"><span class="truncate">{{ $produit->nom }}</span><span class="shrink-0 font-mono">{{ $produit->quantite_stock }} / {{ $produit->stock_minimum }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($produitsRupture->count())
                        <div class="rounded-xl bg-red-50 p-4 ring-1 ring-inset ring-red-600/20">
                            <p class="flex items-center gap-2 text-sm font-semibold text-red-800"><i data-lucide="circle-x" class="h-4 w-4"></i> Produits en rupture</p>
                            <ul class="mt-2 space-y-1 text-sm text-red-800">
                                @foreach ($produitsRupture->take(5) as $produit)
                                    <li class="truncate">{{ $produit->nom }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @else
                <x-ui.empty-state icon="check" title="Aucune alerte de stock">Tous les produits sont au-dessus de leur seuil.</x-ui.empty-state>
            @endif
        </x-ui.card>
    </div>

    {{-- Détail --}}
    <h2 class="mt-8 text-sm font-semibold text-slate-900">Détail du stock <span class="font-mono text-slate-500">({{ $produits->count() }})</span></h2>
    @if ($produits->count())
        <x-ui.table class="mt-3">
            <x-slot:head>
                <th>Produit</th>
                <th>Catégorie</th>
                @if ($avecBoutique)<th>Boutique</th>@endif
                <th>Niveau de stock</th>
                <th class="!text-right">Prix d'achat</th>
                <th class="!text-right">Prix de vente</th>
                <th class="!text-right">Valeur stock</th>
                <th>Statut</th>
            </x-slot:head>
            @foreach ($produits as $produit)
                @php $rupture = $produit->quantite_stock <= 0; @endphp
                <tr @class(['bg-red-50/40' => $rupture])>
                    <td>
                        <p class="max-w-[16rem] font-semibold text-slate-900">{{ $produit->nom }}</p>
                        @if ($produit->description)
                            <p class="max-w-[16rem] truncate text-xs text-slate-500">{{ Str::limit($produit->description, 50) }}</p>
                        @endif
                    </td>
                    <td><x-ui.badge tone="info">{{ $produit->categorie ?: '—' }}</x-ui.badge></td>
                    @if ($avecBoutique)
                        <td class="whitespace-nowrap text-slate-600">{{ $produit->boutique->nom ?? '—' }}</td>
                    @endif
                    <td>
                        <div class="w-28">
                            <p class="mb-1 flex justify-between gap-2 whitespace-nowrap text-xs">
                                <span class="font-mono font-semibold text-slate-900">{{ $produit->quantite_stock }}</span>
                                <span class="text-slate-500">seuil {{ $produit->stock_minimum }}</span>
                            </p>
                            <x-ui.progress :value="$produit->quantite_stock" :max="max(1, $produit->stock_minimum * 2)" :threshold="$produit->stock_minimum" />
                        </div>
                    </td>
                    <td class="whitespace-nowrap text-right font-mono">{{ Montant::format($produit->prix_achat) }}</td>
                    <td class="whitespace-nowrap text-right font-mono">{{ Montant::format($produit->prix_vente) }}</td>
                    <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($produit->quantite_stock * $produit->prix_achat) }}</td>
                    <td>
                        @if ($rupture)
                            <x-ui.badge tone="danger" dot>Rupture</x-ui.badge>
                        @elseif ($produit->quantite_stock <= $produit->stock_minimum)
                            <x-ui.badge tone="warning" dot>Stock faible</x-ui.badge>
                        @else
                            <x-ui.badge tone="success" dot>Normal</x-ui.badge>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @else
        <x-ui.card class="mt-3">
            <x-ui.empty-state icon="warehouse" title="Aucun produit trouvé">Aucun produit ne correspond aux critères sélectionnés.</x-ui.empty-state>
        </x-ui.card>
    @endif
@endsection
