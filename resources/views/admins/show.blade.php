@extends('layouts.tw.app')

@php
    use App\Support\Montant;
@endphp

@section('title', $admin->name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="flex min-w-0 items-center gap-4">
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-primary-50 text-xl font-bold text-primary-700">{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span>
            <div class="min-w-0">
                <a href="{{ route('admins.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">← Retour à la liste</a>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900">{{ $admin->name }}</h1>
                    <x-ui.badge tone="info">Administrateur</x-ui.badge>
                    @if ($admin->actif)
                        <x-ui.badge tone="success" dot>Actif</x-ui.badge>
                    @else
                        <x-ui.badge tone="danger" dot>Inactif</x-ui.badge>
                    @endif
                </div>
            </div>
        </div>
        <x-ui.button :href="route('admins.edit', $admin)" icon="pencil">Modifier</x-ui.button>
    </div>

    <div class="grid gap-6 lg:grid-cols-[340px_minmax(0,1fr)]">
        <x-ui.card title="Informations" class="h-fit">
            <dl class="space-y-4 text-sm">
                <div>
                    <dt class="text-slate-500">Email</dt>
                    <dd class="mt-0.5 break-all"><a href="mailto:{{ $admin->email }}" class="font-medium text-primary-700 hover:underline">{{ $admin->email }}</a></dd>
                </div>
                <div>
                    <dt class="text-slate-500">Téléphone</dt>
                    <dd class="mt-0.5"><a href="tel:{{ $admin->telephone }}" class="font-medium text-primary-700 hover:underline">{{ $admin->telephone }}</a></dd>
                </div>
                <div>
                    <dt class="text-slate-500">Boutique</dt>
                    <dd class="mt-1">
                        @if ($admin->boutique)
                            <x-ui.badge tone="info">{{ $admin->boutique->nom }}</x-ui.badge>
                        @else
                            <x-ui.badge>Toutes les boutiques</x-ui.badge>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500">Permissions</dt>
                    <dd class="mt-1"><x-ui.badge tone="success">Accès complet à toutes les fonctionnalités</x-ui.badge></dd>
                    <dd class="mt-1 text-xs text-slate-500">Les administrateurs ont automatiquement toutes les permissions.</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Membre depuis</dt>
                    <dd class="mt-0.5 font-medium text-slate-900">{{ $admin->created_at?->format('d/m/Y') }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <div class="min-w-0 space-y-6">
            <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
                <x-ui.stat label="Total ventes" :value="Montant::format($stats['total_ventes'])" icon="shopping-cart" />
                <x-ui.stat label="Chiffre d'affaires" :value="Montant::format($stats['chiffre_affaires'] ?? 0)" unit="FCFA" icon="wallet" tone="success" />
                @if ($stats['total_ventes'] > 0)
                    <x-ui.stat label="Moyenne par vente" :value="Montant::format($stats['moyenne_vente'] ?? 0)" unit="FCFA" icon="chart-column" />
                @endif
            </div>

            <x-ui.card title="Ventes récentes" :padding="false">
                @if ($ventesRecentes->count() > 0)
                    <x-ui.table class="!rounded-none !border-0">
                        <x-slot:head>
                            <th>Date</th>
                            <th class="!text-right">Montant</th>
                            <th>Boutique</th>
                            <th class="!text-right">Actions</th>
                        </x-slot:head>
                        @foreach ($ventesRecentes as $vente)
                            <tr>
                                <td class="whitespace-nowrap">{{ $vente->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($vente->total_final) }} <span class="font-sans text-xs font-medium text-slate-500">FCFA</span></td>
                                <td>
                                    @if ($vente->boutique)
                                        <x-ui.badge tone="info">{{ $vente->boutique->nom }}</x-ui.badge>
                                    @else
                                        <x-ui.badge>N/A</x-ui.badge>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('ventes.show', $vente) }}" class="inline-grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir la vente" aria-label="Voir la vente">
                                        <i data-lucide="eye" class="h-4 w-4"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @else
                    <x-ui.empty-state icon="shopping-cart" title="Aucune vente enregistrée" />
                @endif
            </x-ui.card>
        </div>
    </div>
@endsection
