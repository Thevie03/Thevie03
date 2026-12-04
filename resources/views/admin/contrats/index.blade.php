@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $statuts = [
        'actif' => ['Actif', 'success'],
        'expire' => ['Expiré', 'warning'],
        'resilie' => ['Résilié', 'danger'],
        'en_attente' => ['En attente', 'neutral'],
    ];
    $filtresActifs = request()->hasAny(['search', 'boutique_id', 'statut']);
@endphp

@section('title', 'Contrats')

@section('content')
    <div x-data="{ cible: { nom: '', url: '' } }">
        <x-ui.page-header title="Gestion des contrats" subtitle="Tous les contrats signés avec les boutiques.">
            <x-ui.button :href="route('admin.contrats.create')" icon="plus">Nouveau contrat</x-ui.button>
        </x-ui.page-header>

        {{-- Chiffres clés --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <x-ui.stat label="Total contrats" :value="Montant::format($stats['total'])" icon="file-text" />
            <x-ui.stat label="Actifs" :value="Montant::format($stats['actifs'])" icon="circle-check" tone="success" />
            <x-ui.stat label="Expirés" :value="Montant::format($stats['expires'])" icon="hourglass" tone="warning" />
            <x-ui.stat label="Résiliés" :value="Montant::format($stats['resilies'])" icon="circle-x" tone="danger" />
        </div>

        {{-- Filtres --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
            <form method="GET" action="{{ route('admin.contrats.index') }}" class="grid gap-3 md:grid-cols-[minmax(0,1fr)_220px_200px_auto]">
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Rechercher par numéro, boutique…" aria-label="Recherche"
                        class="block w-full rounded-xl border-slate-300 py-2.5 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                </div>
                <select name="boutique_id" aria-label="Boutique" class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                    <option value="">Toutes les boutiques</option>
                    @foreach ($boutiques as $boutique)
                        <option value="{{ $boutique->id }}" @selected(request('boutique_id') == $boutique->id)>{{ $boutique->nom }}</option>
                    @endforeach
                </select>
                <select name="statut" aria-label="Statut" class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                    <option value="">Tous les statuts</option>
                    @foreach ($statuts as $valeur => [$libelle])
                        <option value="{{ $valeur }}" @selected(request('statut') === $valeur)>{{ $libelle }}</option>
                    @endforeach
                </select>
                <div class="flex gap-2">
                    <x-ui.button type="submit" icon="search" class="flex-1 md:flex-none">Rechercher</x-ui.button>
                    @if ($filtresActifs)
                        <x-ui.button :href="route('admin.contrats.index')" variant="ghost">Effacer</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tableau --}}
        @if ($contrats->count())
            <x-ui.table class="mt-6">
                <x-slot:head>
                    <th>N° contrat</th>
                    <th>Boutique</th>
                    <th>Type</th>
                    <th>Signature</th>
                    <th>Expiration</th>
                    <th class="!text-right">Montant</th>
                    <th>Statut</th>
                    <th class="!text-right">Actions</th>
                </x-slot:head>

                @foreach ($contrats as $contrat)
                    @php [$libelle, $ton] = $statuts[$contrat->statut] ?? [ucfirst($contrat->statut), 'neutral']; @endphp
                    <tr>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('admin.contrats.show', $contrat) }}" class="font-mono font-semibold text-slate-900 hover:text-primary-700">{{ $contrat->numero_contrat }}</a>
                        </td>
                        <td>
                            <p class="font-semibold text-slate-900">{{ $contrat->boutique?->nom ?? '—' }}</p>
                            <p class="text-xs text-slate-500">{{ $contrat->boutique?->owner?->name ?? 'N/A' }}</p>
                        </td>
                        <td><x-ui.badge tone="info">{{ ucfirst($contrat->type_contrat) }}</x-ui.badge></td>
                        <td class="whitespace-nowrap">{{ $contrat->date_signature?->format('d/m/Y') }}</td>
                        <td class="whitespace-nowrap">
                            @if ($contrat->date_expiration)
                                {{ $contrat->date_expiration->format('d/m/Y') }}
                                @if ($contrat->date_expiration->isPast() && $contrat->statut !== 'resilie')
                                    <p class="text-xs font-medium text-red-600">Expiré</p>
                                @endif
                            @else
                                <span class="text-slate-500">Indéterminée</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-right font-mono">
                            @if ($contrat->montant)
                                {{ Montant::format($contrat->montant) }} <span class="font-sans text-xs text-slate-500">FCFA</span>
                            @else
                                <span class="text-slate-500">N/A</span>
                            @endif
                        </td>
                        <td><x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge></td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('admin.contrats.view', $contrat) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir le contrat" aria-label="Voir le contrat {{ $contrat->numero_contrat }}">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </a>
                                <a href="{{ route('admin.contrats.show', $contrat) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Détails" aria-label="Détails du contrat {{ $contrat->numero_contrat }}">
                                    <i data-lucide="info" class="h-4 w-4"></i>
                                </a>
                                <a href="{{ route('admin.contrats.download', $contrat) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Télécharger" aria-label="Télécharger le contrat {{ $contrat->numero_contrat }}">
                                    <i data-lucide="download" class="h-4 w-4"></i>
                                </a>
                                <a href="{{ route('admin.contrats.edit', $contrat) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Modifier" aria-label="Modifier le contrat {{ $contrat->numero_contrat }}">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </a>
                                <button type="button" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600" title="Supprimer" aria-label="Supprimer le contrat {{ $contrat->numero_contrat }}"
                                    x-on:click="cible = { nom: @js($contrat->numero_contrat), url: @js(route('admin.contrats.destroy', $contrat)) }; $dispatch('open-modal', 'supprimer-contrat')">
                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $contrats->withQueryString()->links('pagination::tailwind') }}</div>
        @else
            <x-ui.card class="mt-6">
                <x-ui.empty-state icon="file-text" title="Aucun contrat trouvé">
                    @if ($filtresActifs)
                        Aucun contrat ne correspond à ces filtres.
                    @else
                        Ajoutez le premier contrat signé avec une boutique.
                    @endif
                </x-ui.empty-state>
            </x-ui.card>
        @endif

        {{-- Confirmation de suppression --}}
        <x-ui.modal name="supprimer-contrat" title="Supprimer le contrat">
            <p class="text-sm text-slate-600">Le contrat <span class="font-mono font-semibold text-slate-900" x-text="cible.nom"></span> et son fichier seront définitivement supprimés.</p>
            <form method="POST" :action="cible.url" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-contrat')">Annuler</x-ui.button>
                <x-ui.button type="submit" variant="danger">Supprimer</x-ui.button>
            </form>
        </x-ui.modal>
    </div>
@endsection
