@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    // Le contrôleur n'exige que l'accès à l'onglet « clients » : toutes les actions sont ouvertes à qui voit la page
    $filtresActifs = request()->hasAny(['search', 'statut']);
@endphp

@section('title', 'Clients')

@section('content')
    <div x-data="{ cible: { nom: '', url: '' } }">
        <x-ui.page-header title="Clients" subtitle="Gérez vos clients et leur historique d'achats.">
            <x-ui.button :href="route('clients.create')" icon="user-plus">Ajouter un client</x-ui.button>
        </x-ui.page-header>

        {{-- Chiffres clés --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
            <x-ui.stat label="Total clients" :value="Montant::format($stats['total_clients'])" icon="users" />
            <x-ui.stat label="Clients actifs" :value="Montant::format($stats['clients_actifs'])" icon="user-check" tone="success" />
            <x-ui.stat label="Clients inactifs" :value="Montant::format($stats['clients_inactifs'])" icon="user-x" tone="warning" />
        </div>

        {{-- Filtres --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
            <form method="GET" action="{{ route('clients.index') }}" class="grid gap-3 md:grid-cols-[minmax(0,1fr)_200px_auto]">
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Nom, email ou téléphone…" aria-label="Recherche"
                        class="block w-full rounded-xl border-slate-300 py-2.5 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                </div>
                <select name="statut" aria-label="Statut" class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                    <option value="">Tous les statuts</option>
                    <option value="actif" @selected(request('statut') === 'actif')>Actif</option>
                    <option value="inactif" @selected(request('statut') === 'inactif')>Inactif</option>
                </select>
                <div class="flex gap-2">
                    <x-ui.button type="submit" icon="filter" class="flex-1 md:flex-none">Filtrer</x-ui.button>
                    @if ($filtresActifs)
                        <x-ui.button :href="route('clients.index')" variant="ghost">Effacer</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tableau --}}
        @if ($clients->count())
            <x-ui.table class="mt-6">
                <x-slot:head>
                    <th>Client</th>
                    <th>Contact</th>
                    <th>Ville</th>
                    <th class="!text-right">Points</th>
                    <th>Statut</th>
                    <th class="!text-right">Actions</th>
                </x-slot:head>

                @foreach ($clients as $client)
                    <tr>
                        <td>
                            <div class="flex min-w-[12rem] max-w-[16rem] items-center gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-primary-50 text-sm font-bold text-primary-700">
                                    {{ mb_strtoupper(mb_substr($client->prenom ?? '', 0, 1) . mb_substr($client->nom ?? '', 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <a href="{{ route('clients.show', $client) }}" class="block truncate font-semibold text-slate-900 hover:text-primary-700" title="{{ $client->nom_complet }}">{{ $client->nom_complet }}</a>
                                    @if ($client->notes)
                                        <p class="truncate text-xs text-slate-500">{{ Str::limit($client->notes, 30) }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <p class="whitespace-nowrap text-slate-900">{{ $client->telephone ?? '—' }}</p>
                            @if ($client->email)
                                <p class="text-xs text-slate-500">{{ $client->email }}</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">{{ $client->ville ?? '—' }}</td>
                        <td class="whitespace-nowrap text-right font-mono">{{ Montant::format($client->solde_points) }} <span class="font-sans text-xs text-slate-500">pts</span></td>
                        <td>
                            @if ($client->actif)
                                <x-ui.badge tone="success" dot>Actif</x-ui.badge>
                            @else
                                <x-ui.badge tone="danger" dot>Inactif</x-ui.badge>
                            @endif
                        </td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('clients.show', $client) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir" aria-label="Voir {{ $client->nom_complet }}">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </a>
                                <a href="{{ route('clients.edit', $client) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Modifier" aria-label="Modifier {{ $client->nom_complet }}">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </a>
                                <form method="POST" action="{{ route('clients.toggle', $client) }}">
                                    @csrf
                                    <button type="submit" @class(['grid h-8 w-8 place-items-center rounded-lg text-slate-500',
                                        'hover:bg-amber-50 hover:text-amber-700' => $client->actif, 'hover:bg-emerald-50 hover:text-emerald-700' => !$client->actif])
                                        title="{{ $client->actif ? 'Désactiver' : 'Activer' }}" aria-label="{{ $client->actif ? 'Désactiver' : 'Activer' }} {{ $client->nom_complet }}">
                                        <i data-lucide="{{ $client->actif ? 'power' : 'circle-check' }}" class="h-4 w-4"></i>
                                    </button>
                                </form>
                                <button type="button" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600" title="Supprimer" aria-label="Supprimer {{ $client->nom_complet }}"
                                    x-on:click="cible = { nom: @js($client->nom_complet), url: @js(route('clients.destroy', $client)) }; $dispatch('open-modal', 'supprimer-client')">
                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $clients->withQueryString()->links('pagination::tailwind') }}</div>
        @else
            <x-ui.card class="mt-6">
                <x-ui.empty-state icon="users" title="Aucun client trouvé">
                    @if ($filtresActifs)
                        Aucun client ne correspond à ces filtres.
                    @else
                        Commencez par créer vos premiers clients.
                    @endif
                </x-ui.empty-state>
                @unless ($filtresActifs)
                    <div class="-mt-4 flex justify-center pb-4">
                        <x-ui.button :href="route('clients.create')" icon="user-plus">Ajouter un client</x-ui.button>
                    </div>
                @endunless
            </x-ui.card>
        @endif

        {{-- Confirmation de suppression --}}
        <x-ui.modal name="supprimer-client" title="Supprimer le client">
            <p class="text-sm text-slate-600">Le client <span class="font-semibold text-slate-900" x-text="cible.nom"></span> sera définitivement supprimé. Un client ayant des ventes ne peut pas être supprimé.</p>
            <form method="POST" :action="cible.url" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-client')">Annuler</x-ui.button>
                <x-ui.button type="submit" variant="danger">Supprimer</x-ui.button>
            </form>
        </x-ui.modal>
    </div>
@endsection
