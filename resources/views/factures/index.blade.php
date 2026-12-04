@extends('layouts.tw.app')

@php
    use App\Support\LibellesVente;
    use App\Support\Montant;

    $u = auth()->user();
    // Même règle que VenteController (modification / suppression) : super admin ou propriétaire de la boutique
    $peutGerer = fn ($vente) => $u->isSuperAdmin() || ($u->isOwner() && (int) $vente->boutique_id === (int) $u->boutique_id);
    // Le filtre boutique n'a de sens que pour le super admin (les autres ne voient que leur boutique)
    $filtreBoutique = $u->isSuperAdmin() && $boutiques->count() > 0;
    $filtresActifs = request()->hasAny(['date_debut', 'date_fin', 'numero_vente', 'client', 'mode_paiement', 'statut_paiement', 'boutique_id']);
    $ca = (float) $stats['chiffre_affaires'];
    $part = fn ($montant) => $ca > 0 ? number_format((float) $montant / $ca * 100, 1, ',', ' ') . ' % du CA' : null;
    $champ = 'block w-full rounded-xl border-slate-300 py-2.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
@endphp

@section('title', 'Récapitulatif des ventes')

@section('content')
    <div x-data="{ cible: { numero: '', url: '' } }">
        <x-ui.page-header title="Récapitulatif des ventes" subtitle="Recherche et analyse des ventes par période (dernier mois par défaut)." />

        {{-- Filtres --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <form method="GET" action="{{ route('factures.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <x-ui.label for="date_debut">Date de début <span class="text-red-600">*</span></x-ui.label>
                    <input type="date" id="date_debut" name="date_debut" value="{{ request('date_debut') }}" required class="{{ $champ }}">
                </div>
                <div>
                    <x-ui.label for="date_fin">Date de fin <span class="text-red-600">*</span></x-ui.label>
                    <input type="date" id="date_fin" name="date_fin" value="{{ request('date_fin') }}" required class="{{ $champ }}">
                </div>
                <div>
                    <x-ui.label for="numero_vente">Numéro de vente</x-ui.label>
                    <input type="text" id="numero_vente" name="numero_vente" value="{{ request('numero_vente') }}" placeholder="V-20251029-0001" class="{{ $champ }} px-3.5">
                </div>
                <div>
                    <x-ui.label for="client">Client</x-ui.label>
                    <input type="text" id="client" name="client" value="{{ request('client') }}" placeholder="Nom du client" class="{{ $champ }} px-3.5">
                </div>
                <div>
                    <x-ui.label for="mode_paiement">Mode de paiement</x-ui.label>
                    <select id="mode_paiement" name="mode_paiement" class="{{ $champ }} pl-3.5 pr-9">
                        <option value="">Tous</option>
                        <option value="especes" @selected(request('mode_paiement') === 'especes')>Espèces</option>
                        <option value="mobile_money" @selected(request('mode_paiement') === 'mobile_money')>Mobile Money</option>
                        <option value="carte" @selected(request('mode_paiement') === 'carte')>Carte</option>
                    </select>
                </div>
                <div>
                    <x-ui.label for="statut_paiement">Statut du paiement</x-ui.label>
                    <select id="statut_paiement" name="statut_paiement" class="{{ $champ }} pl-3.5 pr-9">
                        <option value="">Tous</option>
                        <option value="complet" @selected(request('statut_paiement') === 'complet')>Soldé</option>
                        <option value="partiel" @selected(request('statut_paiement') === 'partiel')>Partiel</option>
                        <option value="impaye" @selected(request('statut_paiement') === 'impaye')>Impayé</option>
                    </select>
                </div>
                @if ($filtreBoutique)
                    <div>
                        <x-ui.label for="boutique_id">Boutique</x-ui.label>
                        <select id="boutique_id" name="boutique_id" class="{{ $champ }} pl-3.5 pr-9">
                            <option value="">Toutes les boutiques</option>
                            @foreach ($boutiques as $boutique)
                                <option value="{{ $boutique->id }}" @selected((string) request('boutique_id') === (string) $boutique->id)>{{ $boutique->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="flex items-end gap-2">
                    <x-ui.button type="submit" icon="search" class="flex-1 lg:flex-none">Rechercher</x-ui.button>
                    @if ($filtresActifs)
                        <x-ui.button :href="route('factures.index')" variant="ghost">Réinitialiser</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        {{-- Chiffres clés --}}
        <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <x-ui.stat label="Total ventes" :value="Montant::format($stats['total_ventes'])" icon="shopping-cart" hint="Selon les filtres appliqués" />
            <x-ui.stat label="Chiffre d'affaires" :value="Montant::format($stats['chiffre_affaires'])" unit="FCFA" icon="trending-up" tone="success" />
            <x-ui.stat label="Panier moyen" :value="Montant::format($stats['moyenne_vente'])" unit="FCFA" icon="chart-column" />
            <x-ui.stat label="Produits vendus" :value="Montant::format($stats['produits_vendus'])" icon="package" tone="warning" />
        </div>

        {{-- Répartition par mode et par statut --}}
        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <x-ui.card title="Par mode de paiement">
                <dl class="space-y-3 text-sm">
                    @foreach ([['Espèces', 'banknote', $stats['especes']], ['Mobile Money', 'smartphone', $stats['mobile_money']], ['Carte', 'credit-card', $stats['carte']]] as [$libelleMode, $iconeMode, $montantMode])
                        <div class="flex items-center gap-3">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-600"><i data-lucide="{{ $iconeMode }}" class="h-4 w-4"></i></span>
                            <dt class="flex-1 text-slate-600">{{ $libelleMode }}</dt>
                            <dd class="text-right">
                                <p class="font-mono font-semibold text-slate-900">{{ Montant::format($montantMode) }} <span class="font-sans text-xs font-medium text-slate-500">FCFA</span></p>
                                @if ($part($montantMode))<p class="text-xs text-slate-500">{{ $part($montantMode) }}</p>@endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.card>
            <x-ui.card title="Par statut de paiement">
                <dl class="space-y-3 text-sm">
                    @foreach ([['Ventes soldées', 'success', $stats['soldes']], ['Paiements partiels', 'warning', $stats['partiels']], ['Ventes impayées', 'danger', $stats['impayes']]] as [$libelleStatut, $tonStatut, $montantStatut])
                        <div class="flex items-center gap-3">
                            <dt class="flex-1"><x-ui.badge :tone="$tonStatut" dot>{{ $libelleStatut }}</x-ui.badge></dt>
                            <dd class="text-right">
                                <p class="font-mono font-semibold text-slate-900">{{ Montant::format($montantStatut) }} <span class="font-sans text-xs font-medium text-slate-500">FCFA</span></p>
                                @if ($part($montantStatut))<p class="text-xs text-slate-500">{{ $part($montantStatut) }}</p>@endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.card>
        </div>

        {{-- Liste --}}
        <h2 class="mt-8 text-sm font-semibold text-slate-900">Liste des ventes <span class="font-mono text-slate-500">({{ $ventes->total() }})</span></h2>
        @if ($ventes->count())
            <x-ui.table class="mt-3">
                <x-slot:head>
                    <th>Vente</th>
                    <th>Client</th>
                    <th>Vendeur</th>
                    <th class="!text-right">Total</th>
                    <th>Paiement</th>
                    <th>Statut</th>
                    <th class="!text-right">Actions</th>
                </x-slot:head>

                @foreach ($ventes as $vente)
                    @php
                        [$libelle, $ton] = LibellesVente::statut($vente);
                        $reste = LibellesVente::resteDu($vente);
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('ventes.show', $vente) }}" class="whitespace-nowrap font-mono text-sm font-semibold text-slate-900 hover:text-primary-700">{{ $vente->numero_vente }}</a>
                            <p class="whitespace-nowrap text-xs text-slate-500">{{ $vente->created_at->format('d/m/Y · H:i') }}</p>
                        </td>
                        <td>
                            @if ($vente->client)
                                <p class="max-w-[12rem] truncate font-medium text-slate-900" title="{{ $vente->client->nom_complet }}">{{ $vente->client->nom_complet }}</p>
                            @else
                                <span class="text-slate-500">Anonyme</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-slate-600">{{ $vente->user->name ?? '—' }}</td>
                        <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($vente->total_final) }}</td>
                        <td class="whitespace-nowrap text-slate-700">{{ LibellesVente::mode($vente->mode_paiement) }}</td>
                        <td class="whitespace-nowrap">
                            <x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge>
                            @if ($reste > 0 && $vente->statut_paiement !== 'impaye')
                                <p class="mt-1 font-mono text-xs font-semibold text-amber-800">Reste {{ Montant::format($reste) }}</p>
                            @endif
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-1">
                                <a href="{{ route('ventes.show', $vente) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir" aria-label="Voir la vente {{ $vente->numero_vente }}">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </a>
                                @if ($vente->facture)
                                    <a href="{{ route('factures.show', $vente->facture) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Facture" aria-label="Facture {{ $vente->facture->numero_facture }}">
                                        <i data-lucide="file-text" class="h-4 w-4"></i>
                                    </a>
                                @endif
                                <a href="{{ route('ventes.imprimer', $vente) }}" target="_blank" rel="noopener" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Imprimer" aria-label="Imprimer la vente {{ $vente->numero_vente }}">
                                    <i data-lucide="printer" class="h-4 w-4"></i>
                                </a>
                                @if ($peutGerer($vente))
                                    <a href="{{ route('ventes.edit', $vente) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Modifier" aria-label="Modifier la vente {{ $vente->numero_vente }}">
                                        <i data-lucide="pencil" class="h-4 w-4"></i>
                                    </a>
                                    <button type="button" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600" title="Supprimer" aria-label="Supprimer la vente {{ $vente->numero_vente }}"
                                        x-on:click="cible = { numero: @js($vente->numero_vente), url: @js(route('ventes.destroy', $vente)) }; $dispatch('open-modal', 'supprimer-vente')">
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $ventes->withQueryString()->links('pagination::tailwind') }}</div>
        @else
            <x-ui.card class="mt-3">
                <x-ui.empty-state icon="inbox" title="Aucune vente trouvée">
                    Aucune vente ne correspond à vos critères de recherche.
                </x-ui.empty-state>
                <div class="flex justify-center pb-4">
                    <x-ui.button :href="route('ventes.pos')" icon="shopping-cart">Nouvelle vente</x-ui.button>
                </div>
            </x-ui.card>
        @endif

        @if ($u->isSuperAdmin() || $u->isOwner())
            <x-ui.modal name="supprimer-vente" title="Supprimer la vente">
                <p class="text-sm text-slate-600">La vente <span class="font-mono font-semibold text-slate-900" x-text="cible.numero"></span> sera définitivement supprimée. Le stock des produits sera restauré automatiquement.</p>
                <form method="POST" :action="cible.url" class="mt-5 flex justify-end gap-2">
                    @csrf
                    @method('DELETE')
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-vente')">Annuler</x-ui.button>
                    <x-ui.button type="submit" variant="danger">Supprimer définitivement</x-ui.button>
                </form>
            </x-ui.modal>
        @endif
    </div>
@endsection
