@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $estProprietaire = auth()->user()->isOwner();
    $filtresActifs = request()->hasAny(['type', 'module', 'lue']);

    // Classes complètes (pas de construction dynamique pour Tailwind)
    $styles = [
        'info' => ['icone' => 'info', 'classe' => 'bg-primary-50 text-primary-600'],
        'warning' => ['icone' => 'alert-triangle', 'classe' => 'bg-amber-50 text-amber-600'],
        'error' => ['icone' => 'circle-x', 'classe' => 'bg-red-50 text-red-600'],
        'success' => ['icone' => 'circle-check', 'classe' => 'bg-emerald-50 text-emerald-600'],
    ];
    $styleDefaut = ['icone' => 'bell', 'classe' => 'bg-slate-100 text-slate-500'];
@endphp

@section('title', 'Notifications')

@section('content')
    <x-ui.page-header title="Notifications" subtitle="Vos alertes de stock, de ventes et de support.">
        <form method="POST" action="{{ route('notifications.verifier-stock') }}">
            @csrf
            <x-ui.button type="submit" variant="secondary" icon="refresh-cw">Vérifier le stock</x-ui.button>
        </form>
        <form method="POST" action="{{ route('notifications.marquer-toutes-lues') }}">
            @csrf
            <x-ui.button type="submit" icon="check">Tout marquer comme lu</x-ui.button>
        </form>
    </x-ui.page-header>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Total" :value="Montant::format($stats['total'])" icon="bell" />
        <x-ui.stat label="Non lues" :value="Montant::format($stats['non_lues'])" icon="inbox" tone="warning" />
        <x-ui.stat label="Erreurs" :value="Montant::format($stats['par_type']['error'] ?? 0)" icon="circle-x" tone="danger" />
        <x-ui.stat label="Succès" :value="Montant::format($stats['par_type']['success'] ?? 0)" icon="circle-check" tone="success" />
    </div>

    {{-- Filtres --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
        <form method="GET" action="{{ route('notifications.index') }}" class="grid gap-3 sm:grid-cols-3 lg:grid-cols-[1fr_1fr_1fr_auto]">
            <select name="type" aria-label="Type" class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                <option value="">Tous les types</option>
                <option value="info" @selected(request('type') === 'info')>Information</option>
                <option value="warning" @selected(request('type') === 'warning')>Avertissement</option>
                <option value="error" @selected(request('type') === 'error')>Erreur</option>
                <option value="success" @selected(request('type') === 'success')>Succès</option>
            </select>
            <select name="module" aria-label="Module" class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                <option value="">Tous les modules</option>
                <option value="stock" @selected(request('module') === 'stock')>Stock</option>
                <option value="ventes" @selected(request('module') === 'ventes')>Ventes</option>
                <option value="caisse" @selected(request('module') === 'caisse')>Caisse</option>
                <option value="support" @selected(request('module') === 'support')>Support & assistance</option>
            </select>
            <select name="lue" aria-label="Statut" class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                <option value="">Tous les statuts</option>
                <option value="false" @selected(request('lue') === 'false')>Non lues</option>
                <option value="true" @selected(request('lue') === 'true')>Lues</option>
            </select>
            <div class="flex gap-2 sm:col-span-3 lg:col-span-1">
                <x-ui.button type="submit" icon="filter" class="flex-1 lg:flex-none">Filtrer</x-ui.button>
                @if ($filtresActifs)
                    <x-ui.button :href="route('notifications.index')" variant="ghost">Effacer</x-ui.button>
                @endif
            </div>
        </form>
    </div>

    {{-- Liste --}}
    @if ($notifications->count())
        <ul class="mt-6 divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white">
            @foreach ($notifications as $notification)
                @php
                    $style = $styles[$notification->type] ?? $styleDefaut;
                    // Notification de support : le propriétaire va directement au ticket
                    $versTicket = $notification->module === 'support' && isset($notification->data['ticket_id']) && $estProprietaire;
                    $lien = $versTicket ? route('tickets.show', $notification->data['ticket_id']) : route('notifications.show', $notification);
                @endphp
                <li @class(['flex gap-3 px-4 py-4 sm:gap-4 sm:px-5', 'bg-primary-50/40' => !$notification->lue])>
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $style['classe'] }}">
                        <i data-lucide="{{ $style['icone'] }}" class="h-5 w-5"></i>
                    </span>
                    <a href="{{ $lien }}" class="group min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-2">
                            <span @class(['text-sm text-slate-900 group-hover:text-primary-700', 'font-semibold' => !$notification->lue, 'font-medium' => $notification->lue])>{{ $notification->titre }}</span>
                            @unless ($notification->lue)
                                <x-ui.badge tone="info" dot>Nouveau</x-ui.badge>
                            @endunless
                            @if ($versTicket)
                                <i data-lucide="external-link" class="h-3.5 w-3.5 text-primary-600" aria-label="Ouvre le ticket"></i>
                            @endif
                        </p>
                        <p class="mt-1 text-sm text-slate-600">@include('notifications.partials.message', ['notification' => $notification])</p>
                        <p class="mt-2 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                            <span class="inline-flex items-center gap-1"><i data-lucide="clock" class="h-3.5 w-3.5"></i>{{ $notification->created_at?->diffForHumans() }}</span>
                            @if ($notification->module)
                                <x-ui.badge tone="neutral">{{ ucfirst($notification->module) }}</x-ui.badge>
                            @endif
                            @if ($notification->priorite && $notification->priorite !== 'normale')
                                <x-ui.badge :tone="$notification->priorite === 'critique' ? 'danger' : 'warning'">{{ ucfirst($notification->priorite) }}</x-ui.badge>
                            @endif
                        </p>
                    </a>
                    @unless ($notification->lue)
                        <form method="POST" action="{{ route('notifications.marquer-lue', $notification) }}" class="shrink-0">
                            @csrf
                            <button type="submit" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-emerald-50 hover:text-emerald-700" title="Marquer comme lue" aria-label="Marquer comme lue">
                                <i data-lucide="check" class="h-4 w-4"></i>
                            </button>
                        </form>
                    @endunless
                </li>
            @endforeach
        </ul>

        <div class="mt-4">{{ $notifications->withQueryString()->links('pagination::tailwind') }}</div>
    @else
        <x-ui.card class="mt-6">
            <x-ui.empty-state icon="bell" title="Aucune notification">
                @if ($filtresActifs)
                    Aucune notification ne correspond à ces filtres.
                @else
                    Vous n'avez aucune notification pour le moment.
                @endif
            </x-ui.empty-state>
        </x-ui.card>
    @endif
@endsection
