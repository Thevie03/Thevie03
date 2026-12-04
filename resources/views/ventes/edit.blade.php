@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $sousTotal = $vente->venteDetails->sum('sous_total');
    $modeActuel = old('mode_paiement', $vente->mode_paiement);
    $statutActuel = old('statut_paiement', $vente->statut_paiement);
    $clientActuel = (string) old('client_id', $vente->client_id);
    $petitChamp = 'block w-full rounded-lg border-slate-300 px-2.5 py-1.5 text-right font-mono text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
    // Classes du badge de stock (reprises telles quelles par le script)
    $badgeStock = 'inline-flex min-w-[2.5rem] justify-center rounded-full px-2 py-0.5 font-mono text-xs font-semibold ring-1 ring-inset';
@endphp

@section('title', 'Modifier la vente ' . $vente->numero_vente)

@section('content')
    <div class="mb-6">
        <a href="{{ route('ventes.show', $vente) }}" class="inline-flex items-center gap-1 text-sm font-medium text-slate-500 hover:text-slate-900">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Retour à la vente
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]">Modifier la vente <span class="font-mono">{{ $vente->numero_vente }}</span></h1>
        <p class="mt-1 text-sm text-slate-500">Quantités, prix, client, remise et paiement. Le stock est ajusté à l'enregistrement.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <form id="form-modifier-vente" method="POST" action="{{ route('ventes.update', $vente) }}" class="min-w-0 space-y-6">
            @csrf
            @method('PUT')

            <x-ui.card title="Informations non modifiables">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Numéro de vente</dt><dd class="mt-0.5 font-mono font-semibold text-slate-900">{{ $vente->numero_vente }}</dd></div>
                    <div><dt class="text-slate-500">Date de vente</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $vente->created_at->format('d/m/Y à H:i') }}</dd></div>
                    <div><dt class="text-slate-500">Boutique</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $vente->boutique->nom ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Vendeur</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $vente->user->name ?? '—' }}</dd></div>
                </dl>
            </x-ui.card>

            {{-- Produits vendus (modifiables) --}}
            <x-ui.card title="Produits vendus" :padding="false">
                <x-ui.table class="!rounded-none !border-0">
                    <x-slot:head>
                        <th>Produit</th>
                        <th class="w-28 !text-right">Quantité</th>
                        <th class="w-36 !text-right">Prix unitaire</th>
                        <th class="w-36 !text-right">Sous-total</th>
                        <th class="w-20 !text-center">Stock</th>
                    </x-slot:head>
                    @foreach ($vente->venteDetails as $index => $detail)
                        @php $stockDispo = ($detail->produit->quantite_stock ?? 0) + $detail->quantite; @endphp
                        <tr class="produit-row">
                            <td>
                                <p class="min-w-[10rem] font-semibold text-slate-900">{{ $detail->produit->nom ?? 'Produit supprimé' }}</p>
                                <p class="text-xs text-slate-500">{{ $detail->produit->categorie ?? '' }}</p>
                                <input type="hidden" name="details[{{ $index }}][id]" value="{{ $detail->id }}">
                                <input type="hidden" name="details[{{ $index }}][produit_id]" value="{{ $detail->produit_id }}">
                            </td>
                            <td>
                                <input type="number" step="1" min="1" required aria-label="Quantité"
                                    class="quantite-input {{ $petitChamp }}"
                                    name="details[{{ $index }}][quantite]"
                                    value="{{ old("details.$index.quantite", $detail->quantite) }}"
                                    data-stock="{{ $stockDispo }}"
                                    data-index="{{ $index }}">
                                <x-ui.field-error :name="'details.' . $index . '.quantite'" />
                            </td>
                            <td>
                                <input type="number" step="0.01" min="0" required aria-label="Prix unitaire"
                                    class="prix-input {{ $petitChamp }}"
                                    name="details[{{ $index }}][prix_unitaire]"
                                    value="{{ old("details.$index.prix_unitaire", $detail->prix_unitaire) }}"
                                    data-index="{{ $index }}">
                                <x-ui.field-error :name="'details.' . $index . '.prix_unitaire'" />
                            </td>
                            <td class="text-right">
                                <input type="hidden" class="sous-total-input" name="details[{{ $index }}][sous_total]" value="{{ $detail->sous_total }}">
                                <span class="sous-total-display whitespace-nowrap font-mono font-semibold text-slate-900">{{ Montant::format($detail->sous_total) }} FCFA</span>
                            </td>
                            <td class="text-center">
                                <span class="stock-display {{ $badgeStock }} bg-primary-50 text-primary-700 ring-primary-600/20" data-stock-actuel="{{ $detail->produit->quantite_stock ?? 0 }}">{{ $stockDispo }}</span>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
                <div class="flex items-baseline justify-between border-t border-slate-100 px-5 py-4 text-sm">
                    <span class="font-semibold text-slate-900">Sous-total</span>
                    <span id="totalSousTotalDisplay" class="font-mono text-lg font-semibold text-slate-900">{{ Montant::format($sousTotal) }} FCFA</span>
                    <input type="hidden" id="totalSousTotal" name="total_sous_total" value="{{ $sousTotal }}">
                </div>
                <p id="alerte-stock" class="hidden border-t border-red-100 bg-red-50 px-5 py-3 text-sm font-medium text-red-700">
                    La quantité demandée dépasse le stock disponible pour certains produits.
                </p>
            </x-ui.card>

            {{-- Champs modifiables --}}
            <x-ui.card title="Client et paiement">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select name="client_id" label="Client">
                        <option value="">Aucun client (anonyme)</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" @selected($clientActuel === (string) $client->id)>{{ $client->nom_complet }}@if ($client->telephone) — {{ $client->telephone }}@endif</option>
                        @endforeach
                    </x-ui.select>

                    <div>
                        <x-ui.input name="remise" type="number" step="0.01" min="0" label="Remise (FCFA)" :value="old('remise', $vente->remise ?? 0)" placeholder="0" />
                        <p class="mt-1.5 text-xs text-slate-500">Sous-total : <span id="sousTotalPreview" class="font-mono">{{ Montant::format($sousTotal) }}</span> FCFA</p>
                    </div>

                    <x-ui.select name="mode_paiement" label="Mode de paiement *" required>
                        <option value="especes" @selected($modeActuel === 'especes')>Espèces</option>
                        <option value="mobile_money" @selected($modeActuel === 'mobile_money')>Mobile Money</option>
                        <option value="carte" @selected($modeActuel === 'carte')>Carte bancaire</option>
                    </x-ui.select>

                    <x-ui.select name="statut_paiement" label="Statut du paiement *" required>
                        <option value="complet" @selected($statutActuel === 'complet')>Soldé</option>
                        <option value="partiel" @selected($statutActuel === 'partiel')>Partiel</option>
                        <option value="impaye" @selected($statutActuel === 'impaye')>Impayé</option>
                    </x-ui.select>

                    <div class="sm:col-span-2">
                        <x-ui.textarea name="notes" label="Notes" :value="old('notes', $vente->notes)" placeholder="Notes sur la vente…" maxlength="500" />
                    </div>
                </div>
                <x-ui.field-error name="details" />
            </x-ui.card>

            <div class="flex justify-end gap-2">
                <x-ui.button :href="route('ventes.show', $vente)" variant="secondary">Annuler</x-ui.button>
                <x-ui.button type="submit" icon="save">Enregistrer</x-ui.button>
            </div>
        </form>

        {{-- Résumé --}}
        <div class="space-y-6">
            <x-ui.card title="Résumé" class="lg:sticky lg:top-24">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between text-slate-500"><dt>Remise actuelle</dt><dd class="font-mono">−{{ Montant::format($vente->remise ?? 0) }} FCFA</dd></div>
                    <div class="flex justify-between text-slate-500"><dt>Nouvelle remise</dt><dd id="remisePreview" class="font-mono text-emerald-700">−{{ Montant::format($vente->remise ?? 0) }} FCFA</dd></div>
                    <div class="flex items-baseline justify-between border-t border-slate-100 pt-2">
                        <dt class="font-semibold text-slate-900">Total final</dt>
                        <dd class="font-mono text-xl font-semibold text-slate-900"><span id="totalFinalPreview">{{ Montant::format($vente->total_final) }}</span> <span class="font-sans text-xs font-medium text-slate-500">FCFA</span></dd>
                    </div>
                    <div class="flex justify-between text-slate-500"><dt>Montant payé</dt><dd class="font-mono">{{ Montant::format($vente->montant_paye ?? 0) }} FCFA</dd></div>
                    <div class="flex justify-between"><dt class="font-medium text-amber-800">Solde restant</dt><dd class="font-mono font-semibold text-amber-800">{{ Montant::format($vente->solde_restant ?? $vente->total_final) }} FCFA</dd></div>
                </dl>
                <p class="mt-4 text-xs text-slate-500">Les montants affichés sont recalculés au fur et à mesure de vos modifications ; le serveur recalcule les totaux à l'enregistrement.</p>
            </x-ui.card>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('form-modifier-vente');
            if (!form) return;

            const BADGE_BASE = @js($badgeStock);
            const BADGE_TONS = {
                danger: 'bg-red-50 text-red-700 ring-red-600/20',
                warning: 'bg-amber-50 text-amber-800 ring-amber-600/20',
                info: 'bg-primary-50 text-primary-700 ring-primary-600/20',
            };
            const CHAMP_INVALIDE = ['!border-red-400', 'focus:!ring-red-100'];
            const remiseInput = document.getElementById('remise');
            const format = (n) => n.toLocaleString('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).replace(/ | /g, ' ');

            function marquerInvalide(input, invalide) {
                CHAMP_INVALIDE.forEach((c) => input.classList.toggle(c, invalide));
                input.setAttribute('aria-invalid', invalide ? 'true' : 'false');
            }

            // Sous-total d'une ligne
            function calculerSousTotal(index) {
                const row = form.querySelector(`input[name="details[${index}][quantite]"]`).closest('tr');
                const quantiteInput = row.querySelector('.quantite-input');
                const quantite = parseInt(quantiteInput.value) || 0;
                const prix = parseFloat(row.querySelector('.prix-input').value) || 0;
                // Arrondi pour éviter les erreurs de précision des nombres à virgule
                const sousTotal = Math.round(prix * quantite);

                row.querySelector('.sous-total-input').value = sousTotal.toFixed(0);
                row.querySelector('.sous-total-display').textContent = format(sousTotal) + ' FCFA';

                // Stock restant après modification
                const stockDisponible = parseFloat(quantiteInput.dataset.stock) || 0;
                const stockActuel = stockDisponible - quantite;
                const stockBadge = row.querySelector('.stock-display');

                stockBadge.textContent = stockActuel;
                const ton = stockActuel < 0 ? 'danger' : (stockActuel < 5 ? 'warning' : 'info');
                stockBadge.className = 'stock-display ' + BADGE_BASE + ' ' + BADGE_TONS[ton];
                marquerInvalide(quantiteInput, stockActuel < 0);

                calculerTotal();
            }

            // Total général
            function calculerTotal() {
                let total = 0;
                form.querySelectorAll('.sous-total-input').forEach((input) => {
                    total += parseFloat(input.value) || 0;
                });
                total = Math.round(total);

                const remise = Math.round(parseFloat(remiseInput.value) || 0);
                const totalFinal = Math.round(total - remise);

                document.getElementById('totalSousTotal').value = total.toFixed(0);
                document.getElementById('totalSousTotalDisplay').textContent = format(total) + ' FCFA';
                document.getElementById('sousTotalPreview').textContent = format(total);

                const totalFinalDisplay = document.getElementById('totalFinalPreview');
                if (totalFinalDisplay) {
                    totalFinalDisplay.textContent = format(totalFinal);
                }
            }

            form.querySelectorAll('.quantite-input, .prix-input').forEach((input) => {
                input.addEventListener('input', function () {
                    calculerSousTotal(this.dataset.index);
                });
            });

            remiseInput.addEventListener('input', function () {
                calculerTotal();
                const remise = parseFloat(this.value) || 0;
                const remisePreview = document.getElementById('remisePreview');
                if (remisePreview) {
                    remisePreview.textContent = '−' + format(remise) + ' FCFA';
                }
            });

            // Validation avant envoi : pas de quantité supérieure au stock disponible
            form.addEventListener('submit', function (e) {
                let hasError = false;
                form.querySelectorAll('.quantite-input').forEach((input) => {
                    const stockDisponible = parseFloat(input.dataset.stock) || 0;
                    const quantite = parseFloat(input.value) || 0;
                    const invalide = stockDisponible - quantite < 0;
                    if (invalide) hasError = true;
                    marquerInvalide(input, invalide);
                });

                document.getElementById('alerte-stock').classList.toggle('hidden', !hasError);
                if (hasError) {
                    e.preventDefault();
                    document.getElementById('alerte-stock').scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        });
    </script>
@endpush
