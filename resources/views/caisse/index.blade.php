@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $fermee = $caisse && $caisse->solde_fermeture;
    $ecart = $caisse?->ecart;
@endphp

@section('title', 'Caisse')

@section('content')
    <x-ui.page-header title="Caisse" :subtitle="'Situation du jour — ' . now()->format('d/m/Y')" />

    {{-- État de la caisse --}}
    @if ($caisse)
        @if ($fermee)
            <div class="flex items-start gap-3 rounded-2xl bg-primary-50 px-4 py-4 text-sm text-primary-800 ring-1 ring-inset ring-primary-600/20">
                <i data-lucide="lock" class="mt-0.5 h-5 w-5 shrink-0"></i>
                <div>
                    <p class="font-semibold">Caisse fermée</p>
                    <p class="mt-0.5">Fermée le {{ $caisse->updated_at->format('d/m/Y à H:i') }} avec un solde de <span class="font-mono font-semibold">{{ Montant::format($caisse->solde_fermeture) }}</span> FCFA.</p>
                </div>
            </div>
        @else
            <div class="flex items-start gap-3 rounded-2xl bg-emerald-50 px-4 py-4 text-sm text-emerald-800 ring-1 ring-inset ring-emerald-600/20">
                <i data-lucide="circle-check" class="mt-0.5 h-5 w-5 shrink-0"></i>
                <div>
                    <p class="font-semibold">Caisse ouverte</p>
                    <p class="mt-0.5">Ouverte le {{ $caisse->created_at->format('d/m/Y à H:i') }} avec un solde de départ de <span class="font-mono font-semibold">{{ Montant::format($caisse->solde_ouverture) }}</span> FCFA.</p>
                </div>
            </div>
        @endif
    @else
        <div class="flex items-start gap-3 rounded-2xl bg-amber-50 px-4 py-4 text-sm text-amber-900 ring-1 ring-inset ring-amber-600/20">
            <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <div>
                <p class="font-semibold">Caisse fermée</p>
                <p class="mt-0.5">Aucune caisse ouverte pour aujourd'hui. L'ouverture de caisse est temporairement désactivée.</p>
            </div>
        </div>
    @endif

    {{-- Chiffres du jour --}}
    <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Ventes du jour" :value="Montant::format($stats['total_ventes'])" icon="shopping-cart" />
        <x-ui.stat label="Chiffre d'affaires" :value="Montant::format($stats['chiffre_affaires'])" unit="FCFA" icon="trending-up" tone="success" />
        <x-ui.stat label="En espèces" :value="Montant::format($stats['ventes_especes'])" unit="FCFA" icon="banknote" tone="warning" hint="Montants encaissés" />
        <x-ui.stat label="Mobile Money & carte" :value="Montant::format($stats['ventes_mobile'] + $stats['ventes_carte'])" unit="FCFA" icon="smartphone" hint="Montants encaissés" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Actions de caisse (désactivées) --}}
        <x-ui.card title="Actions de caisse">
            <x-ui.empty-state icon="lock" title="Gestion de caisse désactivée" class="!py-6">
                Les fonctionnalités d'ouverture et de fermeture de caisse sont désactivées. Contactez l'administrateur pour plus d'informations.
            </x-ui.empty-state>
        </x-ui.card>

        {{-- Informations de la caisse --}}
        <x-ui.card title="Informations de la caisse">
            @if ($caisse)
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Date</dt><dd class="font-medium text-slate-900">{{ $caisse->date?->format('d/m/Y') ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Ouverte par</dt><dd class="text-right font-medium text-slate-900">{{ $caisse->user->name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Solde d'ouverture</dt><dd class="font-mono font-semibold text-emerald-700">{{ Montant::format($caisse->solde_ouverture) }} FCFA</dd></div>
                    @if ($fermee)
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Solde de fermeture</dt><dd class="font-mono font-semibold text-slate-900">{{ Montant::format($caisse->solde_fermeture) }} FCFA</dd></div>
                        @if ($ecart)
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-500">Écart</dt>
                                <dd><x-ui.badge :tone="$ecart > 0 ? 'success' : 'danger'"><span class="font-mono">{{ $ecart > 0 ? '+' : '' }}{{ Montant::format($ecart) }} FCFA</span></x-ui.badge></dd>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-slate-500">Statut</dt>
                            <dd class="flex items-center gap-2">
                                <x-ui.badge tone="warning" dot>Fermée</x-ui.badge>
                                {{-- La route caisse.rouvrir est désactivée : le bouton n'apparaît que si elle est réactivée --}}
                                @if (Route::has('caisse.rouvrir'))
                                    <form method="POST" action="{{ route('caisse.rouvrir') }}" onsubmit="return confirm('Êtes-vous sûr de vouloir rouvrir la caisse ?');">
                                        @csrf
                                        <x-ui.button type="submit" size="sm" variant="secondary" icon="refresh-cw">Rouvrir</x-ui.button>
                                    </form>
                                @endif
                            </dd>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-4"><dt class="text-slate-500">Statut</dt><dd><x-ui.badge tone="success" dot>Ouverte</x-ui.badge></dd></div>
                    @endif
                </dl>
            @else
                <x-ui.empty-state icon="banknote" title="Aucune caisse" class="!py-6">
                    Aucune caisse n'a été ouverte aujourd'hui.
                </x-ui.empty-state>
            @endif
        </x-ui.card>
    </div>
@endsection
