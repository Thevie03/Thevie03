@extends('layouts.tw.app')

@php
    use App\Support\Montant;
    use Carbon\Carbon;

    $u = auth()->user();
    $periode = Carbon::parse($dateDebut)->format('d/m/Y') . ' – ' . Carbon::parse($dateFin)->format('d/m/Y');
    $rapports = collect($rapportBoutiques);
    $benefice = (float) ($statsGlobales['benefice_net'] ?? 0);
    $caTotal = (float) ($statsGlobales['chiffre_affaires_total'] ?? 0);
    $margeGlobale = $caTotal > 0 ? $benefice / $caTotal * 100 : 0;
    $marge = fn ($r) => $r['chiffre_affaires'] > 0 ? $r['benefice'] / $r['chiffre_affaires'] * 100 : 0;
    $pourcent = fn ($v) => number_format($v, 1, ',', ' ') . ' %';
    // Graphique comparatif : même condition que l'ancienne vue
    $avecComparaison = $u->isAdmin() && $rapports->count() > 1;
    $paramsExport = request()->except(['export_pdf', 'export_excel']);
@endphp

@section('title', 'Rapport financier')

@section('content')
    <x-ui.page-header :title="'Rapport financier global' . ($u->isSuperAdmin() ? '' : ' · votre boutique')" :subtitle="'Période : ' . $periode">
        <x-ui.button :href="route('rapports.index')" variant="ghost" icon="arrow-left">Retour</x-ui.button>
        <x-ui.button variant="secondary" icon="printer" onclick="window.print()">Imprimer</x-ui.button>
        <x-ui.button :href="route('rapports.financier', $paramsExport + ['export_pdf' => 1])" variant="secondary" icon="file-down">Export PDF</x-ui.button>
        {{-- Export Excel désactivé dans l'ancienne vue : route('rapports.financier', $paramsExport + ['export_excel' => 1]) --}}
    </x-ui.page-header>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="CA total" :value="Montant::format($caTotal)" unit="FCFA" icon="trending-up" tone="success" />
        <x-ui.stat label="Dépenses totales" :value="Montant::format($statsGlobales['depenses_totales'] ?? 0)" unit="FCFA" icon="banknote" tone="warning" />
        <x-ui.stat label="Bénéfice net" :value="Montant::format($benefice)" unit="FCFA" icon="wallet"
            :tone="$benefice >= 0 ? 'success' : 'danger'" :trend="$benefice >= 0 ? 'up' : 'down'" :hint="'Marge ' . $pourcent($margeGlobale)" />
        <x-ui.stat label="Transactions" :value="Montant::format($statsGlobales['nombre_transactions'] ?? 0)" icon="receipt" />
    </div>

    {{-- Par boutique --}}
    @if ($rapports->count())
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            @foreach ($rapports as $rapport)
                @php $m = $marge($rapport); @endphp
                <x-ui.card :title="$rapport['boutique']->nom ?? '—'">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Chiffre d'affaires</p>
                            <p class="mt-1 font-mono text-lg font-semibold text-slate-900">{{ Montant::format($rapport['chiffre_affaires']) }} <span class="text-xs font-medium text-slate-500">FCFA</span></p>
                            <p class="text-xs text-slate-500">{{ $rapport['nombre_ventes'] }} vente(s)</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Dépenses</p>
                            <p class="mt-1 font-mono text-lg font-semibold text-slate-900">{{ Montant::format($rapport['depenses']) }} <span class="text-xs font-medium text-slate-500">FCFA</span></p>
                            <p class="text-xs text-slate-500">{{ $rapport['nombre_depenses'] }} dépense(s)</p>
                        </div>
                    </div>
                    <div class="mt-4 rounded-xl bg-slate-50 p-4">
                        <div class="flex items-baseline justify-between gap-3">
                            <p class="text-sm font-medium text-slate-700">Bénéfice net</p>
                            <p @class(['font-mono text-xl font-semibold', 'text-emerald-700' => $rapport['benefice'] >= 0, 'text-red-600' => $rapport['benefice'] < 0])>
                                {{ Montant::format($rapport['benefice']) }} <span class="text-xs font-medium text-slate-500">FCFA</span>
                            </p>
                        </div>
                        <div class="mt-3 flex items-center justify-between text-xs text-slate-500">
                            <span>Marge de bénéfice</span>
                            <span class="font-mono">{{ $pourcent($m) }}</span>
                        </div>
                        <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                            <div @class(['h-full rounded-full', 'bg-emerald-500' => $rapport['benefice'] >= 0, 'bg-red-500' => $rapport['benefice'] < 0])
                                style="width: {{ (int) round(min(100, abs($m))) }}%"></div>
                        </div>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif

    {{-- Comparaison --}}
    @if ($avecComparaison)
        <x-ui.card title="Comparaison des boutiques" class="mt-6">
            <div class="h-80"><canvas id="graphique-comparaison"></canvas></div>
        </x-ui.card>
    @endif

    {{-- Synthèse --}}
    <h2 class="mt-8 text-sm font-semibold text-slate-900">Tableau de synthèse</h2>
    @if ($rapports->count())
        <x-ui.table class="mt-3">
            <x-slot:head>
                <th>Boutique</th>
                <th class="!text-right">Chiffre d'affaires</th>
                <th class="!text-right">Dépenses</th>
                <th class="!text-right">Bénéfice</th>
                <th class="!text-right">Marge</th>
                <th class="!text-right">Ventes</th>
                <th class="!text-right">Nb dépenses</th>
            </x-slot:head>
            @foreach ($rapports as $rapport)
                @php $m = $marge($rapport); @endphp
                <tr>
                    <td class="font-semibold text-slate-900">{{ $rapport['boutique']->nom ?? '—' }}</td>
                    <td class="whitespace-nowrap text-right font-mono">{{ Montant::format($rapport['chiffre_affaires']) }}</td>
                    <td class="whitespace-nowrap text-right font-mono">{{ Montant::format($rapport['depenses']) }}</td>
                    <td @class(['whitespace-nowrap text-right font-mono font-semibold', 'text-emerald-700' => $rapport['benefice'] >= 0, 'text-red-600' => $rapport['benefice'] < 0])>{{ Montant::format($rapport['benefice']) }}</td>
                    <td class="text-right"><x-ui.badge :tone="$m >= 0 ? 'success' : 'danger'">{{ $pourcent($m) }}</x-ui.badge></td>
                    <td class="text-right font-mono">{{ $rapport['nombre_ventes'] }}</td>
                    <td class="text-right font-mono">{{ $rapport['nombre_depenses'] }}</td>
                </tr>
            @endforeach
            <tr class="bg-slate-50/80 font-semibold text-slate-900">
                <td class="uppercase tracking-wider">Total</td>
                <td class="whitespace-nowrap text-right font-mono">{{ Montant::format($caTotal) }}</td>
                <td class="whitespace-nowrap text-right font-mono">{{ Montant::format($statsGlobales['depenses_totales'] ?? 0) }}</td>
                <td @class(['whitespace-nowrap text-right font-mono', 'text-emerald-700' => $benefice >= 0, 'text-red-600' => $benefice < 0])>{{ Montant::format($benefice) }}</td>
                <td class="text-right"><x-ui.badge :tone="$margeGlobale >= 0 ? 'success' : 'danger'">{{ $pourcent($margeGlobale) }}</x-ui.badge></td>
                <td class="text-right font-mono">{{ $statsGlobales['nombre_transactions'] ?? 0 }}</td>
                <td class="text-right font-mono">{{ $rapports->sum('nombre_depenses') }}</td>
            </tr>
        </x-ui.table>
    @else
        <x-ui.card class="mt-3">
            <x-ui.empty-state icon="store" title="Aucune boutique">Aucune donnée pour cette période.</x-ui.empty-state>
        </x-ui.card>
    @endif
@endsection

@if ($avecComparaison)
    @push('scripts')
        <script>
            // Attendre les polices : sinon Chart.js mesure les libellés avec la police de secours et les rogne
            document.addEventListener('DOMContentLoaded', () => document.fonts.ready.then(() => {
                const canvas = document.getElementById('graphique-comparaison');
                if (!canvas || !window.Chart) return;

                const rgb = (n) => getComputedStyle(document.documentElement).getPropertyValue('--primary-' + n).trim();
                const nombre = (v) => new Intl.NumberFormat('fr-FR').format(v);
                Chart.defaults.font.family = '"Plus Jakarta Sans", sans-serif';
                Chart.defaults.color = '#64748b';
                const barre = { borderRadius: 6, maxBarThickness: 36 };

                new Chart(canvas, {
                    type: 'bar',
                    data: {
                        labels: @json($rapports->map(fn ($r) => $r['boutique']->nom ?? '—')->values()),
                        datasets: [
                            { label: "Chiffre d'affaires", data: @json($rapports->pluck('chiffre_affaires')->map(fn ($v) => (float) $v)->values()), backgroundColor: `rgb(${rgb(600)})`, ...barre },
                            { label: 'Dépenses', data: @json($rapports->pluck('depenses')->map(fn ($v) => (float) $v)->values()), backgroundColor: '#f59e0b', ...barre },
                            { label: 'Bénéfice', data: @json($rapports->pluck('benefice')->map(fn ($v) => (float) $v)->values()), backgroundColor: `rgb(${rgb(300)})`, ...barre },
                        ],
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } },
                            tooltip: { callbacks: { label: (c) => c.dataset.label + ' : ' + nombre(c.parsed.y) + ' FCFA' } },
                        },
                        scales: {
                            x: { grid: { display: false } },
                            y: { beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { precision: 0, callback: (v) => nombre(v) } },
                        },
                    },
                });
            }));
        </script>
    @endpush
@endif
