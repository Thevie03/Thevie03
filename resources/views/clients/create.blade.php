@extends('layouts.tw.app')

@section('title', 'Ajouter un client')

@section('content')
    <x-ui.page-header title="Ajouter un client" subtitle="Remplissez les informations du nouveau client.">
        <x-ui.button :href="route('clients.index')" variant="secondary" icon="arrow-left">Retour à la liste</x-ui.button>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <x-ui.card title="Informations du client">
            <form method="POST" action="{{ route('clients.store') }}">
                @csrf
                @include('clients.partials.form', ['client' => null])
                <div class="mt-6 flex justify-end gap-2">
                    <x-ui.button :href="route('clients.index')" variant="secondary">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="save">Créer le client</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card title="Bon à savoir">
            <ul class="space-y-3 text-sm text-slate-600">
                <li class="flex gap-2.5"><i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0 text-primary-600"></i><span>Seul le <strong class="text-slate-900">prénom</strong> est obligatoire pour créer le client.</span></li>
                <li class="flex gap-2.5"><i data-lucide="mail" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"></i><span>L'email est optionnel mais doit être unique s'il est fourni.</span></li>
            </ul>
        </x-ui.card>
    </div>
@endsection
