@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $peutSupprimer = auth()->user()->isSuperAdmin();
    $filtre = request()->filled('search') || request()->filled('actif');
@endphp

@section('title', 'Gestion des boutiques')

@section('content')
    <div x-data="{ cible: { nom: '', url: '' }, force: false }">
        <x-ui.page-header title="Gestion des boutiques" subtitle="Supervision et gestion de toutes les boutiques.">
            <x-ui.button :href="route('admin.boutiques.create')" icon="plus">Nouvelle boutique</x-ui.button>
        </x-ui.page-header>

        {{-- Chiffres clés --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
            <x-ui.stat label="Total boutiques" :value="Montant::format($stats['total'] ?? 0)" icon="store" />
            <x-ui.stat label="Actives" :value="Montant::format($stats['actives'] ?? 0)" icon="circle-check" tone="success" />
            <x-ui.stat label="Inactives" :value="Montant::format($stats['inactives'] ?? 0)" icon="circle-x" tone="danger" class="col-span-2 xl:col-span-1" />
        </div>

        {{-- Filtres --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
            <form method="GET" action="{{ route('admin.boutiques.index') }}" class="grid gap-3 md:grid-cols-[minmax(0,1fr)_200px_auto]">
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Rechercher par nom, adresse, email…" aria-label="Recherche"
                        class="block w-full rounded-xl border-slate-300 py-2.5 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                </div>
                <select name="actif" aria-label="Statut" class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                    <option value="">Tous les statuts</option>
                    <option value="1" @selected(request('actif') === '1')>Actives</option>
                    <option value="0" @selected(request('actif') === '0')>Inactives</option>
                </select>
                <div class="flex gap-2">
                    <x-ui.button type="submit" icon="search" class="flex-1 md:flex-none">Rechercher</x-ui.button>
                    @if ($filtre)
                        <x-ui.button :href="route('admin.boutiques.index')" variant="ghost">Effacer</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tableau --}}
        @if ($boutiques->count())
            <x-ui.table class="mt-6">
                <x-slot:head>
                    <th>Boutique</th>
                    <th>Propriétaire</th>
                    <th>Adresse</th>
                    <th class="!text-right">Chiffre d'affaires</th>
                    <th>Création</th>
                    <th>Statut</th>
                    <th class="!text-right">Actions</th>
                </x-slot:head>

                @foreach ($boutiques as $boutique)
                    <tr>
                        <td>
                            <div class="flex min-w-[11rem] items-center gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-primary-50 text-sm font-bold text-primary-700">{{ mb_strtoupper(mb_substr($boutique->nom, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.boutiques.show', $boutique) }}" class="line-clamp-2 font-semibold leading-snug text-slate-900 hover:text-primary-700">{{ $boutique->nom }}</a>
                                    <p class="font-mono text-xs text-slate-500">{{ $boutique->devise ?? 'FCFA' }}</p>
                                </div>
                            </div>
                        </td>
                        <td>
                            <p class="whitespace-nowrap text-slate-900">{{ $boutique->owner?->name ?? '—' }}</p>
                            <p class="text-xs text-slate-500">{{ $boutique->owner?->email ?? '' }}</p>
                        </td>
                        <td class="max-w-[14rem] text-slate-600" title="{{ $boutique->adresse }}">{{ \Illuminate\Support\Str::limit($boutique->adresse ?? '—', 30) }}</td>
                        <td class="whitespace-nowrap text-right font-mono font-semibold text-emerald-700">{{ Montant::format($boutique->chiffre_affaires ?? 0) }} FCFA</td>
                        <td class="whitespace-nowrap">{{ $boutique->created_at?->format('d/m/Y') }}</td>
                        <td>
                            @if ($boutique->actif)
                                <x-ui.badge tone="success" dot>Active</x-ui.badge>
                            @else
                                <x-ui.badge tone="danger" dot>Inactive</x-ui.badge>
                            @endif
                        </td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('admin.boutiques.show', $boutique) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir détails" aria-label="Voir {{ $boutique->nom }}">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </a>
                                <a href="{{ route('admin.boutiques.supervision', $boutique->id) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Superviser" aria-label="Superviser {{ $boutique->nom }}">
                                    <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
                                </a>
                                <a href="{{ route('admin.boutiques.edit', $boutique) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Modifier" aria-label="Modifier {{ $boutique->nom }}">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </a>
                                <form method="POST" action="{{ route('admin.boutiques.toggle-actif', $boutique) }}">
                                    @csrf
                                    <button type="submit" title="{{ $boutique->actif ? 'Désactiver' : 'Activer' }}" aria-label="{{ ($boutique->actif ? 'Désactiver ' : 'Activer ') . $boutique->nom }}"
                                        @class(['grid h-8 w-8 place-items-center rounded-lg text-slate-500',
                                            'hover:bg-amber-50 hover:text-amber-700' => $boutique->actif,
                                            'hover:bg-emerald-50 hover:text-emerald-700' => !$boutique->actif])>
                                        <i data-lucide="power" class="h-4 w-4"></i>
                                    </button>
                                </form>
                                @if ($peutSupprimer)
                                    <button type="button" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600" title="Supprimer" aria-label="Supprimer {{ $boutique->nom }}"
                                        x-on:click="cible = { nom: @js($boutique->nom), url: @js(route('admin.boutiques.destroy', $boutique)) }; force = false; $dispatch('open-modal', 'supprimer-boutique')">
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $boutiques->withQueryString()->links('pagination::tailwind') }}</div>
        @else
            <x-ui.card class="mt-6">
                <x-ui.empty-state icon="store" title="Aucune boutique trouvée">
                    @if ($filtre)
                        Aucune boutique ne correspond à ces filtres.
                    @else
                        Créez la première boutique et son administrateur.
                    @endif
                </x-ui.empty-state>
            </x-ui.card>
        @endif

        {{-- Confirmation de suppression --}}
        @if ($peutSupprimer)
            <x-ui.modal name="supprimer-boutique" title="Confirmer la suppression">
                <div class="flex items-start gap-3 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-inset ring-red-600/20">
                    <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
                    <p><span class="font-semibold">Attention !</span> Cette action est irréversible.</p>
                </div>
                <p class="mt-4 text-sm text-slate-600">Vous êtes sur le point de supprimer définitivement la boutique <span class="font-semibold text-slate-900" x-text="cible.nom"></span>. Les paramètres associés seront également supprimés.</p>

                <form method="POST" :action="cible.url" class="mt-4"
                    x-on:submit="if (!confirm(force ? @js('Êtes-vous ABSOLUMENT SÛR de vouloir supprimer cette boutique et TOUTES ses données ? Cette action est irréversible !') : @js('Êtes-vous sûr de vouloir supprimer cette boutique ?'))) $event.preventDefault()">
                    @csrf
                    @method('DELETE')
                    <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 text-sm text-slate-700">
                        <input type="checkbox" name="force" value="1" x-model="force" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-red-600 focus:ring-red-500">
                        <span><span class="font-semibold text-slate-900">Je comprends et je souhaite supprimer la boutique avec toutes ses données</span>
                            <span class="mt-1 block text-xs text-slate-500">Sans cette case, la suppression est refusée si la boutique contient des ventes, produits, dépenses ou autres données.</span></span>
                    </label>
                    <p x-show="force" x-cloak class="mt-3 text-sm font-medium text-red-700">La suppression forcée supprimera également toutes les ventes, produits, dépenses et autres données associées.</p>
                    <div class="mt-5 flex justify-end gap-2">
                        <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-boutique')">Annuler</x-ui.button>
                        <x-ui.button type="submit" variant="danger" icon="trash-2">Supprimer définitivement</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>
        @endif
    </div>
@endsection
