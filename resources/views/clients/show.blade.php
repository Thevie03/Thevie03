@extends('layouts.tw.app')

@php
    use App\Support\LibellesVente;
    use App\Support\Montant;

    $derniere = $stats['derniere_vente'] ?? null;
@endphp

@section('title', $client->nom_complet)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <a href="{{ route('clients.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">← Clients</a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]">{{ $client->nom_complet }}</h1>
                @if ($client->actif)
                    <x-ui.badge tone="success" dot>Actif</x-ui.badge>
                @else
                    <x-ui.badge tone="danger" dot>Inactif</x-ui.badge>
                @endif
            </div>
            <p class="mt-1 text-sm text-slate-500">Détails et historique du client</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button :href="route('clients.edit', $client)" icon="pencil">Modifier</x-ui.button>
        </div>
    </div>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Chiffre d'affaires" :value="Montant::format($stats['chiffre_affaires'])" unit="FCFA" icon="wallet" tone="success" />
        <x-ui.stat label="Nombre d'achats" :value="Montant::format($stats['total_ventes'])" icon="shopping-cart" />
        <x-ui.stat label="Points de fidélité" :value="Montant::format($client->solde_points)" icon="badge-check" tone="warning" />
        <x-ui.stat label="Dernier achat" :value="$derniere ? $derniere->created_at->format('d/m/Y') : '—'" icon="calendar"
            :hint="$derniere ? Montant::format($derniere->total_final) . ' FCFA' : null" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[320px_minmax(0,1fr)]">
        {{-- Informations personnelles --}}
        <x-ui.card title="Informations personnelles">
            <div class="text-center">
                <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-primary-50 text-xl font-bold text-primary-700">
                    {{ mb_strtoupper(mb_substr($client->prenom ?? '', 0, 1) . mb_substr($client->nom ?? '', 0, 1)) }}
                </span>
                @if ($client->email)
                    <p class="mt-3 text-sm text-slate-500">{{ $client->email }}</p>
                @endif
            </div>
            <dl class="mt-5 space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Téléphone</dt><dd class="text-right font-medium text-slate-900">{{ $client->telephone ?? 'Non renseigné' }}</dd></div>
                @if ($client->adresse)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Adresse</dt><dd class="text-right font-medium text-slate-900">{{ $client->adresse }}</dd></div>
                @endif
                @if ($client->ville)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Ville</dt><dd class="text-right font-medium text-slate-900">{{ $client->ville }}</dd></div>
                @endif
                @if ($client->date_naissance)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Date de naissance</dt><dd class="text-right font-medium text-slate-900">{{ $client->date_naissance->format('d/m/Y') }}</dd></div>
                @endif
                @if ($client->sexe)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Sexe</dt><dd class="text-right font-medium text-slate-900">{{ $client->sexe === 'M' ? 'Masculin' : 'Féminin' }}</dd></div>
                @endif
            </dl>
            @if ($client->notes)
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Notes</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $client->notes }}</p>
                </div>
            @endif
        </x-ui.card>

        {{-- Historique des achats (10 derniers) --}}
        <x-ui.card title="Historique des achats" :padding="false">
            @if ($client->ventes->count())
                <x-ui.table class="!rounded-none !border-0">
                    <x-slot:head>
                        <th>Date</th>
                        <th>N° vente</th>
                        <th>Produits</th>
                        <th class="!text-right">Total</th>
                        <th>Statut</th>
                        <th class="!text-right"><span class="sr-only">Actions</span></th>
                    </x-slot:head>
                    @foreach ($client->ventes as $vente)
                        @php([$libelle, $ton] = LibellesVente::statut($vente))
                        <tr>
                            <td class="whitespace-nowrap">
                                <p class="text-slate-900">{{ $vente->created_at->format('d/m/Y') }}</p>
                                <p class="text-xs text-slate-500">{{ $vente->created_at->format('H:i') }} · {{ $vente->boutique->nom ?? '—' }}</p>
                            </td>
                            <td class="whitespace-nowrap font-mono text-slate-900">{{ $vente->numero_vente }}</td>
                            <td>
                                <div class="flex min-w-[10rem] flex-wrap gap-1">
                                    @foreach ($vente->venteDetails as $detail)
                                        <x-ui.badge tone="neutral">{{ $detail->produit->nom ?? 'Produit supprimé' }} ({{ $detail->quantite }})</x-ui.badge>
                                    @endforeach
                                </div>
                            </td>
                            <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($vente->total_final) }}</td>
                            <td><x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge></td>
                            <td class="text-right">
                                <a href="{{ route('ventes.show', $vente) }}" class="inline-grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir la vente" aria-label="Voir la vente {{ $vente->numero_vente }}">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @else
                <x-ui.empty-state icon="shopping-cart" title="Aucun achat">Ce client n'a pas encore effectué d'achat.</x-ui.empty-state>
            @endif
        </x-ui.card>
    </div>
@endsection
