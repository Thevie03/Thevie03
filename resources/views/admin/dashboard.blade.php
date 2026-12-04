@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $statutsAbonnement = [
        'actif' => ['Actif', 'success'],
        'suspendu' => ['Suspendu', 'warning'],
        'expire' => ['Expiré', 'danger'],
    ];
    $benefice = (float) ($stats['benefice_plateforme'] ?? 0);
    $beneficeMois = (float) ($stats['benefice_plateforme_mois'] ?? 0);
@endphp

@section('title', 'Tableau de bord Super Admin')

@section('content')
    <x-ui.page-header title="Tableau de bord Super Admin" subtitle="Vue globale du système et gestion des clients.">
        <x-ui.button :href="route('admin.users.index')" variant="secondary" icon="users">Gérer les utilisateurs</x-ui.button>
        <x-ui.button :href="route('admin.boutiques.index')" variant="secondary" icon="store">Gérer les boutiques</x-ui.button>
        <x-ui.button :href="route('admin.users.create')" icon="user-plus">Nouveau client</x-ui.button>
    </x-ui.page-header>

    {{-- Finances de la plateforme --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
        <x-ui.stat label="Revenus plateforme" :value="Montant::format($stats['revenus_plateforme'] ?? 0)" unit="FCFA" icon="coins"
            trend="up" :hint="Montant::format($stats['revenus_plateforme_mois'] ?? 0) . ' FCFA ce mois'" />
        <x-ui.stat label="Dépenses plateforme" :value="Montant::format($stats['depenses_plateforme'] ?? 0)" unit="FCFA" icon="wallet" tone="danger"
            trend="down" :hint="Montant::format($stats['depenses_plateforme_mois'] ?? 0) . ' FCFA ce mois'" />
        <x-ui.stat label="Bénéfice net" :value="Montant::format($benefice)" unit="FCFA" icon="banknote" class="col-span-2 xl:col-span-1"
            :tone="$benefice >= 0 ? 'success' : 'danger'" :trend="$beneficeMois >= 0 ? 'up' : 'down'"
            :hint="Montant::format($beneficeMois) . ' FCFA ce mois'" />
    </div>

    {{-- Écosystème --}}
    <div class="mt-3 grid grid-cols-2 gap-3 sm:mt-4 sm:gap-4 xl:grid-cols-3">
        <x-ui.stat label="Abonnements actifs" :value="Montant::format($stats['abonnements_actifs'] ?? 0)" icon="credit-card" tone="primary"
            :hint="Montant::format($stats['abonnements_expirent_bientot'] ?? 0) . ' expirent bientôt'" />
        <x-ui.stat label="Boutiques actives" :value="Montant::format($stats['boutiques_actives'] ?? 0)" icon="store" tone="success"
            :hint="Montant::format($stats['boutiques_total'] ?? 0) . ' au total'" />
        <x-ui.stat label="Commerçants" :value="Montant::format($stats['commercants_total'] ?? 0)" icon="users" class="col-span-2 xl:col-span-1"
            :hint="Montant::format($stats['commercants_actifs'] ?? 0) . ' actifs'" />
    </div>

    {{-- Graphiques --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Évolution des abonnements (6 derniers mois)">
            <div class="h-64"><canvas id="graphique-abonnements" aria-label="Nouveaux abonnements par mois" role="img"></canvas></div>
        </x-ui.card>
        <x-ui.card title="Évolution des revenus (6 derniers mois)">
            <div class="h-64"><canvas id="graphique-revenus" aria-label="Revenus de la plateforme par mois" role="img"></canvas></div>
        </x-ui.card>
    </div>

    {{-- Classements --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Top 5 commerçants" :padding="false">
            <x-slot:actions>
                <a href="{{ route('admin.users.index') }}" class="text-sm font-semibold text-primary-600 hover:text-primary-700">Voir tout</a>
            </x-slot:actions>
            @forelse ($topCommercants as $merchant)
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 last:border-b-0">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $merchant->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $merchant->email }}</p>
                    </div>
                    <p class="shrink-0 whitespace-nowrap font-mono text-sm font-semibold text-emerald-700">{{ Montant::format($merchant->chiffre_affaires ?? 0) }} FCFA</p>
                </div>
            @empty
                <x-ui.empty-state icon="users" title="Aucun commerçant pour le moment" />
            @endforelse
        </x-ui.card>

        <x-ui.card title="Top 5 boutiques" :padding="false">
            <x-slot:actions>
                <a href="{{ route('admin.boutiques.index') }}" class="text-sm font-semibold text-primary-600 hover:text-primary-700">Voir tout</a>
            </x-slot:actions>
            @forelse ($topBoutiques as $boutique)
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 last:border-b-0">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $boutique->nom }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $boutique->owner?->name ?? '—' }}</p>
                    </div>
                    <p class="shrink-0 whitespace-nowrap font-mono text-sm font-semibold text-emerald-700">{{ Montant::format($boutique->chiffre_affaires ?? 0) }} FCFA</p>
                </div>
            @empty
                <x-ui.empty-state icon="store" title="Aucune boutique pour le moment" />
            @endforelse
        </x-ui.card>
    </div>

    {{-- Abonnements --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Abonnements récents" :padding="false">
            @forelse ($abonnementsRecents as $abonnement)
                @php [$libelle, $ton] = $statutsAbonnement[$abonnement->statut] ?? [ucfirst((string) $abonnement->statut), 'neutral']; @endphp
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-3 last:border-b-0">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $abonnement->user?->name ?? 'Utilisateur supprimé' }}</p>
                        <p class="text-xs text-slate-500">
                            {{ $abonnement->type_label }} · <span class="font-mono">{{ Montant::format($abonnement->montant) }}</span> FCFA
                            · expire le {{ $abonnement->date_expiration?->format('d/m/Y') ?? '—' }}
                        </p>
                    </div>
                    <x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge>
                </div>
            @empty
                <x-ui.empty-state icon="credit-card" title="Aucun abonnement récent" />
            @endforelse
        </x-ui.card>

        <x-ui.card title="Abonnements expirant bientôt (7 jours)" :padding="false">
            @forelse ($abonnementsAExpirer as $abonnement)
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-3 last:border-b-0">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $abonnement->user?->name ?? 'Utilisateur supprimé' }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $abonnement->user?->email }}</p>
                        <p class="text-xs text-slate-500">Expire le {{ $abonnement->date_expiration?->format('d/m/Y') ?? '—' }}</p>
                    </div>
                    <x-ui.badge tone="warning" dot>{{ max(0, (int) now()->diffInDays($abonnement->date_expiration, false)) }} jours</x-ui.badge>
                </div>
            @empty
                <x-ui.empty-state icon="circle-check" title="Aucun abonnement n'expire bientôt" />
            @endforelse
        </x-ui.card>
    </div>

    {{-- Paiements en attente --}}
    @if ($paiementsEnAttente->count() > 0)
        <div class="mt-6">
            <h2 class="mb-3 flex items-center gap-2 text-sm font-semibold text-slate-900">
                <i data-lucide="hourglass" class="h-4 w-4 text-red-600"></i>
                Paiements en attente de confirmation
            </h2>
            <x-ui.table>
                <x-slot:head>
                    <th>Client</th>
                    <th>Abonnement</th>
                    <th class="!text-right">Montant</th>
                    <th>Mode</th>
                    <th>Date</th>
                    <th>Référence</th>
                    <th class="!text-right">Actions</th>
                </x-slot:head>
                @foreach ($paiementsEnAttente as $paiement)
                    <tr>
                        <td>
                            <p class="font-semibold text-slate-900">{{ $paiement->user?->name ?? 'Utilisateur supprimé' }}</p>
                            <p class="text-xs text-slate-500">{{ $paiement->user?->email }}</p>
                        </td>
                        <td class="whitespace-nowrap">{{ $paiement->abonnement?->type_label ?? '—' }}</td>
                        <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($paiement->montant) }} FCFA</td>
                        <td class="whitespace-nowrap">{{ ucfirst(str_replace('_', ' ', (string) $paiement->mode_paiement)) }}</td>
                        <td class="whitespace-nowrap">{{ $paiement->date_paiement?->format('d/m/Y') ?? '—' }}</td>
                        <td><span class="font-mono text-xs">{{ $paiement->reference ?? '—' }}</span></td>
                        <td>
                            <form method="POST" action="{{ route('admin.paiements.confirmer', $paiement) }}" class="flex justify-end">
                                @csrf
                                <x-ui.button type="submit" size="sm" icon="check">Confirmer</x-ui.button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </div>
    @endif

    {{-- Répartition par devise --}}
    <x-ui.card title="Répartition des boutiques par devise" class="mt-6">
        @if ($revenuParDevise->count())
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($revenuParDevise as $ligne)
                    <div class="rounded-xl border border-slate-200 p-4 text-center">
                        <p class="font-mono text-lg font-semibold text-slate-900">{{ $ligne->devise ?? '—' }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ $ligne->total }} boutique(s)</p>
                    </div>
                @endforeach
            </div>
        @else
            <x-ui.empty-state icon="globe" title="Aucune donnée disponible" />
        @endif
    </x-ui.card>
@endsection

@push('scripts')
    <script>
        // Attendre les polices : sinon Chart.js mesure les libellés avec la police de secours et les rogne
        document.addEventListener('DOMContentLoaded', () => document.fonts.ready.then(() => {
            if (typeof Chart === 'undefined') return;
            const rgb = (n) => getComputedStyle(document.documentElement).getPropertyValue('--primary-' + n).trim();
            const primaire = `rgb(${rgb(600)})`;
            const montant = (v) => new Intl.NumberFormat('fr-FR').format(v) + ' FCFA';
            Chart.defaults.font.family = '"Plus Jakarta Sans", sans-serif';
            Chart.defaults.color = '#64748b';

            const abonnements = document.getElementById('graphique-abonnements');
            if (abonnements) {
                new Chart(abonnements, {
                    type: 'line',
                    data: {
                        labels: @json($evolutionAbonnements['labels'] ?? []),
                        datasets: [{
                            label: 'Nouveaux abonnements',
                            data: @json($evolutionAbonnements['data'] ?? []),
                            borderColor: primaire,
                            backgroundColor: `rgb(${rgb(500)} / 0.12)`,
                            pointBackgroundColor: primaire,
                            tension: 0.35,
                            fill: true,
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false } },
                            y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f1f5f9' }, border: { display: false } },
                        },
                    },
                });
            }

            const revenus = document.getElementById('graphique-revenus');
            if (revenus) {
                new Chart(revenus, {
                    type: 'bar',
                    data: {
                        labels: @json($evolutionRevenus['labels'] ?? []),
                        datasets: [{
                            label: 'Revenus (FCFA)',
                            data: @json($evolutionRevenus['data'] ?? []),
                            backgroundColor: `rgb(${rgb(500)} / 0.85)`,
                            hoverBackgroundColor: primaire,
                            borderRadius: 8,
                            maxBarThickness: 42,
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => 'Revenus : ' + montant(c.parsed.y) } } },
                        scales: {
                            x: { grid: { display: false } },
                            y: { beginAtZero: true, ticks: { precision: 0, callback: (v) => montant(v) }, grid: { color: '#f1f5f9' }, border: { display: false } },
                        },
                    },
                });
            }
        }));
    </script>
@endpush
