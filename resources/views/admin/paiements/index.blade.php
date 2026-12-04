@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $statuts = [
        'en_attente' => ['En attente', 'warning'],
        'confirme' => ['Confirmé', 'success'],
        'refuse' => ['Refusé', 'danger'],
        'rembourse' => ['Remboursé', 'neutral'],
    ];
    $modes = ['especes' => 'Espèces', 'mobile_money' => 'Mobile Money', 'carte_bancaire' => 'Carte bancaire', 'virement' => 'Virement', 'cheque' => 'Chèque'];
    $types = ['mensuel' => 'Mensuel', 'trimestriel' => 'Trimestriel', 'semestriel' => 'Semestriel', 'annuel' => 'Annuel', 'acquisition_definitive' => 'Acquisition Définitive'];
    $filtresActifs = request()->hasAny(['search', 'statut']);
    $champsAjout = ['boutique_id', 'type_abonnement', 'montant', 'mode_paiement', 'date_paiement', 'date_echeance', 'reference', 'notes'];
    $erreurAjout = isset($errors) && collect($champsAjout)->contains(fn ($c) => $errors->has($c));
@endphp

@section('title', "Paiements d'abonnements")

@section('content')
    <x-ui.page-header title="Paiements d'abonnements" subtitle="Confirmer et gérer les paiements des clients.">
        <x-ui.button icon="plus" x-on:click="$dispatch('open-modal', 'ajouter-paiement')">Ajouter un paiement</x-ui.button>
    </x-ui.page-header>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Total paiements" :value="Montant::format($stats['total'])" icon="receipt" />
        <x-ui.stat label="Confirmés" :value="Montant::format($stats['confirmes'])" icon="circle-check" tone="success" />
        <x-ui.stat label="En attente" :value="Montant::format($stats['en_attente'])" icon="hourglass" tone="warning" />
        <x-ui.stat label="Revenus totaux" :value="Montant::format($stats['revenus_totaux'])" unit="FCFA" icon="wallet" tone="success" hint="Paiements confirmés" />
    </div>

    {{-- Filtres --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
        <form method="GET" action="{{ route('admin.paiements.index') }}" class="grid gap-3 md:grid-cols-[minmax(0,1fr)_220px_auto]">
            <div class="relative">
                <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Rechercher par client…" aria-label="Recherche"
                    class="block w-full rounded-xl border-slate-300 py-2.5 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
            </div>
            <select name="statut" aria-label="Statut" class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                <option value="">Tous les statuts</option>
                <option value="en_attente" @selected(request('statut') === 'en_attente')>En attente</option>
                <option value="confirme" @selected(request('statut') === 'confirme')>Confirmés</option>
                <option value="refuse" @selected(request('statut') === 'refuse')>Refusés</option>
            </select>
            <div class="flex gap-2">
                <x-ui.button type="submit" icon="filter" class="flex-1 md:flex-none">Filtrer</x-ui.button>
                @if ($filtresActifs)
                    <x-ui.button :href="route('admin.paiements.index')" variant="ghost">Effacer</x-ui.button>
                @endif
            </div>
        </form>
    </div>

    {{-- Tableau --}}
    @if ($paiements->count())
        <x-ui.table class="mt-6">
            <x-slot:head>
                <th>Client</th>
                <th>Type</th>
                <th class="!text-right">Montant abo.</th>
                <th class="!text-right">Payé</th>
                <th class="!text-right">Reste</th>
                <th>Période</th>
                <th>Statut</th>
                <th>Date / mode</th>
                <th>Réf.</th>
                <th class="!text-right">Actions</th>
            </x-slot:head>

            @foreach ($paiements as $paiement)
                @php
                    $abonnement = $paiement->abonnement;
                    $montantPaye = $abonnement?->montant_paye ?? 0;
                    $montantRestant = $abonnement?->montant_restant ?? 0;
                    [$libelle, $ton] = $statuts[$paiement->statut] ?? [ucfirst(str_replace('_', ' ', $paiement->statut)), 'neutral'];
                @endphp
                <tr>
                    <td>
                        <p class="font-semibold text-slate-900">{{ $paiement->user?->name ?? '—' }}</p>
                        <p class="text-xs text-slate-500">{{ $paiement->user?->email }}</p>
                    </td>
                    <td><x-ui.badge tone="info">{{ $abonnement?->type_label ?? '—' }}</x-ui.badge></td>
                    <td class="whitespace-nowrap text-right font-mono">{{ Montant::format($abonnement?->montant ?? 0) }}</td>
                    <td class="whitespace-nowrap text-right font-mono font-semibold text-emerald-700">{{ Montant::format($montantPaye) }}</td>
                    <td class="whitespace-nowrap text-right">
                        @if ($montantRestant > 0.01)
                            <span class="font-mono font-semibold text-amber-800">{{ Montant::format($montantRestant) }}</span>
                        @else
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700"><i data-lucide="circle-check" class="h-3.5 w-3.5"></i>Payé</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap text-xs">
                        <p class="text-slate-500">{{ $abonnement?->date_debut?->format('d/m/Y') }}</p>
                        <p @class(['font-medium', 'text-red-600' => $abonnement?->estExpire(), 'text-slate-700' => !$abonnement?->estExpire()])>→ {{ $abonnement?->date_expiration?->format('d/m/Y') }}</p>
                    </td>
                    <td>
                        <x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge>
                        <p class="mt-1 font-mono text-xs text-slate-500">{{ Montant::format($paiement->montant) }} FCFA</p>
                    </td>
                    <td class="whitespace-nowrap text-xs">
                        <p class="text-slate-700">{{ $paiement->date_paiement?->format('d/m/Y') }}</p>
                        <p class="text-slate-500">{{ $modes[$paiement->mode_paiement] ?? ucfirst(str_replace('_', ' ', $paiement->mode_paiement)) }}</p>
                    </td>
                    <td class="whitespace-nowrap font-mono text-xs text-slate-600">{{ $paiement->reference ?? 'N/A' }}</td>
                    <td>
                        <div class="flex justify-end gap-1">
                            <a href="{{ route('admin.paiements.show', $paiement) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir" aria-label="Voir le paiement">
                                <i data-lucide="eye" class="h-4 w-4"></i>
                            </a>
                            <a href="{{ route('admin.paiements.edit', $paiement) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Modifier" aria-label="Modifier le paiement">
                                <i data-lucide="pencil" class="h-4 w-4"></i>
                            </a>
                            @if ($paiement->statut === 'en_attente')
                                <form method="POST" action="{{ route('admin.paiements.confirmer', $paiement) }}" onsubmit="return confirm('Confirmer ce paiement ?');">
                                    @csrf
                                    <button type="submit" class="grid h-8 w-8 place-items-center rounded-lg text-emerald-700 hover:bg-emerald-50" title="Confirmer" aria-label="Confirmer le paiement">
                                        <i data-lucide="check" class="h-4 w-4"></i>
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.paiements.refuser', $paiement) }}" onsubmit="return confirm('Refuser ce paiement ?');">
                                    @csrf
                                    <button type="submit" class="grid h-8 w-8 place-items-center rounded-lg text-red-600 hover:bg-red-50" title="Refuser" aria-label="Refuser le paiement">
                                        <i data-lucide="x" class="h-4 w-4"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <div class="mt-4">{{ $paiements->withQueryString()->links('pagination::tailwind') }}</div>
    @else
        <x-ui.card class="mt-6">
            <x-ui.empty-state icon="receipt" title="Aucun paiement trouvé">
                @if ($filtresActifs)
                    Aucun paiement ne correspond à ces filtres.
                @endif
            </x-ui.empty-state>
        </x-ui.card>
    @endif

    {{-- Ajout d'un paiement : rouverte automatiquement si le serveur a refusé la saisie --}}
    <x-ui.modal name="ajouter-paiement" title="Ajouter un paiement d'abonnement" max-width="max-w-2xl" :show="$erreurAjout">
        <form id="add-payment-form" method="POST" action="{{ route('admin.paiements.store') }}">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-ui.select name="boutique_id" label="Boutique *" required onchange="handleBoutiqueChange(this.value)">
                        <option value="">Sélectionner une boutique</option>
                        @foreach ($boutiques as $boutique)
                            <option value="{{ $boutique->id }}" @selected(old('boutique_id') == $boutique->id)>{{ $boutique->nom }}@if ($boutique->owner) — {{ $boutique->owner->name }}@endif</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div class="sm:col-span-2">
                    <div id="boutique-summary" class="flex items-start gap-2 rounded-xl bg-primary-50 px-3.5 py-3 text-sm text-primary-800">
                        Sélectionnez une boutique pour voir les informations de son abonnement.
                    </div>
                </div>
                <x-ui.select name="type_abonnement" label="Type d'abonnement *" required>
                    <option value="">Choisir un type</option>
                    @foreach ($types as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected(old('type_abonnement') === $valeur)>{{ $libelle }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input type="number" step="0.01" min="0" name="montant" label="Montant (FCFA) *" :value="old('montant')" placeholder="0" required />
                <x-ui.select name="mode_paiement" label="Mode de paiement *" required>
                    @foreach ($modes as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected(old('mode_paiement') === $valeur)>{{ $libelle }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input type="date" name="date_paiement" label="Date de paiement *" :value="old('date_paiement', now()->format('Y-m-d'))" required />
                <div>
                    <x-ui.label for="date_echeance_display">Date d'échéance</x-ui.label>
                    <input type="text" id="date_echeance_display" readonly placeholder="Calcul automatique"
                        class="block w-full rounded-xl border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-700 shadow-sm">
                    <input type="hidden" name="date_echeance" id="date_echeance" value="{{ old('date_echeance') }}">
                    <x-ui.field-error name="date_echeance" />
                    <p class="mt-1.5 text-xs text-slate-500">Calculée automatiquement selon le type d'abonnement.</p>
                </div>
                <x-ui.input name="reference" label="Référence" :value="old('reference')" placeholder="Auto-générée si vide" />
                <div class="sm:col-span-2">
                    <x-ui.textarea name="notes" label="Notes" :value="old('notes')" placeholder="Notes supplémentaires (optionnel)" />
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'ajouter-paiement')">Annuler</x-ui.button>
                <x-ui.button type="submit" icon="save">Enregistrer le paiement</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
@endsection

@push('scripts')
    <script>
        const boutiquesData = @json($boutiquesData);
        const typeDurations = {
            mensuel: 1,
            trimestriel: 3,
            semestriel: 6,
            annuel: 12,
        };
        const summaryTones = {
            info: 'flex items-start gap-2 rounded-xl bg-primary-50 px-3.5 py-3 text-sm text-primary-800',
            warning: 'flex items-start gap-2 rounded-xl bg-amber-50 px-3.5 py-3 text-sm text-amber-900',
            success: 'flex items-start gap-2 rounded-xl bg-emerald-50 px-3.5 py-3 text-sm text-emerald-800',
        };

        // Sécurité : échapper les données utilisateur avant insertion via innerHTML
        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[c]));

        function handleBoutiqueChange(boutiqueId) {
            const summary = document.getElementById('boutique-summary');
            const typeSelect = document.getElementById('type_abonnement');
            const montantInput = document.getElementById('montant');

            typeSelect.value = '';
            montantInput.value = '';

            if (!boutiqueId || !boutiquesData[boutiqueId]) {
                summary.className = summaryTones.info;
                summary.textContent = 'Sélectionnez une boutique pour voir les informations de son abonnement.';
                updateEcheance();
                return;
            }

            const data = boutiquesData[boutiqueId];

            if (!data.owner_id) {
                summary.className = summaryTones.warning;
                summary.textContent = 'Aucun administrateur associé à cette boutique. Veuillez en assigner un.';
                return;
            }

            let content =
                `<div><strong>Boutique gérée par :</strong> ${esc(data.owner_name)} (${esc(data.owner_email ?? 'Email indisponible')})<br>`;

            if (data.current_type) {
                content +=
                    `<strong>Abonnement actuel :</strong> ${esc(data.current_type)} (expire le ${esc(data.current_expiration ?? 'N/A')})</div>`;
                summary.className = summaryTones.success;
                typeSelect.value = data.current_type;
                montantInput.value = data.current_amount ?? '';
            } else {
                content += `<strong>Abonnement actuel :</strong> Aucun (nouvelle souscription)</div>`;
                summary.className = summaryTones.info;
            }

            summary.innerHTML = content;
            updateEcheance();
        }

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

        function generateReference() {
            const randomPart = Math.random().toString(36).substring(2, 7).toUpperCase();
            return `ABO-${new Date().toISOString().slice(0, 10).replace(/-/g, '')}-${randomPart}`;
        }

        document.getElementById('type_abonnement').addEventListener('change', updateEcheance);
        document.getElementById('date_paiement').addEventListener('change', updateEcheance);

        // Référence pré-remplie à l'ouverture de la fenêtre (remplace l'événement Bootstrap shown.bs.modal)
        window.addEventListener('open-modal', (event) => {
            if (event.detail !== 'ajouter-paiement') return;
            const referenceInput = document.getElementById('reference');
            if (!referenceInput.value) {
                referenceInput.value = generateReference();
            }
        });
    </script>
@endpush
