@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $statuts = [
        'actif' => ['Actif', 'success'],
        'expire' => ['Expiré', 'warning'],
        'resilie' => ['Résilié', 'danger'],
        'en_attente' => ['En attente', 'neutral'],
    ];
    [$libelle, $ton] = $statuts[$contrat->statut] ?? [ucfirst($contrat->statut), 'neutral'];
@endphp

@section('title', 'Contrat ' . $contrat->numero_contrat)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <a href="{{ route('admin.contrats.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">← Contrats</a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="font-mono text-2xl font-semibold tracking-tight text-slate-900">{{ $contrat->numero_contrat }}</h1>
                <x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge>
            </div>
            <p class="mt-1 text-sm text-slate-500">Détails du contrat</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button :href="route('admin.contrats.view', $contrat)" variant="secondary" icon="eye">Voir le contrat</x-ui.button>
            <x-ui.button :href="route('admin.contrats.edit', $contrat)" variant="secondary" icon="pencil">Modifier</x-ui.button>
            <x-ui.button :href="route('admin.contrats.download', $contrat)" icon="download">Télécharger</x-ui.button>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <x-ui.card title="Informations du contrat">
            <dl class="grid gap-5 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-slate-500">Numéro de contrat</dt>
                    <dd class="mt-1 font-mono font-semibold text-slate-900">{{ $contrat->numero_contrat }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Type de contrat</dt>
                    <dd class="mt-1"><x-ui.badge tone="info">{{ ucfirst($contrat->type_contrat) }}</x-ui.badge></dd>
                </div>
                <div>
                    <dt class="text-slate-500">Boutique</dt>
                    <dd class="mt-1">
                        @if ($contrat->boutique)
                            <a href="{{ route('admin.boutiques.show', $contrat->boutique) }}" class="font-semibold text-primary-700 hover:underline">{{ $contrat->boutique->nom }}</a>
                        @else
                            <span class="text-slate-500">—</span>
                        @endif
                        <p class="text-xs text-slate-500">Propriétaire : {{ $contrat->boutique?->owner?->name ?? 'N/A' }}</p>
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500">Statut</dt>
                    <dd class="mt-1"><x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge></dd>
                </div>
                <div>
                    <dt class="text-slate-500">Date de signature</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $contrat->date_signature?->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Date d'expiration</dt>
                    <dd class="mt-1 flex flex-wrap items-center gap-2 font-medium text-slate-900">
                        @if ($contrat->date_expiration)
                            {{ $contrat->date_expiration->format('d/m/Y') }}
                            @if ($contrat->date_expiration->isPast() && $contrat->statut !== 'resilie')
                                <x-ui.badge tone="danger">Expiré</x-ui.badge>
                            @elseif ($contrat->date_expiration->diffInDays(now()) <= 30)
                                <x-ui.badge tone="warning">Expire bientôt</x-ui.badge>
                            @endif
                        @else
                            <span class="font-normal text-slate-500">Indéterminée</span>
                        @endif
                    </dd>
                </div>
                @if ($contrat->montant)
                    <div>
                        <dt class="text-slate-500">Montant</dt>
                        <dd class="mt-1 font-mono text-lg font-semibold text-slate-900">{{ Montant::format($contrat->montant) }} <span class="font-sans text-sm font-medium text-slate-500">FCFA</span></dd>
                    </div>
                @endif
                @if ($contrat->notes)
                    <div class="sm:col-span-2">
                        <dt class="text-slate-500">Notes</dt>
                        <dd class="mt-1 whitespace-pre-line text-slate-700">{{ $contrat->notes }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-slate-500">Créé par</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $contrat->createur->name ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Date de création</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $contrat->created_at?->format('d/m/Y à H:i') }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card title="Fichier">
            <div class="flex flex-col items-center text-center">
                <span class="grid h-14 w-14 place-items-center rounded-2xl bg-red-50 text-red-600">
                    <i data-lucide="file-text" class="h-7 w-7"></i>
                </span>
                <p class="mt-3 break-all text-sm font-semibold text-slate-900">{{ basename((string) $contrat->fichier_contrat) }}</p>
                <div class="mt-5 grid w-full gap-2">
                    <x-ui.button :href="route('admin.contrats.view', $contrat)" variant="secondary" icon="eye" class="w-full">Voir le contrat</x-ui.button>
                    <x-ui.button :href="route('admin.contrats.download', $contrat)" icon="download" class="w-full">Télécharger</x-ui.button>
                </div>
            </div>
        </x-ui.card>
    </div>
@endsection
