@extends('layouts.tw.app')

@php
    use App\Support\Montant;
@endphp

@section('title', 'Statistiques globales')

@section('content')
    <x-ui.page-header title="Statistiques globales" subtitle="Vue d'ensemble des performances du système." />

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Total commerçants" :value="Montant::format($stats['total_commercants'])" icon="users" :hint="$stats['commercants_actifs'] . ' actifs'" />
        <x-ui.stat label="Total boutiques" :value="Montant::format($stats['total_boutiques'])" icon="store" :hint="$stats['boutiques_actives'] . ' actives'" />
        <x-ui.stat label="Abonnements actifs" :value="Montant::format($stats['abonnements_actifs'])" icon="badge-check" tone="success" :hint="$stats['abonnements_expires'] . ' expirés'" />
        <x-ui.stat label="Revenus totaux" :value="Montant::format($stats['revenus_totaux'])" unit="FCFA" icon="wallet" tone="success" hint="Paiements confirmés" />
    </div>

    {{-- Graphiques --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Utilisateurs actifs par mois (12 derniers mois)">
            <div class="relative h-64"><canvas id="chartUtilisateurs" aria-label="Utilisateurs actifs par mois" role="img"></canvas></div>
        </x-ui.card>
        <x-ui.card title="Revenus par mois (12 derniers mois)">
            <div class="relative h-64"><canvas id="chartRevenus" aria-label="Revenus par mois" role="img"></canvas></div>
        </x-ui.card>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <x-ui.card title="Top 10 boutiques par chiffre d'affaires" :padding="false">
            @if ($topBoutiques->count())
                <x-ui.table class="!rounded-none !border-0">
                    <x-slot:head>
                        <th>Rang</th>
                        <th>Boutique</th>
                        <th>Propriétaire</th>
                        <th class="!text-right">Chiffre d'affaires</th>
                    </x-slot:head>
                    @foreach ($topBoutiques as $index => $boutique)
                        <tr>
                            <td><x-ui.badge :tone="$index < 3 ? 'warning' : 'neutral'">#{{ $index + 1 }}</x-ui.badge></td>
                            <td class="font-semibold text-slate-900">{{ $boutique->nom }}</td>
                            <td class="text-slate-600">{{ $boutique->owner?->name ?? 'N/A' }}</td>
                            <td class="whitespace-nowrap text-right font-mono font-semibold text-emerald-700">{{ Montant::format($boutique->chiffre_affaires ?? 0) }} <span class="font-sans text-xs font-medium text-slate-500">FCFA</span></td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @else
                <x-ui.empty-state icon="store" title="Aucune boutique" />
            @endif
        </x-ui.card>

        <x-ui.card title="Abonnements expirés">
            @forelse ($abonnementsExpires->take(10) as $abonnement)
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-2.5 first:pt-0 last:border-0 last:pb-0">
                    <p class="min-w-0 truncate text-sm font-semibold text-slate-900">{{ $abonnement->user?->name ?? 'N/A' }}</p>
                    <span class="whitespace-nowrap text-xs text-red-600">Expiré le {{ $abonnement->date_expiration?->format('d/m/Y') }}</span>
                </div>
            @empty
                <x-ui.empty-state icon="circle-check" title="Aucun abonnement expiré" class="!py-6" />
            @endforelse
        </x-ui.card>
    </div>
@endsection

@push('scripts')
    <script>
        // Attendre les polices : sinon Chart.js mesure les libellés avec la police de secours et les rogne
        document.addEventListener('DOMContentLoaded', () => document.fonts.ready.then(() => {
            if (!window.Chart) return;
            const rgb = (n) => getComputedStyle(document.documentElement).getPropertyValue('--primary-' + n).trim();
            const primaire = `rgb(${rgb(600)})`;
            const nombre = (v) => new Intl.NumberFormat('fr-FR').format(v);
            Chart.defaults.font.family = '"Plus Jakarta Sans", sans-serif';
            Chart.defaults.color = '#64748b';

            const utilisateurs = document.getElementById('chartUtilisateurs');
            if (utilisateurs) {
                new Chart(utilisateurs, {
                    type: 'line',
                    data: {
                        labels: @json($utilisateursActifs['labels'] ?? []),
                        datasets: [{
                            label: 'Utilisateurs actifs',
                            data: @json($utilisateursActifs['data'] ?? []),
                            borderColor: primaire,
                            backgroundColor: `rgb(${rgb(500)} / 0.12)`,
                            pointBackgroundColor: primaire,
                            tension: 0.4,
                            fill: true,
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' }, border: { display: false } } },
                    },
                });
            }

            const revenus = document.getElementById('chartRevenus');
            if (revenus) {
                new Chart(revenus, {
                    type: 'bar',
                    data: {
                        labels: @json($revenusParMois['labels'] ?? []),
                        datasets: [{
                            label: 'Revenus (FCFA)',
                            data: @json($revenusParMois['data'] ?? []),
                            backgroundColor: `rgb(${rgb(500)} / 0.85)`,
                            hoverBackgroundColor: primaire,
                            borderRadius: 8,
                            maxBarThickness: 42,
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: { label: (c) => 'Revenus : ' + nombre(c.parsed.y) + ' FCFA' } },
                        },
                        scales: {
                            x: { grid: { display: false } },
                            y: { beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { precision: 0, callback: (v) => nombre(v) + ' FCFA' } },
                        },
                    },
                });
            }
        }));
    </script>
@endpush
