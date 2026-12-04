@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $u = auth()->user();
    $peutCreer = $u->canAccess('produits', 'create');
    $peutModifier = $u->canAccess('produits', 'update');
    $peutSupprimer = $u->canAccess('produits', 'delete');
    $avecBoutique = $u->isSuperAdmin();

    // Raccourcis de catégorie : conservent la recherche et le filtre de stock
    $filtres = request()->only(['search', 'stock_status']);
    $totalCategories = $statsParCategorie->sum('total_produits');
    $chips = collect([[
        'label' => 'Tous',
        'count' => $totalCategories,
        'href' => route('produits.index', array_filter($filtres)),
        'active' => !request()->filled('categorie'),
    ]])->merge($statsParCategorie->filter(fn ($s) => filled($s->categorie))->map(fn ($s) => [
        'label' => $s->categorie,
        'count' => $s->total_produits,
        'href' => route('produits.index', array_filter($filtres + ['categorie' => $s->categorie])),
        'active' => request('categorie') === $s->categorie,
    ]))->all();
@endphp

@section('title', 'Produits & stock')

@section('content')
    <div x-data="{ cible: { nom: '', url: '' } }">
        <x-ui.page-header title="Produits & stock" subtitle="Catalogue et valorisation du stock en temps réel.">
            @if ($peutCreer)
                <x-ui.button :href="route('produits.create')" icon="plus">Nouveau produit</x-ui.button>
            @endif
        </x-ui.page-header>

        {{-- Chiffres clés --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <x-ui.stat label="Total références" :value="Montant::format($stats['total'])" icon="package" hint="Selon les filtres appliqués" />
            <x-ui.stat label="Valeur du stock" :value="Montant::format($stats['valeur_stock'])" unit="FCFA" icon="wallet" tone="success" hint="Au prix d'achat" />
            <x-ui.stat label="Alerte seuil bas" :value="Montant::format($stats['stock_faible'])" icon="alert-triangle" tone="warning" hint="Au seuil minimum ou en dessous" />
            <x-ui.stat label="Ruptures" :value="Montant::format($stats['rupture'])" icon="archive" tone="danger" hint="Références à 0" />
        </div>

        {{-- Filtres --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
            <form method="GET" action="{{ route('produits.index') }}" class="grid gap-3 md:grid-cols-[minmax(0,1fr)_200px_200px_auto]">
                <div class="relative">
                    <i data-lucide="package" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Rechercher par nom, catégorie ou code…" aria-label="Recherche"
                        class="block w-full rounded-xl border-slate-300 py-2.5 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                </div>
                <select name="categorie" aria-label="Catégorie" class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                    <option value="">Toutes les catégories</option>
                    @foreach ($categories as $categorie)
                        <option value="{{ $categorie }}" @selected(request('categorie') === $categorie)>{{ $categorie }}</option>
                    @endforeach
                </select>
                <select name="stock_status" aria-label="État du stock" class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                    <option value="">Tous les états</option>
                    <option value="disponible" @selected(request('stock_status') === 'disponible')>Disponible</option>
                    <option value="faible" @selected(request('stock_status') === 'faible')>Stock faible</option>
                    <option value="rupture" @selected(request('stock_status') === 'rupture')>En rupture</option>
                </select>
                <div class="flex gap-2">
                    <x-ui.button type="submit" class="flex-1 md:flex-none">Filtrer</x-ui.button>
                    @if (request()->hasAny(['search', 'categorie', 'stock_status']))
                        <x-ui.button :href="route('produits.index')" variant="ghost">Effacer</x-ui.button>
                    @endif
                </div>
            </form>
            @if (count($chips) > 2)
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Raccourcis</span>
                    <x-ui.filter-chips :chips="$chips" />
                </div>
            @endif
        </div>

        {{-- Tableau --}}
        @if ($produits->count())
            <x-ui.table class="mt-6">
                <x-slot:head>
                    <th>Article / référence</th>
                    <th>Catégorie</th>
                    <th class="!text-right">Achat</th>
                    <th class="!text-right">Vente</th>
                    <th class="!text-right">Marge</th>
                    <th>Niveau de stock</th>
                    <th>Statut</th>
                    @if ($avecBoutique)<th>Boutique</th>@endif
                    <th class="!text-right">Actions</th>
                </x-slot:head>

                @foreach ($produits as $produit)
                    @php
                        $rupture = $produit->quantite_stock <= 0;
                        $faible = $produit->isStockFaible();
                        $marge = (float) $produit->marge_pourcentage;
                    @endphp
                    <tr @class(['bg-red-50/40' => $rupture])>
                        <td>
                            <div class="flex min-w-[12rem] max-w-[15rem] items-center gap-3">
                                @if ($produit->image)
                                    <img src="{{ asset('images/produits/' . basename($produit->image)) }}" alt="" class="h-10 w-10 shrink-0 rounded-xl object-cover ring-1 ring-slate-200">
                                @else
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-primary-50 text-sm font-bold text-primary-700">{{ mb_strtoupper(mb_substr($produit->nom, 0, 1)) }}</span>
                                @endif
                                <div class="min-w-0">
                                    <a href="{{ route('produits.show', $produit) }}" class="line-clamp-2 font-semibold leading-snug text-slate-900 hover:text-primary-700" title="{{ $produit->nom }}">{{ $produit->nom }}</a>
                                    @if ($produit->code_produit)
                                        <p class="font-mono text-xs text-slate-500">{{ $produit->code_produit }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td><x-ui.badge tone="info">{{ $produit->categorie ?: '—' }}</x-ui.badge></td>
                        <td class="whitespace-nowrap text-right font-mono">{{ Montant::format($produit->prix_achat) }}</td>
                        <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($produit->prix_vente) }}</td>
                        <td class="text-right">
                            @if ((float) $produit->prix_achat > 0)
                                <span @class(['inline-flex whitespace-nowrap rounded-lg px-2 py-0.5 font-mono text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-700' => $marge >= 0, 'bg-red-50 text-red-700' => $marge < 0])>
                                    {{ ($marge >= 0 ? '+' : '') . number_format($marge, 1, ',', ' ') }} %
                                </span>
                            @else
                                <span class="text-xs text-slate-500">—</span>
                            @endif
                        </td>
                        <td>
                            <div class="w-28">
                                <p class="mb-1 flex justify-between gap-2 whitespace-nowrap text-xs">
                                    <span class="font-mono font-semibold text-slate-900">{{ $produit->quantite_stock }}</span>
                                    <span class="text-slate-500">seuil {{ $produit->stock_minimum }}</span>
                                </p>
                                <x-ui.progress :value="$produit->quantite_stock" :max="max(1, $produit->stock_minimum * 2)" :threshold="$produit->stock_minimum" />
                            </div>
                        </td>
                        <td>
                            @if ($rupture)
                                <x-ui.badge tone="danger" dot>Rupture</x-ui.badge>
                            @elseif ($faible)
                                <x-ui.badge tone="warning" dot>Stock faible</x-ui.badge>
                            @else
                                <x-ui.badge tone="success" dot>En stock</x-ui.badge>
                            @endif
                        </td>
                        @if ($avecBoutique)
                            <td class="whitespace-nowrap text-slate-600">{{ $produit->boutique->nom ?? '—' }}</td>
                        @endif
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('produits.show', $produit) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir" aria-label="Voir {{ $produit->nom }}">
                                    <i data-lucide="file-text" class="h-4 w-4"></i>
                                </a>
                                @if ($peutModifier)
                                    <a href="{{ route('produits.edit', $produit) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Modifier" aria-label="Modifier {{ $produit->nom }}">
                                        <i data-lucide="settings" class="h-4 w-4"></i>
                                    </a>
                                @endif
                                @if ($peutSupprimer)
                                    <button type="button" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600" title="Supprimer" aria-label="Supprimer {{ $produit->nom }}"
                                        x-on:click="cible = { nom: @js($produit->nom), url: @js(route('produits.destroy', $produit)) }; $dispatch('open-modal', 'supprimer-produit')">
                                        <i data-lucide="x" class="h-4 w-4"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $produits->withQueryString()->links('pagination::tailwind') }}</div>
        @else
            <x-ui.card class="mt-6">
                <x-ui.empty-state icon="package" title="Aucun produit">
                    @if (request()->hasAny(['search', 'categorie', 'stock_status']))
                        Aucun produit ne correspond à ces filtres.
                    @else
                        Ajoutez votre premier produit pour commencer à vendre.
                    @endif
                </x-ui.empty-state>
            </x-ui.card>
        @endif

        {{-- Confirmation de suppression --}}
        @if ($peutSupprimer)
            <x-ui.modal name="supprimer-produit" title="Supprimer le produit">
                <p class="text-sm text-slate-600">Le produit <span class="font-semibold text-slate-900" x-text="cible.nom"></span> sera définitivement supprimé. Un produit déjà vendu ne peut pas être supprimé.</p>
                <form method="POST" :action="cible.url" class="mt-5 flex justify-end gap-2">
                    @csrf
                    @method('DELETE')
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-produit')">Annuler</x-ui.button>
                    <x-ui.button type="submit" variant="danger">Supprimer</x-ui.button>
                </form>
            </x-ui.modal>
        @endif
    </div>
@endsection
