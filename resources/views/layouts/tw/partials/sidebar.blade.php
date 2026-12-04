@php
    $u = auth()->user();
    $item = fn (string $label, string $route, string|array $actif, string $icone, bool $badge = false) =>
        compact('label', 'route', 'actif', 'icone', 'badge');

    if ($u->isSuperAdmin()) {
        $groupes = [
            'Administration' => [
                $item('Dashboard Admin', 'admin.dashboard', 'admin.dashboard', 'layout-dashboard'),
                $item('Boutiques', 'admin.boutiques.index', 'admin.boutiques.*', 'store'),
                $item('Paiements', 'admin.paiements.index', 'admin.paiements.*', 'wallet'),
                $item('Contrats', 'admin.contrats.index', 'admin.contrats.*', 'file-text'),
                $item('Statistiques', 'admin.statistiques.index', 'admin.statistiques.*', 'trending-up'),
                $item('Notifications', 'admin.notifications.index', 'admin.notifications.*', 'bell', true),
                $item('Support & Assistance', 'admin.support.index', 'admin.support.*', 'life-buoy'),
                $item('Paramètres Système', 'admin.parametres.index', 'admin.parametres.*', 'settings'),
                $item('Archivage', 'archives.index', 'archives.*', 'archive'),
            ],
        ];
    } else {
        $peut = fn (string $onglet) => $u->canAccessSidebarItem($onglet);
        $groupes = [
            '' => array_filter([
                $item('Notifications', 'notifications.index', 'notifications.*', 'bell', true),
                $peut('dashboard') ? $item('Tableau de bord', 'dashboard', 'dashboard', 'layout-dashboard') : null,
            ]),
            'Ventes' => array_filter([
                $peut('point_vente') ? $item('Point de vente', 'ventes.pos', 'ventes.pos', 'shopping-cart') : null,
                $peut('historique_ventes') ? $item('Historique ventes', 'ventes.index', ['ventes.index', 'ventes.show'], 'history') : null,
                $peut('recapitulatif_ventes') ? $item('Récapitulatif ventes', 'factures.index', 'factures.*', 'receipt') : null,
            ]),
            'Gestion' => array_filter([
                $peut('produits') ? $item('Produits / articles', 'produits.index', 'produits.*', 'package') : null,
                $peut('categories') ? $item('Catégories', 'categories.index', 'categories.*', 'tags') : null,
                $peut('stock') ? $item('Stock', 'stock.index', 'stock.*', 'warehouse') : null,
                $peut('clients') ? $item('Clients', 'clients.index', 'clients.*', 'users') : null,
                $peut('fournisseurs') ? $item('Fournisseurs', 'fournisseurs.index', 'fournisseurs.*', 'truck') : null,
            ]),
            'Financier' => array_filter([
                $peut('caisse') ? $item('Caisse', 'caisse.index', 'caisse.*', 'banknote') : null,
                $peut('depenses') ? $item('Dépenses', 'depenses.index', 'depenses.*', 'wallet') : null,
                $peut('rapports') ? $item('Rapports', 'rapports.index', 'rapports.*', 'trending-up') : null,
            ]),
            'Administration' => $u->isOwner() ? array_filter([
                $peut('archivage') ? $item('Archivage', 'archives.index', 'archives.*', 'archive') : null,
                $peut('boutiques') ? $item('Boutiques', 'boutiques.index', 'boutiques.*', 'store') : null,
                $peut('employes') ? $item('Employés', 'employes.index', 'employes.*', 'user-cog') : null,
                $item('Historique des modifications', 'historique.ventes.index', 'historique.*', 'history'),
                $item('Bugs ou Assistance', 'tickets.index', 'tickets.*', 'life-buoy'),
                $item('Conditions générales', 'conditions-generales.index', 'conditions-generales.*', 'file-text'),
            ]) : [],
        ];
    }

    $role = $u->isSuperAdmin() ? 'Super administrateur' : ($u->isOwner() ? 'Administrateur' : 'Employé');
    $initiales = collect(explode(' ', trim($u->name)))->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->implode('');
    $boutiqueNom = $u->isSuperAdmin() ? ($boutiqueActive->nom ?? null) : ($u->boutique->nom ?? null);
@endphp

<aside class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform lg:translate-x-0"
    :class="sidebar && '!translate-x-0'">
    <div class="flex h-16 shrink-0 items-center justify-between px-6">
        <a href="{{ $u->isSuperAdmin() ? route('admin.dashboard') : route('dashboard') }}"><x-ui.logo class="text-lg" /></a>
        <button type="button" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden" x-on:click="sidebar = false" aria-label="Fermer le menu">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    {{-- Boutique active --}}
    <div class="px-4">
        @if ($u->isSuperAdmin())
            <a href="{{ route('boutiques.index') }}" class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 hover:bg-slate-100">
                <span @class(['h-2 w-2 shrink-0 rounded-full', 'bg-emerald-500' => $boutiqueNom, 'bg-slate-300' => !$boutiqueNom])></span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-semibold text-slate-900">{{ $boutiqueNom ?? 'Choisir une boutique' }}</span>
                    <span class="block text-xs text-slate-500">{{ $boutiqueNom ? 'Changer de boutique' : 'Aucune boutique sélectionnée' }}</span>
                </span>
                <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400"></i>
            </a>
        @elseif ($boutiqueNom)
            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-500"></span>
                <span class="block min-w-0 truncate text-sm font-semibold text-slate-900" title="{{ $boutiqueNom }}">{{ $boutiqueNom }}</span>
            </div>
        @endif
    </div>

    <nav class="mt-4 flex-1 space-y-6 overflow-y-auto px-4 pb-4">
        @foreach ($groupes as $titre => $liens)
            @if (count($liens))
                <div>
                    @if ($titre)
                        <p class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $titre }}</p>
                    @endif
                    <ul class="space-y-0.5">
                        @foreach ($liens as $lien)
                            @php $actif = request()->routeIs(...(array) $lien['actif']); @endphp
                            <li>
                                <a href="{{ route($lien['route']) }}" @class([
                                    'group flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                    'bg-primary-50 text-primary-700' => $actif,
                                    'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => !$actif,
                                ])>
                                    <i data-lucide="{{ $lien['icone'] }}" @class(['h-[18px] w-[18px]', 'text-primary-600' => $actif, 'text-slate-400 group-hover:text-slate-600' => !$actif])></i>
                                    <span class="flex-1 truncate">{{ $lien['label'] }}</span>
                                    @if ($lien['badge'] && ($notificationCount ?? 0) > 0)
                                        <span class="rounded-full bg-red-500 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-white">{{ $notificationCount }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </nav>

    {{-- Utilisateur connecté --}}
    <div class="border-t border-slate-100 p-4">
        <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-3">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-primary-100 text-sm font-bold text-primary-700">{{ $initiales }}</span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold text-slate-900">{{ $u->name }}</span>
                <span class="block truncate text-xs text-slate-500">{{ $role }}</span>
            </span>
        </div>
    </div>
</aside>
