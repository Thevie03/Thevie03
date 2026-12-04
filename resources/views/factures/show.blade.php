@extends('layouts.tw.app')

@php
    use App\Support\LibellesVente;
    use App\Support\Montant;

    $u = auth()->user();
    $vente = $facture->vente;
    // Même règle que FactureController::verifierAccesFacture($facture, true) (l'appartenance à la boutique est déjà vérifiée)
    $peutGerer = $u->isSuperAdmin() || $u->isOwner();

    $details = $vente?->details ?? collect();
    $sousTotal = $details->sum('sous_total');
    [$libelle, $ton] = $vente ? LibellesVente::statut($vente) : ['—', 'neutral'];
@endphp

@section('title', 'Facture ' . $facture->numero_facture)

@section('content')
    {{-- En-tête --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <a href="{{ route('factures.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-slate-500 hover:text-slate-900">
                <i data-lucide="arrow-left" class="h-4 w-4"></i> Récapitulatif des ventes
            </a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="font-mono text-2xl font-semibold tracking-tight text-slate-900">{{ $facture->numero_facture }}</h1>
                <x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge>
            </div>
            <p class="mt-1 text-sm text-slate-500">Facture du {{ $facture->created_at->format('d/m/Y à H:i') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button :href="route('factures.afficher', $facture)" variant="secondary" icon="external-link" target="_blank" rel="noopener">Afficher le PDF</x-ui.button>
            <x-ui.button :href="route('factures.telecharger', $facture)" icon="download">Télécharger</x-ui.button>
            <x-ui.button variant="ghost" icon="printer" onclick="window.print()">Imprimer</x-ui.button>
            @if ($peutGerer)
                <x-ui.button :href="route('factures.edit', $facture)" variant="secondary" icon="pencil">Modifier</x-ui.button>
                <x-ui.button variant="ghost" class="!text-red-600 hover:!bg-red-50" icon="trash-2" x-on:click="$dispatch('open-modal', 'supprimer-facture')">Supprimer</x-ui.button>
            @endif
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
        <div class="min-w-0 space-y-6">
            {{-- Informations --}}
            <x-ui.card title="Informations de la facture">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Numéro de facture</dt><dd class="mt-0.5 font-mono font-semibold text-slate-900">{{ $facture->numero_facture }}</dd></div>
                    <div><dt class="text-slate-500">Vente</dt><dd class="mt-0.5">
                        @if ($vente)
                            <a href="{{ route('ventes.show', $vente) }}" class="font-mono font-semibold text-primary-700 hover:underline">{{ $vente->numero_vente }}</a>
                        @else
                            —
                        @endif
                    </dd></div>
                    <div><dt class="text-slate-500">Date de vente</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $vente?->created_at?->format('d/m/Y à H:i') ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Boutique</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $vente?->boutique?->nom ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Vendeur</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $vente?->user?->name ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Mode de paiement</dt><dd class="mt-0.5 font-medium text-slate-900">{{ LibellesVente::mode($facture->mode_paiement) }}</dd></div>
                </dl>
            </x-ui.card>

            {{-- Produits --}}
            <x-ui.card :title="'Produits vendus (' . $details->count() . ')'" :padding="false">
                <x-ui.table class="!rounded-none !border-0">
                    <x-slot:head>
                        <th>Produit</th>
                        <th class="hidden sm:table-cell">Catégorie</th>
                        <th class="!text-right">Qté</th>
                        <th class="hidden !text-right sm:table-cell">Prix unitaire</th>
                        <th class="!text-right">Sous-total</th>
                    </x-slot:head>
                    @foreach ($details as $detail)
                        <tr>
                            <td>
                                <p class="font-semibold text-slate-900">{{ $detail->produit->nom ?? 'Produit supprimé' }}</p>
                                @if ($detail->produit?->description)
                                    <p class="line-clamp-2 max-w-xs text-xs text-slate-500">{{ $detail->produit->description }}</p>
                                @endif
                                @if ((float) ($detail->remise ?? 0) > 0)
                                    <p class="font-mono text-xs text-emerald-700">remise −{{ Montant::format($detail->remise) }}</p>
                                @endif
                            </td>
                            <td class="hidden sm:table-cell">
                                @if ($detail->produit?->categorie)<x-ui.badge tone="info">{{ $detail->produit->categorie }}</x-ui.badge>@else<span class="text-slate-500">—</span>@endif
                            </td>
                            <td class="text-right font-mono">{{ $detail->quantite }}</td>
                            <td class="hidden whitespace-nowrap text-right font-mono sm:table-cell">{{ Montant::format($detail->prix_unitaire) }}</td>
                            <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($detail->sous_total) }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            {{-- Client --}}
            <x-ui.card title="Client">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Nom</dt><dd class="text-right font-medium text-slate-900">{{ $facture->nom_client ?? 'Client anonyme' }}</dd></div>
                    @if ($facture->telephone_client)
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Téléphone</dt><dd class="text-right font-medium text-slate-900">{{ $facture->telephone_client }}</dd></div>
                    @endif
                    @if ($facture->email_client)
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Email</dt><dd class="break-all text-right font-medium text-slate-900">{{ $facture->email_client }}</dd></div>
                    @endif
                </dl>
            </x-ui.card>

            {{-- Résumé financier --}}
            <x-ui.card title="Résumé financier">
                <dl class="space-y-1.5 text-sm">
                    <div class="flex justify-between text-slate-500"><dt>Sous-total</dt><dd class="font-mono">{{ Montant::format($sousTotal) }} FCFA</dd></div>
                    @if ($facture->remise_globale > 0)
                        <div class="flex justify-between text-slate-500"><dt>Remise globale</dt><dd class="font-mono text-emerald-700">−{{ Montant::format($facture->remise_globale) }} FCFA</dd></div>
                    @endif
                    <div class="flex items-baseline justify-between border-t border-slate-100 pt-2">
                        <dt class="font-semibold text-slate-900">Total</dt>
                        <dd class="font-mono text-2xl font-semibold tracking-tight text-slate-900">{{ Montant::format($vente?->total_final ?? $facture->total) }} <span class="font-sans text-sm font-medium text-slate-500">FCFA</span></dd>
                    </div>
                    <div class="flex justify-between pt-1 text-slate-500"><dt>Nombre d'articles</dt><dd class="font-mono font-medium text-slate-900">{{ $details->sum('quantite') }}</dd></div>
                </dl>
            </x-ui.card>
        </div>
    </div>

    @if ($peutGerer)
        <x-ui.modal name="supprimer-facture" title="Supprimer la facture">
            <p class="text-sm text-slate-600">La facture <span class="font-mono font-semibold text-slate-900">{{ $facture->numero_facture }}</span> sera définitivement supprimée, ainsi que la vente associée. Le stock des produits sera restauré.</p>
            <form method="POST" action="{{ route('factures.destroy', $facture) }}" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-facture')">Annuler</x-ui.button>
                <x-ui.button type="submit" variant="danger">Supprimer définitivement</x-ui.button>
            </form>
        </x-ui.modal>
    @endif
@endsection
