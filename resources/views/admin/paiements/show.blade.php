@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $statuts = [
        'en_attente' => ['En attente', 'warning'],
        'confirme' => ['Confirmé', 'success'],
        'refuse' => ['Refusé', 'danger'],
        'rembourse' => ['Remboursé', 'neutral'],
    ];
    $statutsAbonnement = ['actif' => ['Actif', 'success'], 'suspendu' => ['Suspendu', 'warning'], 'expire' => ['Expiré', 'danger']];
    $modes = ['especes' => 'Espèces', 'mobile_money' => 'Mobile Money', 'carte_bancaire' => 'Carte bancaire', 'virement' => 'Virement', 'cheque' => 'Chèque'];
    [$libelle, $ton] = $statuts[$paiement->statut] ?? [ucfirst(str_replace('_', ' ', $paiement->statut)), 'neutral'];
    [$libelleAbo, $tonAbo] = $statutsAbonnement[$abonnement?->statut] ?? [ucfirst((string) $abonnement?->statut), 'danger'];
@endphp

@section('title', 'Détails du paiement')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <a href="{{ route('admin.paiements.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">← Paiements</a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Détails du paiement</h1>
                <x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge>
            </div>
            <p class="mt-1 text-sm text-slate-500">Référence : <span class="font-mono">{{ $paiement->reference ?? 'N/A' }}</span></p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button :href="route('admin.paiements.index')" variant="secondary" icon="arrow-left">Retour</x-ui.button>
            <x-ui.button :href="route('admin.paiements.edit', $paiement)" icon="pencil">Modifier</x-ui.button>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Informations du paiement">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Montant</dt><dd class="font-mono font-semibold text-emerald-700">{{ Montant::format($paiement->montant) }} FCFA</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Mode de paiement</dt><dd><x-ui.badge tone="info">{{ $modes[$paiement->mode_paiement] ?? ucfirst(str_replace('_', ' ', $paiement->mode_paiement)) }}</x-ui.badge></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Date de paiement</dt><dd class="font-medium text-slate-900">{{ $paiement->date_paiement?->format('d/m/Y') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Statut</dt><dd><x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Référence</dt><dd class="font-mono text-slate-900">{{ $paiement->reference ?? 'N/A' }}</dd></div>
                @if ($paiement->confirmePar)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Confirmé par</dt><dd class="text-right font-medium text-slate-900">{{ $paiement->confirmePar->name }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Date de confirmation</dt><dd class="font-medium text-slate-900">{{ $paiement->confirme_le?->format('d/m/Y à H:i') ?? 'N/A' }}</dd></div>
                @endif
                @if ($paiement->notes)
                    <div class="border-t border-slate-100 pt-3"><dt class="text-slate-500">Notes</dt><dd class="mt-1 whitespace-pre-line text-slate-700">{{ $paiement->notes }}</dd></div>
                @endif
            </dl>
        </x-ui.card>

        <x-ui.card title="Informations du client">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Nom</dt><dd class="text-right font-medium text-slate-900">{{ $paiement->user?->name ?? 'N/A' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Email</dt><dd class="break-all text-right font-medium text-slate-900">{{ $paiement->user?->email ?? 'N/A' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Téléphone</dt><dd class="text-right font-medium text-slate-900">{{ $paiement->user?->telephone ?? 'N/A' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Boutique</dt><dd class="text-right font-medium text-slate-900">{{ $paiement->user?->boutique?->nom ?? 'N/A' }}</dd></div>
            </dl>
        </x-ui.card>
    </div>

    @if ($abonnement)
        <x-ui.card title="Informations de l'abonnement" class="mt-6">
            <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
                <div class="rounded-xl bg-slate-50 p-3 text-center">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Type</p>
                    <p class="mt-1"><x-ui.badge tone="info">{{ $abonnement->type_label }}</x-ui.badge></p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 text-center">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Montant total</p>
                    <p class="mt-1 font-mono font-semibold text-slate-900">{{ Montant::format($abonnement->montant) }} FCFA</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 text-center">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Montant payé</p>
                    <p class="mt-1 font-mono font-semibold text-emerald-700">{{ Montant::format($montantPaye) }} FCFA</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 text-center">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Reste à payer</p>
                    @if ($montantRestant > 0.01)
                        <p class="mt-1 font-mono font-semibold text-amber-800">{{ Montant::format($montantRestant) }} FCFA</p>
                    @else
                        <p class="mt-1 inline-flex items-center gap-1 font-semibold text-emerald-700"><i data-lucide="circle-check" class="h-4 w-4"></i>Payé</p>
                    @endif
                </div>
            </div>
            <dl class="mt-5 grid gap-4 border-t border-slate-100 pt-4 text-sm sm:grid-cols-3">
                <div><dt class="text-slate-500">Date de début</dt><dd class="mt-1 font-medium text-slate-900">{{ $abonnement->date_debut?->format('d/m/Y') }}</dd></div>
                <div><dt class="text-slate-500">Date d'expiration</dt><dd @class(['mt-1 font-medium', 'text-red-600' => $abonnement->estExpire(), 'text-slate-900' => !$abonnement->estExpire()])>{{ $abonnement->date_expiration?->format('d/m/Y') }}</dd></div>
                <div><dt class="text-slate-500">Statut</dt><dd class="mt-1"><x-ui.badge :tone="$tonAbo" dot>{{ $libelleAbo }}</x-ui.badge></dd></div>
            </dl>
        </x-ui.card>
    @endif
@endsection
