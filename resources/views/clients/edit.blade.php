@extends('layouts.tw.app')

@php
    use App\Support\Montant;
@endphp

@section('title', 'Modifier le client')

@section('content')
    <x-ui.page-header title="Modifier le client" :subtitle="'Modifiez les informations de ' . $client->nom_complet . '.'">
        <x-ui.button :href="route('clients.index')" variant="secondary" icon="arrow-left">Retour à la liste</x-ui.button>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <x-ui.card title="Informations du client">
            <form method="POST" action="{{ route('clients.update', $client) }}">
                @csrf
                @method('PUT')
                @include('clients.partials.form', ['client' => $client])

                <label for="actif" class="mt-4 flex items-center gap-2.5 text-sm font-medium text-slate-700">
                    <input type="checkbox" id="actif" name="actif" value="1" @checked(old('actif', $client->actif))
                        class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    Client actif
                </label>
                <x-ui.field-error name="actif" />

                <div class="mt-6 flex justify-end gap-2">
                    <x-ui.button :href="route('clients.index')" variant="secondary">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="save">Enregistrer</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card title="Fiche client">
            <div class="text-center">
                <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-primary-50 text-xl font-bold text-primary-700">
                    {{ mb_strtoupper(mb_substr($client->prenom ?? '', 0, 1) . mb_substr($client->nom ?? '', 0, 1)) }}
                </span>
                <p class="mt-3 font-semibold text-slate-900">{{ $client->nom_complet }}</p>
                @if ($client->email)
                    <p class="text-sm text-slate-500">{{ $client->email }}</p>
                @endif
            </div>
            <div class="mt-5 grid grid-cols-2 divide-x divide-slate-100 rounded-xl bg-slate-50 py-3 text-center">
                <div>
                    <p class="font-mono text-lg font-semibold text-slate-900">{{ Montant::format($client->solde_points) }}</p>
                    <p class="text-xs text-slate-500">Points</p>
                </div>
                <div>
                    <p class="font-mono text-lg font-semibold text-slate-900">{{ $client->ventes()->count() }}</p>
                    <p class="text-xs text-slate-500">Achats</p>
                </div>
            </div>
        </x-ui.card>
    </div>
@endsection
