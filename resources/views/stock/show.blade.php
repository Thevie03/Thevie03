@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $peutMouvement = auth()->user()->canAccess('stock', 'create');
    $rupture = $produit->quantite_stock <= 0;
    $typesMouvement = [
        'entree' => ['Entrée', 'success', 'arrow-down-left'],
        'sortie' => ['Sortie', 'danger', 'arrow-up-right'],
        'ajustement' => ['Ajustement', 'info', 'refresh-cw'],
    ];
@endphp

@section('title', 'Stock · ' . $produit->nom)

@section('content')
    <x-ui.page-header :title="$produit->nom" subtitle="Historique des mouvements de stock du produit.">
        <x-ui.button :href="route('stock.index')" variant="secondary" icon="arrow-left">Retour au stock</x-ui.button>
        @if ($peutMouvement)
            <x-ui.button :href="route('stock.create') . '?produit=' . $produit->id" icon="plus">Nouveau mouvement</x-ui.button>
        @endif
    </x-ui.page-header>

    {{-- Fiche produit --}}
    <div class="grid gap-4 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <div class="grid gap-5 sm:grid-cols-2">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Code</dt><dd class="font-mono text-slate-900">{{ $produit->code_produit ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Catégorie</dt><dd><x-ui.badge tone="info">{{ $produit->categorie ?: '—' }}</x-ui.badge></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Boutique</dt><dd class="text-right text-slate-900">{{ $produit->boutique->nom ?? '—' }}</dd></div>
                </dl>
                <div class="grid grid-cols-3 gap-3 text-center">
                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="font-mono text-lg font-semibold text-slate-900">{{ $produit->quantite_stock }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">Stock actuel</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="font-mono text-lg font-semibold text-slate-900">{{ $produit->stock_minimum }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">Minimum</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="truncate font-mono text-lg font-semibold text-slate-900" title="{{ Montant::format($produit->prix_achat) }} FCFA">{{ Montant::format($produit->prix_achat) }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">Prix d'achat</p>
                    </div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Statut du stock">
            <div class="flex flex-col items-center gap-3 py-2 text-center">
                @if ($rupture)
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-red-50 text-red-600"><i data-lucide="circle-x" class="h-6 w-6"></i></span>
                    <x-ui.badge tone="danger" dot>En rupture</x-ui.badge>
                @elseif ($produit->isStockFaible())
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-amber-50 text-amber-600"><i data-lucide="alert-triangle" class="h-6 w-6"></i></span>
                    <x-ui.badge tone="warning" dot>Stock faible</x-ui.badge>
                @else
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><i data-lucide="circle-check" class="h-6 w-6"></i></span>
                    <x-ui.badge tone="success" dot>Disponible</x-ui.badge>
                @endif
                <div class="w-full max-w-[12rem]">
                    <x-ui.progress :value="$produit->quantite_stock" :max="max(1, $produit->stock_minimum * 2)" :threshold="$produit->stock_minimum" />
                </div>
            </div>
        </x-ui.card>
    </div>

    {{-- Chiffres clés des mouvements --}}
    <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Total entrées" :value="Montant::format($stats['total_entrees'])" icon="arrow-down-left" tone="success" />
        <x-ui.stat label="Total sorties" :value="Montant::format($stats['total_sorties'])" icon="arrow-up-right" tone="danger" />
        <x-ui.stat label="Ajustements" :value="Montant::format($stats['total_ajustements'])" icon="refresh-cw" tone="warning" />
        <x-ui.stat label="Mouvements" :value="Montant::format($mouvements->total())" icon="history" />
    </div>

    {{-- Historique --}}
    <h2 class="mb-3 mt-6 text-sm font-semibold text-slate-900">Historique des mouvements <span class="font-normal text-slate-500">({{ $mouvements->total() }})</span></h2>

    @if ($mouvements->count())
        <x-ui.table>
            <x-slot:head>
                <th>Date</th>
                <th>Type</th>
                <th class="!text-right">Quantité</th>
                <th>Motif</th>
                <th>Utilisateur</th>
            </x-slot:head>

            @foreach ($mouvements as $mouvement)
                @php [$libelle, $ton, $icone] = $typesMouvement[$mouvement->type] ?? [ucfirst($mouvement->type), 'neutral', 'history']; @endphp
                <tr>
                    <td class="whitespace-nowrap">
                        <p class="font-medium text-slate-900">{{ $mouvement->created_at->format('d/m/Y') }}</p>
                        <p class="font-mono text-xs text-slate-500">{{ $mouvement->created_at->format('H:i:s') }}</p>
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
                </tr>
            @endforeach
        </x-ui.table>

        <div class="mt-4">{{ $mouvements->withQueryString()->links('pagination::tailwind') }}</div>
    @else
        <x-ui.card>
            <x-ui.empty-state icon="history" title="Aucun mouvement enregistré">
                Aucun mouvement de stock n'a été enregistré pour ce produit.
            </x-ui.empty-state>
            @if ($peutMouvement)
                <div class="-mt-4 pb-4 text-center">
                    <x-ui.button :href="route('stock.create') . '?produit=' . $produit->id" icon="plus">Créer le premier mouvement</x-ui.button>
                </div>
            @endif
        </x-ui.card>
    @endif
@endsection
