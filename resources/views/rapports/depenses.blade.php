@extends('layouts.tw.app')

@php
    use App\Support\Montant;
    use Carbon\Carbon;
    use Illuminate\Support\Str;

    $periode = Carbon::parse($dateDebut)->format('d/m/Y') . ' – ' . Carbon::parse($dateFin)->format('d/m/Y');
    $parCategorie = $stats['depenses_par_categorie'] ?? collect();
    $parMois = $stats['depenses_par_mois'] ?? collect();
    $montantTotal = (float) ($stats['montant_total'] ?? 0);
    $maxMois = (float) ($parMois->max() ?? 0);
    $avecBoutique = auth()->user()->isSuperAdmin();
    $paramsExport = request()->except(['export_pdf', 'export_excel']);
@endphp

@section('title', 'Rapport des dépenses')

@section('content')
    <x-ui.page-header title="Rapport des dépenses" :subtitle="'Période : ' . $periode">
        <x-ui.button :href="route('rapports.index')" variant="ghost" icon="arrow-left">Retour</x-ui.button>
        <x-ui.button variant="secondary" icon="printer" onclick="window.print()">Imprimer</x-ui.button>
        <x-ui.button :href="route('rapports.depenses', $paramsExport + ['export_pdf' => 1])" variant="secondary" icon="file-down">Export PDF</x-ui.button>
        {{-- Export Excel désactivé dans l'ancienne vue : route('rapports.depenses', $paramsExport + ['export_excel' => 1]) --}}
    </x-ui.page-header>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Total dépenses" :value="Montant::format($stats['total_depenses'] ?? 0)" icon="receipt" />
        <x-ui.stat label="Montant total" :value="Montant::format($montantTotal)" unit="FCFA" icon="banknote" tone="warning" />
        <x-ui.stat label="Moyenne par dépense" :value="Montant::format($stats['moyenne_depense'] ?? 0)" unit="FCFA" icon="chart-column" />
        <x-ui.stat label="Catégories" :value="Montant::format($parCategorie->count())" icon="tags" tone="success" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Par catégorie --}}
        <x-ui.card title="Dépenses par catégorie" :padding="false">
            @if ($parCategorie->count())
                <x-ui.table class="!rounded-none !border-0">
                    <x-slot:head><th>Catégorie</th><th class="!text-right">Nombre</th><th class="!text-right">Montant</th><th>Part</th></x-slot:head>
                    @foreach ($parCategorie as $categorie => $data)
                        @php $part = $montantTotal > 0 ? $data['total'] / $montantTotal * 100 : 0; @endphp
                        <tr>
                            <td><x-ui.badge tone="info">{{ $categorie ?: '—' }}</x-ui.badge></td>
                            <td class="text-right font-mono">{{ Montant::format($data['count']) }}</td>
                            <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($data['total']) }}</td>
                            <td>
                                <div class="flex w-32 items-center gap-2">
                                    <x-ui.progress :value="$part" :max="100" />
                                    <span class="shrink-0 font-mono text-xs text-slate-500">{{ number_format($part, 1, ',', ' ') }} %</span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @else
                <x-ui.empty-state icon="tags" title="Aucune dépense par catégorie" />
            @endif
        </x-ui.card>

        {{-- Par mois --}}
        <x-ui.card title="Évolution par mois" :padding="false">
            @if ($parMois->count())
                <x-ui.table class="!rounded-none !border-0">
                    <x-slot:head><th>Mois</th><th class="!text-right">Montant</th><th>Graphique</th></x-slot:head>
                    @foreach ($parMois as $mois => $montant)
                        <tr>
                            <td class="whitespace-nowrap font-medium text-slate-900">{{ ucfirst(Carbon::createFromFormat('Y-m', $mois)->locale('fr')->translatedFormat('F Y')) }}</td>
                            <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($montant) }}</td>
                            <td><div class="w-32"><x-ui.progress :value="$montant" :max="max(1, $maxMois)" /></div></td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @else
                <x-ui.empty-state icon="calendar" title="Aucune évolution disponible" />
            @endif
        </x-ui.card>
    </div>

    {{-- Détail --}}
    <h2 class="mt-8 text-sm font-semibold text-slate-900">Détail des dépenses <span class="font-mono text-slate-500">({{ $depenses->count() }})</span></h2>
    @if ($depenses->count())
        <x-ui.table class="mt-3">
            <x-slot:head>
                <th>Date</th>
                <th>Description</th>
                <th>Catégorie</th>
                <th class="!text-right">Montant</th>
                @if ($avecBoutique)<th>Boutique</th>@endif
                <th>Utilisateur</th>
                <th>Notes</th>
            </x-slot:head>
            @foreach ($depenses as $depense)
                <tr>
                    <td class="whitespace-nowrap">
                        <p class="text-slate-900">{{ $depense->date_depense?->format('d/m/Y') }}</p>
                        <p class="text-xs text-slate-500">{{ $depense->created_at?->format('H:i') }}</p>
                    </td>
                    <td class="max-w-[16rem] font-medium text-slate-900">{{ $depense->description }}</td>
                    <td><x-ui.badge tone="info">{{ $depense->categorie ?: '—' }}</x-ui.badge></td>
                    <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($depense->montant) }}</td>
                    @if ($avecBoutique)
                        <td class="whitespace-nowrap text-slate-600">{{ $depense->boutique->nom ?? '—' }}</td>
                    @endif
                    <td class="whitespace-nowrap">
                        <p class="text-slate-900">{{ $depense->user->name ?? '—' }}</p>
                        @if ($depense->user?->email)<p class="text-xs text-slate-500">{{ $depense->user->email }}</p>@endif
                    </td>
                    <td class="max-w-[14rem] text-xs text-slate-500">{{ $depense->notes ? Str::limit($depense->notes, 50) : '—' }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    @else
        <x-ui.card class="mt-3">
            <x-ui.empty-state icon="receipt" title="Aucune dépense trouvée">Aucune dépense ne correspond à la période sélectionnée.</x-ui.empty-state>
        </x-ui.card>
    @endif
@endsection
