@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $u = auth()->user();
    $peutMouvement = $u->canAccess('stock', 'create');
    $avecBoutique = $u->isSuperAdmin();
    $sections = [
        ['titre' => 'Produits en rupture', 'produits' => $rupture, 'ton' => 'danger', 'icone' => 'circle-x',
            'entete' => 'bg-red-50 text-red-700'],
        ['titre' => 'Produits en stock faible', 'produits' => $stockFaible, 'ton' => 'warning', 'icone' => 'alert-triangle',
            'entete' => 'bg-amber-50 text-amber-800'],
    ];
@endphp

@section('title', 'Alertes de stock')

@section('content')
    <x-ui.page-header title="Alertes de stock" subtitle="Produits à réapprovisionner en priorité.">
        <x-ui.button :href="route('stock.index')" variant="secondary" icon="arrow-left">Retour au stock</x-ui.button>
    </x-ui.page-header>

    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
        <x-ui.stat label="En rupture" :value="Montant::format($rupture->count())" icon="circle-x" tone="danger" hint="Stock à 0" />
        <x-ui.stat label="Stock faible" :value="Montant::format($stockFaible->count())" icon="alert-triangle" tone="warning" hint="Au seuil minimum ou en dessous" />
        <x-ui.stat label="Total alertes" :value="Montant::format($rupture->count() + $stockFaible->count())" icon="bell" class="col-span-2 xl:col-span-1" />
    </div>

    @foreach ($sections as $section)
        @continue($section['produits']->isEmpty())
        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="flex items-center gap-2 px-5 py-3.5 text-sm font-semibold {{ $section['entete'] }}">
                <i data-lucide="{{ $section['icone'] }}" class="h-4 w-4"></i>
                {{ $section['titre'] }} ({{ $section['produits']->count() }})
            </div>
            <x-ui.table class="!rounded-none !border-x-0 !border-b-0">
                <x-slot:head>
                    <th>Produit</th>
                    <th>Catégorie</th>
                    <th class="!text-right">Stock actuel</th>
                    <th class="!text-right">Stock minimum</th>
                    <th class="!text-right">Prix d'achat</th>
                    @if ($avecBoutique)<th>Boutique</th>@endif
                    <th class="!text-right">Actions</th>
                </x-slot:head>

                @foreach ($section['produits'] as $produit)
                    <tr>
                        <td>
                            <div class="min-w-[12rem] max-w-[16rem]">
                                <a href="{{ route('stock.show', $produit) }}" class="line-clamp-2 font-semibold leading-snug text-slate-900 hover:text-primary-700">{{ $produit->nom }}</a>
                                @if ($produit->code_produit)
                                    <p class="font-mono text-xs text-slate-500">{{ $produit->code_produit }}</p>
                                @endif
                            </div>
                        </td>
                        <td><x-ui.badge tone="info">{{ $produit->categorie ?: '—' }}</x-ui.badge></td>
                        <td class="text-right"><x-ui.badge :tone="$section['ton']" dot>{{ $produit->quantite_stock }}</x-ui.badge></td>
                        <td class="text-right font-mono">{{ $produit->stock_minimum }}</td>
                        <td class="whitespace-nowrap text-right font-mono">{{ Montant::format($produit->prix_achat) }} <span class="text-xs text-slate-500">FCFA</span></td>
                        @if ($avecBoutique)
                            <td class="whitespace-nowrap text-slate-600">{{ $produit->boutique->nom ?? '—' }}</td>
                        @endif
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('stock.show', $produit) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir l'historique" aria-label="Historique de {{ $produit->nom }}">
                                    <i data-lucide="history" class="h-4 w-4"></i>
                                </a>
                                @if ($peutMouvement)
                                    <a href="{{ route('stock.create') }}?produit={{ $produit->id }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-primary-50 hover:text-primary-700" title="Réapprovisionner" aria-label="Réapprovisionner {{ $produit->nom }}">
                                        <i data-lucide="package-plus" class="h-4 w-4"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </div>
    @endforeach

    @if ($rupture->isEmpty() && $stockFaible->isEmpty())
        <x-ui.card class="mt-6">
            <x-ui.empty-state icon="circle-check" title="Aucune alerte de stock">
                Tous vos produits ont un stock suffisant.
            </x-ui.empty-state>
            <div class="-mt-4 pb-4 text-center">
                <x-ui.button :href="route('stock.index')" variant="secondary" icon="package">Voir tous les produits</x-ui.button>
            </div>
        </x-ui.card>
    @endif
@endsection
