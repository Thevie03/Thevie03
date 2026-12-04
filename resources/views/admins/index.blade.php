@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $filtresActifs = request()->hasAny(['search', 'boutique_id', 'statut']);
    $classeSelect = 'block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
@endphp

@section('title', 'Administrateurs')

@section('content')
    <div x-data="{ cible: { nom: '', url: '' } }">
        <x-ui.page-header title="Gestion des administrateurs" subtitle="Gérez les administrateurs du système.">
            <x-ui.button :href="route('admins.create')" icon="user-plus">Ajouter un administrateur</x-ui.button>
        </x-ui.page-header>

        {{-- Chiffres clés --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
            <x-ui.stat label="Total admins" :value="Montant::format($stats['total_admins'])" icon="shield" />
            <x-ui.stat label="Admins actifs" :value="Montant::format($stats['admins_actifs'])" icon="user-check" tone="success" />
            <x-ui.stat label="Admins inactifs" :value="Montant::format($stats['admins_inactifs'])" icon="user-x" tone="warning" />
        </div>

        {{-- Filtres --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
            <form method="GET" action="{{ route('admins.index') }}" class="grid gap-3 md:grid-cols-[minmax(0,1fr)_220px_180px_auto]">
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" id="search" name="search" value="{{ request('search') }}" placeholder="Nom, email ou téléphone" aria-label="Rechercher"
                        class="block w-full rounded-xl border-slate-300 py-2.5 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                </div>
                <select id="boutique_id" name="boutique_id" aria-label="Boutique" class="{{ $classeSelect }}">
                    <option value="">Toutes les boutiques</option>
                    @foreach ($boutiques as $boutique)
                        <option value="{{ $boutique->id }}" @selected(request('boutique_id') == $boutique->id)>{{ $boutique->nom }}</option>
                    @endforeach
                </select>
                <select id="statut" name="statut" aria-label="Statut" class="{{ $classeSelect }}">
                    <option value="">Tous les statuts</option>
                    <option value="actif" @selected(request('statut') == 'actif')>Actif</option>
                    <option value="inactif" @selected(request('statut') == 'inactif')>Inactif</option>
                </select>
                <div class="flex gap-2">
                    <x-ui.button type="submit" icon="search" class="flex-1 md:flex-none">Rechercher</x-ui.button>
                    @if ($filtresActifs)
                        <x-ui.button :href="route('admins.index')" variant="ghost">Effacer</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tableau --}}
        @if ($admins->count() > 0)
            <p class="mt-6 text-sm text-slate-500">Administrateurs : <span class="font-mono font-semibold text-slate-900">{{ $admins->total() }}</span></p>
            <x-ui.table class="mt-3">
                <x-slot:head>
                    <th>Administrateur</th>
                    <th>Contact</th>
                    <th>Boutique</th>
                    <th>Statut</th>
                    <th>Créé le</th>
                    <th class="!text-right">Actions</th>
                </x-slot:head>
                @foreach ($admins as $admin)
                    @php
                        // Même règle que AdminController : ni le super admin ni son propre compte ne peuvent être désactivés ou supprimés
                        $protege = $admin->isSuperAdmin() || $admin->id === auth()->id();
                    @endphp
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-primary-50 text-sm font-bold text-primary-700">{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <a href="{{ route('admins.show', $admin) }}" class="font-semibold text-slate-900 hover:text-primary-700">{{ $admin->name }}</a>
                                    <p class="font-mono text-xs text-slate-500">ID : {{ $admin->id }}</p>
                                </div>
                            </div>
                        </td>
                        <td>
                            <p class="font-medium text-slate-900">{{ $admin->email }}</p>
                            <p class="inline-flex items-center gap-1 text-xs text-slate-500"><i data-lucide="phone" class="h-3.5 w-3.5"></i>{{ $admin->telephone }}</p>
                        </td>
                        <td>
                            @if ($admin->boutique)
                                <x-ui.badge tone="info">{{ $admin->boutique->nom }}</x-ui.badge>
                            @else
                                <x-ui.badge>Toutes les boutiques</x-ui.badge>
                            @endif
                        </td>
                        <td>
                            @if ($admin->actif)
                                <x-ui.badge tone="success" dot>Actif</x-ui.badge>
                            @else
                                <x-ui.badge tone="danger" dot>Inactif</x-ui.badge>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <p class="text-slate-900">{{ $admin->created_at?->format('d/m/Y') }}</p>
                            <p class="text-xs text-slate-500">{{ $admin->created_at?->format('H:i') }}</p>
                        </td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('admins.show', $admin) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir le profil" aria-label="Voir {{ $admin->name }}">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </a>
                                <a href="{{ route('admins.edit', $admin) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Modifier" aria-label="Modifier {{ $admin->name }}">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </a>
                                @unless ($protege)
                                    <form method="POST" action="{{ route('admins.toggle-status', $admin) }}">
                                        @csrf
                                        <button type="submit" @class(['grid h-8 w-8 place-items-center rounded-lg', 'text-amber-700 hover:bg-amber-50' => $admin->actif, 'text-emerald-700 hover:bg-emerald-50' => !$admin->actif])
                                            title="{{ $admin->actif ? 'Désactiver' : 'Activer' }}" aria-label="{{ $admin->actif ? 'Désactiver' : 'Activer' }} {{ $admin->name }}">
                                            <i data-lucide="power" class="h-4 w-4"></i>
                                        </button>
                                    </form>
                                    <button type="button" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600" title="Supprimer" aria-label="Supprimer {{ $admin->name }}"
                                        x-on:click="cible = { nom: @js($admin->name), url: @js(route('admins.destroy', $admin)) }; $dispatch('open-modal', 'supprimer-admin')">
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                    </button>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $admins->withQueryString()->links('pagination::tailwind') }}</div>
        @else
            <x-ui.card class="mt-6">
                <x-ui.empty-state icon="shield" title="Aucun administrateur trouvé">
                    @if ($filtresActifs)
                        Aucun administrateur ne correspond à ces filtres.
                    @else
                        Commencez par créer votre premier administrateur.
                    @endif
                </x-ui.empty-state>
            </x-ui.card>
        @endif

        {{-- Confirmation de suppression --}}
        <x-ui.modal name="supprimer-admin" title="Confirmation de suppression">
            <p class="text-sm text-slate-600">L'administrateur <span class="font-semibold text-slate-900" x-text="cible.nom"></span> sera définitivement supprimé.</p>
            <div class="mt-3 flex items-start gap-2 rounded-xl bg-red-50 px-3.5 py-3 text-sm text-red-800">
                <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
                <p><strong>Attention :</strong> cette action est irréversible.</p>
            </div>
            <form method="POST" :action="cible.url" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-admin')">Annuler</x-ui.button>
                <x-ui.button type="submit" variant="danger" icon="trash-2">Supprimer définitivement</x-ui.button>
            </form>
        </x-ui.modal>
    </div>
@endsection
