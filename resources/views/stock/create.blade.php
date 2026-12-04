@extends('layouts.tw.app')

@php
    $u = auth()->user();
    // La création rapide d'un produit passe par produits.store, qui exige produits.create
    $peutCreerProduit = $u->canAccess('produits', 'create');
    $produitChoisi = old('produit_id', request('produit'));
    $champ = 'block w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
@endphp

@section('title', 'Mouvement de stock')

@section('content')
    <x-ui.page-header title="Mouvement de stock" subtitle="Enregistrez une entrée, une sortie ou un ajustement de stock.">
        <x-ui.button :href="route('stock.index')" variant="secondary" icon="arrow-left">Retour au stock</x-ui.button>
    </x-ui.page-header>

    <div class="mx-auto max-w-3xl">
        <x-ui.card title="Nouveau mouvement">
            <form method="POST" action="{{ route('stock.store') }}" class="space-y-5">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    {{-- Produit --}}
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <x-ui.label for="produit_id" class="!mb-0">Produit <span class="text-red-600">*</span></x-ui.label>
                            @if ($peutCreerProduit)
                                <button type="button" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-700 hover:text-primary-800"
                                    x-data x-on:click="document.getElementById('formAjouterProduit').reset(); $dispatch('open-modal', 'ajouter-produit')">
                                    <i data-lucide="plus" class="h-3.5 w-3.5"></i> Nouveau produit
                                </button>
                            @endif
                        </div>
                        <x-ui.select name="produit_id" required>
                            <option value="">Sélectionnez un produit</option>
                            @foreach ($produits as $produit)
                                <option value="{{ $produit->id }}" @selected((string) $produitChoisi === (string) $produit->id)
                                    data-stock="{{ $produit->quantite_stock }}" data-minimum="{{ $produit->stock_minimum }}">{{ $produit->nom }} (Stock : {{ $produit->quantite_stock }})</option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    {{-- Type de mouvement --}}
                    <div>
                        <x-ui.select name="type" label="Type de mouvement *" required>
                            <option value="">Sélectionnez le type</option>
                            <option value="entree" @selected(old('type') === 'entree')>Entrée de stock</option>
                            <option value="sortie" @selected(old('type') === 'sortie')>Sortie de stock</option>
                            <option value="ajustement" @selected(old('type') === 'ajustement')>Ajustement de stock</option>
                        </x-ui.select>
                    </div>

                    {{-- Quantité --}}
                    <div>
                        <x-ui.input type="number" name="quantite" label="Quantité *" min="1" :value="old('quantite', 1)" required />
                        <p class="mt-1.5 text-xs text-slate-500"><span id="stock-info">Sélectionnez un produit pour voir le stock actuel</span></p>
                    </div>

                    {{-- Motif --}}
                    <div>
                        <x-ui.input name="motif" label="Motif *" :value="old('motif')" placeholder="Ex. : réception de commande, inventaire…" required />
                    </div>
                </div>

                {{-- Informations du produit sélectionné --}}
                <div id="produit-info" class="rounded-xl border border-primary-100 bg-primary-50/60 p-4" style="display: none;">
                    <dl class="grid grid-cols-3 gap-3 text-center">
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Stock actuel</dt>
                            <dd class="mt-1 font-mono text-lg font-semibold text-slate-900" id="stock-actuel">-</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Stock minimum</dt>
                            <dd class="mt-1 font-mono text-lg font-semibold text-slate-900" id="stock-minimum">-</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nouveau stock</dt>
                            <dd class="mt-1 font-mono text-lg font-semibold text-primary-700" id="nouveau-stock">-</dd>
                        </div>
                    </dl>
                </div>

                {{-- Avertissements --}}
                <div id="avertissement-stock-faible" class="flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" style="display: none;">
                    <i data-lucide="alert-triangle" class="h-4 w-4 shrink-0"></i>
                    <span><strong>Attention :</strong> ce produit est en stock faible.</span>
                </div>
                <div id="avertissement-rupture" class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" style="display: none;">
                    <i data-lucide="circle-x" class="h-4 w-4 shrink-0"></i>
                    <span><strong>Attention :</strong> ce produit est en rupture de stock.</span>
                </div>
                <div id="avertissement-sortie" class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" style="display: none;">
                    <i data-lucide="alert-triangle" class="h-4 w-4 shrink-0"></i>
                    <span><strong>Attention :</strong> stock insuffisant pour cette sortie.</span>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                    <x-ui.button :href="route('stock.index')" variant="secondary">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="save">Enregistrer le mouvement</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

    {{-- Fenêtre d'ajout rapide d'un produit --}}
    @if ($peutCreerProduit)
        <x-ui.modal name="ajouter-produit" title="Ajouter un nouveau produit" max-width="max-w-2xl">
            <form id="formAjouterProduit" method="POST" action="{{ route('produits.store') }}" class="space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-ui.label for="nom">Nom du produit <span class="text-red-600">*</span></x-ui.label>
                        <input type="text" id="nom" name="nom" required class="{{ $champ }}">
                    </div>
                    <div>
                        <x-ui.label for="categorie">Catégorie <span class="text-red-600">*</span></x-ui.label>
                        <select id="categorie" name="categorie" required class="{{ $champ }} pr-9">
                            <option value="">Sélectionnez une catégorie</option>
                            @forelse ($categories ?? [] as $category)
                                <option value="{{ $category->nom }}">{{ $category->nom }}</option>
                            @empty
                                <option value="" disabled>Aucune catégorie disponible</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <x-ui.label for="prix_vente">Prix de vente (FCFA) <span class="text-red-600">*</span></x-ui.label>
                        <input type="number" step="0.01" min="0" id="prix_vente" name="prix_vente" required class="{{ $champ }}">
                    </div>
                    <div>
                        <x-ui.label for="prix_achat">Prix d'achat (FCFA) <span class="font-normal text-slate-500">— optionnel</span></x-ui.label>
                        <input type="number" step="0.01" min="0" id="prix_achat" name="prix_achat" placeholder="0" class="{{ $champ }}">
                    </div>
                    <div>
                        <x-ui.label for="quantite_stock">Quantité en stock <span class="text-red-600">*</span></x-ui.label>
                        <input type="number" min="0" id="quantite_stock" name="quantite_stock" value="1" required class="{{ $champ }}">
                    </div>
                    <div>
                        <x-ui.label for="stock_minimum">Stock minimum <span class="text-red-600">*</span></x-ui.label>
                        <input type="number" min="0" id="stock_minimum" name="stock_minimum" value="5" required class="{{ $champ }}">
                    </div>
                    <div>
                        <x-ui.label for="boutique_id">Boutique</x-ui.label>
                        <select id="boutique_id" name="boutique_id" required class="{{ $champ }} pr-9">
                            @if (!$u->isSuperAdmin())
                                <option value="{{ $u->boutique_id }}" selected>{{ $u->boutique?->nom }}</option>
                            @else
                                @foreach ($boutiques ?? [] as $boutique)
                                    <option value="{{ $boutique->id }}" @selected(session('boutique_active') == $boutique->id)>{{ $boutique->nom }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div>
                        <x-ui.label for="fournisseur_id">Fournisseur</x-ui.label>
                        <select id="fournisseur_id" name="fournisseur_id" class="{{ $champ }} pr-9">
                            <option value="">Aucun (optionnel)</option>
                            @forelse ($fournisseurs ?? [] as $fournisseur)
                                <option value="{{ $fournisseur->id }}">{{ $fournisseur->nom }}</option>
                            @empty
                                <option value="" disabled>Aucun fournisseur disponible</option>
                            @endforelse
                        </select>
                    </div>
                </div>
                <div>
                    <x-ui.label for="description">Description</x-ui.label>
                    <textarea id="description" name="description" rows="2" class="{{ $champ }}"></textarea>
                </div>
                <p class="flex items-start gap-2 rounded-xl bg-primary-50/60 px-4 py-3 text-sm text-slate-600">
                    <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0 text-primary-600"></i>
                    Le produit sera ajouté à votre inventaire et immédiatement disponible pour les mouvements de stock.
                </p>
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'ajouter-produit')">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="plus">Ajouter le produit</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endif
@endsection

@push('scripts')
    <script>
        // Calcul du nouveau stock et avertissements
        document.addEventListener('DOMContentLoaded', function() {
            const produitSelect = document.getElementById('produit_id');
            const typeSelect = document.getElementById('type');
            const quantiteInput = document.getElementById('quantite');
            const stockInfo = document.getElementById('stock-info');
            const produitInfo = document.getElementById('produit-info');
            const stockActuel = document.getElementById('stock-actuel');
            const stockMinimum = document.getElementById('stock-minimum');
            const nouveauStock = document.getElementById('nouveau-stock');
            const avertissementStockFaible = document.getElementById('avertissement-stock-faible');
            const avertissementRupture = document.getElementById('avertissement-rupture');
            const avertissementSortie = document.getElementById('avertissement-sortie');

            function mettreAJourInfos() {
                const option = produitSelect.options[produitSelect.selectedIndex];
                const type = typeSelect.value;
                const quantite = parseInt(quantiteInput.value) || 0;

                if (option.value) {
                    const stock = parseInt(option.dataset.stock);
                    const minimum = parseInt(option.dataset.minimum);

                    stockActuel.textContent = stock;
                    stockMinimum.textContent = minimum;

                    let nouveauStockValue = stock;
                    if (type === 'entree' || type === 'ajustement') {
                        nouveauStockValue = stock + quantite;
                    } else if (type === 'sortie') {
                        nouveauStockValue = stock - quantite;
                    }
                    nouveauStock.textContent = nouveauStockValue;

                    avertissementStockFaible.style.display = stock <= minimum && stock > 0 ? 'flex' : 'none';
                    avertissementRupture.style.display = stock === 0 ? 'flex' : 'none';
                    avertissementSortie.style.display = type === 'sortie' && quantite > stock ? 'flex' : 'none';

                    stockInfo.textContent = `Stock actuel : ${stock} | Minimum : ${minimum}`;
                    produitInfo.style.display = 'block';
                } else {
                    produitInfo.style.display = 'none';
                    avertissementStockFaible.style.display = 'none';
                    avertissementRupture.style.display = 'none';
                    avertissementSortie.style.display = 'none';
                    stockInfo.textContent = 'Sélectionnez un produit pour voir le stock actuel';
                }
            }

            produitSelect.addEventListener('change', mettreAJourInfos);
            typeSelect.addEventListener('change', mettreAJourInfos);
            quantiteInput.addEventListener('input', mettreAJourInfos);

            if (produitSelect.value) {
                mettreAJourInfos();
            }
        });

        // Ajout rapide d'un produit (envoi AJAX vers produits.store)
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('formAjouterProduit');
            if (!form) {
                return;
            }

            form.addEventListener('submit', function(e) {
                e.preventDefault();

                fetch(@js(route('produits.store')), {
                        method: 'POST',
                        body: new FormData(this),
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            window.dispatchEvent(new CustomEvent('close-modal', { detail: 'ajouter-produit' }));
                            afficherNotification('Produit ajouté avec succès !', 'succes');
                            // Recharger la page pour afficher le nouveau produit
                            window.location.reload();
                        } else {
                            afficherNotification('Erreur lors de l\'ajout du produit : ' + (data.message || 'Erreur inconnue'), 'erreur');
                        }
                    })
                    .catch(error => {
                        console.error('Erreur:', error);
                        afficherNotification('Erreur lors de l\'ajout du produit', 'erreur');
                    });
            });
        });

        // Notification temporaire (texte inséré via textContent : pas d'injection HTML)
        function afficherNotification(message, genre) {
            const notification = document.createElement('div');
            notification.setAttribute('role', 'status');
            notification.className = genre === 'succes'
                ? 'fixed right-4 top-4 z-[60] max-w-sm rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 shadow-lg'
                : 'fixed right-4 top-4 z-[60] max-w-sm rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700 shadow-lg';
            notification.textContent = message;
            document.body.appendChild(notification);

            setTimeout(() => notification.remove(), genre === 'succes' ? 5000 : 7000);
        }
    </script>
@endpush
