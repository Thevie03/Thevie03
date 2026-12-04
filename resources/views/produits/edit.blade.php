@extends('layouts.tw.app')

@section('title', 'Modifier le produit')

@section('content')
    <x-ui.page-header title="Modifier le produit" :subtitle="$produit->nom">
        <x-ui.button :href="route('produits.show', $produit)" variant="secondary" icon="arrow-left">Retour au produit</x-ui.button>
    </x-ui.page-header>

    <div class="mx-auto max-w-3xl">
        <x-ui.card title="Modifier les informations">
            <form method="POST" action="{{ route('produits.update', $produit) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                @include('produits.partials.formulaire', ['produit' => $produit])

                <div class="mt-6 flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                    <x-ui.button :href="route('produits.show', $produit)" variant="secondary">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="save">Enregistrer</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
@endsection
