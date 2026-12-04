@extends('layouts.tw.app')

@php
    use App\Support\LibellesVente;
    use App\Support\Montant;
    use Carbon\Carbon;

    $u = auth()->user();
    // Mêmes règles que EmployeController::verifierAccesEmploye()
    $peutModifier = $u->isSuperAdmin() || $employe->role === 'employe';
    $peutChangerStatut = $peutModifier && $employe->id !== $u->id;
    $derniere = $stats['derniere_vente'] ?? null;
@endphp

@section('title', $employe->name)

@section('content')
    <x-ui.page-header :title="$employe->name" :subtitle="$employe->role === 'admin' ? 'Administrateur' : 'Employé'">
        <x-ui.button :href="route('employes.index')" variant="ghost" icon="arrow-left">Tous les employés</x-ui.button>
        <x-ui.button :href="route('employes.ventes', $employe)" variant="secondary" icon="shopping-cart">Historique des ventes</x-ui.button>
        @if ($peutModifier)
            <x-ui.button :href="route('employes.edit', $employe)" icon="pencil">Modifier le profil</x-ui.button>
        @endif
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Profil --}}
        <div class="space-y-6">
            <x-ui.card>
                <div class="flex flex-col items-center text-center">
                    <span class="grid h-16 w-16 place-items-center rounded-full bg-primary-50 text-2xl font-bold text-primary-700">{{ mb_strtoupper(mb_substr($employe->name, 0, 1)) }}</span>
                    <p class="mt-3 text-base font-semibold text-slate-900">{{ $employe->name }}</p>
                    <p class="text-sm text-slate-500">{{ $employe->email }}</p>
                    <div class="mt-3">
                        @if ($employe->actif)
                            <x-ui.badge tone="success" dot>Actif</x-ui.badge>
                        @else
                            <x-ui.badge tone="danger" dot>Inactif</x-ui.badge>
                        @endif
                    </div>
                </div>
                <dl class="mt-5 divide-y divide-slate-100 border-t border-slate-100 text-sm">
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-slate-500">Téléphone</dt>
                        <dd class="font-mono text-slate-900">{{ $employe->telephone ?: '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-slate-500">Boutique</dt>
                        <dd class="truncate text-right text-slate-900">{{ $employe->boutique->nom ?? ($employe->role === 'admin' ? 'Toutes les boutiques' : 'Non assignée') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-slate-500">Créé le</dt>
                        <dd class="text-slate-900">{{ $employe->created_at?->format('d/m/Y') }}</dd>
                    </div>
                </dl>
                @if ($peutChangerStatut)
                    <form method="POST" action="{{ route('employes.toggle-status', $employe) }}" class="mt-4">
                        @csrf
                        <x-ui.button type="submit" variant="secondary" icon="power" class="w-full">{{ $employe->actif ? 'Désactiver le compte' : 'Activer le compte' }}</x-ui.button>
                    </form>
                @endif
            </x-ui.card>
        </div>

        {{-- Performance --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                <x-ui.stat label="Total ventes" :value="Montant::format($stats['total_ventes'] ?? 0)" icon="receipt" />
                <x-ui.stat label="Chiffre d'affaires" :value="Montant::format($stats['chiffre_affaires'] ?? 0)" unit="FCFA" icon="trending-up" tone="success" />
                <x-ui.stat label="Moyenne / vente" :value="Montant::format($stats['moyenne_vente'] ?? 0)" unit="FCFA" icon="chart-column" />
                <x-ui.stat label="Dernière vente" :value="$derniere ? $derniere->created_at->format('d/m/Y') : '—'" icon="clock" tone="warning" />
            </div>

            <x-ui.card :title="'Ventes récentes (' . $ventesRecentes->count() . ')'" :padding="false">
                @if ($ventesRecentes->count())
                    <x-ui.table class="!rounded-none !border-0">
                        <x-slot:head><th>Vente</th><th>Date</th><th class="!text-right">Montant</th><th>Paiement</th><th>Boutique</th></x-slot:head>
                        @foreach ($ventesRecentes as $vente)
                            <tr>
                                <td class="whitespace-nowrap font-mono text-sm font-semibold text-slate-900">{{ $vente->numero_vente }}</td>
                                <td class="whitespace-nowrap">
                                    <p class="text-slate-900">{{ $vente->created_at->format('d/m/Y') }}</p>
                                    <p class="text-xs text-slate-500">{{ $vente->created_at->format('H:i') }}</p>
                                </td>
                                <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($vente->total_final) }}</td>
                                <td class="whitespace-nowrap">{{ LibellesVente::mode($vente->mode_paiement) }}</td>
                                <td class="whitespace-nowrap text-slate-600">{{ $vente->boutique->nom ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @else
                    <x-ui.empty-state icon="shopping-cart" title="Aucune vente enregistrée">Ce compte n'a pas encore effectué de vente.</x-ui.empty-state>
                @endif
            </x-ui.card>

            @if ($ventesParMois->count())
                <x-ui.card title="Performance des 6 derniers mois" :padding="false">
                    <x-ui.table class="!rounded-none !border-0">
                        <x-slot:head><th>Mois</th><th class="!text-right">Ventes</th><th class="!text-right">Chiffre d'affaires</th><th class="!text-right">Moyenne</th></x-slot:head>
                        @foreach ($ventesParMois as $ligne)
                            <tr>
                                <td class="whitespace-nowrap font-medium text-slate-900">{{ ucfirst(Carbon::create($ligne->annee, $ligne->mois, 1)->locale('fr')->translatedFormat('F Y')) }}</td>
                                <td class="text-right font-mono">{{ $ligne->nombre_ventes }}</td>
                                <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($ligne->chiffre_affaires) }}</td>
                                <td class="whitespace-nowrap text-right font-mono">{{ Montant::format($ligne->chiffre_affaires / max(1, $ligne->nombre_ventes)) }}</td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                </x-ui.card>
            @endif
        </div>
    </div>
@endsection
