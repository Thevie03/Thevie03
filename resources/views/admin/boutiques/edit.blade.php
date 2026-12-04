@extends('layouts.tw.app')

@php
    $actif = (string) old('actif', $boutique->actif ? '1' : '0') === '1';
@endphp

@section('title', 'Modifier la boutique')

@section('content')
    <x-ui.page-header :title="'Modifier la boutique : ' . $boutique->nom" subtitle="Mettre à jour les informations de la boutique et de son administrateur.">
        <x-ui.button :href="route('admin.boutiques.show', $boutique)" variant="secondary" icon="arrow-left">Retour</x-ui.button>
    </x-ui.page-header>

    <form method="POST" action="{{ route('admin.boutiques.update', $boutique) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="grid gap-6 lg:grid-cols-5">
            {{-- Boutique --}}
            <x-ui.card title="Informations de la boutique" class="lg:col-span-3">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-ui.input name="nom" label="Nom de la boutique *" :value="old('nom', $boutique->nom)" required />
                    </div>
                    <div class="sm:col-span-2">
                        <x-ui.textarea name="adresse" label="Adresse" :value="old('adresse', $boutique->adresse)" />
                    </div>
                    <x-ui.input name="telephone" label="Téléphone *" :value="old('telephone', $boutique->telephone)" required />
                    <x-ui.input name="email" type="email" label="Email" :value="old('email', $boutique->email)" />
                    <x-ui.input name="devise" label="Devise *" :value="old('devise', $boutique->devise ?? 'FCFA')" required />
                    <x-ui.select name="actif" label="Statut">
                        <option value="1" @selected($actif)>Active</option>
                        <option value="0" @selected(!$actif)>Inactive</option>
                    </x-ui.select>
                </div>
            </x-ui.card>

            <div class="space-y-6 lg:col-span-2">
                {{-- Administrateur --}}
                <x-ui.card title="Administrateur de la boutique">
                    <div class="grid gap-4">
                        <x-ui.input name="owner_name" label="Nom complet *" :value="old('owner_name', $boutique->owner?->name)" required />
                        <x-ui.input name="owner_email" type="email" label="Email *" :value="old('owner_email', $boutique->owner?->email)" required />
                        <x-ui.input name="owner_telephone" label="Téléphone *" :value="old('owner_telephone', $boutique->owner?->telephone)" required />
                        <x-ui.input name="owner_password" type="password" label="Nouveau mot de passe" autocomplete="new-password" placeholder="Laisser vide pour ne pas changer" />
                    </div>
                </x-ui.card>

                {{-- Logo --}}
                <x-ui.card title="Logo de la boutique">
                    <div x-data="{ apercu: null }" class="grid gap-4">
                        @if ($boutique->logo)
                            <div x-show="!apercu">
                                <p class="mb-1.5 text-sm font-medium text-slate-700">Logo actuel</p>
                                <img src="{{ $boutique->logo }}" alt="Logo actuel" class="max-h-48 max-w-full rounded-xl object-contain ring-1 ring-slate-200">
                            </div>
                        @endif
                        <div>
                            <x-ui.label for="logo">Nouveau logo</x-ui.label>
                            <input type="file" name="logo" id="logo" accept="image/*"
                                x-on:change="const f = $event.target.files[0]; if (!f) { apercu = null; return; } const r = new FileReader(); r.onload = (e) => apercu = e.target.result; r.readAsDataURL(f)"
                                class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-700 shadow-sm file:mr-3 file:border-0 file:bg-primary-50 file:px-3.5 file:py-2.5 file:text-sm file:font-semibold file:text-primary-700 hover:file:bg-primary-100">
                            <x-ui.field-error name="logo" />
                            <p class="mt-1.5 text-xs text-slate-500">Formats acceptés : JPG, PNG, GIF. Taille max : 2 Mo.</p>
                        </div>
                        <div x-show="apercu" x-cloak>
                            <p class="mb-1.5 text-sm font-medium text-slate-700">Aperçu du nouveau logo</p>
                            <img :src="apercu" alt="Aperçu" class="max-h-48 max-w-full rounded-xl object-contain ring-1 ring-slate-200">
                        </div>
                    </div>
                </x-ui.card>
            </div>
        </div>

        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-ui.button :href="route('admin.boutiques.show', $boutique)" variant="secondary">Annuler</x-ui.button>
            <x-ui.button type="submit" icon="save">Enregistrer les modifications</x-ui.button>
        </div>
    </form>
@endsection
