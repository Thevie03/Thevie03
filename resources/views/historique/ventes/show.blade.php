@extends('layouts.tw.app')

@php
    use App\Support\LibellesVente;
    use App\Support\Montant;

    $estModification = $historique->type_action === 'modification';
    $avant = is_array($historique->donnees_avant) ? $historique->donnees_avant : [];
    $apres = is_array($historique->donnees_apres) ? $historique->donnees_apres : [];
    $produitsAvant = is_array($avant['produits'] ?? null) ? $avant['produits'] : [];
    $produitsModifies = is_array($historique->produits_modifies) ? $historique->produits_modifies : [];
    $statuts = ['complet' => 'Soldé', 'partiel' => 'Partiel', 'impaye' => 'Impayé'];
    $statutLibelle = fn ($s) => $s ? ($statuts[$s] ?? ucfirst($s)) : '—';
@endphp

@section('title', 'Détail de l\'action ' . $historique->numero_vente)

@section('content')
    <div class="mb-6">
        <a href="{{ route('historique.ventes.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-slate-500 hover:text-slate-900">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Historique des modifications
        </a>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]">
                {{ $estModification ? 'Modification' : 'Suppression' }} de la vente <span class="font-mono">{{ $historique->numero_vente }}</span>
            </h1>
            @if ($estModification)
                <x-ui.badge tone="warning" dot>Modification</x-ui.badge>
            @else
                <x-ui.badge tone="danger" dot>Suppression</x-ui.badge>
            @endif
        </div>
        <p class="mt-1 text-sm text-slate-500">Le {{ $historique->created_at->format('d/m/Y à H:i:s') }}</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-[320px_minmax(0,1fr)]">
        {{-- Informations générales --}}
        <x-ui.card title="Informations générales" class="self-start">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Numéro de vente</dt><dd class="font-mono font-semibold text-slate-900">{{ $historique->numero_vente }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Date et heure</dt><dd class="text-right font-medium text-slate-900">{{ $historique->created_at->format('d/m/Y H:i:s') }}</dd></div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Auteur</dt>
                    <dd class="min-w-0 text-right">
                        <p class="font-medium text-slate-900">{{ $historique->user?->name ?? 'Utilisateur supprimé' }}</p>
                        @if ($historique->user?->email)<p class="break-all text-xs text-slate-500">{{ $historique->user->email }}</p>@endif
                    </dd>
                </div>
                @if ($historique->boutique)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Boutique</dt><dd class="text-right font-medium text-slate-900">{{ $historique->boutique->nom }}</dd></div>
                @endif
                @if ($estModification && $historique->vente)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Vente actuelle</dt><dd><a href="{{ route('ventes.show', $historique->vente) }}" class="font-medium text-primary-700 hover:underline">Ouvrir</a></dd></div>
                @endif
            </dl>
            @if ($historique->changements)
                <div class="mt-4 border-t border-slate-100 pt-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Résumé des changements</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $historique->changements }}</p>
                </div>
            @endif
            @if ($historique->motif)
                <div class="mt-4 border-t border-slate-100 pt-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Motif</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $historique->motif }}</p>
                </div>
            @endif
        </x-ui.card>

        <div class="min-w-0 space-y-6">
            @if ($estModification)
                {{-- Comparaison avant / après --}}
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ([['Avant modification', $avant, 'border-t-red-400'], ['Après modification', $apres, 'border-t-emerald-500']] as [$titre, $donnees, $bordure])
                        <x-ui.card :title="$titre" class="border-t-4 {{ $bordure }}">
                            @if ($donnees)
                                <dl class="space-y-3 text-sm">
                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Client</dt><dd class="text-right font-medium text-slate-900">{{ $donnees['client_nom'] ?? 'Anonyme' }}</dd></div>
                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Total</dt><dd class="font-mono font-semibold text-slate-900">{{ Montant::format($donnees['total_final'] ?? 0) }} FCFA</dd></div>
                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Remise</dt><dd class="font-mono text-slate-700">{{ Montant::format($donnees['remise'] ?? 0) }} FCFA</dd></div>
                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Mode de paiement</dt><dd><x-ui.badge>{{ LibellesVente::mode($donnees['mode_paiement'] ?? null) }}</x-ui.badge></dd></div>
                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Statut</dt><dd><x-ui.badge>{{ $statutLibelle($donnees['statut_paiement'] ?? null) }}</x-ui.badge></dd></div>
                                </dl>
                                @if ($titre === 'Avant modification' && count($produitsAvant))
                                    <div class="mt-4 border-t border-slate-100 pt-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Produits</p>
                                        <ul class="mt-2 space-y-1 text-xs text-slate-600">
                                            @foreach ($produitsAvant as $produit)
                                                <li>{{ $produit['produit_nom'] ?? '—' }} · Qté {{ $produit['quantite'] ?? 0 }} · <span class="font-mono">{{ Montant::format($produit['prix_unitaire'] ?? 0) }}</span> FCFA</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            @else
                                <p class="text-sm text-slate-500">Aucune donnée enregistrée.</p>
                            @endif
                        </x-ui.card>
                    @endforeach
                </div>

                @if (count($produitsModifies))
                    <x-ui.card title="Produits modifiés" :padding="false">
                        <x-ui.table class="!rounded-none !border-0">
                            <x-slot:head>
                                <th>Produit</th>
                                <th>Quantité</th>
                                <th>Prix unitaire</th>
                                <th>Sous-total</th>
                            </x-slot:head>
                            @foreach ($produitsModifies as $produit)
                                <tr>
                                    <td class="font-semibold text-slate-900">{{ $produit['produit_nom'] ?? '—' }}</td>
                                    <td class="whitespace-nowrap font-mono">
                                        <span class="text-red-600">{{ $produit['ancienne_quantite'] ?? 0 }}</span> → <span class="text-emerald-700">{{ $produit['nouvelle_quantite'] ?? 0 }}</span>
                                    </td>
                                    <td class="whitespace-nowrap font-mono">
                                        <span class="text-red-600">{{ Montant::format($produit['ancien_prix'] ?? 0) }}</span> → <span class="text-emerald-700">{{ Montant::format($produit['nouveau_prix'] ?? 0) }}</span>
                                    </td>
                                    <td class="whitespace-nowrap font-mono">
                                        <span class="text-red-600">{{ Montant::format($produit['ancien_sous_total'] ?? 0) }}</span> → <span class="text-emerald-700">{{ Montant::format($produit['nouveau_sous_total'] ?? 0) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </x-ui.table>
                    </x-ui.card>
                @endif
            @else
                {{-- Vente supprimée --}}
                <x-ui.card title="Détails de la vente supprimée" class="border-t-4 border-t-red-400">
                    @if ($avant)
                        <dl class="grid gap-4 text-sm sm:grid-cols-2">
                            <div><dt class="text-slate-500">Client</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $avant['client_nom'] ?? 'Anonyme' }}</dd></div>
                            <div><dt class="text-slate-500">Statut</dt><dd class="mt-0.5"><x-ui.badge>{{ $statutLibelle($avant['statut_paiement'] ?? null) }}</x-ui.badge></dd></div>
                            <div><dt class="text-slate-500">Total</dt><dd class="mt-0.5 font-mono font-semibold text-slate-900">{{ Montant::format($avant['total_final'] ?? 0) }} FCFA</dd></div>
                            <div><dt class="text-slate-500">Montant payé</dt><dd class="mt-0.5 font-mono text-slate-900">{{ Montant::format($avant['montant_paye'] ?? 0) }} FCFA</dd></div>
                            <div><dt class="text-slate-500">Mode de paiement</dt><dd class="mt-0.5"><x-ui.badge>{{ LibellesVente::mode($avant['mode_paiement'] ?? null) }}</x-ui.badge></dd></div>
                            <div><dt class="text-slate-500">Solde restant</dt><dd class="mt-0.5 font-mono text-slate-900">{{ Montant::format($avant['solde_restant'] ?? 0) }} FCFA</dd></div>
                        </dl>
                    @else
                        <p class="text-sm text-slate-500">Aucune donnée enregistrée.</p>
                    @endif
                </x-ui.card>

                @if (count($produitsAvant))
                    <x-ui.card title="Articles vendus" :padding="false">
                        <x-ui.table class="!rounded-none !border-0">
                            <x-slot:head>
                                <th>Produit</th>
                                <th class="!text-right">Qté</th>
                                <th class="!text-right">Prix unitaire</th>
                                <th class="!text-right">Sous-total</th>
                            </x-slot:head>
                            @foreach ($produitsAvant as $produit)
                                <tr>
                                    <td class="font-semibold text-slate-900">{{ $produit['produit_nom'] ?? '—' }}</td>
                                    <td class="text-right font-mono">{{ $produit['quantite'] ?? 0 }}</td>
                                    <td class="whitespace-nowrap text-right font-mono">{{ Montant::format($produit['prix_unitaire'] ?? 0) }}</td>
                                    <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($produit['sous_total'] ?? 0) }}</td>
                                </tr>
                            @endforeach
                        </x-ui.table>
                    </x-ui.card>
                @endif
            @endif
        </div>
    </div>
@endsection
