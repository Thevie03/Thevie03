@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $vente = $facture->vente;
    $details = $vente?->details ?? collect();
    $sousTotal = $details->sum('sous_total');
    $modeActuel = old('mode_paiement', $vente?->mode_paiement);
    $statutActuel = old('statut_paiement', $vente?->statut_paiement);
    $clientActuel = (string) old('client_id', $vente?->client_id);
@endphp

@section('title', 'Modifier la facture ' . $facture->numero_facture)

@section('content')
    <div class="mb-6">
        <a href="{{ route('factures.show', $facture) }}" class="inline-flex items-center gap-1 text-sm font-medium text-slate-500 hover:text-slate-900">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Retour à la facture
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]">Modifier la facture <span class="font-mono">{{ $facture->numero_facture }}</span></h1>
        <p class="mt-1 text-sm text-slate-500">Client, remise, paiement et notes. Les produits ne peuvent pas être modifiés pour des raisons de traçabilité.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <form method="POST" action="{{ route('factures.update', $facture) }}" class="min-w-0 space-y-6">
            @csrf
            @method('PUT')

            <x-ui.card title="Informations non modifiables">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Numéro de facture</dt><dd class="mt-0.5 font-mono font-semibold text-slate-900">{{ $facture->numero_facture }}</dd></div>
                    <div><dt class="text-slate-500">Date de vente</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $vente?->created_at?->format('d/m/Y à H:i') ?? $facture->created_at->format('d/m/Y à H:i') }}</dd></div>
                    <div><dt class="text-slate-500">Boutique</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $vente?->boutique?->nom ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Vendeur</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $vente?->user?->name ?? '—' }}</dd></div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Informations modifiables">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select name="client_id" label="Client">
                        <option value="">Aucun client (anonyme)</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" @selected($clientActuel === (string) $client->id)>{{ $client->nom_complet }}@if ($client->telephone) — {{ $client->telephone }}@endif</option>
                        @endforeach
                    </x-ui.select>

                    <div>
                        <x-ui.input name="remise" type="number" step="0.01" min="0" label="Remise (FCFA)" :value="old('remise', $vente?->remise ?? 0)" placeholder="0" />
                        <p class="mt-1.5 text-xs text-slate-500">Sous-total actuel : <span class="font-mono">{{ Montant::format($sousTotal) }}</span> FCFA</p>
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
                        <x-ui.textarea name="notes" label="Notes" :value="old('notes', $vente?->notes)" placeholder="Notes sur la facture…" maxlength="500" />
                    </div>
                </div>
            </x-ui.card>

            <div class="flex justify-end gap-2">
                <x-ui.button :href="route('factures.show', $facture)" variant="secondary">Annuler</x-ui.button>
                <x-ui.button type="submit" icon="save">Enregistrer</x-ui.button>
            </div>
        </form>

        <div class="space-y-6">
            <x-ui.card title="Résumé actuel">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between text-slate-500"><dt>Sous-total</dt><dd class="font-mono">{{ Montant::format($sousTotal) }} FCFA</dd></div>
                    <div class="flex justify-between text-slate-500"><dt>Remise</dt><dd class="font-mono text-emerald-700">−{{ Montant::format($vente?->remise ?? 0) }} FCFA</dd></div>
                    <div class="flex items-baseline justify-between border-t border-slate-100 pt-2">
                        <dt class="font-semibold text-slate-900">Total</dt>
                        <dd class="font-mono text-xl font-semibold text-slate-900">{{ Montant::format($vente?->total_final) }} <span class="font-sans text-xs font-medium text-slate-500">FCFA</span></dd>
                    </div>
                    <div class="flex justify-between text-slate-500"><dt>Montant payé</dt><dd class="font-mono">{{ Montant::format($vente?->montant_paye ?? 0) }} FCFA</dd></div>
                    <div class="flex justify-between"><dt class="font-medium text-amber-800">Solde restant</dt><dd class="font-mono font-semibold text-amber-800">{{ Montant::format($vente?->solde_restant ?? $vente?->total_final) }} FCFA</dd></div>
                </dl>
            </x-ui.card>

            <x-ui.card :title="'Produits vendus (' . $details->count() . ')'" :padding="false">
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($details as $detail)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <span class="min-w-0 flex-1 truncate text-slate-900" title="{{ $detail->produit->nom ?? '' }}">{{ $detail->produit->nom ?? 'Produit supprimé' }}</span>
                            <span class="font-mono text-xs text-slate-500">×{{ $detail->quantite }}</span>
                            <span class="font-mono font-semibold text-slate-900">{{ Montant::format($detail->sous_total) }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>
    </div>
@endsection
