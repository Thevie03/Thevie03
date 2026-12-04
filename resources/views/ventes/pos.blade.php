@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $categories = $produits->groupBy(fn ($p) => mb_strtolower((string) $p->categorie))
        ->map(fn ($groupe) => ['label' => $groupe->first()->categorie ?: 'Sans catégorie', 'count' => $groupe->count()])
        ->sortBy('label');

    // Même règle que ProduitController::store : sinon le serveur refuserait l'ajout
    $peutCreerProduit = auth()->user()->canAccess('produits', 'create');

    // Vente hors ligne : enregistrée côté serveur dans la boutique du vendeur (users.boutique_id).
    // Le super admin vend dans la boutique de sa session : hors ligne, sa vente serait refusée ou
    // mal attribuée, il n'encaisse donc qu'en ligne
    $venteHorsLigneActive = !auth()->user()->isSuperAdmin() && auth()->user()->boutique_id;
@endphp

@section('title', 'Point de vente')

@section('content')
    <div class="grid gap-6 pb-24 lg:grid-cols-[minmax(0,1fr)_400px] lg:pb-0">
        {{-- Catalogue des produits --}}
        <section class="min-w-0">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Point de vente</h1>
                    <p class="text-sm text-slate-500">{{ $produits->count() }} produits disponibles</p>
                </div>
                @if ($peutCreerProduit)
                    <x-ui.button variant="secondary" icon="plus"
                        x-on:click="document.getElementById('formAjouterProduit').reset(); $dispatch('open-modal', 'ajouter-produit')">
                        Ajouter un produit
                    </x-ui.button>
                @endif
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="relative">
                    <i data-lucide="scan-barcode" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" id="recherche-produit" placeholder="Scannez un code-barres ou recherchez un produit…" autocomplete="off" autofocus
                        aria-label="Scanner un code-barres ou rechercher un produit"
                        class="block w-full rounded-xl border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                </div>
                <p class="mt-2 text-xs text-slate-500">Douchette : scannez le produit, il s'ajoute directement au ticket.</p>
                @if ($categories->count() > 1)
                    <div class="mt-3 flex flex-wrap items-center gap-2" id="filtres-categories">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Catégories</span>
                        <button type="button" data-categorie-filtre="" class="filtre-categorie inline-flex items-center gap-1.5 rounded-full bg-slate-900 px-3 py-1 text-xs font-semibold text-white">
                            Tous <span class="font-mono opacity-70">{{ $produits->count() }}</span>
                        </button>
                        @foreach ($categories as $cle => $categorie)
                            <button type="button" data-categorie-filtre="{{ $cle }}" class="filtre-categorie inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                                {{ $categorie['label'] }} <span class="font-mono opacity-70">{{ $categorie['count'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div id="catalogue-produits" class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($produits as $produit)
                    @php
                        $rupture = $produit->quantite_stock <= 0;
                        $faible = !$rupture && $produit->quantite_stock <= $produit->stock_minimum;
                    @endphp
                    <div class="produit-item" data-nom="{{ mb_strtolower($produit->nom) }}" data-categorie="{{ mb_strtolower((string) $produit->categorie) }}"
                        data-code="{{ mb_strtolower((string) $produit->code_produit) }}">
                        <div class="produit-card group flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-3.5 transition hover:border-primary-200 hover:shadow-md hover:shadow-slate-900/5"
                            data-produit-id="{{ $produit->id }}" data-prix="{{ $produit->prix_vente }}" data-stock="{{ $produit->quantite_stock }}">
                            <div class="flex items-start gap-3">
                                @if ($produit->image)
                                    <img src="{{ asset('images/produits/' . basename($produit->image)) }}" alt="" class="h-12 w-12 shrink-0 rounded-xl object-cover ring-1 ring-slate-200">
                                @else
                                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-primary-50 text-base font-bold text-primary-700">{{ mb_strtoupper(mb_substr($produit->nom, 0, 1)) }}</span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <h3 class="produit-nom line-clamp-2 text-sm font-semibold leading-snug text-slate-900" title="{{ $produit->nom }}">{{ $produit->nom }}</h3>
                                    <p class="truncate text-xs text-slate-500">{{ $produit->categorie }}</p>
                                    @if ($produit->code_produit)
                                        <p class="mt-0.5 flex items-center gap-1 truncate font-mono text-[11px] text-slate-400" title="Code-barres">
                                            <i data-lucide="barcode" class="h-3 w-3 shrink-0"></i>{{ $produit->code_produit }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                            <div class="mt-3 flex items-end justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="whitespace-nowrap font-mono text-base font-semibold text-slate-900">{{ Montant::format($produit->prix_vente) }} <span class="font-sans text-xs font-medium text-slate-500">FCFA</span></p>
                                    <div class="mt-1.5 flex items-center gap-2">
                                        <x-ui.progress :value="$produit->quantite_stock" :max="max(1, $produit->stock_minimum * 2)" :threshold="$produit->stock_minimum" class="max-w-[5rem]" />
                                        <span @class(['whitespace-nowrap text-xs', 'font-semibold text-amber-800' => $faible, 'text-slate-500' => !$faible])>
                                            <span class="font-mono" data-stock-affiche>{{ $produit->quantite_stock }}</span> en stock
                                        </span>
                                    </div>
                                </div>
                                @if (!$rupture)
                                    <button type="button" class="ajouter-panier grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-primary-600 text-white shadow-sm transition hover:bg-primary-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-100"
                                        data-produit-id="{{ $produit->id }}" title="Ajouter au panier" aria-label="Ajouter {{ $produit->nom }} au panier">
                                        <i data-lucide="plus" class="h-5 w-5"></i>
                                    </button>
                                @else
                                    <x-ui.badge tone="danger">Rupture</x-ui.badge>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($produits->isEmpty())
                <x-ui.card class="mt-4">
                    <x-ui.empty-state icon="package" title="Aucun produit disponible">Ajoutez un produit pour commencer à vendre.</x-ui.empty-state>
                </x-ui.card>
            @endif
            <p id="aucun-resultat" class="mt-4 hidden rounded-2xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">Aucun produit ne correspond à votre recherche.</p>
        </section>

        {{-- Ticket de caisse --}}
        <aside id="ticket" class="scroll-mt-20">
            <div class="flex flex-col rounded-2xl border border-slate-200 bg-white lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)]">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                        <i data-lucide="receipt" class="h-[18px] w-[18px] text-slate-500"></i>Ticket
                    </h2>
                    <button type="button" id="vider-panier" onclick="viderPanier()" class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50">
                        <i data-lucide="x" class="h-3.5 w-3.5"></i>Vider
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto">
                    <div id="panier-vide" class="px-6 py-12 text-center">
                        <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-500"><i data-lucide="shopping-cart" class="h-5 w-5"></i></span>
                        <p class="mt-3 text-sm font-semibold text-slate-900">Panier vide</p>
                        <p class="mt-1 text-sm text-slate-500">Sélectionnez des produits pour commencer une vente.</p>
                    </div>

                    <div id="panier-contenu" style="display: none;">
                        <div id="panier-liste" class="divide-y divide-slate-100"></div>

                        <div class="space-y-4 border-t border-slate-100 px-5 py-4">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="remise" class="mb-1.5 block text-xs font-medium text-slate-700">Remise (FCFA)</label>
                                    <input type="number" id="remise" value="0" min="0" step="0.01"
                                        class="block w-full rounded-xl border-slate-300 px-3 py-2 font-mono text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                                </div>
                                <div>
                                    <label for="client_id" class="mb-1.5 block text-xs font-medium text-slate-700">Client</label>
                                    <select id="client_id" name="client_id"
                                        class="block w-full rounded-xl border-slate-300 py-2 pl-3 pr-8 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                                        <option value="">Vente anonyme</option>
                                        @foreach ($clients as $client)
                                            <option value="{{ $client->id }}" data-telephone="{{ $client->telephone }}">{{ $client->nom_complet }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label for="notes" class="mb-1.5 block text-xs font-medium text-slate-700">Notes</label>
                                <input type="text" id="notes" placeholder="Notes optionnelles"
                                    class="block w-full rounded-xl border-slate-300 px-3 py-2 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                            </div>

                            {{-- Modes de paiement --}}
                            <div>
                                <div class="flex items-center justify-between">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Paiement</p>
                                    <button type="button" id="ajouter-paiement" class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-primary-700 hover:bg-primary-50">
                                        <i data-lucide="plus" class="h-3.5 w-3.5"></i>Ajouter un mode
                                    </button>
                                </div>
                                <div id="paiements-container" class="mt-2 space-y-2"></div>
                                <div class="mt-2 grid grid-cols-2 gap-2 rounded-xl bg-slate-50 p-3 text-center">
                                    <div>
                                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Réparti</p>
                                        <p class="font-mono text-sm font-semibold text-slate-900" id="montant-reparti">0 FCFA</p>
                                    </div>
                                    <div>
                                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Reste à payer</p>
                                        <p class="font-mono text-sm font-semibold text-red-600" id="reste-a-payer">0 FCFA</p>
                                    </div>
                                </div>
                                <label for="paiement_partiel" class="mt-3 flex cursor-pointer items-start gap-2.5 rounded-xl px-1 text-xs text-slate-600">
                                    <input type="checkbox" id="paiement_partiel" class="mt-0.5 rounded border-slate-300 text-red-600 focus:ring-red-500">
                                    <span><span class="font-semibold text-red-700">Paiement partiel</span> — uniquement si une partie reste à encaisser plus tard.</span>
                                </label>
                                <div id="paiements-erreur" class="mt-3 rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-600/20" style="display: none;">
                                    <span id="paiements-erreur-message"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Total et encaissement --}}
                <div class="border-t border-slate-100 px-5 py-4">
                    <dl class="space-y-1 text-sm">
                        <div class="flex justify-between text-slate-500"><dt>Sous-total</dt><dd class="font-mono" id="sous-total">0 FCFA</dd></div>
                        <div class="flex justify-between text-slate-500"><dt>Remise</dt><dd class="font-mono" id="remise-montant">0 FCFA</dd></div>
                        <div class="flex items-baseline justify-between pt-2">
                            <dt class="font-semibold text-slate-900">Total</dt>
                            <dd class="font-mono text-2xl font-semibold tracking-tight text-slate-900" id="total-final">0 FCFA</dd>
                        </div>
                    </dl>
                    <button type="button" id="finaliser-vente" disabled data-hors-ligne="{{ $venteHorsLigneActive ? '1' : '0' }}"
                        class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 py-3.5 text-base font-semibold text-white shadow-sm transition hover:bg-primary-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-100 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-500 disabled:shadow-none">
                        <i data-lucide="check" class="h-5 w-5"></i>Encaisser
                    </button>
                </div>
            </div>
        </aside>
    </div>

    {{-- Barre fixe mobile : total + accès au ticket --}}
    <div class="fixed inset-x-0 bottom-0 z-30 flex items-center justify-between gap-4 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur lg:hidden">
        <div>
            <p class="text-xs text-slate-500"><span id="articles-mobile" class="font-mono">0</span> article(s)</p>
            <p class="font-mono text-lg font-semibold text-slate-900" id="total-mobile">0 FCFA</p>
        </div>
        <a href="#ticket" class="inline-flex items-center gap-2 rounded-xl bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white">
            Voir le ticket<i data-lucide="arrow-right" class="h-4 w-4"></i>
        </a>
    </div>

    {{-- Fenêtre d'ajout rapide de produit --}}
    @if ($peutCreerProduit)
    <x-ui.modal name="ajouter-produit" title="Ajouter un nouveau produit" max-width="max-w-2xl">
        <form id="formAjouterProduit" method="POST" action="{{ route('produits.store') }}" class="space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="nom" label="Nom du produit *" required />
                <div>
                    <x-ui.input name="categorie" label="Catégorie *" list="categories" required />
                    <datalist id="categories">
                        @foreach ($categories as $categorie)
                            <option value="{{ $categorie['label'] }}">
                        @endforeach
                    </datalist>
                </div>
                <x-ui.input name="prix_vente" type="number" step="0.01" min="0" label="Prix de vente (FCFA) *" required />
                <x-ui.input name="prix_achat" type="number" step="0.01" min="0" label="Prix d'achat (FCFA)" placeholder="0" />
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.input name="quantite_stock" type="number" min="0" label="Quantité en stock *" value="1" required />
                <x-ui.input name="stock_minimum" type="number" min="0" label="Stock minimum *" value="5" required />
                <x-ui.select name="boutique_id" label="Boutique" required>
                    {{-- SÉCURITÉ : seul le super admin peut choisir une autre boutique --}}
                    @if (!auth()->user()->isSuperAdmin())
                        <option value="{{ auth()->user()->boutique_id }}" selected>{{ auth()->user()->boutique?->nom ?? 'Boutique non définie' }}</option>
                    @else
                        @foreach (\App\Models\Boutique::where('actif', true)->get() as $boutique)
                            <option value="{{ $boutique->id }}" {{ session('boutique_active') == $boutique->id ? 'selected' : '' }}>{{ $boutique->nom }}</option>
                        @endforeach
                    @endif
                </x-ui.select>
            </div>
            <div>
                <x-ui.label for="code_produit">Code-barres</x-ui.label>
                <div class="flex gap-2">
                    <div class="min-w-0 flex-1">
                        <x-ui.input name="code_produit" maxlength="64" autocomplete="off" class="font-mono"
                            placeholder="Scannez ou saisissez le code du produit" :value="\App\Support\CodeBarre::generer()"
                            onkeydown="if (event.key === 'Enter') event.preventDefault();" />
                    </div>
                    <x-ui.button variant="secondary" icon="refresh-cw" class="shrink-0 self-start"
                        onclick="document.getElementById('code_produit').value = window.genererCodeBarre()">Nouveau code</x-ui.button>
                </div>
                <p class="mt-1.5 text-xs text-slate-500">Généré automatiquement. Si le produit a déjà un code-barres fabricant, scannez-le ici pour le remplacer.</p>
            </div>
            <x-ui.textarea name="description" label="Description" rows="2" />
            <p class="rounded-xl bg-primary-50 px-4 py-3 text-sm text-primary-900">Le produit sera ajouté à votre inventaire et immédiatement disponible à la vente.</p>
            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'ajouter-produit')">Annuler</x-ui.button>
                <x-ui.button type="submit" icon="plus">Ajouter le produit</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
    @endif

    {{-- Ticket des ventes encaissées hors connexion --}}
    @include('ventes.partials.ticket-hors-ligne')
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let panier = [];
            let total = 0;
            let totalFinal = 0;

            const paiementsContainer = document.getElementById('paiements-container');
            const ajouterPaiementBtn = document.getElementById('ajouter-paiement');
            const paiementsErreur = document.getElementById('paiements-erreur');
            const paiementsErreurMessage = document.getElementById('paiements-erreur-message');
            const montantRepartiElement = document.getElementById('montant-reparti');
            const resteAPayerElement = document.getElementById('reste-a-payer');
            const paiementPartielCheckbox = document.getElementById('paiement_partiel');

            // Classes communes des champs générés par le script
            const CHAMP = 'block w-full rounded-xl border-slate-300 py-2 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100';

            // Clé pour le localStorage
            const STORAGE_KEY = 'vente_pos_panier_encours';

            // Identifiant unique du panier, créé au premier clic sur « Encaisser » et conservé avec le panier
            // jusqu'à sa remise à zéro : en ligne comme hors ligne, le serveur n'enregistre ce panier qu'une fois
            // (ex. : coupure réseau juste après l'envoi du formulaire, retour arrière, nouvel encaissement)
            const FORMAT_UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;
            let uuidPanier = null;

            function uuidDuPanier() {
                if (!uuidPanier) {
                    if (window.horsLigne && typeof window.horsLigne.nouvelUuid === 'function') {
                        uuidPanier = window.horsLigne.nouvelUuid();
                    } else if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                        uuidPanier = window.crypto.randomUUID();
                    }
                    sauvegarderPanier();
                }
                return uuidPanier;
            }

            function ajouterLignePaiement(paiement = {
                mode: 'especes',
                montant: ''
            }) {
                const row = document.createElement('div');
                row.className = 'paiement-row grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] items-center gap-2';
                row.innerHTML = `
                    <select class="mode-paiement-select ${CHAMP} pl-3 pr-8" aria-label="Mode de paiement">
                        <option value="especes" ${paiement.mode === 'especes' ? 'selected' : ''}>Espèces</option>
                        <option value="mobile_money" ${paiement.mode === 'mobile_money' ? 'selected' : ''}>Mobile Money</option>
                        <option value="carte" ${paiement.mode === 'carte' ? 'selected' : ''}>Carte bancaire</option>
                    </select>
                    <input type="number" class="montant-paiement-input ${CHAMP} px-3 font-mono" placeholder="Montant" aria-label="Montant encaissé"
                        min="0" step="0.01" value="${echapperHtml(paiement.montant ?? '')}">
                    <button type="button" class="supprimer-paiement grid h-9 w-9 place-items-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Retirer ce mode de paiement">✕</button>
                `;

                paiementsContainer.appendChild(row);

                row.querySelector('.supprimer-paiement').addEventListener('click', function() {
                    if (paiementsContainer.querySelectorAll('.paiement-row').length > 1) {
                        row.remove();
                        mettreAJourResumePaiements();
                        sauvegarderPanier();
                    }
                    mettreAJourBoutonsPaiement();
                });

                mettreAJourBoutonsPaiement();
            }

            function mettreAJourBoutonsPaiement() {
                const lignes = paiementsContainer.querySelectorAll('.paiement-row');
                lignes.forEach((ligne) => {
                    const bouton = ligne.querySelector('.supprimer-paiement');
                    bouton.style.visibility = lignes.length > 1 ? 'visible' : 'hidden';
                });
            }

            function initialiserPaiements(paiementsSauvegardes = []) {
                paiementsContainer.innerHTML = '';

                if (paiementsSauvegardes.length > 0) {
                    paiementsSauvegardes.forEach(paiement => ajouterLignePaiement(paiement));
                } else {
                    ajouterLignePaiement();
                }

                mettreAJourResumePaiements();
            }

            function getPaiementsDepuisUI(preserveZeros = true) {
                const lignes = Array.from(paiementsContainer.querySelectorAll('.paiement-row'));

                const paiements = lignes.map(ligne => {
                    const mode = ligne.querySelector('.mode-paiement-select').value;
                    const montant = Math.round(parseFloat(ligne.querySelector('.montant-paiement-input')
                        .value) || 0);
                    return {
                        mode,
                        montant
                    };
                });

                if (preserveZeros) {
                    return paiements;
                }

                return paiements.filter(paiement => paiement.montant > 0);
            }

            function mettreAJourResumePaiements() {
                const paiements = getPaiementsDepuisUI();
                const montantReparti = paiements.reduce((somme, paiement) => somme + (paiement.montant || 0), 0);
                const reste = Math.max(totalFinal - montantReparti, 0);

                montantRepartiElement.textContent = montantReparti.toLocaleString() + ' FCFA';
                resteAPayerElement.textContent = reste.toLocaleString() + ' FCFA';
                masquerErreurPaiements();
            }

            function afficherErreurPaiements(message) {
                paiementsErreurMessage.textContent = message;
                paiementsErreur.style.display = 'block';
                paiementsErreur.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest'
                });
            }

            function masquerErreurPaiements() {
                paiementsErreur.style.display = 'none';
                paiementsErreurMessage.textContent = '';
            }

            initialiserPaiements();

            ajouterPaiementBtn.addEventListener('click', function() {
                ajouterLignePaiement();
                sauvegarderPanier();
            });

            paiementsContainer.addEventListener('input', function(e) {
                if (e.target.classList.contains('montant-paiement-input')) {
                    mettreAJourResumePaiements();
                    sauvegarderPanier();
                }
            });

            paiementsContainer.addEventListener('change', function(e) {
                if (e.target.classList.contains('mode-paiement-select')) {
                    sauvegarderPanier();
                }
            });

            paiementPartielCheckbox.addEventListener('change', function() {
                masquerErreurPaiements();
                mettreAJourResumePaiements();
                sauvegarderPanier();
            });

            // Fonction pour sauvegarder le panier dans localStorage
            function sauvegarderPanier() {
                const donneesPanier = {
                    panier: panier,
                    remise: document.getElementById('remise').value,
                    notes: document.getElementById('notes').value,
                    client_id: document.getElementById('client_id').value,
                    paiements: getPaiementsDepuisUI(true),
                    paiement_partiel: paiementPartielCheckbox.checked,
                    uuid: uuidPanier
                };
                localStorage.setItem(STORAGE_KEY, JSON.stringify(donneesPanier));
            }

            // Fonction pour restaurer le panier depuis localStorage
            function restaurerPanier() {
                const donneesSauvegardees = localStorage.getItem(STORAGE_KEY);
                if (!donneesSauvegardees) {
                    return;
                }

                try {
                    const donnees = JSON.parse(donneesSauvegardees);

                    document.getElementById('remise').value = donnees.remise || '0';
                    document.getElementById('notes').value = donnees.notes || '';
                    document.getElementById('client_id').value = donnees.client_id || '';
                    paiementPartielCheckbox.checked = !!donnees.paiement_partiel;
                    initialiserPaiements(donnees.paiements || []);

                    if (donnees.panier && donnees.panier.length > 0) {
                        uuidPanier = typeof donnees.uuid === 'string' && FORMAT_UUID.test(donnees.uuid) ? donnees.uuid : null;
                        panier = donnees.panier;
                        mettreAJourPanier();
                        showInfoToast('Vente en cours restaurée avec succès !');
                    } else {
                        mettreAJourResumePaiements();
                    }
                } catch (e) {
                    console.error('Erreur lors de la restauration du panier:', e);
                    localStorage.removeItem(STORAGE_KEY);
                }
            }

            // Recherche de produits et filtre par catégorie (combinés)
            let categorieActive = '';

            function appliquerFiltres() {
                const recherche = document.getElementById('recherche-produit').value.toLowerCase();
                let visibles = 0;

                document.querySelectorAll('.produit-item').forEach(produit => {
                    const nom = produit.dataset.nom;
                    const categorie = produit.dataset.categorie;
                    const code = produit.dataset.code || '';
                    const correspond = (nom.includes(recherche) || categorie.includes(recherche) || code.includes(recherche)) &&
                        (categorieActive === '' || categorie === categorieActive);

                    produit.style.display = correspond ? 'block' : 'none';
                    if (correspond) visibles++;
                });

                const aucunResultat = document.getElementById('aucun-resultat');
                const aDesProduits = document.querySelectorAll('.produit-item').length > 0;
                aucunResultat.classList.toggle('hidden', visibles > 0 || !aDesProduits);
            }

            document.getElementById('recherche-produit').addEventListener('input', appliquerFiltres);

            // Scan à la douchette : elle « tape » le code puis Entrée => ajout direct au ticket
            document.getElementById('recherche-produit').addEventListener('keydown', function(e) {
                if (e.key !== 'Enter') return;
                e.preventDefault();

                const champ = this;
                const code = champ.value.trim().toLowerCase();
                if (code === '') return;

                const item = Array.from(document.querySelectorAll('.produit-item')).find(p => p.dataset.code === code);
                const vider = () => { champ.value = ''; appliquerFiltres(); champ.focus(); };

                const codesIndisponibles = @json($codesIndisponibles ?? (object) []);
                if (!item && codesIndisponibles[code]) {
                    showErrorToast(codesIndisponibles[code]);
                    vider();
                    return;
                }

                if (!item) {
                    // Pas de code exact : si la recherche ne laisse qu'un produit, on l'ajoute ; sinon on prévient
                    const visibles = Array.from(document.querySelectorAll('.produit-item')).filter(p => p.style.display !== 'none');
                    if (visibles.length === 1 && visibles[0].querySelector('.ajouter-panier')) {
                        visibles[0].querySelector('.ajouter-panier').click();
                        vider();
                        return;
                    }
                    if (visibles.length === 0) {
                        showErrorToast('Aucun produit avec le code-barres « ' + champ.value.trim() + ' ».');
                        const formAjout = document.getElementById('formAjouterProduit');
                        if (formAjout) {
                            // Proposer de créer le produit avec ce code déjà rempli
                            formAjout.reset();
                            formAjout.querySelector('[name="code_produit"]').value = champ.value.trim();
                            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'ajouter-produit' }));
                        }
                        champ.value = '';
                        appliquerFiltres();
                    }
                    return;
                }

                const bouton = item.querySelector('.ajouter-panier');
                if (!bouton) {
                    showErrorToast('Ce produit est en rupture de stock.');
                } else {
                    bouton.click();
                }
                vider();
            });

            document.querySelectorAll('.filtre-categorie').forEach(bouton => {
                bouton.addEventListener('click', function() {
                    categorieActive = this.dataset.categorieFiltre;
                    document.querySelectorAll('.filtre-categorie').forEach(b => {
                        const actif = b === this;
                        b.classList.toggle('bg-slate-900', actif);
                        b.classList.toggle('text-white', actif);
                        b.classList.toggle('bg-slate-100', !actif);
                        b.classList.toggle('text-slate-700', !actif);
                    });
                    appliquerFiltres();
                });
            });

            // Ajouter un produit au panier
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('ajouter-panier') || e.target.closest('.ajouter-panier')) {
                    const bouton = e.target.classList.contains('ajouter-panier') ? e.target : e.target
                        .closest('.ajouter-panier');
                    const produitId = parseInt(bouton.dataset.produitId);
                    const produitCard = bouton.closest('.produit-card');
                    // Arrondir le prix pour éviter les erreurs de précision float
                    const prix = Math.round(parseFloat(produitCard.dataset.prix) || 0);
                    const stock = parseInt(produitCard.dataset.stock);
                    const nom = produitCard.querySelector('.produit-nom').textContent.trim();

                    // Vérifier si le produit est déjà dans le panier
                    const produitExistant = panier.find(p => p.id === produitId);

                    if (produitExistant) {
                        if (produitExistant.quantite < stock) {
                            produitExistant.quantite++;
                        } else {
                            showErrorToast('Stock insuffisant pour ce produit !');
                            return;
                        }
                    } else if (stock <= 0) {
                        // Stock épuisé par des ventes hors ligne de cet appareil
                        showErrorToast('Stock insuffisant pour ce produit !');
                        return;
                    } else {
                        panier.push({
                            id: produitId,
                            nom: nom,
                            prix: prix, // Prix arrondi
                            quantite: 1
                        });
                    }

                    mettreAJourPanier();
                    sauvegarderPanier(); // Sauvegarder après ajout
                }
            });

            // SÉCURITÉ : échapper le HTML (le nom du produit est une donnée utilisateur, risque XSS via innerHTML)
            function echapperHtml(texte) {
                const div = document.createElement('div');
                div.textContent = texte == null ? '' : String(texte);
                return div.innerHTML;
            }

            // Mettre à jour l'affichage du panier
            function mettreAJourPanier() {
                const panierVide = document.getElementById('panier-vide');
                const panierContenu = document.getElementById('panier-contenu');
                const panierListe = document.getElementById('panier-liste');

                if (panier.length === 0) {
                    // Panier vide : le prochain panier sera une nouvelle vente
                    uuidPanier = null;
                    panierVide.style.display = 'block';
                    panierContenu.style.display = 'none';
                    document.getElementById('finaliser-vente').disabled = true;
                    total = 0;
                    calculerTotal();
                } else {
                    panierVide.style.display = 'none';
                    panierContenu.style.display = 'block';
                    document.getElementById('finaliser-vente').disabled = false;

                    // Afficher les produits du panier
                    panierListe.innerHTML = '';
                    total = 0;

                    panier.forEach(produit => {
                        // Arrondir le sous-total pour éviter les erreurs de précision float
                        const sousTotal = Math.round(produit.prix * produit.quantite);
                        total = Math.round(total + sousTotal);

                        const ligne = document.createElement('div');
                        ligne.className = 'px-5 py-3';
                        ligne.innerHTML = `
                            <div class="flex items-start justify-between gap-3">
                                <p class="line-clamp-2 text-sm font-semibold text-slate-900" title="${echapperHtml(produit.nom)}">${echapperHtml(produit.nom)}</p>
                                <button type="button" class="grid h-7 w-7 shrink-0 place-items-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600" onclick="supprimerProduit(${produit.id})" aria-label="Retirer du panier">✕</button>
                            </div>
                            <div class="mt-2 flex items-center gap-3">
                            <div class="flex items-center rounded-xl ring-1 ring-inset ring-slate-200">
                                <button type="button" class="grid h-8 w-8 place-items-center rounded-l-xl text-slate-600 hover:bg-slate-100" onclick="modifierQuantite(${produit.id}, -1)" aria-label="Diminuer">−</button>
                                <input type="number" class="h-8 w-12 border-0 p-0 text-center font-mono text-sm focus:ring-0" value="${produit.quantite}" min="1" aria-label="Quantité" onchange="modifierQuantite(${produit.id}, 0, this.value)">
                                <button type="button" class="grid h-8 w-8 place-items-center rounded-r-xl text-slate-600 hover:bg-slate-100" onclick="modifierQuantite(${produit.id}, 1)" aria-label="Augmenter">+</button>
                            </div>
                            <p class="font-mono text-xs text-slate-500">× ${produit.prix.toLocaleString()}</p>
                            <p class="ml-auto text-right font-mono text-sm font-semibold text-slate-900">${sousTotal.toLocaleString()} <span class="font-sans text-xs font-medium text-slate-500">FCFA</span></p>
                            </div>
                        `;
                        panierListe.appendChild(ligne);
                    });

                    calculerTotal();
                }
            }

            // Modifier la quantité d'un produit
            window.modifierQuantite = function(produitId, delta, nouvelleQuantite = null) {
                const produit = panier.find(p => p.id === produitId);
                if (produit) {
                    if (nouvelleQuantite !== null) {
                        produit.quantite = parseInt(nouvelleQuantite);
                    } else {
                        produit.quantite += delta;
                    }

                    if (produit.quantite <= 0) {
                        supprimerProduit(produitId);
                    } else {
                        mettreAJourPanier();
                        sauvegarderPanier(); // Sauvegarder après modification
                    }
                }
            };

            // Supprimer un produit du panier
            window.supprimerProduit = function(produitId) {
                panier = panier.filter(p => p.id !== produitId);
                mettreAJourPanier();
                sauvegarderPanier(); // Sauvegarder après suppression
            };

            // Vider complètement le panier
            window.viderPanier = function() {
                if (panier.length === 0) {
                    return;
                }

                if (confirm('Êtes-vous sûr de vouloir vider le panier ? Cette action est irréversible.')) {
                    panier = [];
                    document.getElementById('remise').value = '0';
                    document.getElementById('notes').value = '';
                    document.getElementById('client_id').value = '';
                    initialiserPaiements();

                    mettreAJourPanier();
                    masquerErreurPaiements();
                    localStorage.removeItem(STORAGE_KEY); // Supprimer la sauvegarde
                    showSuccessToast('Panier vidé avec succès !');
                }
            };

            // Messages éphémères (le texte est inséré en textContent : jamais interprété comme du HTML)
            function afficherToast(classes, message, duree) {
                const notification = document.createElement('div');
                notification.setAttribute('role', 'status');
                notification.className = 'fixed right-4 top-20 z-[60] flex max-w-sm items-start gap-3 rounded-xl px-4 py-3 text-sm shadow-lg ring-1 ring-inset ' + classes;
                const texte = document.createElement('p');
                texte.className = 'flex-1';
                texte.textContent = message;
                const fermer = document.createElement('button');
                fermer.type = 'button';
                fermer.className = 'opacity-60 hover:opacity-100';
                fermer.setAttribute('aria-label', 'Fermer');
                fermer.textContent = '✕';
                fermer.addEventListener('click', () => notification.remove());
                notification.append(texte, fermer);
                document.body.appendChild(notification);
                setTimeout(() => notification.remove(), duree);
            }

            function showSuccessToast(message) {
                afficherToast('bg-emerald-50 text-emerald-800 ring-emerald-600/20', message, 5000);
            }

            function showErrorToast(message) {
                afficherToast('bg-red-50 text-red-800 ring-red-600/20', message, 7000);
            }

            function showInfoToast(message) {
                afficherToast('bg-primary-50 text-primary-900 ring-primary-600/20', message, 6000);
            }

            function showWarningToast(message) {
                afficherToast('bg-amber-50 text-amber-900 ring-amber-600/20', message, 6000);
            }

            window.showSuccessToast = showSuccessToast;
            window.showErrorToast = showErrorToast;

            // Calculer le total
            function calculerTotal() {
                // Arrondir la remise et le total final pour éviter les erreurs de précision float
                const remise = Math.round(parseFloat(document.getElementById('remise').value) || 0);
                totalFinal = Math.max(Math.round(total - remise), 0);

                document.getElementById('sous-total').textContent = total.toLocaleString() + ' FCFA';
                document.getElementById('remise-montant').textContent = remise.toLocaleString() + ' FCFA';
                document.getElementById('total-final').textContent = totalFinal.toLocaleString() + ' FCFA';
                document.getElementById('total-mobile').textContent = totalFinal.toLocaleString() + ' FCFA';
                document.getElementById('articles-mobile').textContent = panier.reduce((somme, p) => somme + p.quantite, 0);
                mettreAJourResumePaiements();
            }

            // Restaurer le panier au chargement de la page
            restaurerPanier();

            // Écouter les changements de remise
            document.getElementById('remise').addEventListener('input', function() {
                calculerTotal();
                sauvegarderPanier();
            });

            // Sauvegarder lors des changements de notes
            document.getElementById('notes').addEventListener('input', sauvegarderPanier);

            // Sauvegarder lors des changements de client
            document.getElementById('client_id').addEventListener('change', sauvegarderPanier);

            // Stock affiché : les ventes hors ligne de cet appareil pas encore envoyées sont déjà sorties du stock
            function ajusterStockAffiche(produitId, delta) {
                document.querySelectorAll('.produit-card[data-produit-id="' + Number(produitId) + '"]').forEach(carte => {
                    const stock = Math.max((parseInt(carte.dataset.stock) || 0) + delta, 0);
                    carte.dataset.stock = stock;
                    const affichage = carte.querySelector('[data-stock-affiche]');
                    if (affichage) affichage.textContent = stock;
                });
            }

            if (window.horsLigne) {
                window.horsLigne.lister().then(ventes => {
                    ventes.forEach(vente => (vente.lignes || []).forEach(ligne => {
                        ajusterStockAffiche(ligne.produit_id, -(parseInt(ligne.quantite) || 0));
                    }));
                }).catch(() => {});
            }

            // Paiements validés pour le total en cours, ou null (l'erreur est affichée)
            function paiementsValides() {
                let paiements = getPaiementsDepuisUI(false);

                if (paiements.length === 0) {
                    const modeDefaut = paiementsContainer.querySelector('.mode-paiement-select')?.value ||
                        'especes';
                    paiements = [{
                        mode: modeDefaut,
                        montant: Math.round(totalFinal)
                    }];
                }

                const montantTotalPaiements = paiements.reduce((somme, paiement) => somme + paiement
                    .montant, 0);
                const paiementPartielActif = paiementPartielCheckbox.checked;

                if (montantTotalPaiements > totalFinal) {
                    afficherErreurPaiements('Le montant réparti dépasse le total de la vente.');
                    return null;
                }

                if (totalFinal > 0 && montantTotalPaiements <= 0) {
                    afficherErreurPaiements(
                        'Veuillez saisir au moins un montant de paiement supérieur à zéro.');
                    return null;
                }

                if (!paiementPartielActif && totalFinal > 0 && montantTotalPaiements !== totalFinal) {
                    afficherErreurPaiements(
                        'Le montant réparti doit couvrir la totalité du total final (aucun solde restant).'
                    );
                    return null;
                }

                if (paiementPartielActif) {
                    if (montantTotalPaiements >= totalFinal) {
                        afficherErreurPaiements(
                            'Pour un paiement partiel, le montant réglé doit être strictement inférieur au total de la vente.'
                        );
                        return null;
                    }
                }

                masquerErreurPaiements();
                return paiements;
            }

            // Remise à zéro de l'écran (panier, champs, uuid) sans toucher à la sauvegarde locale
            function viderEcranVente() {
                panier = [];
                document.getElementById('remise').value = '0';
                document.getElementById('notes').value = '';
                document.getElementById('client_id').value = '';
                paiementPartielCheckbox.checked = false;
                initialiserPaiements();
                mettreAJourPanier();
                masquerErreurPaiements();
            }

            // Remise à zéro de la vente en cours (après un encaissement hors ligne)
            function reinitialiserVente() {
                viderEcranVente();
                localStorage.removeItem(STORAGE_KEY);
            }

            // Panier sauvegardé sur l'appareil, ou null
            function lirePanierSauvegarde() {
                try {
                    const brut = localStorage.getItem(STORAGE_KEY);
                    return brut ? JSON.parse(brut) : null;
                } catch (e) {
                    return null;
                }
            }

            // Encaissement hors connexion : la vente est d'abord mise en sécurité dans la file de l'appareil,
            // le panier n'est vidé qu'ensuite ; puis le ticket est imprimé
            async function encaisserHorsLigne(saisie) {
                const horsLigne = window.horsLigne;
                const utilisateur = horsLigne.utilisateurCourant();
                if (!utilisateur) {
                    showErrorToast('Utilisateur inconnu : reconnectez-vous pour encaisser.');
                    return;
                }
                if (!saisie.uuid) {
                    showErrorToast('Impossible d\'identifier la vente sur cet appareil. Elle n\'est pas encaissée : réessayez.');
                    return;
                }
                if (saisie.panier.some(p => !Number.isInteger(p.quantite) || p.quantite < 1)) {
                    showErrorToast('Une quantité du panier est invalide : corrigez-la avant d\'encaisser.');
                    return;
                }

                let vente;
                try {
                    vente = {
                        // Même identifiant que le formulaire en ligne : si ce panier a déjà été enregistré
                        // en ligne (coupure juste après l'envoi), le serveur renvoie cette vente au lieu d'en créer une
                        uuid: saisie.uuid,
                        numero_provisoire: await horsLigne.prochainNumeroProvisoire(),
                        vendu_le: new Date().toISOString(),
                        vendeur_id: utilisateur.id,
                        vendeur_nom: utilisateur.nom,
                        client_id: saisie.clientId ? parseInt(saisie.clientId, 10) : null,
                        client_nom: saisie.clientId ? saisie.clientNom : null,
                        client_telephone: saisie.clientId ? saisie.clientTelephone : null,
                        remise: Math.max(Math.round(parseFloat(saisie.remise) || 0), 0),
                        notes: saisie.notes.trim() !== '' ? saisie.notes.trim().slice(0, 500) : null,
                        lignes: saisie.panier.map(p => ({
                            produit_id: p.id,
                            nom: String(p.nom).slice(0, 255),
                            prix_unitaire: Math.max(Math.round(Number(p.prix) || 0), 0),
                            quantite: p.quantite
                        })),
                        paiements: saisie.paiements.map(p => ({ mode: p.mode, montant: p.montant })),
                        boutique: horsLigne.boutiqueDuTicket(),
                    };
                    await horsLigne.ajouter(vente);
                } catch (e) {
                    console.error('Vente hors ligne :', e);
                    showErrorToast('Impossible d\'enregistrer la vente sur cet appareil. Elle n\'est pas encaissée : réessayez.');
                    return;
                }

                // La vente est dans la file : on peut vider le panier
                reinitialiserVente();
                saisie.panier.forEach(p => ajusterStockAffiche(p.id, -p.quantite));

                try {
                    horsLigne.imprimerTicket(vente);
                } catch (e) {
                    console.error('Ticket hors ligne :', e);
                    showErrorToast('Vente enregistrée, mais le ticket n\'a pas pu être imprimé.');
                }
                showWarningToast('Vente ' + vente.numero_provisoire + ' enregistrée hors connexion : elle sera envoyée automatiquement au retour de la connexion.');
            }

            // Finaliser la vente
            let encaissementEnCours = false;
            const boutonEncaisser = document.getElementById('finaliser-vente');
            // Fourni par le serveur : la vente hors ligne n'est pas proposée au super admin (boutique de session)
            const venteHorsLigneAutorisee = boutonEncaisser.dataset.horsLigne === '1';

            // Retour arrière vers une page gardée en mémoire : le bouton redevient utilisable
            window.addEventListener('pageshow', function(e) {
                if (e.persisted) {
                    encaissementEnCours = false;
                    if (panier.length > 0 && uuidPanier) {
                        const sauvegarde = lirePanierSauvegarde();
                        if (!sauvegarde || sauvegarde.uuid !== uuidPanier) {
                            // La sauvegarde de ce panier a été effacée par la page de confirmation :
                            // la vente est enregistrée, le panier affiché n'est plus à encaisser
                            viderEcranVente();
                            if (sauvegarde && Array.isArray(sauvegarde.panier) && sauvegarde.panier.length > 0) {
                                restaurerPanier();
                            }
                            return;
                        }
                    }
                    mettreAJourPanier();
                }
            });

            boutonEncaisser.addEventListener('click', async function() {
                if (encaissementEnCours) {
                    return;
                }
                if (panier.length === 0) {
                    showWarningToast('Le panier est vide ! Veuillez ajouter des produits.');
                    return;
                }

                const paiements = paiementsValides();
                if (!paiements) {
                    return;
                }

                // Photo de la vente au moment du clic (le test de connexion est asynchrone)
                const selectClient = document.getElementById('client_id');
                const optionClient = selectClient.selectedOptions[0];
                const saisie = {
                    panier: panier.map(p => ({ ...p })),
                    remise: document.getElementById('remise').value,
                    clientId: selectClient.value,
                    clientNom: optionClient ? optionClient.textContent.trim() : '',
                    clientTelephone: optionClient ? (optionClient.dataset.telephone || '') : '',
                    notes: document.getElementById('notes').value,
                    paiements: paiements,
                    uuid: uuidDuPanier(),
                };

                encaissementEnCours = true;
                boutonEncaisser.disabled = true;

                // Hors connexion (ou serveur injoignable, ou session expirée) : vente gardée sur l'appareil
                // En ligne, le formulaire part avec le jeton CSRF frais (celui de la page peut être périmé)
                let passerHorsLigne = false;
                let jetonFrais = null;
                if (window.horsLigne) {
                    const connexion = await window.horsLigne.testerConnexion();
                    const utilisateur = window.horsLigne.utilisateurCourant();
                    if (['reseau', 'session', 'serveur'].includes(connexion.statut)) {
                        passerHorsLigne = true;
                    } else if (connexion.statut === 'ok') {
                        if (!utilisateur || connexion.utilisateurId !== utilisateur.id) {
                            // Session ouverte pour un autre utilisateur que celui de la page : traité comme une session perdue
                            passerHorsLigne = true;
                        } else {
                            jetonFrais = connexion.jeton;
                        }
                    }
                }

                if (passerHorsLigne && !venteHorsLigneAutorisee) {
                    // Compte sans vente hors ligne (super admin) : encaissement en ligne uniquement
                    showErrorToast('Vente hors ligne indisponible pour ce compte');
                    encaissementEnCours = false;
                    mettreAJourPanier();
                    return;
                }

                if (passerHorsLigne) {
                    try {
                        await encaisserHorsLigne(saisie);
                    } finally {
                        encaissementEnCours = false;
                        mettreAJourPanier();
                    }
                    return;
                }

                soumettreVenteEnLigne(saisie, jetonFrais);
            });

            // Encaissement en ligne : formulaire classique vers ventes.store (comportement inchangé)
            function soumettreVenteEnLigne(saisie, jetonFrais) {
                // Créer le formulaire de vente
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = @json(route('ventes.store'));

                // Ajouter le token CSRF
                const csrfToken = document.createElement('input');
                csrfToken.type = 'hidden';
                csrfToken.name = '_token';
                csrfToken.value = jetonFrais || @json(csrf_token());
                form.appendChild(csrfToken);

                // Identifiant du panier : un second envoi du même panier renvoie la vente déjà enregistrée
                if (saisie.uuid) {
                    const uuidInput = document.createElement('input');
                    uuidInput.type = 'hidden';
                    uuidInput.name = 'uuid_hors_ligne';
                    uuidInput.value = saisie.uuid;
                    form.appendChild(uuidInput);
                }

                // Ajouter les produits
                saisie.panier.forEach((produit, index) => {
                    const produitIdInput = document.createElement('input');
                    produitIdInput.type = 'hidden';
                    produitIdInput.name = `produits[${index}][id]`;
                    produitIdInput.value = produit.id;
                    form.appendChild(produitIdInput);

                    const quantiteInput = document.createElement('input');
                    quantiteInput.type = 'hidden';
                    quantiteInput.name = `produits[${index}][quantite]`;
                    quantiteInput.value = produit.quantite;
                    form.appendChild(quantiteInput);
                });

                // Ajouter les autres champs
                const remiseInput = document.createElement('input');
                remiseInput.type = 'hidden';
                remiseInput.name = 'remise';
                remiseInput.value = saisie.remise;
                form.appendChild(remiseInput);

                const clientIdInput = document.createElement('input');
                clientIdInput.type = 'hidden';
                clientIdInput.name = 'client_id';
                clientIdInput.value = saisie.clientId;
                form.appendChild(clientIdInput);

                const notesInput = document.createElement('input');
                notesInput.type = 'hidden';
                notesInput.name = 'notes';
                notesInput.value = saisie.notes;
                form.appendChild(notesInput);

                saisie.paiements.forEach((paiement, index) => {
                    const modeInput = document.createElement('input');
                    modeInput.type = 'hidden';
                    modeInput.name = `paiements[${index}][mode]`;
                    modeInput.value = paiement.mode;
                    form.appendChild(modeInput);

                    const montantInput = document.createElement('input');
                    montantInput.type = 'hidden';
                    montantInput.name = `paiements[${index}][montant]`;
                    montantInput.value = paiement.montant;
                    form.appendChild(montantInput);
                });

                // Soumettre le formulaire. La sauvegarde locale (panier + uuid) est gardée : elle n'est effacée
                // que par la page qui suit une vente confirmée (partial layouts.tw.partials.panier-enregistre).
                // Coupure, rechargement ou relance de l'application : le panier revient avec le même uuid.
                sauvegarderPanier();
                document.body.appendChild(form);
                form.submit();
            }

            // Ajout rapide de produit (fenêtre « ajouter-produit », absente sans la permission produits.create)
            document.getElementById('formAjouterProduit')?.addEventListener('submit', function(e) {
                e.preventDefault();

                const formData = new FormData(this);

                fetch(@json(route('produits.store')), {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .getAttribute('content')
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            window.dispatchEvent(new CustomEvent('close-modal', { detail: 'ajouter-produit' }));
                            showSuccessToast('Produit ajouté avec succès !');
                            // Recharger la page pour afficher le nouveau produit
                            window.location.reload();
                        } else {
                            const premiereErreur = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                            showErrorToast('Erreur lors de l\'ajout du produit : ' + (premiereErreur || data.message ||
                                'Erreur inconnue'));
                        }
                    })
                    .catch(error => {
                        console.error('Erreur:', error);
                        showErrorToast('Erreur lors de l\'ajout du produit');
                    });
            });
        });
    </script>
@endpush
