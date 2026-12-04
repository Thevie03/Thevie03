@extends('layouts.tw.app')

@php
    $accordees = $employe->permissions->count();
    $disponibles = max(0, $permissions->flatten()->count() - $accordees);
@endphp

@section('title', 'Permissions')

@section('content')
    <x-ui.page-header :title="'Permissions de ' . $employe->name" subtitle="Gérez les autorisations d'accès de cet employé.">
        <x-ui.button :href="route('employes.index')" variant="ghost" icon="arrow-left">Retour</x-ui.button>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card title="Employé" class="lg:col-span-2">
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-slate-500">Nom</dt><dd class="font-medium text-slate-900">{{ $employe->name }}</dd></div>
                <div><dt class="text-xs text-slate-500">Email</dt><dd class="truncate text-slate-900">{{ $employe->email }}</dd></div>
                <div><dt class="text-xs text-slate-500">Téléphone</dt><dd class="font-mono text-slate-900">{{ $employe->telephone ?: '—' }}</dd></div>
                <div>
                    <dt class="text-xs text-slate-500">Boutique</dt>
                    <dd class="text-slate-900">{{ $employe->boutique->nom ?? 'Non assignée' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Statut</dt>
                    <dd class="mt-0.5">
                        @if ($employe->actif)
                            <x-ui.badge tone="success" dot>Actif</x-ui.badge>
                        @else
                            <x-ui.badge tone="danger" dot>Inactif</x-ui.badge>
                        @endif
                    </dd>
                </div>
            </dl>
        </x-ui.card>
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-1">
            <x-ui.stat label="Permissions accordées" :value="(string) $accordees" icon="shield-check" tone="success" />
            <x-ui.stat label="Non accordées" :value="(string) $disponibles" icon="shield" />
        </div>
    </div>

    <form method="POST" action="{{ route('employes.update-permissions', $employe) }}" class="mt-6 space-y-6">
        @csrf
        @method('PUT')

        <x-ui.card title="Gestion des permissions">
            @include('employes.partials.permissions', ['coches' => old('permissions', $userPermissions)])
            <x-ui.field-error name="permissions" />
        </x-ui.card>

        <div class="flex justify-end gap-2">
            <x-ui.button :href="route('employes.index')" variant="secondary">Annuler</x-ui.button>
            <x-ui.button type="submit" icon="save">Enregistrer les permissions</x-ui.button>
        </div>
    </form>
@endsection
