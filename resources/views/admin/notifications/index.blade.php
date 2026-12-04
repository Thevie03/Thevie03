@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $u = auth()->user();
    $types = [
        'info' => ['Info', 'info', 'info', 'bg-primary-50 text-primary-600'],
        'warning' => ['Avertissement', 'warning', 'alert-triangle', 'bg-amber-50 text-amber-600'],
        'error' => ['Erreur', 'danger', 'circle-x', 'bg-red-50 text-red-600'],
        'success' => ['Succès', 'success', 'circle-check', 'bg-emerald-50 text-emerald-600'],
    ];
    $priorites = ['critique' => 'danger', 'haute' => 'warning'];
    $modules = ['abonnements' => 'Abonnements', 'paiements' => 'Paiements', 'users' => 'Utilisateurs', 'boutiques' => 'Boutiques', 'support' => 'Support & Assistance', 'systeme' => 'Système'];
    $filtresActifs = request()->hasAny(['type', 'module', 'priorite', 'lue']);
    $classeSelect = 'block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
@endphp

@section('title', 'Notifications')

@section('content')
    <x-ui.page-header title="Notifications" subtitle="Gestion de toutes vos notifications.">
        <form method="POST" action="{{ route('admin.notifications.mark-all-read') }}">
            @csrf
            <x-ui.button type="submit" variant="secondary" icon="list-checks">Tout marquer comme lu</x-ui.button>
        </form>
        <form method="POST" action="{{ route('admin.notifications.delete-all-read') }}" onsubmit="return confirm('Supprimer toutes les notifications lues ?');">
            @csrf
            @method('DELETE')
            <x-ui.button type="submit" variant="ghost" icon="trash-2" class="!text-red-600 hover:!bg-red-50">Supprimer les lues</x-ui.button>
        </form>
    </x-ui.page-header>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Total" :value="Montant::format($stats['total'])" icon="bell" />
        <x-ui.stat label="Non lues" :value="Montant::format($stats['non_lues'])" icon="inbox" tone="danger" />
        <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Par type</p>
            <div class="mt-3 flex flex-wrap gap-1.5">
                @forelse ($stats['par_type'] as $type => $count)
                    <x-ui.badge :tone="$types[$type][1] ?? 'neutral'">{{ ucfirst($type) }} : {{ $count }}</x-ui.badge>
                @empty
                    <span class="text-sm text-slate-500">—</span>
                @endforelse
            </div>
        </div>
        <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Par module</p>
            <div class="mt-3 flex flex-wrap gap-1.5">
                @forelse ($stats['par_module'] as $module => $count)
                    <x-ui.badge>{{ ucfirst($module ?: 'Général') }} : {{ $count }}</x-ui.badge>
                @empty
                    <span class="text-sm text-slate-500">—</span>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Filtres --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
        <form method="GET" action="{{ route('admin.notifications.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[repeat(4,minmax(0,1fr))_auto]">
            <select name="type" aria-label="Type" class="{{ $classeSelect }}">
                <option value="">Tous les types</option>
                @foreach ($types as $valeur => [$libelle])
                    <option value="{{ $valeur }}" @selected(request('type') === $valeur)>{{ $libelle }}</option>
                @endforeach
            </select>
            <select name="module" aria-label="Module" class="{{ $classeSelect }}">
                <option value="">Tous les modules</option>
                @foreach ($modules as $valeur => $libelle)
                    <option value="{{ $valeur }}" @selected(request('module') === $valeur)>{{ $libelle }}</option>
                @endforeach
            </select>
            <select name="priorite" aria-label="Priorité" class="{{ $classeSelect }}">
                <option value="">Toutes les priorités</option>
                <option value="basse" @selected(request('priorite') === 'basse')>Basse</option>
                <option value="normale" @selected(request('priorite') === 'normale')>Normale</option>
                <option value="haute" @selected(request('priorite') === 'haute')>Haute</option>
                <option value="critique" @selected(request('priorite') === 'critique')>Critique</option>
            </select>
            <select name="lue" aria-label="Statut de lecture" class="{{ $classeSelect }}">
                <option value="">Tous les statuts</option>
                <option value="false" @selected(request('lue') === 'false')>Non lues</option>
                <option value="true" @selected(request('lue') === 'true')>Lues</option>
            </select>
            <div class="flex gap-2">
                <x-ui.button type="submit" icon="filter" class="flex-1 lg:flex-none">Filtrer</x-ui.button>
                @if ($filtresActifs)
                    <x-ui.button :href="route('admin.notifications.index')" variant="ghost">Réinitialiser</x-ui.button>
                @endif
            </div>
        </form>
    </div>

    {{-- Liste --}}
    <x-ui.card class="mt-6" :padding="false">
        @forelse ($notifications as $notification)
            @php
                $isSupport = $notification->module === 'support' && isset($notification->data['ticket_id']);
                // Même règle que le contrôleur : un ticket de support s'ouvre directement pour le super admin
                $ticketRoute = ($isSupport && $u->isAdmin() && !$u->isOwner()) ? route('admin.support.show', $notification->data['ticket_id']) : null;
                $lien = $ticketRoute ?? route('admin.notifications.show', $notification);
                [, $tonType, $iconeType, $classeIcone] = $types[$notification->type] ?? $types['info'];
            @endphp
            <div @class(['flex gap-3 border-b border-slate-100 px-4 py-4 last:border-0 sm:gap-4 sm:px-5', 'bg-primary-50/30' => !$notification->lue])>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $classeIcone }}">
                    <i data-lucide="{{ $iconeType }}" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <a href="{{ $lien }}" @class(['flex items-center gap-2 text-sm hover:text-primary-700', 'font-bold text-slate-900' => !$notification->lue, 'font-medium text-slate-700' => $notification->lue])>
                            @if (!$notification->lue)<span class="h-2 w-2 shrink-0 rounded-full bg-primary-600" aria-label="Non lue"></span>@endif
                            {{ $notification->titre }}
                            @if ($ticketRoute)<i data-lucide="external-link" class="h-3.5 w-3.5"></i>@endif
                        </a>
                        <x-ui.badge :tone="$priorites[$notification->priorite] ?? 'neutral'">{{ ucfirst($notification->priorite) }}</x-ui.badge>
                    </div>
                    <p class="mt-1 text-sm text-slate-600">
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
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                            @if ($notification->module)<x-ui.badge>{{ ucfirst($notification->module) }}</x-ui.badge>@endif
                            <span class="inline-flex items-center gap-1"><i data-lucide="clock" class="h-3.5 w-3.5"></i>{{ $notification->created_at?->diffForHumans() }}</span>
                            @if ($notification->lue && $notification->lue_at)
                                <span>· Lu le {{ $notification->lue_at->format('d/m/Y H:i') }}</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-1">
                            <x-ui.button :href="$lien" variant="ghost" size="sm" icon="eye">{{ $ticketRoute ? 'Voir le ticket' : 'Voir' }}</x-ui.button>
                            @if (!$notification->lue)
                                {{-- La route renvoie du JSON : envoi en arrière-plan puis rechargement --}}
                                <form method="POST" action="{{ route('admin.notifications.mark-read', $notification) }}"
                                    x-data x-on:submit.prevent="fetch($el.action, { method: 'POST', headers: { 'X-CSRF-TOKEN': @js(csrf_token()), 'Accept': 'application/json' } }).then(() => window.location.reload())">
                                    @csrf
                                    <x-ui.button type="submit" variant="ghost" size="sm" icon="check" class="!text-emerald-700 hover:!bg-emerald-50">Marquer lu</x-ui.button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.notifications.destroy', $notification) }}" onsubmit="return confirm('Supprimer cette notification ?');">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="ghost" size="sm" icon="trash-2" class="!text-red-600 hover:!bg-red-50">Supprimer</x-ui.button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <x-ui.empty-state icon="bell" title="Aucune notification trouvée">
                @if ($filtresActifs)
                    Aucune notification ne correspond à ces filtres.
                @endif
            </x-ui.empty-state>
        @endforelse
    </x-ui.card>

    <div class="mt-4">{{ $notifications->withQueryString()->links('pagination::tailwind') }}</div>
@endsection
