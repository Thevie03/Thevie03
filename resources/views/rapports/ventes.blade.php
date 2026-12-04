@extends('layouts.tw.app')

@php
    use App\Support\LibellesVente;
    use App\Support\Montant;
    use Carbon\Carbon;

    $types = ['journalier' => 'Journalier', 'hebdomadaire' => 'Hebdomadaire', 'mensuel' => 'Mensuel'];
    $periode = Carbon::parse($dateDebut)->format('d/m/Y') . ' – ' . Carbon::parse($dateFin)->format('d/m/Y');
    $produitsVendus = $stats['produits_vendus'] ?? collect();
    $parMode = $stats['ventes_par_mode_paiement'] ?? collect();
    $avecBoutique = auth()->user()->isSuperAdmin();
    $paramsExport = request()->except(['export_pdf', 'export_excel']);
@endphp

@section('title', 'Rapport des ventes')

@section('content')
    <x-ui.page-header title="Rapport des ventes" :subtitle="'Période : ' . $periode . ' · ' . ($types[$typeRapport] ?? ucfirst((string) $typeRapport))">
        <x-ui.button :href="route('rapports.index')" variant="ghost" icon="arrow-left">Retour</x-ui.button>
        <x-ui.button variant="secondary" icon="printer" onclick="window.print()">Imprimer</x-ui.button>
        <x-ui.button :href="route('rapports.ventes', $paramsExport + ['export_pdf' => 1])" variant="secondary" icon="file-down">Export PDF</x-ui.button>
        {{-- Export Excel désactivé dans l'ancienne vue : route('rapports.ventes', $paramsExport + ['export_excel' => 1]) --}}
    </x-ui.page-header>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Total ventes" :value="Montant::format($stats['total_ventes'] ?? 0)" icon="receipt" />
        <x-ui.stat label="Chiffre d'affaires" :value="Montant::format($stats['chiffre_affaires'] ?? 0)" unit="FCFA" icon="trending-up" tone="success" />
        <x-ui.stat label="Moyenne par vente" :value="Montant::format($stats['moyenne_vente'] ?? 0)" unit="FCFA" icon="chart-column" />
        <x-ui.stat label="Meilleur jour" :value="Montant::format($stats['meilleur_jour'] ?? 0)" unit="FCFA" icon="badge-check" tone="warning" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Top 10 des produits --}}
        <x-ui.card title="Top 10 des produits vendus" :padding="false">
            @if ($produitsVendus->count())
                <x-ui.table class="!rounded-none !border-0">
                    <x-slot:head><th>Produit</th><th class="!text-right">Quantité</th><th class="!text-right">Montant</th></x-slot:head>
                    @foreach ($produitsVendus as $produit)
                        <tr>
                            <td class="font-medium text-slate-900">{{ $produit['nom'] }}</td>
                            <td class="text-right font-mono">{{ Montant::format($produit['quantite']) }}</td>
                            <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($produit['montant']) }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @else
                <x-ui.empty-state icon="package" title="Aucune vente trouvée" />
            @endif
        </x-ui.card>

        {{-- Par mode de paiement --}}
        <x-ui.card title="Ventes par mode de paiement" :padding="false">
            @if ($parMode->count())
                <x-ui.table class="!rounded-none !border-0">
                    <x-slot:head><th>Mode de paiement</th><th class="!text-right">Nombre</th><th class="!text-right">Montant</th></x-slot:head>
                    @foreach ($parMode as $mode => $data)
                        <tr>
                            <td class="font-medium text-slate-900">{{ LibellesVente::mode($mode) }}</td>
                            <td class="text-right font-mono">{{ Montant::format($data['count']) }}</td>
                            <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($data['total']) }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @else
                <x-ui.empty-state icon="credit-card" title="Aucune donnée disponible" />
            @endif
        </x-ui.card>
    </div>

    {{-- Détail --}}
    <h2 class="mt-8 text-sm font-semibold text-slate-900">Détail des ventes <span class="font-mono text-slate-500">({{ $ventes->count() }})</span></h2>
    @if ($ventes->count())
        <x-ui.table class="mt-3">
            <x-slot:head>
                <th>Vente</th>
                <th>Date</th>
                <th>Client</th>
                @if ($avecBoutique)<th>Boutique</th>@endif
                <th>Vendeur</th>
                <th class="!text-right">Total</th>
                <th>Paiement</th>
            </x-slot:head>
            @foreach ($ventes as $vente)
                @php $client = $vente->client->nom_complet ?? $vente->nom_client ?? null; @endphp
                <tr>
                    <td class="whitespace-nowrap font-mono text-sm font-semibold text-slate-900">{{ $vente->numero_vente ?? $vente->numero_facture ?? '—' }}</td>
                    <td class="whitespace-nowrap">
                        <p class="text-slate-900">{{ $vente->created_at->format('d/m/Y') }}</p>
                        <p class="text-xs text-slate-500">{{ $vente->created_at->format('H:i') }}</p>
                    </td>
                    <td>
                        @if ($client)
                            <p class="max-w-[12rem] truncate font-medium text-slate-900" title="{{ $client }}">{{ $client }}</p>
                        @else
                            <span class="text-slate-500">Client anonyme</span>
                        @endif
                        @if ($vente->client->telephone ?? $vente->telephone_client ?? null)
                            <p class="text-xs text-slate-500">{{ $vente->client->telephone ?? $vente->telephone_client }}</p>
                        @endif
                    </td>
                    @if ($avecBoutique)
                        <td class="whitespace-nowrap text-slate-600">{{ $vente->boutique->nom ?? '—' }}</td>
                    @endif
                    <td class="whitespace-nowrap">
                        <p class="text-slate-900">{{ $vente->user->name ?? '—' }}</p>
                        @if ($vente->user?->email)<p class="text-xs text-slate-500">{{ $vente->user->email }}</p>@endif
                    </td>
                    <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($vente->total_final) }}</td>
                    <td class="whitespace-nowrap"><x-ui.badge>{{ LibellesVente::mode($vente->mode_paiement) }}</x-ui.badge></td>
                </tr>
            @endforeach
        </x-ui.table>
    @else
        <x-ui.card class="mt-3">
            <x-ui.empty-state icon="shopping-cart" title="Aucune vente trouvée">Aucune vente ne correspond à la période sélectionnée.</x-ui.empty-state>
        </x-ui.card>
    @endif
@endsection
