@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $u = auth()->user();
    // Même règle que l'ancienne vue ; le contrôleur n'autorise le rapport financier qu'aux administrateurs (propriétaires inclus)
    $avecFinancier = $u->isAdmin() || $u->isOwner();
    $debutMois = date('Y-m-01');
    $aujourdhui = date('Y-m-d');
    // Liste reprise telle quelle de l'ancienne vue
    $categoriesStock = ['Soins du visage', 'Soins des cheveux', 'Parfums', 'Maquillage', 'Abayas', 'Hijabs', 'Accessoires'];
    $champ = 'block w-full rounded-xl border-slate-300 bg-white py-2.5 text-sm text-slate-900 shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
@endphp

@section('title', 'Rapports')

@section('content')
    <x-ui.page-header title="Rapports et analyses" subtitle="Analysez les performances de votre activité et exportez vos rapports.">
        <x-ui.button variant="secondary" icon="printer" onclick="window.print()">Imprimer</x-ui.button>
    </x-ui.page-header>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Ventes aujourd'hui" :value="Montant::format($stats['ventes_aujourd_hui'] ?? 0)" icon="shopping-cart"
            :hint="Montant::format($stats['ventes_ce_mois'] ?? 0) . ' ventes ce mois'" />
        <x-ui.stat label="CA aujourd'hui" :value="Montant::format($stats['chiffre_affaires_aujourd_hui'] ?? 0)" unit="FCFA" icon="trending-up" tone="success" />
        <x-ui.stat label="Dépenses aujourd'hui" :value="Montant::format($stats['depenses_aujourd_hui'] ?? 0)" unit="FCFA" icon="banknote" tone="warning" />
        <x-ui.stat label="CA ce mois" :value="Montant::format($stats['chiffre_affaires_ce_mois'] ?? 0)" unit="FCFA" icon="wallet" />
    </div>

    {{-- Types de rapports --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Ventes --}}
        <x-ui.card title="Rapport des ventes">
            <form method="GET" action="{{ route('rapports.ventes') }}" class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-ui.label for="date_debut_ventes">Date de début</x-ui.label>
                    <input type="date" id="date_debut_ventes" name="date_debut" value="{{ $debutMois }}" required class="{{ $champ }}">
                </div>
                <div>
                    <x-ui.label for="date_fin_ventes">Date de fin</x-ui.label>
                    <input type="date" id="date_fin_ventes" name="date_fin" value="{{ $aujourdhui }}" required class="{{ $champ }}">
                </div>
                <div class="sm:col-span-2">
                    <x-ui.label for="type_rapport_ventes">Type de rapport</x-ui.label>
                    <select id="type_rapport_ventes" name="type_rapport" required class="{{ $champ }} pl-3.5 pr-9">
                        <option value="journalier">Journalier</option>
                        <option value="hebdomadaire">Hebdomadaire</option>
                        <option value="mensuel">Mensuel</option>
                    </select>
                </div>
                <div class="flex flex-wrap justify-end gap-2 sm:col-span-2">
                    <x-ui.button type="submit" name="export_pdf" value="1" variant="secondary" icon="file-down">Export PDF</x-ui.button>
                    <x-ui.button type="submit" icon="chart-column">Générer le rapport</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        {{-- Stock --}}
        <x-ui.card title="Rapport du stock">
            <form method="GET" action="{{ route('rapports.stock') }}" class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-ui.label for="categorie_stock">Catégorie</x-ui.label>
                    <select id="categorie_stock" name="categorie" class="{{ $champ }} pl-3.5 pr-9">
                        <option value="">Toutes les catégories</option>
                        @foreach ($categoriesStock as $categorie)
                            <option value="{{ $categorie }}">{{ $categorie }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <label for="stock_faible" class="flex cursor-pointer items-center gap-2.5 py-2.5 text-sm text-slate-700">
                        <input type="checkbox" id="stock_faible" name="stock_faible" value="1" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                        Stock faible seulement
                    </label>
                </div>
                <div class="flex flex-wrap justify-end gap-2 sm:col-span-2">
                    <x-ui.button type="submit" name="export_pdf" value="1" variant="secondary" icon="file-down">Export PDF</x-ui.button>
                    <x-ui.button type="submit" icon="warehouse">Générer le rapport</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        {{-- Dépenses --}}
        <x-ui.card title="Rapport des dépenses">
            <form method="GET" action="{{ route('rapports.depenses') }}" class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-ui.label for="date_debut_depenses">Date de début</x-ui.label>
                    <input type="date" id="date_debut_depenses" name="date_debut" value="{{ $debutMois }}" required class="{{ $champ }}">
                </div>
                <div>
                    <x-ui.label for="date_fin_depenses">Date de fin</x-ui.label>
                    <input type="date" id="date_fin_depenses" name="date_fin" value="{{ $aujourdhui }}" required class="{{ $champ }}">
                </div>
                <div class="flex flex-wrap justify-end gap-2 sm:col-span-2">
                    <x-ui.button type="submit" name="export_pdf" value="1" variant="secondary" icon="file-down">Export PDF</x-ui.button>
                    <x-ui.button type="submit" icon="chart-pie">Générer le rapport</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        {{-- Financier --}}
        @if ($avecFinancier)
            <x-ui.card :title="'Rapport financier global' . ($u->isSuperAdmin() ? '' : ' · votre boutique')">
                <form method="GET" action="{{ route('rapports.financier') }}" class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-ui.label for="date_debut_financier">Date de début</x-ui.label>
                        <input type="date" id="date_debut_financier" name="date_debut" value="{{ $debutMois }}" required class="{{ $champ }}">
                    </div>
                    <div>
                        <x-ui.label for="date_fin_financier">Date de fin</x-ui.label>
                        <input type="date" id="date_fin_financier" name="date_fin" value="{{ $aujourdhui }}" required class="{{ $champ }}">
                    </div>
                    <div class="flex flex-wrap justify-end gap-2 sm:col-span-2">
                        <x-ui.button type="submit" name="export_pdf" value="1" variant="secondary" icon="file-down">Export PDF</x-ui.button>
                        <x-ui.button type="submit" icon="coins">Générer le rapport</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif
    </div>

    {{-- Graphique des 30 derniers jours --}}
    <x-ui.card title="Vue d'ensemble des 30 derniers jours" class="mt-6">
        <div class="h-72"><canvas id="graphique-30-jours"></canvas></div>
    </x-ui.card>
@endsection

@push('scripts')
    <script>
        // Attendre les polices : sinon Chart.js mesure les libellés avec la police de secours et les rogne
        document.addEventListener('DOMContentLoaded', () => document.fonts.ready.then(() => {
            const canvas = document.getElementById('graphique-30-jours');
            if (!canvas || !window.Chart) return;

            const rgb = (n) => getComputedStyle(document.documentElement).getPropertyValue('--primary-' + n).trim();
            const nombre = (v) => new Intl.NumberFormat('fr-FR').format(v);
            Chart.defaults.font.family = '"Plus Jakarta Sans", sans-serif';
            Chart.defaults.color = '#64748b';

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: @json($chartData['labels'] ?? []),
                    datasets: [{
                        label: "Chiffre d'affaires",
                        data: @json($chartData['ventes'] ?? []),
                        borderColor: `rgb(${rgb(600)})`,
                        backgroundColor: `rgb(${rgb(500)} / 0.12)`,
                        fill: true, tension: 0.3, pointRadius: 0, pointHoverRadius: 4, borderWidth: 2,
                    }, {
                        label: 'Dépenses',
                        data: @json($chartData['depenses'] ?? []),
                        borderColor: '#f59e0b',
                        backgroundColor: 'rgba(245, 158, 11, 0.08)',
                        fill: false, tension: 0.3, pointRadius: 0, pointHoverRadius: 4, borderWidth: 2,
                    }],
                },
                options: {
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } },
                        tooltip: { callbacks: { label: (c) => c.dataset.label + ' : ' + nombre(c.parsed.y) + ' FCFA' } },
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { maxTicksLimit: 10 } },
                        y: { beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { precision: 0, callback: (v) => nombre(v) } },
                    },
                },
            });
        }));
    </script>
@endpush
