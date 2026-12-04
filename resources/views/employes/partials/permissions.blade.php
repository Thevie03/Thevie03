{{--
    Cases à cocher des permissions (création / modification / page Permissions).
    Variables : $permissions (groupées par module), $sidebarPermissions (optionnel), $coches (ids cochés)
    Tous les champs portent name="permissions[]" (inchangé).
--}}
@php
    $coches = array_map('intval', (array) ($coches ?? []));
    $sidebarPermissions = $sidebarPermissions ?? collect();
    $modules = [
        'produits' => 'package', 'ventes' => 'shopping-cart', 'stock' => 'warehouse', 'depenses' => 'banknote',
        'caisse' => 'wallet', 'rapports' => 'chart-column', 'employes' => 'users', 'categories' => 'tags',
        'clients' => 'users', 'fournisseurs' => 'truck', 'sidebar' => 'menu',
    ];
    $sidebarItems = [
        'dashboard' => ['layout-dashboard', 'Tableau de bord'],
        'point_vente' => ['shopping-cart', 'Point de vente'],
        'historique_ventes' => ['history', 'Historique ventes'],
        'recapitulatif_ventes' => ['trending-up', 'Récapitulatif ventes'],
        'produits' => ['package', 'Produits / articles'],
        'categories' => ['tags', 'Catégories'],
        'stock' => ['warehouse', 'Stock'],
        'clients' => ['users', 'Clients'],
        'fournisseurs' => ['truck', 'Fournisseurs'],
        'caisse' => ['wallet', 'Caisse'],
        'depenses' => ['receipt', 'Dépenses'],
        'rapports' => ['chart-column', 'Rapports'],
        'archivage' => ['archive', 'Archivage'],
        'boutiques' => ['store', 'Boutiques'],
        'employes' => ['user-cog', 'Employés'],
    ];
    // Coche « Tout sélectionner » : agit sur les cases [data-permission] du bloc [data-groupe] le plus proche
    $toutCocher = "\$el.closest('[data-groupe]').querySelectorAll('[data-permission]').forEach(c => c.checked = \$el.checked)";
    $etatInitial = "const c = [...\$el.closest('[data-groupe]').querySelectorAll('[data-permission]')]; \$el.checked = c.length > 0 && c.every(x => x.checked)";
    $case = 'h-4 w-4 shrink-0 rounded border-slate-300 text-primary-600 focus:ring-primary-500';
@endphp

{{-- Permissions par module --}}
<div data-groupe class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-sm font-semibold text-slate-900">Permissions d'accès</h3>
            <p class="text-xs text-slate-500">Actions autorisées dans chaque module.</p>
        </div>
        <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-primary-50 px-3 py-2 text-sm font-semibold text-primary-700">
            <input type="checkbox" class="{{ $case }}" x-on:change="{{ $toutCocher }}" x-init="{{ $etatInitial }}">
            Tout sélectionner
        </label>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($permissions as $module => $modulePermissions)
            <div data-groupe class="rounded-xl border border-slate-200">
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/80 px-4 py-2.5">
                    <p class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                        <i data-lucide="{{ $modules[$module] ?? 'settings' }}" class="h-4 w-4 text-primary-600"></i>
                        {{ ucfirst($module) }}
                    </p>
                    <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-slate-500">
                        <input type="checkbox" class="{{ $case }}" x-on:change="{{ $toutCocher }}" x-init="{{ $etatInitial }}">
                        Tout
                    </label>
                </div>
                <div class="space-y-2.5 p-4">
                    @foreach ($modulePermissions as $permission)
                        <label for="permission_{{ $permission->id }}" class="flex cursor-pointer items-start gap-2.5 text-sm">
                            <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" id="permission_{{ $permission->id }}" @checked(in_array((int) $permission->id, $coches, true)) data-permission class="{{ $case }} mt-0.5">
                            <span>
                                <span class="font-medium text-slate-900">{{ ucfirst($permission->action) }}</span>
                                @if ($permission->description)
                                    <span class="block text-xs text-slate-500">{{ $permission->description }}</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- Onglets du menu --}}
@if ($sidebarPermissions->count())
    <div data-groupe class="mt-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Onglets visibles dans le menu</h3>
                <p class="text-xs text-slate-500">Cochez les onglets que l'employé pourra voir. Les administrateurs ont accès à tous les onglets.</p>
            </div>
            <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-primary-50 px-3 py-2 text-sm font-semibold text-primary-700">
                <input type="checkbox" class="{{ $case }}" x-on:change="{{ $toutCocher }}" x-init="{{ $etatInitial }}">
                Tout sélectionner
            </label>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($sidebarPermissions as $permission)
                @php $item = $sidebarItems[$permission->action] ?? null; @endphp
                @if ($item)
                    <label for="sidebar_permission_{{ $permission->id }}" class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm hover:bg-slate-50">
                        <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" id="sidebar_permission_{{ $permission->id }}" @checked(in_array((int) $permission->id, $coches, true)) data-permission class="{{ $case }}">
                        <i data-lucide="{{ $item[0] }}" class="h-4 w-4 text-primary-600"></i>
                        <span class="font-medium text-slate-900">{{ $item[1] }}</span>
                    </label>
                @endif
            @endforeach
        </div>
    </div>
@endif
