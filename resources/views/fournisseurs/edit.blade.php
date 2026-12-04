@extends('layouts.tw.app')

@section('title', 'Modifier le fournisseur')

@section('content')
    <x-ui.page-header title="Modifier le fournisseur" :subtitle="'Modifiez les informations de ' . $fournisseur->nom . '.'">
        <x-ui.button :href="route('fournisseurs.index')" variant="secondary" icon="arrow-left">Retour à la liste</x-ui.button>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <x-ui.card title="Informations du fournisseur">
            <form method="POST" action="{{ route('fournisseurs.update', $fournisseur) }}">
                @csrf
                @method('PUT')
                @include('fournisseurs.partials.form', ['fournisseur' => $fournisseur])

                <label for="actif" class="mt-4 flex items-center gap-2.5 text-sm font-medium text-slate-700">
                    <input type="checkbox" id="actif" name="actif" value="1" @checked(old('actif', $fournisseur->actif))
                        class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    Fournisseur actif
                </label>
                <x-ui.field-error name="actif" />

                <div class="mt-6 flex justify-end gap-2">
                    <x-ui.button :href="route('fournisseurs.index')" variant="secondary">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="save">Enregistrer</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        @include('fournisseurs.partials.aide')
    </div>
@endsection
