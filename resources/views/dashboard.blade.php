@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $devise = $boutiqueActive->devise ?? 'FCFA';
    $prenom = explode(' ', trim($user->name))[0] ?? $user->name;
    $statuts = [
        'complet' => ['Payée', 'success'],
        'partiel' => ['Partiel', 'warning'],
        'impaye' => ['Impayée', 'danger'],
        'impayé' => ['Impayée', 'danger'],
    ];
    $benefice = (float) ($stats['benefice_mois'] ?? 0);
@endphp

@section('title', 'Tableau de bord')

@section('content')
    <x-ui.page-header :title="'Bonjour, ' . $prenom" :subtitle="ucfirst(now()->locale('fr')->translatedFormat('l j F Y')) . ($boutiqueActive ? ' · ' . $boutiqueActive->nom : '')">
        @if ($abonnementActif)
            <x-ui.badge tone="info" dot>
                {{ $abonnementActif->type_label }}
                @if ($abonnementActif->date_expiration && $abonnementActif->type_abonnement !== 'acquisition_definitive')
                    · jusqu'au {{ $abonnementActif->date_expiration->format('d/m/Y') }}
                @endif
            </x-ui.badge>
        @endif
        @if (auth()->user()->canAccessSidebarItem('rapports'))
            <x-ui.button :href="route('rapports.index')" variant="secondary" icon="trending-up">Rapports</x-ui.button>
        @endif
    </x-ui.page-header>

    {{-- Chiffres clés --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Ventes du jour" :value="Montant::format($stats['ventes_aujourdhui'] ?? 0)" :unit="$devise" icon="shopping-cart"
            :hint="'Semaine : ' . Montant::format($stats['ventes_semaine'] ?? 0) . ' ' . $devise" />
        <x-ui.stat label="Ventes du mois" :value="Montant::format($stats['ventes_mois'] ?? 0)" :unit="$devise" icon="trending-up" tone="success"
            :hint="Montant::format($totaux['nombre_ventes'] ?? 0) . ' ventes au total'" />
        <x-ui.stat label="Bénéfice du mois" :value="Montant::format($benefice)" :unit="$devise" icon="wallet"
            :tone="$benefice >= 0 ? 'success' : 'danger'" :trend="$benefice >= 0 ? 'up' : 'down'"
            :hint="$benefice >= 0 ? 'Ventes − dépenses du mois' : 'Dépenses supérieures aux ventes'" />
        <x-ui.stat label="Dépenses du mois" :value="Montant::format($stats['depenses_mois'] ?? 0)" :unit="$devise" icon="banknote" tone="warning"
            :hint="'Total : ' . Montant::format($totaux['depenses_totales'] ?? 0) . ' ' . $devise" />
    </div>

    {{-- Graphiques --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <x-ui.card title="Ventes des 7 derniers jours" class="lg:col-span-2">
            <div class="h-72"><canvas id="graphique-ventes"></canvas></div>
        </x-ui.card>
        <x-ui.card title="Produits par catégorie">
            @if (count($produitsChart['data'] ?? []))
                <div class="h-72"><canvas id="graphique-categories"></canvas></div>
            @else
                <x-ui.empty-state icon="package" title="Aucun produit">Ajoutez vos premiers produits.</x-ui.empty-state>
            @endif
        </x-ui.card>
    </div>

    {{-- Listes --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Dernières ventes" :padding="false">
            <x-slot:actions>
                @if (auth()->user()->canAccessSidebarItem('historique_ventes'))
                    <a href="{{ route('ventes.index') }}" class="text-sm font-semibold text-primary-600 hover:text-primary-700">Tout voir</a>
                @endif
            </x-slot:actions>
            @forelse ($dernieresVentes as $vente)
                @php
                    // Statut inconnu : aucun badge (ne jamais afficher « Payée » par défaut)
                    $statut = $vente->statut_paiement;
                    [$libelle, $ton] = $statuts[$statut ?? ''] ?? [$statut ? ucfirst((string) $statut) : null, 'neutral'];
                @endphp
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-3.5 last:border-0">
                    <div class="min-w-0">
                        <p class="truncate font-mono text-sm font-semibold text-slate-900">{{ $vente->numero_vente }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $vente->created_at->format('d/m H:i') }} · {{ $vente->user->name ?? '—' }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="font-mono text-sm font-semibold text-slate-900">{{ Montant::format($vente->total_final) }}</span>
                        @if ($libelle)<x-ui.badge :tone="$ton">{{ $libelle }}</x-ui.badge>@endif
                    </div>
                </div>
            @empty
                <x-ui.empty-state icon="receipt" title="Aucune vente">Les ventes apparaîtront ici.</x-ui.empty-state>
            @endforelse
        </x-ui.card>

        <x-ui.card title="Stock à surveiller" :padding="false">
            <x-slot:actions>
                @if (auth()->user()->canAccessSidebarItem('stock'))
                    <a href="{{ route('stock.alertes') }}" class="text-sm font-semibold text-primary-600 hover:text-primary-700">Alertes</a>
                @endif
            </x-slot:actions>
            @forelse ($produitsRupture as $produit)
                <div class="flex items-center gap-4 border-b border-slate-100 px-5 py-3.5 last:border-0">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $produit->nom }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $produit->categorie }}</p>
                    </div>
                    <div class="w-32 shrink-0">
                        <p class="mb-1 flex justify-between text-xs"><span class="font-mono font-semibold">{{ $produit->quantite_stock }}</span><span class="text-slate-500">seuil {{ $produit->stock_minimum }}</span></p>
                        <x-ui.progress :value="$produit->quantite_stock" :max="max(1, $produit->stock_minimum * 2)" :threshold="$produit->stock_minimum" />
                    </div>
                </div>
            @empty
                <x-ui.empty-state icon="check" title="Stock en ordre">Aucun produit sous le seuil.</x-ui.empty-state>
            @endforelse
        </x-ui.card>
    </div>

    {{-- Meilleures ventes --}}
    @if (count($topProduits))
        @php $avecCategorie = collect($topProduits)->contains(fn ($p) => !empty($p->categorie)); @endphp
        <x-ui.card title="Produits les plus vendus" :padding="false" class="mt-6">
            <x-ui.table class="!rounded-none !border-0">
                <x-slot:head><th>#</th><th>Produit</th>@if ($avecCategorie)<th>Catégorie</th>@endif<th class="!text-right">Quantité vendue</th></x-slot:head>
                @foreach ($topProduits as $index => $produit)
                    <tr>
                        <td class="font-mono text-slate-500">{{ $index + 1 }}</td>
                        <td class="font-semibold text-slate-900">{{ $produit->nom }}</td>
                        @if ($avecCategorie)<td><x-ui.badge>{{ $produit->categorie ?? '—' }}</x-ui.badge></td>@endif
                        <td class="text-right font-mono font-semibold">{{ Montant::format($produit->total_quantite) }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endif
@endsection

@push('scripts')
    <script>
        // Attendre les polices : sinon Chart.js mesure les libellés avec la police de secours et les rogne
        document.addEventListener('DOMContentLoaded', () => document.fonts.ready.then(() => {
            const rgb = (n) => getComputedStyle(document.documentElement).getPropertyValue('--primary-' + n).trim();
            const primaire = `rgb(${rgb(600)})`;
            Chart.defaults.font.family = '"Plus Jakarta Sans", sans-serif';
            Chart.defaults.color = '#64748b';

            const ventes = document.getElementById('graphique-ventes');
            if (ventes) {
                new Chart(ventes, {
                    type: 'bar',
                    data: {
                        labels: @json($ventesChart['labels'] ?? []),
                        datasets: [{ data: @json($ventesChart['data'] ?? []), backgroundColor: `rgb(${rgb(500)} / 0.85)`, hoverBackgroundColor: primaire, borderRadius: 8, maxBarThickness: 42 }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => new Intl.NumberFormat('fr-FR').format(c.parsed.y) + ' {{ $devise }}' } } },
                        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' }, border: { display: false } } },
                    },
                });
            }

            const categories = document.getElementById('graphique-categories');
            if (categories) {
                new Chart(categories, {
                    type: 'doughnut',
                    data: {
                        labels: @json($produitsChart['labels'] ?? []),
                        datasets: [{ data: @json($produitsChart['data'] ?? []), backgroundColor: [600, 400, 300, 200, 800, 500, 100].map((n) => `rgb(${rgb(n)})`), borderWidth: 0 }],
                    },
                    options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } } } },
                });
            }
        }));
    </script>
@endpush
