@extends('layouts.tw.app')

@section('title', 'Modifier la catégorie')

@section('content')
    <x-ui.page-header title="Modifier la catégorie" :subtitle="$category->nom">
        <x-ui.button :href="route('categories.show', $category)" variant="secondary" icon="arrow-left">Retour</x-ui.button>
    </x-ui.page-header>

    <div class="mx-auto max-w-3xl">
        <x-ui.card title="Informations de la catégorie">
            <form method="POST" action="{{ route('categories.update', $category) }}">
                @csrf
                @method('PUT')

                @include('categories.partials.formulaire', ['category' => $category, 'boutiqueId' => $category->boutique_id])

                <div class="mt-6 flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                    <x-ui.button :href="route('categories.index')" variant="secondary">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="save">Enregistrer</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
@endsection
