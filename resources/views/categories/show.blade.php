@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $u = auth()->user();
    $peutModifier = $u->canAccess('categories', 'update');
    $peutModifierProduit = $u->canAccess('produits', 'update');
    $couleurs = ['primary' => 'Bleu', 'success' => 'Vert', 'info' => 'Cyan', 'warning' => 'Orange', 'danger' => 'Rouge',
        'secondary' => 'Gris', 'dark' => 'Noir', 'light' => 'Blanc'];
@endphp

@section('title', 'Catégorie · ' . $category->nom)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="flex min-w-0 items-center gap-4">
            @include('categories.partials.pastille', ['icone' => $category->icone_formatee, 'couleur' => $category->couleur_formatee, 'taille' => 'lg'])
            <div class="min-w-0">
                <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]">{{ $category->nom }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $category->description ?: 'Aucune description' }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button :href="route('categories.index')" variant="secondary" icon="arrow-left">Retour</x-ui.button>
            @if ($peutModifier)
                <x-ui.button :href="route('categories.edit', $category)" icon="pencil">Modifier</x-ui.button>
            @endif
        </div>
    </div>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
        <x-ui.stat label="Produits" :value="Montant::format($stats['total_produits'])" icon="package" />
        <x-ui.stat label="Stock total" :value="Montant::format($stats['stock_total'])" unit="unités" icon="warehouse" tone="success" />
        <x-ui.stat label="Valeur du stock" :value="Montant::format($stats['valeur_stock'])" unit="FCFA" icon="wallet" tone="warning" hint="Au prix d'achat" class="col-span-2 xl:col-span-1" />
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <x-ui.card title="Informations">
            <dl class="divide-y divide-slate-100 text-sm">
                <div class="flex justify-between gap-4 py-2.5 first:pt-0"><dt class="text-slate-500">Nom</dt><dd class="text-right font-medium text-slate-900">{{ $category->nom }}</dd></div>
                <div class="flex items-center justify-between gap-4 py-2.5">
                    <dt class="text-slate-500">Apparence</dt>
                    <dd class="flex items-center gap-2 text-slate-900">
                        @include('categories.partials.pastille', ['icone' => $category->icone_formatee, 'couleur' => $category->couleur_formatee, 'taille' => 'sm'])
                        {{ $couleurs[$category->couleur_formatee] ?? $category->couleur_formatee }}
                    </dd>
                </div>
                <div class="flex justify-between gap-4 py-2.5">
                    <dt class="text-slate-500">Statut</dt>
                    <dd>
                        @if ($category->active)
                            <x-ui.badge tone="success" dot>Active</x-ui.badge>
                        @else
                            <x-ui.badge tone="neutral" dot>Inactive</x-ui.badge>
                        @endif
                    </dd>
                </div>
                @if ($u->isSuperAdmin())
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Boutique</dt><dd class="text-right text-slate-900">{{ $category->boutique->nom ?? 'Non affectée' }}</dd></div>
                @endif
                <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Créée le</dt><dd class="text-slate-900">{{ $category->created_at?->format('d/m/Y à H:i') }}</dd></div>
                <div class="flex justify-between gap-4 py-2.5 last:pb-0"><dt class="text-slate-500">Modifiée le</dt><dd class="text-slate-900">{{ $category->updated_at?->format('d/m/Y à H:i') }}</dd></div>
            </dl>
        </x-ui.card>

        <x-ui.card title="Répartition des produits">
            @if ($category->produits->count())
                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Par boutique</p>
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($category->produits->groupBy(fn ($p) => $p->boutique->nom ?? '—') as $nomBoutique => $produitsBoutique)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <span class="text-slate-700">{{ $nomBoutique }}</span>
                            <x-ui.badge tone="info">{{ $produitsBoutique->count() }} {{ $produitsBoutique->count() > 1 ? 'produits' : 'produit' }}</x-ui.badge>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-ui.empty-state icon="package" title="Aucun produit dans cette catégorie" class="!py-6" />
            @endif
        </x-ui.card>
    </div>

    {{-- Produits de la catégorie --}}
    @if ($category->produits->count())
        <h2 class="mb-3 mt-6 text-sm font-semibold text-slate-900">Produits de cette catégorie <span class="font-normal text-slate-500">({{ $category->produits->count() }})</span></h2>

        <x-ui.table>
            <x-slot:head>
                <th>Produit</th>
                <th>Stock</th>
                <th class="!text-right">Prix d'achat</th>
                <th class="!text-right">Prix de vente</th>
                @if ($u->isSuperAdmin())<th>Boutique</th>@endif
                <th class="!text-right">Actions</th>
            </x-slot:head>

            @foreach ($category->produits as $produit)
                @php $rupture = $produit->quantite_stock <= 0; @endphp
                <tr @class(['bg-red-50/40' => $rupture])>
                    <td>
                        <div class="flex min-w-[12rem] max-w-[16rem] items-center gap-3">
                            @if ($produit->image)
                                <img src="{{ asset('images/produits/' . basename($produit->image)) }}" alt="" class="h-10 w-10 shrink-0 rounded-xl object-cover ring-1 ring-slate-200">
                            @else
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-primary-50 text-sm font-bold text-primary-700">{{ mb_strtoupper(mb_substr($produit->nom, 0, 1)) }}</span>
                            @endif
                            <div class="min-w-0">
                                <a href="{{ route('produits.show', $produit) }}" class="line-clamp-2 font-semibold leading-snug text-slate-900 hover:text-primary-700">{{ $produit->nom }}</a>
                                @if ($produit->code_produit)
                                    <p class="font-mono text-xs text-slate-500">{{ $produit->code_produit }}</p>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="flex items-center gap-2 whitespace-nowrap">
                            <span class="font-mono font-semibold text-slate-900">{{ $produit->quantite_stock }}</span>
                            @if ($rupture)
                                <x-ui.badge tone="danger" dot>Rupture</x-ui.badge>
                            @elseif ($produit->isStockFaible())
                                <x-ui.badge tone="warning" dot>Stock faible</x-ui.badge>
                            @else
                                <x-ui.badge tone="success" dot>Disponible</x-ui.badge>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500">Min : {{ $produit->stock_minimum }}</p>
                    </td>
                    <td class="whitespace-nowrap text-right font-mono">{{ Montant::format($produit->prix_achat) }}</td>
                    <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($produit->prix_vente) }}</td>
                    @if ($u->isSuperAdmin())
                        <td class="whitespace-nowrap text-slate-600">{{ $produit->boutique->nom ?? '—' }}</td>
                    @endif
                    <td>
                        <div class="flex justify-end gap-1">
                            <a href="{{ route('produits.show', $produit) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir" aria-label="Voir {{ $produit->nom }}">
                                <i data-lucide="eye" class="h-4 w-4"></i>
                            </a>
                            @if ($peutModifierProduit)
                                <a href="{{ route('produits.edit', $produit) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Modifier" aria-label="Modifier {{ $produit->nom }}">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
@endsection
