@extends('layouts.tw.app')

@php
    use App\Support\LibellesVente;
    use App\Support\Montant;

    $u = auth()->user();
    $avecBoutique = $u->isSuperAdmin();
    // Même règle que VenteController (modification / suppression) : super admin ou propriétaire de la boutique
    $peutGerer = fn ($vente) => $u->isSuperAdmin() || ($u->isOwner() && (int) $vente->boutique_id === (int) $u->boutique_id);
    $filtresActifs = request()->hasAny(['recherche', 'date_debut', 'date_fin', 'mode_paiement']) || request()->boolean('a_verifier');
    $filtreAVerifier = request()->boolean('a_verifier');
    $chipsVerif = [
        ['label' => 'Toutes', 'href' => route('ventes.index', request()->except(['a_verifier', 'page'])), 'active' => !$filtreAVerifier],
        ['label' => 'À vérifier', 'href' => route('ventes.index', array_merge(request()->except('page'), ['a_verifier' => 1])), 'active' => $filtreAVerifier, 'count' => $nbAVerifier],
    ];
@endphp

@section('title', 'Ventes')

@section('content')
    <div x-data="{ cible: { numero: '', url: '' } }">
        {{-- « Nouvelle vente » est déjà dans la barre du haut --}}
        <x-ui.page-header title="Historique des ventes" subtitle="Toutes les ventes de la boutique, leurs paiements et leurs soldes." />

        {{-- Chiffres clés (selon les filtres) --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <x-ui.stat label="Ventes" :value="Montant::format($stats['total_ventes'])" icon="receipt" hint="Selon les filtres appliqués" />
            <x-ui.stat label="Chiffre d'affaires" :value="Montant::format($stats['chiffre_affaires'])" unit="FCFA" icon="trending-up" tone="success" />
            <x-ui.stat label="Espèces" :value="Montant::format($stats['ventes_especes'])" unit="FCFA" icon="banknote" tone="warning" hint="Montants encaissés" />
            <x-ui.stat label="Mobile Money & carte" :value="Montant::format($stats['ventes_mobile'] + $stats['ventes_carte'])" unit="FCFA" icon="smartphone" hint="Montants encaissés" />
        </div>

        {{-- Filtres --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
            <form method="GET" action="{{ route('ventes.index') }}" class="grid gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_170px_170px_190px_auto]">
                <div class="relative md:col-span-2 xl:col-span-1">
                    <i data-lucide="receipt" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="recherche" value="{{ request('recherche') }}" placeholder="N° de vente, client, vendeur…" aria-label="Recherche"
                        class="block w-full rounded-xl border-slate-300 py-2.5 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                </div>
                <input type="date" name="date_debut" value="{{ request('date_debut') }}" aria-label="Du"
                    class="block w-full rounded-xl border-slate-300 py-2.5 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                <input type="date" name="date_fin" value="{{ request('date_fin') }}" aria-label="Au"
                    class="block w-full rounded-xl border-slate-300 py-2.5 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                <select name="mode_paiement" aria-label="Mode de paiement" class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                    <option value="">Tous les modes</option>
                    <option value="especes" @selected(request('mode_paiement') === 'especes')>Espèces</option>
                    <option value="mobile_money" @selected(request('mode_paiement') === 'mobile_money')>Mobile Money</option>
                    <option value="carte" @selected(request('mode_paiement') === 'carte')>Carte</option>
                </select>
                @if ($filtreAVerifier)
                    <input type="hidden" name="a_verifier" value="1">
                @endif
                <div class="flex gap-2">
                    <x-ui.button type="submit" class="flex-1 xl:flex-none">Filtrer</x-ui.button>
                    @if ($filtresActifs)
                        <x-ui.button :href="route('ventes.index')" variant="ghost">Effacer</x-ui.button>
                    @endif
                </div>
            </form>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Raccourcis</span>
                <x-ui.filter-chips :chips="$chipsVerif" />
            </div>
        </div>

        @if ($ventes->count())
            <x-ui.table class="mt-6">
                <x-slot:head>
                    <th>Vente</th>
                    <th>Client</th>
                    <th>Vendeur</th>
                    <th class="!text-right">Total</th>
                    <th>Paiement</th>
                    <th>Statut</th>
                    @if ($avecBoutique)<th>Boutique</th>@endif
                    <th class="!text-right">Actions</th>
                </x-slot:head>

                @foreach ($ventes as $vente)
                    @php
                        [$libelle, $ton] = LibellesVente::statut($vente);
                        $reste = LibellesVente::resteDu($vente);
                        $modes = $vente->paiements->groupBy('mode_paiement');
                        $nbArticles = $vente->venteDetails->sum('quantite');
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('ventes.show', $vente) }}" class="whitespace-nowrap font-mono text-sm font-semibold text-slate-900 hover:text-primary-700">{{ $vente->numero_vente }}</a>
                            <p class="whitespace-nowrap text-xs text-slate-500">{{ $vente->created_at->format('d/m/Y · H:i') }} · {{ $nbArticles }} article(s)</p>
                        </td>
                        <td>
                            @if ($vente->client)
                                <p class="max-w-[12rem] truncate font-medium text-slate-900" title="{{ $vente->client->nom_complet }}">{{ $vente->client->nom_complet }}</p>
                            @else
                                <span class="text-slate-500">Anonyme</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-slate-600">{{ $vente->user->name ?? '—' }}</td>
                        <td class="whitespace-nowrap text-right">
                            <p class="font-mono font-semibold text-slate-900">{{ Montant::format($vente->total_final) }}</p>
                            @if ($vente->remise > 0)
                                <p class="font-mono text-xs text-slate-500">remise −{{ Montant::format($vente->remise) }}</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            @if ($modes->count() > 1)
                                <x-ui.badge>Mixte</x-ui.badge>
                                <p class="mt-1 text-xs text-slate-500">{{ $modes->keys()->map(fn ($m) => LibellesVente::mode($m))->join(' + ') }}</p>
                            @else
                                <span class="text-sm text-slate-700">{{ LibellesVente::mode($modes->keys()->first() ?? $vente->mode_paiement) }}</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge>
                            @if ($vente->a_verifier)
                                <x-ui.badge tone="warning" class="mt-1">À vérifier</x-ui.badge>
                            @endif
                            @if ($reste > 0)
                                <p class="mt-1 font-mono text-xs font-semibold text-amber-800">Reste {{ Montant::format($reste) }}</p>
                            @endif
                        </td>
                        @if ($avecBoutique)
                            <td class="whitespace-nowrap text-slate-600">{{ $vente->boutique->nom ?? '—' }}</td>
                        @endif
                        <td>
                            <div class="flex items-center justify-end gap-1">
                                <a href="{{ route('ventes.show', $vente) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir" aria-label="Voir la vente {{ $vente->numero_vente }}">
                                    <i data-lucide="file-text" class="h-4 w-4"></i>
                                </a>
                                <x-ui.dropdown width="w-48">
                                    <x-slot:trigger>
                                        <button type="button" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Imprimer" aria-label="Imprimer la vente {{ $vente->numero_vente }}">
                                            <i data-lucide="receipt" class="h-4 w-4"></i>
                                        </button>
                                    </x-slot:trigger>
                                    <x-slot:content>
                                        <a href="{{ route('ventes.imprimer', $vente) }}" target="_blank" rel="noopener" class="block rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Ticket simple</a>
                                        <a href="{{ route('ventes.imprimer', ['vente' => $vente, 'type' => 'professionnelle']) }}" target="_blank" rel="noopener" class="block rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Facture pro</a>
                                    </x-slot:content>
                                </x-ui.dropdown>
                                @if ($peutGerer($vente))
                                    <a href="{{ route('ventes.edit', $vente) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Modifier" aria-label="Modifier la vente {{ $vente->numero_vente }}">
                                        <i data-lucide="settings" class="h-4 w-4"></i>
                                    </a>
                                    <button type="button" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600" title="Supprimer" aria-label="Supprimer la vente {{ $vente->numero_vente }}"
                                        x-on:click="cible = { numero: @js($vente->numero_vente), url: @js(route('ventes.destroy', $vente)) }; $dispatch('open-modal', 'supprimer-vente')">
                                        <i data-lucide="x" class="h-4 w-4"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $ventes->withQueryString()->links('pagination::tailwind') }}</div>
        @else
            <x-ui.card class="mt-6">
                <x-ui.empty-state icon="receipt" title="Aucune vente">
                    {{ $filtresActifs ? 'Aucune vente ne correspond à ces filtres.' : 'Les ventes enregistrées apparaîtront ici.' }}
                </x-ui.empty-state>
            </x-ui.card>
        @endif

        @if ($u->isSuperAdmin() || $u->isOwner())
        <x-ui.modal name="supprimer-vente" title="Supprimer la vente">
            <p class="text-sm text-slate-600">La vente <span class="font-mono font-semibold text-slate-900" x-text="cible.numero"></span> sera supprimée et le stock des produits sera restauré.</p>
            <form method="POST" :action="cible.url" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-vente')">Annuler</x-ui.button>
                <x-ui.button type="submit" variant="danger">Supprimer</x-ui.button>
            </form>
        </x-ui.modal>
        @endif
    </div>
@endsection
