@extends('layouts.tw.app')

@section('title', 'Ajouter un fournisseur')

@section('content')
    <x-ui.page-header title="Ajouter un fournisseur" subtitle="Remplissez les informations du nouveau fournisseur.">
        <x-ui.button :href="route('fournisseurs.index')" variant="secondary" icon="arrow-left">Retour à la liste</x-ui.button>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <x-ui.card title="Informations du fournisseur">
            <form method="POST" action="{{ route('fournisseurs.store') }}">
                @csrf
                @include('fournisseurs.partials.form', ['fournisseur' => null])
                <div class="mt-6 flex justify-end gap-2">
                    <x-ui.button :href="route('fournisseurs.index')" variant="secondary">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="save">Créer le fournisseur</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        @include('fournisseurs.partials.aide')
    </div>
@endsection
