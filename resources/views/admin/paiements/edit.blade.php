@extends('layouts.tw.app')

@php
    $modes = ['especes' => 'Espèces', 'mobile_money' => 'Mobile Money', 'carte_bancaire' => 'Carte bancaire', 'virement' => 'Virement', 'cheque' => 'Chèque'];
    $types = ['mensuel' => 'Mensuel', 'trimestriel' => 'Trimestriel', 'semestriel' => 'Semestriel', 'annuel' => 'Annuel', 'acquisition_definitive' => 'Acquisition Définitive'];
    $statutsAbonnement = ['actif' => ['Actif', 'success'], 'suspendu' => ['Suspendu', 'warning'], 'expire' => ['Expiré', 'danger']];
    [$libelleAbo, $tonAbo] = $statutsAbonnement[$abonnement?->statut] ?? [ucfirst((string) $abonnement?->statut), 'danger'];
@endphp

@section('title', 'Modifier le paiement')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <nav class="flex items-center gap-1 text-sm font-medium text-slate-500" aria-label="Fil d'Ariane">
                <a href="{{ route('admin.paiements.index') }}" class="hover:text-slate-900">Paiements</a>
                <i data-lucide="chevron-right" class="h-3.5 w-3.5"></i>
                <a href="{{ route('admin.paiements.show', $paiement) }}" class="hover:text-slate-900">Détails</a>
                <i data-lucide="chevron-right" class="h-3.5 w-3.5"></i>
                <span class="text-slate-700">Modifier</span>
            </nav>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Modifier le paiement</h1>
            <p class="mt-1 text-sm text-slate-500">Référence : <span class="font-mono">{{ $paiement->reference ?? 'N/A' }}</span></p>
        </div>
        <x-ui.button :href="route('admin.paiements.show', $paiement)" variant="secondary" icon="arrow-left">Retour</x-ui.button>
    </div>

    <form method="POST" action="{{ route('admin.paiements.update', $paiement) }}" x-data="{ prolonger: @js((bool) old('prolonger_abonnement')) }">
        @csrf
        @method('PUT')

        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card title="Informations du paiement">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input type="number" step="0.01" min="0" name="montant" label="Montant (FCFA) *" :value="old('montant', $paiement->montant)" required />
                    <x-ui.select name="mode_paiement" label="Mode de paiement *" required>
                        @foreach ($modes as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected(old('mode_paiement', $paiement->mode_paiement) === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.input type="date" name="date_paiement" label="Date de paiement *" :value="old('date_paiement', $paiement->date_paiement?->format('Y-m-d'))" required />
                    <x-ui.input name="reference" label="Référence" :value="old('reference', $paiement->reference)" placeholder="Référence du paiement" />
                    <div class="sm:col-span-2">
                        <x-ui.textarea name="notes" label="Notes" :value="old('notes', $paiement->notes)" placeholder="Notes supplémentaires (optionnel)" />
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Prolonger l'abonnement">
                <label for="prolonger_abonnement" class="flex cursor-pointer items-start gap-3">
                    <input type="checkbox" name="prolonger_abonnement" id="prolonger_abonnement" value="1" @checked(old('prolonger_abonnement')) x-model="prolonger"
                        x-on:change="if (prolonger) $nextTick(() => updateEcheance())"
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    <span>
                        <span class="block text-sm font-semibold text-slate-900">Prolonger l'abonnement du client</span>
                        <span class="block text-xs text-slate-500">Cochez cette case pour prolonger l'abonnement en même temps que la modification du paiement.</span>
                    </span>
                </label>

                <div id="prolongation-fields" x-cloak x-show="prolonger" class="mt-5 space-y-4">
                    <x-ui.select name="type_abonnement" label="Type d'abonnement *" x-bind:required="prolonger">
                        <option value="">Choisir un type</option>
                        @foreach ($types as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected(old('type_abonnement', $abonnement?->type_abonnement) === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </x-ui.select>
                    <div>
                        <x-ui.label for="date_echeance_display">Date d'échéance</x-ui.label>
                        <input type="text" id="date_echeance_display" readonly placeholder="Calcul automatique"
                            class="block w-full rounded-xl border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-700 shadow-sm">
                        <input type="hidden" name="date_echeance" id="date_echeance">
                        <x-ui.field-error name="date_echeance" />
                        <p class="mt-1.5 text-xs text-slate-500">Calculée automatiquement selon le type d'abonnement et la date de paiement.</p>
                    </div>
                    <div class="flex items-start gap-2 rounded-xl bg-primary-50 px-3.5 py-3 text-sm text-primary-800">
                        <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0"></i>
                        <p><strong>Note :</strong> l'abonnement sera mis à jour avec le nouveau type et la nouvelle date d'expiration calculée automatiquement.</p>
                    </div>
                </div>

                <div class="mt-6 border-t border-slate-100 pt-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Abonnement actuel</p>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Type</dt><dd><x-ui.badge tone="info">{{ $abonnement?->type_label ?? '—' }}</x-ui.badge></dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Date d'expiration</dt><dd class="font-medium text-slate-900">{{ $abonnement?->date_expiration?->format('d/m/Y') }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Statut</dt><dd><x-ui.badge :tone="$tonAbo" dot>{{ $libelleAbo }}</x-ui.badge></dd></div>
                    </dl>
                </div>
            </x-ui.card>
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <x-ui.button :href="route('admin.paiements.show', $paiement)" variant="secondary">Annuler</x-ui.button>
            <x-ui.button type="submit" icon="save">Enregistrer les modifications</x-ui.button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        const typeDurations = {
            mensuel: 1,
            trimestriel: 3,
            semestriel: 6,
            annuel: 12,
        };

        function updateEcheance() {
            const type = document.getElementById('type_abonnement').value;
            const datePaiement = document.getElementById('date_paiement').value;
            const displayInput = document.getElementById('date_echeance_display');
            const hiddenInput = document.getElementById('date_echeance');

            if (!type || !datePaiement) {
                displayInput.value = '';
                hiddenInput.value = '';
                return;
            }

            // L'acquisition définitive n'expire pas : aucune échéance envoyée (le serveur l'ignore de toute façon)
            if (type === 'acquisition_definitive') {
                displayInput.value = 'Illimitée (acquisition définitive)';
                hiddenInput.value = '';
                return;
            }

            const monthsToAdd = typeDurations[type] || 1;
            const baseDate = new Date(datePaiement + 'T00:00:00');
            baseDate.setMonth(baseDate.getMonth() + monthsToAdd);

            const formatted = baseDate.toISOString().slice(0, 10);
            displayInput.value = new Intl.DateTimeFormat('fr-FR').format(baseDate);
            hiddenInput.value = formatted;
        }

        document.getElementById('type_abonnement').addEventListener('change', updateEcheance);
        document.getElementById('date_paiement').addEventListener('change', updateEcheance);

        // Initialiser l'échéance si la case est déjà cochée (retour après erreur de validation)
        if (document.getElementById('prolonger_abonnement').checked) {
            updateEcheance();
        }
    </script>
@endpush
