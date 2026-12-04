@extends('layouts.tw.app')

@php
    $types = [
        'info' => ['info', 'info', 'bg-primary-50 text-primary-600'],
        'warning' => ['warning', 'alert-triangle', 'bg-amber-50 text-amber-600'],
        'error' => ['danger', 'circle-x', 'bg-red-50 text-red-600'],
        'success' => ['success', 'circle-check', 'bg-emerald-50 text-emerald-600'],
    ];
    [$tonType, $iconeType, $classeIcone] = $types[$notification->type] ?? $types['info'];
    $priorites = ['critique' => 'danger', 'haute' => 'warning'];
    $data = is_array($notification->data) ? $notification->data : [];
@endphp

@section('title', 'Notification')

@section('content')
    <x-ui.page-header title="Détails de la notification" subtitle="Informations complètes sur la notification.">
        <x-ui.button :href="route('admin.notifications.index')" variant="secondary" icon="arrow-left">Retour</x-ui.button>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <x-ui.card>
            <div class="flex items-start gap-4">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl {{ $classeIcone }}">
                    <i data-lucide="{{ $iconeType }}" class="h-6 w-6"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="text-lg font-semibold text-slate-900">{{ $notification->titre }}</h2>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <x-ui.badge :tone="$tonType">{{ ucfirst($notification->type) }}</x-ui.badge>
                        <x-ui.badge :tone="$priorites[$notification->priorite] ?? 'neutral'">Priorité : {{ ucfirst($notification->priorite) }}</x-ui.badge>
                        @if ($notification->module)
                            <x-ui.badge>Module : {{ ucfirst($notification->module) }}</x-ui.badge>
                        @endif
                        @if (!$notification->lue)
                            <x-ui.badge tone="info" dot>Non lue</x-ui.badge>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-6">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Message</p>
                <p class="mt-2 text-sm text-slate-700">
                    @if ($notification->module === 'stock')
                        @php
                            $message = e($notification->message); // Sécurité : échapper avant d'ajouter le HTML de mise en forme
                            // Colorer 'sortie' en rouge
                            $message = preg_replace("/&#039;sortie&#039;/", "<span class='font-bold text-red-600'>&#039;sortie&#039;</span>", $message);
                            // Colorer 'entree' en vert
                            $message = preg_replace("/&#039;entree&#039;/", "<span class='font-bold text-emerald-700'>&#039;entree&#039;</span>", $message);
                        @endphp
                        {!! $message !!}
                    @else
                        {{ $notification->message }}
                    @endif
                </p>
            </div>

            @if ($notification->data)
                <div class="mt-6">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Données supplémentaires</p>
                    <pre class="mt-2 overflow-x-auto rounded-xl bg-slate-50 p-3 font-mono text-xs text-slate-700">{{ json_encode($notification->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                </div>
            @endif

            <div class="mt-6 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                @if (!$notification->lue)
                    {{-- La route renvoie du JSON : envoi en arrière-plan puis rechargement --}}
                    <form method="POST" action="{{ route('admin.notifications.mark-read', $notification) }}"
                        x-data x-on:submit.prevent="fetch($el.action, { method: 'POST', headers: { 'X-CSRF-TOKEN': @js(csrf_token()), 'Accept': 'application/json' } }).then(() => window.location.reload())">
                        @csrf
                        <x-ui.button type="submit" icon="check">Marquer comme lu</x-ui.button>
                    </form>
                @endif
                <form method="POST" action="{{ route('admin.notifications.destroy', $notification) }}" onsubmit="return confirm('Supprimer cette notification ?');">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="danger" icon="trash-2">Supprimer</x-ui.button>
                </form>
            </div>
        </x-ui.card>

        <x-ui.card title="Informations">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Date de création</dt><dd class="text-right font-medium text-slate-900">{{ $notification->created_at?->format('d/m/Y H:i:s') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Il y a</dt><dd class="text-right font-medium text-slate-900">{{ $notification->created_at?->diffForHumans() }}</dd></div>
                @if ($notification->lue && $notification->lue_at)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Date de lecture</dt><dd class="text-right font-medium text-slate-900">{{ $notification->lue_at->format('d/m/Y H:i:s') }}</dd></div>
                @endif
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Destinataire</dt><dd class="text-right font-medium text-slate-900">{{ $notification->user?->name ?? 'Tous les admins' }}</dd></div>
            </dl>

            @if ($data && (isset($data['user_id']) || isset($data['boutique_id']) || isset($data['abonnement_id']) || isset($data['paiement_id'])))
                <div class="mt-5 grid gap-2 border-t border-slate-100 pt-4">
                    @if (isset($data['user_id']))
                        <x-ui.button :href="route('admin.users.show', $data['user_id'])" variant="secondary" size="sm" icon="user" class="w-full">Voir l'utilisateur</x-ui.button>
                    @endif
                    @if (isset($data['boutique_id']))
                        <x-ui.button :href="route('admin.boutiques.show', $data['boutique_id'])" variant="secondary" size="sm" icon="store" class="w-full">Voir la boutique</x-ui.button>
                    @endif
                    @if (isset($data['abonnement_id']))
                        <x-ui.button :href="route('admin.users.show', $data['user_id'] ?? 0) . '#abonnements'" variant="secondary" size="sm" icon="credit-card" class="w-full">Voir l'abonnement</x-ui.button>
                    @endif
                    @if (isset($data['paiement_id']))
                        <x-ui.button :href="route('admin.paiements.index')" variant="secondary" size="sm" icon="banknote" class="w-full">Voir le paiement</x-ui.button>
                    @endif
                </div>
            @endif
        </x-ui.card>
    </div>
@endsection
