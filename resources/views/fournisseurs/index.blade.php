@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    // Le contrôleur n'exige que l'accès à l'onglet « fournisseurs » : toutes les actions sont ouvertes à qui voit la page
    $filtresActifs = request()->hasAny(['search', 'statut']);
@endphp

@section('title', 'Fournisseurs')

@section('content')
    <div x-data="{ cible: { nom: '', url: '' } }">
        <x-ui.page-header title="Fournisseurs" subtitle="Gérez vos fournisseurs et leurs produits.">
            <x-ui.button :href="route('fournisseurs.create')" icon="plus">Ajouter un fournisseur</x-ui.button>
        </x-ui.page-header>

        {{-- Chiffres clés --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
            <x-ui.stat label="Total fournisseurs" :value="Montant::format($stats['total_fournisseurs'])" icon="truck" />
            <x-ui.stat label="Fournisseurs actifs" :value="Montant::format($stats['fournisseurs_actifs'])" icon="circle-check" tone="success" />
            <x-ui.stat label="Fournisseurs inactifs" :value="Montant::format($stats['fournisseurs_inactifs'])" icon="circle-x" tone="warning" />
        </div>

        {{-- Filtres --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
            <form method="GET" action="{{ route('fournisseurs.index') }}" class="grid gap-3 md:grid-cols-[minmax(0,1fr)_200px_auto]">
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
                        <x-ui.button :href="route('fournisseurs.index')" variant="ghost">Effacer</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tableau --}}
        @if ($fournisseurs->count())
            <x-ui.table class="mt-6">
                <x-slot:head>
                    <th>Fournisseur</th>
                    <th>Contact</th>
                    <th>Ville</th>
                    <th class="!text-right">Produits</th>
                    <th>Statut</th>
                    <th class="!text-right">Actions</th>
                </x-slot:head>

                @foreach ($fournisseurs as $fournisseur)
                    <tr>
                        <td>
                            <div class="flex min-w-[12rem] max-w-[16rem] items-center gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-primary-50 text-sm font-bold text-primary-700">
                                    {{ mb_strtoupper(mb_substr($fournisseur->nom ?? '', 0, 2)) }}
                                </span>
                                <div class="min-w-0">
                                    {{-- La fiche fournisseur redirige vers la modification : lien direct --}}
                                    <a href="{{ route('fournisseurs.edit', $fournisseur) }}" class="block truncate font-semibold text-slate-900 hover:text-primary-700" title="{{ $fournisseur->nom }}">{{ $fournisseur->nom }}</a>
                                    @if ($fournisseur->notes)
                                        <p class="truncate text-xs text-slate-500">{{ Str::limit($fournisseur->notes, 30) }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <p class="whitespace-nowrap text-slate-900">{{ $fournisseur->contact_nom ?? '—' }}</p>
                            <p class="whitespace-nowrap text-xs text-slate-500">{{ collect([$fournisseur->telephone, $fournisseur->email])->filter()->implode(' · ') }}</p>
                        </td>
                        <td class="whitespace-nowrap">{{ $fournisseur->ville ?? '—' }}</td>
                        <td class="whitespace-nowrap text-right font-mono">{{ $fournisseur->produits()->count() }}</td>
                        <td>
                            @if ($fournisseur->actif)
                                <x-ui.badge tone="success" dot>Actif</x-ui.badge>
                            @else
                                <x-ui.badge tone="danger" dot>Inactif</x-ui.badge>
                            @endif
                        </td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('fournisseurs.edit', $fournisseur) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Modifier" aria-label="Modifier {{ $fournisseur->nom }}">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </a>
                                <form method="POST" action="{{ route('fournisseurs.toggle', $fournisseur) }}">
                                    @csrf
                                    <button type="submit" @class(['grid h-8 w-8 place-items-center rounded-lg text-slate-500',
                                        'hover:bg-amber-50 hover:text-amber-700' => $fournisseur->actif, 'hover:bg-emerald-50 hover:text-emerald-700' => !$fournisseur->actif])
                                        title="{{ $fournisseur->actif ? 'Désactiver' : 'Activer' }}" aria-label="{{ $fournisseur->actif ? 'Désactiver' : 'Activer' }} {{ $fournisseur->nom }}">
                                        <i data-lucide="{{ $fournisseur->actif ? 'power' : 'circle-check' }}" class="h-4 w-4"></i>
                                    </button>
                                </form>
                                <button type="button" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600" title="Supprimer" aria-label="Supprimer {{ $fournisseur->nom }}"
                                    x-on:click="cible = { nom: @js($fournisseur->nom), url: @js(route('fournisseurs.destroy', $fournisseur)) }; $dispatch('open-modal', 'supprimer-fournisseur')">
                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $fournisseurs->withQueryString()->links('pagination::tailwind') }}</div>
        @else
            <x-ui.card class="mt-6">
                <x-ui.empty-state icon="truck" title="Aucun fournisseur trouvé">
                    @if ($filtresActifs)
                        Aucun fournisseur ne correspond à ces filtres.
                    @else
                        Commencez par créer vos premiers fournisseurs.
                    @endif
                </x-ui.empty-state>
                @unless ($filtresActifs)
                    <div class="-mt-4 flex justify-center pb-4">
                        <x-ui.button :href="route('fournisseurs.create')" icon="plus">Ajouter un fournisseur</x-ui.button>
                    </div>
                @endunless
            </x-ui.card>
        @endif

        {{-- Confirmation de suppression --}}
        <x-ui.modal name="supprimer-fournisseur" title="Supprimer le fournisseur">
            <p class="text-sm text-slate-600">Le fournisseur <span class="font-semibold text-slate-900" x-text="cible.nom"></span> sera définitivement supprimé. Un fournisseur ayant des produits associés ne peut pas être supprimé.</p>
            <form method="POST" :action="cible.url" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-fournisseur')">Annuler</x-ui.button>
                <x-ui.button type="submit" variant="danger">Supprimer</x-ui.button>
            </form>
        </x-ui.modal>
    </div>
@endsection
