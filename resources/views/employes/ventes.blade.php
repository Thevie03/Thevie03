@extends('layouts.tw.app')

@php
    use App\Support\LibellesVente;
    use App\Support\Montant;

    $filtresActifs = request()->hasAny(['date_debut', 'date_fin', 'montant_min', 'montant_max']);
    $champ = 'block w-full rounded-xl border-slate-300 py-2.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
    // Comme l'ancienne vue : calculés sur les ventes de la page affichée
    $page = collect($ventes->items());
@endphp

@section('title', 'Ventes de ' . $employe->name)

@section('content')
    <x-ui.page-header :title="'Ventes de ' . $employe->name" subtitle="Historique des ventes enregistrées par ce compte.">
        <x-ui.button :href="route('employes.show', $employe)" variant="ghost" icon="arrow-left">Profil</x-ui.button>
    </x-ui.page-header>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Total ventes" :value="Montant::format($ventes->total())" icon="receipt" hint="Selon les filtres appliqués" />
        <x-ui.stat label="Chiffre d'affaires" :value="Montant::format($page->sum('total_final'))" unit="FCFA" icon="trending-up" tone="success" hint="Sur cette page" />
        <x-ui.stat label="Moyenne par vente" :value="Montant::format($page->avg('total_final') ?? 0)" unit="FCFA" icon="chart-column" hint="Sur cette page" />
        <x-ui.stat label="Plus grosse vente" :value="Montant::format($page->max('total_final') ?? 0)" unit="FCFA" icon="badge-check" tone="warning" hint="Sur cette page" />
    </div>

    {{-- Filtres --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
        <form method="GET" action="{{ route('employes.ventes', $employe) }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[repeat(4,minmax(0,1fr))_auto]">
            <div>
                <x-ui.label for="date_debut">Du</x-ui.label>
                <input type="date" id="date_debut" name="date_debut" value="{{ request('date_debut') }}" class="{{ $champ }}">
            </div>
            <div>
                <x-ui.label for="date_fin">Au</x-ui.label>
                <input type="date" id="date_fin" name="date_fin" value="{{ request('date_fin') }}" class="{{ $champ }}">
            </div>
            <div>
                <x-ui.label for="montant_min">Montant min (FCFA)</x-ui.label>
                <input type="number" id="montant_min" name="montant_min" value="{{ request('montant_min') }}" placeholder="0" min="0" class="{{ $champ }}">
            </div>
            <div>
                <x-ui.label for="montant_max">Montant max (FCFA)</x-ui.label>
                <input type="number" id="montant_max" name="montant_max" value="{{ request('montant_max') }}" placeholder="999999" min="0" class="{{ $champ }}">
            </div>
            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-1">
                <x-ui.button type="submit" icon="search" class="flex-1 lg:flex-none">Filtrer</x-ui.button>
                @if ($filtresActifs)
                    <x-ui.button :href="route('employes.ventes', $employe)" variant="ghost">Effacer</x-ui.button>
                @endif
            </div>
        </form>
    </div>

    {{-- Tableau --}}
    @if ($ventes->count())
        <x-ui.table class="mt-6">
            <x-slot:head>
                <th>Vente</th>
                <th>Produits</th>
                <th class="!text-right">Montant</th>
                <th>Paiement</th>
                <th class="!text-right">Actions</th>
            </x-slot:head>
            @foreach ($ventes as $vente)
                @php $details = $vente->venteDetails; @endphp
                <tr>
                    <td class="whitespace-nowrap">
                        <a href="{{ route('ventes.show', $vente) }}" class="font-mono text-sm font-semibold text-slate-900 hover:text-primary-700">{{ $vente->numero_vente }}</a>
                        <p class="text-xs text-slate-500">{{ $vente->created_at->format('d/m/Y · H:i') }}</p>
                    </td>
                    <td>
                        <p class="text-slate-900">{{ $details->count() }} produit(s)</p>
                        <p class="max-w-[16rem] truncate text-xs text-slate-500">
                            {{ $details->take(2)->map(fn ($d) => $d->produit->nom ?? 'Produit supprimé')->join(', ') }}@if ($details->count() > 2) et {{ $details->count() - 2 }} autre(s)@endif
                        </p>
                    </td>
                    <td class="whitespace-nowrap text-right">
                        <p class="font-mono font-semibold text-slate-900">{{ Montant::format($vente->total_final) }}</p>
                        @if ($vente->remise > 0)
                            <p class="font-mono text-xs text-emerald-700">remise −{{ Montant::format($vente->remise) }}</p>
                        @endif
                    </td>
                    <td class="whitespace-nowrap">{{ LibellesVente::mode($vente->mode_paiement) }}</td>
                    <td>
                        <div class="flex justify-end gap-1">
                            <a href="{{ route('ventes.show', $vente) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir les détails" aria-label="Voir la vente {{ $vente->numero_vente }}">
                                <i data-lucide="eye" class="h-4 w-4"></i>
                            </a>
                            <a href="{{ route('ventes.imprimer', $vente) }}" target="_blank" rel="noopener" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Imprimer" aria-label="Imprimer la vente {{ $vente->numero_vente }}">
                                <i data-lucide="printer" class="h-4 w-4"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <div class="mt-4">{{ $ventes->withQueryString()->links('pagination::tailwind') }}</div>
    @else
        <x-ui.card class="mt-6">
            <x-ui.empty-state icon="shopping-cart" title="Aucune vente trouvée">
                {{ $filtresActifs ? 'Aucune vente ne correspond aux critères de recherche.' : "Ce compte n'a pas encore effectué de vente." }}
            </x-ui.empty-state>
        </x-ui.card>
    @endif
@endsection
