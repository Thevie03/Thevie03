@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $tonsStatut = ['ouvert' => 'warning', 'en_cours' => 'info', 'resolu' => 'success', 'ferme' => 'neutral'];
    $tonsPriorite = ['faible' => 'neutral', 'normale' => 'info', 'elevee' => 'warning', 'urgente' => 'danger'];
    $filtresActifs = request()->hasAny(['boutique_id', 'statut', 'priorite', 'search']);
    $classeSelect = 'block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
@endphp

@section('title', 'Support & assistance')

@section('content')
    <x-ui.page-header title="Support & assistance" subtitle="Gestion des demandes d'assistance des boutiques." />

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Total demandes" :value="Montant::format($stats['total'])" icon="ticket" />
        <x-ui.stat label="Ouverts" :value="Montant::format($stats['ouverts'])" icon="clock" tone="warning" />
        <x-ui.stat label="En cours" :value="Montant::format($stats['en_cours'])" icon="refresh-cw" />
        <x-ui.stat label="Urgents" :value="Montant::format($stats['urgents'])" icon="alert-triangle" tone="danger" hint="Ouverts ou en cours" />
    </div>

    {{-- Filtres --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
        <form method="GET" action="{{ route('admin.support.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_200px_180px_180px_auto]">
            <div class="relative">
                <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                <input type="text" id="search" name="search" value="{{ request('search') }}" placeholder="Sujet ou message…" aria-label="Recherche"
                    class="block w-full rounded-xl border-slate-300 py-2.5 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
            </div>
            <select id="boutique_id" name="boutique_id" aria-label="Boutique" class="{{ $classeSelect }}">
                <option value="">Toutes les boutiques</option>
                @foreach ($boutiques as $boutique)
                    <option value="{{ $boutique->id }}" @selected(request('boutique_id') == $boutique->id)>{{ $boutique->nom }}</option>
                @endforeach
            </select>
            <select id="statut" name="statut" aria-label="Statut" class="{{ $classeSelect }}">
                <option value="">Tous les statuts</option>
                <option value="ouvert" @selected(request('statut') == 'ouvert')>Ouvert</option>
                <option value="en_cours" @selected(request('statut') == 'en_cours')>En cours</option>
                <option value="resolu" @selected(request('statut') == 'resolu')>Résolu</option>
                <option value="ferme" @selected(request('statut') == 'ferme')>Fermé</option>
            </select>
            <select id="priorite" name="priorite" aria-label="Priorité" class="{{ $classeSelect }}">
                <option value="">Toutes les priorités</option>
                <option value="urgente" @selected(request('priorite') == 'urgente')>Urgente</option>
                <option value="elevee" @selected(request('priorite') == 'elevee')>Élevée</option>
                <option value="normale" @selected(request('priorite') == 'normale')>Normale</option>
                <option value="faible" @selected(request('priorite') == 'faible')>Faible</option>
            </select>
            <div class="flex gap-2">
                <x-ui.button type="submit" icon="filter" class="flex-1 lg:flex-none">Filtrer</x-ui.button>
                @if ($filtresActifs)
                    <x-ui.button :href="route('admin.support.index')" variant="ghost">Réinitialiser</x-ui.button>
                @endif
            </div>
        </form>
    </div>

    {{-- Tickets --}}
    @if ($tickets->count() > 0)
        <x-ui.table class="mt-6">
            <x-slot:head>
                <th>Date</th>
                <th>Boutique</th>
                <th>Sujet</th>
                <th>Priorité</th>
                <th>Statut</th>
                <th class="!text-right">Actions</th>
            </x-slot:head>
            @foreach ($tickets as $ticket)
                <tr @class(['bg-red-50/40' => $ticket->priorite == 'urgente' && $ticket->statut != 'resolu'])>
                    <td class="whitespace-nowrap text-slate-600">{{ $ticket->created_at?->format('d/m/Y H:i') }}</td>
                    <td>
                        <p class="font-semibold text-slate-900">{{ $ticket->boutique?->nom ?? '—' }}</p>
                        <p class="text-xs text-slate-500">{{ $ticket->user?->name ?? '—' }}</p>
                    </td>
                    <td>
                        <p class="max-w-xs font-semibold text-slate-900">{{ $ticket->sujet }}</p>
                        @if ($ticket->reponse)
                            <p class="mt-0.5 inline-flex items-center gap-1 text-xs font-medium text-emerald-700"><i data-lucide="check" class="h-3.5 w-3.5"></i>Répondu</p>
                        @else
                            <p class="mt-0.5 inline-flex items-center gap-1 text-xs font-medium text-amber-800"><i data-lucide="clock" class="h-3.5 w-3.5"></i>En attente</p>
                        @endif
                    </td>
                    <td><x-ui.badge :tone="$tonsPriorite[$ticket->priorite] ?? 'neutral'">{{ $ticket->priorite_label }}</x-ui.badge></td>
                    <td><x-ui.badge :tone="$tonsStatut[$ticket->statut] ?? 'neutral'" dot>{{ $ticket->statut_label }}</x-ui.badge></td>
                    <td class="text-right">
                        <x-ui.button :href="route('admin.support.show', $ticket)" variant="secondary" size="sm" icon="message-square">Voir / répondre</x-ui.button>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <div class="mt-4">{{ $tickets->withQueryString()->links('pagination::tailwind') }}</div>
    @else
        <x-ui.card class="mt-6">
            <x-ui.empty-state icon="inbox" title="Aucune demande d'assistance">
                @if ($filtresActifs)
                    Aucune demande ne correspond à ces filtres.
                @else
                    Aucune demande d'assistance pour le moment.
                @endif
            </x-ui.empty-state>
        </x-ui.card>
    @endif
@endsection
