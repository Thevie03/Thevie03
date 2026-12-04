@extends('layouts.tw.app')

@php
    use App\Support\Montant;
@endphp

@section('title', 'Bugs ou assistance')

@section('content')
    <x-ui.page-header title="Bugs ou assistance" subtitle="Signalez un problème ou demandez de l'aide à l'équipe THEVIE.">
        <x-ui.button :href="route('tickets.create')" icon="plus">Nouvelle demande</x-ui.button>
    </x-ui.page-header>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Total demandes" :value="Montant::format($stats['total'])" icon="ticket" />
        <x-ui.stat label="Ouvertes" :value="Montant::format($stats['ouverts'])" icon="clock" tone="warning" />
        <x-ui.stat label="En cours" :value="Montant::format($stats['en_cours'])" icon="hourglass" />
        <x-ui.stat label="Résolues" :value="Montant::format($stats['resolus'])" icon="circle-check" tone="success" />
    </div>

    @if ($tickets->count())
        <x-ui.table class="mt-6">
            <x-slot:head>
                <th>Date</th>
                <th>Sujet</th>
                <th>Priorité</th>
                <th>Statut</th>
                <th class="!text-right"><span class="sr-only">Actions</span></th>
            </x-slot:head>
            @foreach ($tickets as $ticket)
                <tr>
                    <td class="whitespace-nowrap">
                        <p class="text-slate-900">{{ $ticket->created_at?->format('d/m/Y') }}</p>
                        <p class="text-xs text-slate-500">{{ $ticket->created_at?->format('H:i') }}</p>
                    </td>
                    <td>
                        <div class="min-w-[12rem] max-w-[22rem]">
                            <a href="{{ route('tickets.show', $ticket) }}" class="line-clamp-2 font-semibold leading-snug text-slate-900 hover:text-primary-700">{{ $ticket->sujet }}</a>
                            @if ($ticket->reponse)
                                <p class="mt-0.5 flex items-center gap-1 text-xs font-medium text-emerald-700">
                                    <i data-lucide="message-circle" class="h-3.5 w-3.5"></i>
                                    Répondu le {{ $ticket->reponse_at?->format('d/m/Y H:i') ?? '—' }}
                                </p>
                            @endif
                        </div>
                    </td>
                    <td>@include('tickets.partials.badges', ['avecStatut' => false])</td>
                    <td>@include('tickets.partials.badges', ['avecPriorite' => false])</td>
                    <td class="text-right">
                        <x-ui.button :href="route('tickets.show', $ticket)" variant="secondary" size="sm" icon="eye">Voir</x-ui.button>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <div class="mt-4">{{ $tickets->withQueryString()->links('pagination::tailwind') }}</div>
    @else
        <x-ui.card class="mt-6">
            <x-ui.empty-state icon="life-buoy" title="Aucune demande">Aucune demande d'assistance pour le moment.</x-ui.empty-state>
            <div class="-mt-4 flex justify-center pb-4">
                <x-ui.button :href="route('tickets.create')" icon="plus">Créer une demande</x-ui.button>
            </div>
        </x-ui.card>
    @endif
@endsection
