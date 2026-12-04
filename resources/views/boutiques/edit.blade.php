@extends('layouts.tw.app')

@section('title', 'Modifier la boutique')

@section('content')
    <x-ui.page-header title="Modifier la boutique" :subtitle="$boutique->nom">
        <x-ui.button :href="route('boutiques.index')" variant="ghost" icon="arrow-left">Retour</x-ui.button>
    </x-ui.page-header>

    <form action="{{ route('boutiques.update', $boutique) }}" method="POST" enctype="multipart/form-data"
        x-data="{ apercu: null }" class="space-y-6">
        @csrf
        @method('PUT')

        <x-ui.card title="Informations">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="nom" label="Nom de la boutique *" :value="old('nom', $boutique->nom)" required />
                <x-ui.input name="telephone" label="Téléphone *" :value="old('telephone', $boutique->telephone)" required />
                <x-ui.input name="email" type="email" label="Email" :value="old('email', $boutique->email)" />
                <x-ui.select name="devise" label="Devise *" required>
                    @foreach (['FCFA', 'EUR', 'USD', 'XOF'] as $devise)
                        <option value="{{ $devise }}" @selected(old('devise', $boutique->devise) == $devise)>{{ $devise }}</option>
                    @endforeach
                </x-ui.select>
                <div class="sm:col-span-2">
                    <x-ui.textarea name="adresse" label="Adresse *" required :value="old('adresse', $boutique->adresse)" />
                </div>
                <div class="sm:col-span-2">
                    <x-ui.textarea name="description" label="Description" :value="old('description', $boutique->description)" />
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Apparence">
            <div class="grid gap-6 lg:grid-cols-2">
                <div>
                    <x-ui.label>Couleur du thème</x-ui.label>
                    @include('boutiques.partials.theme-options', [
                        'themeActuel' => old('theme_color', $boutique->theme_color ?? 'default'),
                        'colonnes' => 'grid grid-cols-2 gap-2 sm:grid-cols-3',
                    ])
                    <x-ui.field-error name="theme_color" />
                    <p class="mt-2 text-xs text-slate-500">La couleur principale de l'application pour cette boutique.</p>
                </div>

                <div>
                    <x-ui.label for="logo">Logo de la boutique</x-ui.label>
                    <input type="file" id="logo" name="logo" accept="image/*"
                        x-on:change="const f = $event.target.files[0]; apercu = f ? URL.createObjectURL(f) : null"
                        class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-700 shadow-sm file:mr-3 file:border-0 file:bg-slate-100 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200 focus:outline-none focus:ring-4 focus:ring-primary-100">
                    <x-ui.field-error name="logo" />
                    <p class="mt-1.5 text-xs text-slate-500">Formats acceptés : JPEG, PNG, JPG, GIF. Taille max : 2 Mo.</p>

                    <div class="mt-4 flex flex-wrap gap-4">
                        @if ($boutique->logo)
                            <div>
                                <p class="mb-1.5 text-xs font-medium text-slate-500">Logo actuel</p>
                                <img src="{{ $boutique->logo }}" alt="Logo actuel" class="h-20 max-w-[12rem] rounded-xl object-contain p-1 ring-1 ring-slate-200">
                            </div>
                        @endif
                        <div x-show="apercu" x-cloak>
                            <p class="mb-1.5 text-xs font-medium text-slate-500">Nouveau logo</p>
                            <img :src="apercu" alt="Aperçu du nouveau logo" class="h-20 max-w-[12rem] rounded-xl object-contain p-1 ring-1 ring-primary-300">
                        </div>
                    </div>
                </div>
            </div>
        </x-ui.card>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-ui.button :href="route('boutiques.index')" variant="secondary">Annuler</x-ui.button>
            <x-ui.button type="submit" icon="save">Enregistrer</x-ui.button>
        </div>
    </form>
@endsection
