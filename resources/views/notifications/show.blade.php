@extends('layouts.tw.app')

@php
    $types = [
        'info' => ['Information', 'info', 'info', 'bg-primary-50 text-primary-600'],
        'warning' => ['Avertissement', 'warning', 'alert-triangle', 'bg-amber-50 text-amber-600'],
        'error' => ['Erreur', 'danger', 'circle-x', 'bg-red-50 text-red-600'],
        'success' => ['Succès', 'success', 'circle-check', 'bg-emerald-50 text-emerald-600'],
    ];
    [$libelleType, $tonType, $icone, $classeIcone] = $types[$notification->type] ?? [ucfirst((string) $notification->type), 'neutral', 'bell', 'bg-slate-100 text-slate-500'];
    $tonPriorite = match ($notification->priorite) {
        'critique' => 'danger',
        'haute' => 'warning',
        default => 'neutral',
    };
@endphp

@section('title', 'Détail de la notification')

@section('content')
    <div class="mb-6">
        <a href="{{ route('notifications.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">← Notifications</a>
        <div class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex min-w-0 items-start gap-3">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl {{ $classeIcone }}">
                    <i data-lucide="{{ $icone }}" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0">
                    <h1 class="break-words text-2xl font-bold tracking-tight text-slate-900">{{ $notification->titre }}</h1>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <x-ui.badge :tone="$tonType" dot>{{ $libelleType }}</x-ui.badge>
                        @if ($notification->priorite)
                            <x-ui.badge :tone="$tonPriorite">Priorité {{ $notification->priorite }}</x-ui.badge>
                        @endif
                    </div>
                </div>
            </div>
            @unless ($notification->lue)
                <form method="POST" action="{{ route('notifications.mark-read', $notification) }}">
                    @csrf
                    <x-ui.button type="submit" icon="check">Marquer comme lue</x-ui.button>
                </form>
            @endunless
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="min-w-0 space-y-6">
            <x-ui.card title="Message">
                <p class="text-sm text-slate-700">@include('notifications.partials.message', ['notification' => $notification])</p>
            </x-ui.card>

            @if ($notification->data)
                <x-ui.card title="Détails supplémentaires" :padding="false">
                    <dl class="divide-y divide-slate-100 text-sm">
                        @foreach ($notification->data as $cle => $valeur)
                            <div class="flex flex-col gap-1 px-5 py-3 sm:flex-row sm:gap-4">
                                <dt class="shrink-0 font-medium text-slate-500 sm:w-40">{{ ucfirst(str_replace('_', ' ', $cle)) }}</dt>
                                <dd class="min-w-0 break-words text-slate-900">{{ is_array($valeur) ? json_encode($valeur, JSON_UNESCAPED_UNICODE) : $valeur }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </x-ui.card>
            @endif
        </div>

        <x-ui.card title="Informations">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Date</dt><dd class="text-right font-medium text-slate-900">{{ $notification->created_at?->format('d/m/Y H:i') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Il y a</dt><dd class="text-right font-medium text-slate-900">{{ $notification->created_at?->diffForHumans() }}</dd></div>
                @if ($notification->lue)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Lue le</dt><dd class="text-right font-medium text-emerald-700">{{ $notification->lue_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                @endif
                @if ($notification->module)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Module</dt><dd class="text-right font-medium text-slate-900">{{ ucfirst($notification->module) }}</dd></div>
                @endif
            </dl>
        </x-ui.card>
    </div>
@endsection
