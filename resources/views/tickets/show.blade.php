@extends('layouts.tw.app')

@section('title', 'Demande d\'assistance')

@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="mb-6">
            <a href="{{ route('tickets.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">← Mes demandes</a>
            <h1 class="mt-2 break-words text-2xl font-bold tracking-tight text-slate-900">{{ $ticket->sujet }}</h1>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                @include('tickets.partials.badges')
            </div>
            <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500">
                <span class="inline-flex items-center gap-1.5"><i data-lucide="calendar" class="h-4 w-4"></i>Créée le {{ $ticket->created_at?->format('d/m/Y à H:i') }}</span>
                <span class="inline-flex items-center gap-1.5"><i data-lucide="store" class="h-4 w-4"></i>{{ $ticket->boutique->nom ?? '—' }}</span>
            </p>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Votre message">
                <div class="break-words text-sm leading-relaxed text-slate-700">{!! nl2br(e($ticket->message)) !!}</div>
            </x-ui.card>

            @if ($ticket->reponse)
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60">
                    <div class="flex items-center gap-2 border-b border-emerald-100 px-5 py-4">
                        <i data-lucide="message-circle" class="h-4 w-4 text-emerald-700"></i>
                        <h3 class="text-sm font-semibold text-slate-900">Réponse de THEVIE</h3>
                    </div>
                    <div class="p-5">
                        <div class="break-words text-sm leading-relaxed text-slate-800">{!! nl2br(e($ticket->reponse)) !!}</div>
                        <p class="mt-4 text-xs text-slate-500">
                            Répondu par {{ $ticket->repondPar->name ?? 'THEVIE' }}
                            @if ($ticket->reponse_at) le {{ $ticket->reponse_at->format('d/m/Y à H:i') }}@endif
                        </p>
                    </div>
                </div>
            @else
                <div class="flex gap-3 rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
                    <i data-lucide="clock" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"></i>
                    <p>Votre demande est en attente de réponse. Nous vous répondrons dans les plus brefs délais.</p>
                </div>
            @endif
        </div>
    </div>
@endsection
