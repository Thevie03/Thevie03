@extends('layouts.tw.app')

@php
    $devises = ['FCFA' => 'FCFA (Franc CFA)', 'EUR' => 'EUR (Euro)', 'USD' => 'USD (Dollar US)', 'XOF' => 'XOF (Franc Ouest-Africain)'];
    $deviseActuelle = old('devise', $user->boutique?->devise ?? 'FCFA');
    $actif = (string) old('actif', $user->actif ? '1' : '0') === '1';
    $champ = 'block w-full min-w-0 flex-1 rounded-xl bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:ring-4';
    $champOk = 'border-slate-300 focus:border-primary-500 focus:ring-primary-100';
    $champErreur = 'border-red-400 focus:border-red-500 focus:ring-red-100';
    $oeil = 'grid w-10 shrink-0 place-items-center rounded-xl text-slate-500 ring-1 ring-inset ring-slate-200 hover:bg-slate-50';
@endphp

@section('title', 'Modifier le commerçant')

@section('content')
    <x-ui.page-header :title="'Modifier ' . $user->name" subtitle="Mettre à jour les informations du client et de sa boutique.">
        <x-ui.button :href="route('admin.users.show', $user)" variant="secondary" icon="arrow-left">Retour</x-ui.button>
    </x-ui.page-header>

    <form method="POST" action="{{ route('admin.users.update', $user) }}" id="editUserForm">
        @csrf
        @method('PUT')

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Compte --}}
            <x-ui.card title="Informations personnelles">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-ui.input name="name" label="Nom complet *" :value="old('name', $user->name)" required placeholder="Ex : Jean Dupont" />
                    </div>
                    <x-ui.input name="email" type="email" label="Email *" :value="old('email', $user->email)" required placeholder="exemple@email.com" />
                    <x-ui.input name="telephone" label="Téléphone *" :value="old('telephone', $user->telephone)" required placeholder="+225 XX XX XX XX XX" />
                    <div class="sm:col-span-2">
                        <x-ui.select name="actif" label="Statut du compte">
                            <option value="1" @selected($actif)>Actif</option>
                            <option value="0" @selected(!$actif)>Suspendu</option>
                        </x-ui.select>
                    </div>
                    <div x-data="{ visible: false }">
                        <x-ui.label for="password">Nouveau mot de passe</x-ui.label>
                        <div class="flex gap-2">
                            <input type="password" :type="visible ? 'text' : 'password'" name="password" id="password" autocomplete="new-password" placeholder="Laisser vide pour conserver"
                                class="{{ $champ }} {{ $errors->has('password') ? $champErreur : $champOk }}">
                            <button type="button" class="{{ $oeil }}" x-on:click="visible = !visible" :aria-label="visible ? 'Masquer' : 'Afficher'"><i data-lucide="eye" class="h-4 w-4"></i></button>
                        </div>
                        <x-ui.field-error name="password" />
                    </div>
                    <div x-data="{ visible: false }">
                        <x-ui.label for="password_confirmation">Confirmer le nouveau mot de passe</x-ui.label>
                        <div class="flex gap-2">
                            <input type="password" :type="visible ? 'text' : 'password'" name="password_confirmation" id="password_confirmation" autocomplete="new-password" placeholder="Répétez le mot de passe"
                                class="{{ $champ }} {{ $champOk }}">
                            <button type="button" class="{{ $oeil }}" x-on:click="visible = !visible" :aria-label="visible ? 'Masquer' : 'Afficher'"><i data-lucide="eye" class="h-4 w-4"></i></button>
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 sm:col-span-2">Laissez les mots de passe vides pour conserver le mot de passe actuel.</p>
                </div>
            </x-ui.card>

            {{-- Boutique --}}
            <x-ui.card title="Informations boutique">
                <div class="grid gap-4">
                    <x-ui.input name="boutique_nom" label="Nom de la boutique *" :value="old('boutique_nom', $user->boutique?->nom)" required placeholder="Ex : Ma Boutique" />
                    <x-ui.input name="boutique_adresse" label="Adresse" :value="old('boutique_adresse', $user->boutique?->adresse)" placeholder="Adresse complète de la boutique" />
                    <x-ui.select name="devise" label="Devise">
                        @foreach ($devises as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected($deviseActuelle === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
            </x-ui.card>
        </div>

        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-ui.button :href="route('admin.users.show', $user)" variant="secondary">Annuler</x-ui.button>
            <x-ui.button type="submit" icon="save">Enregistrer les modifications</x-ui.button>
        </div>
    </form>
@endsection
