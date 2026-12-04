@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $u = auth()->user();
    // Mêmes règles que EmployeController::verifierAccesEmploye() : un propriétaire ne modifie que des employés
    // de sa boutique (la liste est déjà limitée à sa boutique), jamais son propre compte ni un administrateur
    $peutModifier = fn ($e) => $u->isSuperAdmin() || $e->role === 'employe';
    $peutAgir = fn ($e) => $peutModifier($e) && $e->id !== $u->id;
    $filtresActifs = request()->hasAny(['search', 'boutique_id', 'statut', 'role']);
    $champ = 'block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
@endphp

@section('title', 'Employés')

@section('content')
    <div x-data="{ cible: { nom: '', url: '' } }">
        <x-ui.page-header title="Employés" subtitle="Gérez les comptes de votre équipe et leurs permissions.">
            <x-ui.button :href="route('employes.create')" icon="user-plus">Ajouter un employé</x-ui.button>
        </x-ui.page-header>

        {{-- Chiffres clés --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
            <x-ui.stat label="Total comptes" :value="Montant::format($stats['total_employes'] ?? 0)" icon="users" />
            <x-ui.stat label="Actifs" :value="Montant::format($stats['employes_actifs'] ?? 0)" icon="user-check" tone="success" />
            <x-ui.stat label="Inactifs" :value="Montant::format($stats['employes_inactifs'] ?? 0)" icon="user-x" tone="warning" />
        </div>

        {{-- Filtres --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
            <form method="GET" action="{{ route('employes.index') }}" class="grid gap-3 md:grid-cols-[minmax(0,1fr)_220px_180px_auto]">
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Nom, email ou téléphone…" aria-label="Recherche"
                        class="block w-full rounded-xl border-slate-300 py-2.5 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                </div>
                <select name="boutique_id" aria-label="Boutique" class="{{ $champ }}">
                    <option value="">Toutes les boutiques</option>
                    @foreach ($boutiques as $boutique)
                        <option value="{{ $boutique->id }}" @selected((string) request('boutique_id') === (string) $boutique->id)>{{ $boutique->nom }}</option>
                    @endforeach
                </select>
                <select name="statut" aria-label="Statut" class="{{ $champ }}">
                    <option value="">Tous les statuts</option>
                    <option value="actif" @selected(request('statut') === 'actif')>Actif</option>
                    <option value="inactif" @selected(request('statut') === 'inactif')>Inactif</option>
                </select>
                @if (request()->filled('role'))
                    <input type="hidden" name="role" value="{{ request('role') }}">
                @endif
                <div class="flex gap-2">
                    <x-ui.button type="submit" icon="search" class="flex-1 md:flex-none">Filtrer</x-ui.button>
                    @if ($filtresActifs)
                        <x-ui.button :href="route('employes.index')" variant="ghost">Effacer</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tableau --}}
        @if ($employes->count())
            <x-ui.table class="mt-6">
                <x-slot:head>
                    <th>Employé</th>
                    <th>Contact</th>
                    <th>Boutique</th>
                    <th>Statut</th>
                    <th>Créé le</th>
                    <th class="!text-right">Actions</th>
                </x-slot:head>

                @foreach ($employes as $employe)
                    <tr>
                        <td>
                            <div class="flex min-w-[12rem] items-center gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-primary-50 text-sm font-bold text-primary-700">{{ mb_strtoupper(mb_substr($employe->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <a href="{{ route('employes.show', $employe) }}" class="block truncate font-semibold text-slate-900 hover:text-primary-700" title="{{ $employe->name }}">{{ $employe->name }}</a>
                                    <p class="text-xs text-slate-500">{{ $employe->role === 'admin' ? 'Administrateur' : 'Employé' }}@if ($employe->id === $u->id) · vous @endif</p>
                                </div>
                            </div>
                        </td>
                        <td>
                            <p class="max-w-[14rem] truncate text-slate-900">{{ $employe->email }}</p>
                            @if ($employe->telephone)<p class="font-mono text-xs text-slate-500">{{ $employe->telephone }}</p>@endif
                        </td>
                        <td class="whitespace-nowrap">
                            @if ($employe->boutique)
                                <x-ui.badge tone="info">{{ $employe->boutique->nom }}</x-ui.badge>
                            @elseif ($employe->role === 'admin')
                                <x-ui.badge>Toutes les boutiques</x-ui.badge>
                            @else
                                <x-ui.badge tone="warning">Aucune boutique</x-ui.badge>
                            @endif
                        </td>
                        <td>
                            @if ($employe->actif)
                                <x-ui.badge tone="success" dot>Actif</x-ui.badge>
                            @else
                                <x-ui.badge tone="danger" dot>Inactif</x-ui.badge>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <p class="text-slate-900">{{ $employe->created_at?->format('d/m/Y') }}</p>
                            <p class="text-xs text-slate-500">{{ $employe->created_at?->format('H:i') }}</p>
                        </td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('employes.show', $employe) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir le profil" aria-label="Voir le profil de {{ $employe->name }}">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </a>
                                <a href="{{ route('employes.ventes', $employe) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir les ventes" aria-label="Ventes de {{ $employe->name }}">
                                    <i data-lucide="shopping-cart" class="h-4 w-4"></i>
                                </a>
                                @if ($peutModifier($employe))
                                    <a href="{{ route('employes.edit', $employe) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Modifier" aria-label="Modifier {{ $employe->name }}">
                                        <i data-lucide="pencil" class="h-4 w-4"></i>
                                    </a>
                                @endif
                                @if ($employe->role === 'employe')
                                    <a href="{{ route('employes.permissions', $employe) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Gérer les permissions" aria-label="Permissions de {{ $employe->name }}">
                                        <i data-lucide="shield-check" class="h-4 w-4"></i>
                                    </a>
                                @endif
                                @if ($peutAgir($employe))
                                    <form method="POST" action="{{ route('employes.toggle-status', $employe) }}">
                                        @csrf
                                        <button type="submit" @class(['grid h-8 w-8 place-items-center rounded-lg text-slate-500',
                                            'hover:bg-amber-50 hover:text-amber-700' => $employe->actif, 'hover:bg-emerald-50 hover:text-emerald-700' => !$employe->actif])
                                            title="{{ $employe->actif ? 'Désactiver' : 'Activer' }}" aria-label="{{ ($employe->actif ? 'Désactiver ' : 'Activer ') . $employe->name }}">
                                            <i data-lucide="power" class="h-4 w-4"></i>
                                        </button>
                                    </form>
                                    <button type="button" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600" title="Supprimer" aria-label="Supprimer {{ $employe->name }}"
                                        x-on:click="cible = { nom: @js($employe->name), url: @js(route('employes.destroy', $employe)) }; $dispatch('open-modal', 'supprimer-employe')">
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $employes->withQueryString()->links('pagination::tailwind') }}</div>
        @else
            <x-ui.card class="mt-6">
                <x-ui.empty-state icon="users" title="Aucun employé trouvé">
                    {{ $filtresActifs ? 'Aucun compte ne correspond à ces filtres.' : 'Commencez par créer vos premiers employés.' }}
                </x-ui.empty-state>
            </x-ui.card>
        @endif

        {{-- Confirmation de suppression --}}
        <x-ui.modal name="supprimer-employe" title="Supprimer le compte">
            <p class="text-sm text-slate-600">Le compte de <span class="font-semibold text-slate-900" x-text="cible.nom"></span> sera définitivement supprimé. Cette action est irréversible ; un compte ayant déjà enregistré des ventes ne peut pas être supprimé (désactivez-le plutôt).</p>
            <form method="POST" :action="cible.url" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-employe')">Annuler</x-ui.button>
                <x-ui.button type="submit" variant="danger">Supprimer définitivement</x-ui.button>
            </form>
        </x-ui.modal>
    </div>
@endsection
