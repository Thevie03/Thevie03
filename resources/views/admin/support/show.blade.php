@extends('layouts.tw.app')

@php
    $tonsStatut = ['ouvert' => 'warning', 'en_cours' => 'info', 'resolu' => 'success', 'ferme' => 'neutral'];
    $tonsPriorite = ['faible' => 'neutral', 'normale' => 'info', 'elevee' => 'warning', 'urgente' => 'danger'];
    $statuts = ['ouvert' => 'Ouvert', 'en_cours' => 'En cours', 'resolu' => 'Résolu', 'ferme' => 'Fermé'];
@endphp

@section('title', 'Ticket : ' . $ticket->sujet)

@section('content')
    <div class="mb-6 min-w-0">
        <a href="{{ route('admin.support.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">← Retour à la liste</a>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $ticket->sujet }}</h1>
            <x-ui.badge :tone="$tonsPriorite[$ticket->priorite] ?? 'neutral'">{{ $ticket->priorite_label }}</x-ui.badge>
            <x-ui.badge :tone="$tonsStatut[$ticket->statut] ?? 'neutral'" dot>{{ $ticket->statut_label }}</x-ui.badge>
        </div>
        <p class="mt-1 text-sm text-slate-500">Ouvert le {{ $ticket->created_at?->format('d/m/Y à H:i') }}</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="min-w-0 space-y-6">
            <x-ui.card title="Message du client">
                <dl class="mb-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Boutique</dt><dd class="font-medium text-slate-900">{{ $ticket->boutique?->nom ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Demandeur</dt><dd class="font-medium text-slate-900">{{ $ticket->user?->name ?? '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">Email</dt><dd class="break-all font-medium text-slate-900">{{ $ticket->user?->email ?? '—' }}</dd></div>
                </dl>
                <div class="whitespace-pre-line rounded-xl bg-slate-50 p-4 text-sm text-slate-700">{{ $ticket->message }}</div>

                @if ($ticket->reponse)
                    <p class="mt-6 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Votre réponse précédente</p>
                    <div class="mt-2 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-900">
                        <div class="whitespace-pre-line">{{ $ticket->reponse }}</div>
                        @if ($ticket->reponse_at)
                            <p class="mt-2 text-xs text-emerald-700">Répondu le {{ $ticket->reponse_at->format('d/m/Y à H:i') }}</p>
                        @endif
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Répondre au ticket">
                <form method="POST" action="{{ route('admin.support.repondre', $ticket) }}" class="space-y-4">
                    @csrf
                    <x-ui.textarea name="reponse" label="Votre réponse" rows="6" required :value="old('reponse', $ticket->reponse)" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.select name="statut" label="Statut" required>
                            @foreach ($statuts as $valeur => $libelle)
                                <option value="{{ $valeur }}" @selected(old('statut', $ticket->statut) == $valeur)>{{ $libelle }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="flex justify-end">
                        <x-ui.button type="submit" icon="send">Envoyer la réponse</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Actions rapides">
                <form method="POST" action="{{ route('admin.support.update-statut', $ticket) }}">
                    @csrf
                    <x-ui.label for="statut_rapide">Changer le statut</x-ui.label>
                    <select id="statut_rapide" name="statut" onchange="this.form.submit()"
                        class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                        @foreach ($statuts as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected($ticket->statut == $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                </form>
            </x-ui.card>

            <x-ui.card title="Informations">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Boutique</dt><dd class="text-right font-medium text-slate-900">{{ $ticket->boutique?->nom ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Demandeur</dt><dd class="text-right font-medium text-slate-900">{{ $ticket->user?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Email</dt><dd class="break-all text-right font-medium text-slate-900">{{ $ticket->user?->email ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Téléphone</dt><dd class="text-right font-medium text-slate-900">{{ $ticket->user?->telephone ?? 'Non renseigné' }}</dd></div>
                </dl>
            </x-ui.card>
        </div>
    </div>
@endsection
