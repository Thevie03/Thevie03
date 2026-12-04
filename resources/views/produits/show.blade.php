@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $u = auth()->user();
    $peutModifier = $u->canAccess('produits', 'update');
    $peutSupprimer = $u->canAccess('produits', 'delete');
    // Même règle que ProduitController::autoriserStock()
    $peutAjuster = $u->canAccess('stock', 'create') || $u->canAccess('stock', 'update') || $peutModifier;
    $rupture = $produit->quantite_stock <= 0;
    $marge = (float) $produit->marge_pourcentage;
@endphp

@section('title', $produit->nom)

@section('content')
    <x-ui.page-header :title="$produit->nom" subtitle="Fiche produit, prix, stock et mouvements récents.">
        <x-ui.button :href="route('produits.index')" variant="secondary" icon="arrow-left">Retour</x-ui.button>
        @if ($peutModifier)
            <x-ui.button :href="route('produits.edit', $produit)" variant="secondary" icon="pencil">Modifier</x-ui.button>
        @endif
        @if ($peutSupprimer)
            <x-ui.button variant="danger" icon="trash-2" x-on:click="$dispatch('open-modal', 'supprimer-produit')">Supprimer</x-ui.button>
        @endif
    </x-ui.page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Colonne principale --}}
        <div class="space-y-4 lg:col-span-2">
            <x-ui.card title="Informations du produit">
                <div class="grid gap-5 sm:grid-cols-[180px_minmax(0,1fr)]">
                    @if ($produit->image)
                        <img src="{{ asset('images/produits/' . basename($produit->image)) }}" alt="{{ $produit->nom }}" class="aspect-square w-full max-w-[220px] rounded-2xl object-cover ring-1 ring-slate-200">
                    @else
                        <div class="grid aspect-square w-full max-w-[220px] place-items-center rounded-2xl bg-slate-50 text-slate-400 ring-1 ring-slate-200">
                            <div class="text-center">
                                <i data-lucide="image" class="mx-auto h-8 w-8"></i>
                                <p class="mt-2 text-xs">Aucune image</p>
                            </div>
                        </div>
                    @endif
                    <dl class="divide-y divide-slate-100 text-sm">
                        <div class="flex justify-between gap-4 py-2.5 first:pt-0"><dt class="text-slate-500">Nom</dt><dd class="text-right font-medium text-slate-900">{{ $produit->nom }}</dd></div>
                        <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Code-barres</dt><dd class="font-mono text-slate-900">{{ $produit->code_produit ?: '—' }}</dd></div>
                        <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Catégorie</dt><dd><x-ui.badge tone="info">{{ $produit->categorie ?: '—' }}</x-ui.badge></dd></div>
                        <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Boutique</dt><dd class="text-right text-slate-900">{{ $produit->boutique->nom ?? '—' }}</dd></div>
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-slate-500">Statut</dt>
                            <dd>
                                @if ($produit->actif)
                                    <x-ui.badge tone="success" dot>Actif</x-ui.badge>
                                @else
                                    <x-ui.badge tone="danger" dot>Inactif</x-ui.badge>
                                @endif
                            </dd>
                        </div>
                        <div class="py-2.5 last:pb-0">
                            <dt class="text-slate-500">Description</dt>
                            <dd class="mt-1 whitespace-pre-line text-slate-700">{{ $produit->description ?: 'Aucune description' }}</dd>
                        </div>
                    </dl>
                </div>
            </x-ui.card>

            <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
                <x-ui.stat label="Unités vendues" :value="Montant::format($stats['ventes_total'])" icon="shopping-cart" />
                <x-ui.stat label="Chiffre d'affaires" :value="Montant::format($stats['chiffre_affaires'])" unit="FCFA" icon="banknote" tone="success" />
                <x-ui.stat label="Dernière vente" :value="$stats['derniere_vente'] ? $stats['derniere_vente']->created_at->format('d/m/Y') : 'Jamais'" icon="calendar" tone="warning" class="col-span-2 xl:col-span-1" />
            </div>
        </div>

        {{-- Colonne latérale --}}
        <div class="space-y-4">
            <x-ui.card title="Code-barres">
                @if ($produit->code_produit)
                    <div class="flex justify-center rounded-xl bg-white">
                        <svg class="h-auto w-full max-w-[260px]" data-code-barre="{{ $produit->code_produit }}"
                            data-format="{{ \App\Support\CodeBarre::format($produit->code_produit) }}" data-hauteur="64"
                            role="img" aria-label="Code-barres {{ $produit->code_produit }}"></svg>
                    </div>
                    <form method="GET" action="{{ route('produits.etiquettes', $produit) }}" target="_blank" class="mt-4 flex items-end gap-2 border-t border-slate-100 pt-4">
                        <div class="w-24 shrink-0">
                            <x-ui.input type="number" name="quantite" id="quantite_etiquettes" label="Étiquettes" min="1" max="200" value="24" />
                        </div>
                        <x-ui.button type="submit" icon="printer" class="flex-1">Imprimer des étiquettes</x-ui.button>
                    </form>
                @else
                    <p class="text-sm text-slate-500">Aucun code-barres. Modifiez le produit pour en scanner un, ou ouvrez les étiquettes pour en générer un.</p>
                    <x-ui.button :href="route('produits.etiquettes', $produit)" icon="printer" class="mt-3 w-full" target="_blank">Générer et imprimer</x-ui.button>
                @endif
            </x-ui.card>

            <x-ui.card title="Prix et marge">
                <div class="grid grid-cols-2 gap-3 text-center">
                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="truncate font-mono text-lg font-semibold text-slate-900">{{ Montant::format($produit->prix_achat) }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">Prix d'achat (FCFA)</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="truncate font-mono text-lg font-semibold text-slate-900">{{ Montant::format($produit->prix_vente) }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">Prix de vente (FCFA)</p>
                    </div>
                </div>
                <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                    <div>
                        <p class="text-xs text-slate-500">Marge unitaire</p>
                        <p @class(['font-mono text-xl font-semibold', 'text-emerald-700' => $produit->marge >= 0, 'text-red-600' => $produit->marge < 0])>{{ Montant::format($produit->marge) }} <span class="text-xs font-normal text-slate-500">FCFA</span></p>
                    </div>
                    @if ((float) $produit->prix_achat > 0)
                        <span @class(['inline-flex whitespace-nowrap rounded-lg px-2 py-0.5 font-mono text-xs font-semibold',
                            'bg-emerald-50 text-emerald-700' => $marge >= 0, 'bg-red-50 text-red-700' => $marge < 0])>
                            {{ ($marge >= 0 ? '+' : '') . number_format($marge, 1, ',', ' ') }} %
                        </span>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card title="Stock">
                <div class="text-center">
                    <p @class(['font-mono text-4xl font-bold', 'text-red-600' => $rupture, 'text-amber-600' => !$rupture && $produit->isStockFaible(), 'text-emerald-700' => !$rupture && !$produit->isStockFaible()])>{{ $produit->quantite_stock }}</p>
                    <p class="text-xs text-slate-500">Unités en stock · seuil {{ $produit->stock_minimum }}</p>
                    <div class="mx-auto mt-3 max-w-[14rem]">
                        <x-ui.progress :value="$produit->quantite_stock" :max="max(1, $produit->stock_minimum * 2)" :threshold="$produit->stock_minimum" />
                    </div>
                    <div class="mt-3">
                        @if ($rupture)
                            <x-ui.badge tone="danger" dot>En rupture de stock</x-ui.badge>
                        @elseif ($produit->isStockFaible())
                            <x-ui.badge tone="warning" dot>Stock faible</x-ui.badge>
                        @else
                            <x-ui.badge tone="success" dot>Stock disponible</x-ui.badge>
                        @endif
                    </div>
                </div>
                @if ($peutAjuster)
                    <x-ui.button icon="refresh-cw" class="mt-4 w-full" x-on:click="$dispatch('open-modal', 'ajuster-stock')">Ajuster le stock</x-ui.button>
                @endif
            </x-ui.card>

            <x-ui.card title="Mouvements récents" :padding="false">
                @if ($produit->mouvementsStock->count())
                    <ul class="divide-y divide-slate-100">
                        @foreach ($produit->mouvementsStock->take(5) as $mouvement)
                            <li class="flex items-start justify-between gap-3 px-5 py-3 text-sm">
                                <div class="min-w-0">
                                    <p @class(['font-mono font-semibold', 'text-emerald-700' => $mouvement->type === 'entree', 'text-red-600' => $mouvement->type !== 'entree'])>
                                        {{ $mouvement->type === 'entree' ? '+' : '-' }}{{ $mouvement->quantite }}
                                    </p>
                                    <p class="truncate text-xs text-slate-500" title="{{ $mouvement->motif }}">{{ $mouvement->motif }}</p>
                                </div>
                                <div class="shrink-0 text-right text-xs text-slate-500">
                                    <p>{{ $mouvement->created_at->format('d/m/Y H:i') }}</p>
                                    <p>{{ $mouvement->user->name ?? '—' }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-ui.empty-state icon="history" title="Aucun mouvement de stock" class="!py-6" />
                @endif
            </x-ui.card>
        </div>
    </div>

    {{-- Ajustement de stock --}}
    @if ($peutAjuster)
        <x-ui.modal name="ajuster-stock" title="Ajuster le stock" :show="$errors->hasAny(['type', 'quantite', 'motif'])">
            <form method="POST" action="{{ route('produits.ajuster-stock', $produit) }}" class="space-y-4">
                @csrf
                <x-ui.select name="type" label="Type d'ajustement" required>
                    <option value="entree" @selected(old('type') === 'entree')>Entrée de stock</option>
                    <option value="sortie" @selected(old('type') === 'sortie')>Sortie de stock</option>
                </x-ui.select>
                <x-ui.input type="number" name="quantite" label="Quantité" min="1" :value="old('quantite')" required />
                <x-ui.textarea name="motif" label="Motif" :value="old('motif')" required />
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'ajuster-stock')">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="save">Ajuster</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endif

    {{-- Confirmation de suppression --}}
    @if ($peutSupprimer)
        <x-ui.modal name="supprimer-produit" title="Supprimer le produit">
            <p class="text-sm text-slate-600">Le produit <span class="font-semibold text-slate-900">{{ $produit->nom }}</span> sera définitivement supprimé. Un produit déjà vendu ne peut pas être supprimé.</p>
            <form method="POST" action="{{ route('produits.destroy', $produit) }}" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-produit')">Annuler</x-ui.button>
                <x-ui.button type="submit" variant="danger">Supprimer</x-ui.button>
            </form>
        </x-ui.modal>
    @endif
@endsection
