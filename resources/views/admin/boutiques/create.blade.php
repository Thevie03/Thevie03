@extends('layouts.tw.app')

@php
    $typesAbonnement = [
        'mensuel' => 'Mensuel',
        'trimestriel' => 'Trimestriel',
        'semestriel' => 'Semestriel',
        'annuel' => 'Annuel',
        'acquisition_definitive' => 'Acquisition définitive',
    ];
    $champ = 'block w-full rounded-xl bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:ring-4';
    $champOk = 'border-slate-300 focus:border-primary-500 focus:ring-primary-100';
    $champErreur = 'border-red-400 focus:border-red-500 focus:ring-red-100';
@endphp

@section('title', 'Nouvelle boutique')

@section('content')
    <x-ui.page-header title="Créer une boutique et son administrateur" subtitle="Chaque boutique dispose automatiquement de son administrateur principal.">
        <x-ui.button :href="route('admin.boutiques.index')" variant="secondary" icon="arrow-left">Retour</x-ui.button>
    </x-ui.page-header>

    <form method="POST" action="{{ route('admin.boutiques.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="grid gap-6 lg:grid-cols-5">
            {{-- Boutique --}}
            <x-ui.card title="Informations de la boutique" class="lg:col-span-3">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-ui.input name="nom" label="Nom de la boutique *" :value="old('nom')" required placeholder="Ex : Maison des saveurs" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-ui.textarea name="adresse" label="Adresse" :value="old('adresse')" placeholder="Adresse complète" />
                    </div>
                    <x-ui.input name="telephone" label="Téléphone *" :value="old('telephone')" required placeholder="+2250700000000" />
                    <x-ui.input name="email" type="email" label="Email de la boutique" :value="old('email')" placeholder="boutique@example.com" />
                    <x-ui.input name="devise" label="Devise *" :value="old('devise', 'FCFA')" required />
                    <div>
                        <x-ui.label for="logo">Logo</x-ui.label>
                        <input type="file" name="logo" id="logo" accept="image/*"
                            class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-700 shadow-sm file:mr-3 file:border-0 file:bg-primary-50 file:px-3.5 file:py-2.5 file:text-sm file:font-semibold file:text-primary-700 hover:file:bg-primary-100">
                        <x-ui.field-error name="logo" />
                        <p class="mt-1.5 text-xs text-slate-500">Formats acceptés : JPG, PNG, GIF (max 2 Mo).</p>
                    </div>
                </div>
            </x-ui.card>

            <div class="space-y-6 lg:col-span-2">
                {{-- Administrateur --}}
                <x-ui.card title="Administrateur de la boutique">
                    <div class="mb-4 flex items-start gap-2 rounded-xl bg-primary-50 px-3.5 py-2.5 text-sm text-primary-800">
                        <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0"></i>
                        <p>Un compte administrateur est automatiquement créé pour gérer la boutique.</p>
                    </div>
                    <div class="grid gap-4">
                        <x-ui.input name="owner_name" label="Nom complet *" :value="old('owner_name')" required placeholder="Nom et prénom" />
                        <x-ui.input name="owner_email" type="email" label="Email *" :value="old('owner_email')" required placeholder="admin@boutique.com" />
                        <x-ui.input name="owner_telephone" label="Téléphone *" :value="old('owner_telephone')" required placeholder="+2250700000000" />
                        <div>
                            <x-ui.label for="owner_password">Mot de passe</x-ui.label>
                            <div class="flex gap-2">
                                <input type="text" name="owner_password" id="owner_password" value="{{ old('owner_password') }}" autocomplete="off"
                                    placeholder="Laisser vide pour générer automatiquement"
                                    class="{{ $champ }} {{ $errors->has('owner_password') ? $champErreur : $champOk }} min-w-0 flex-1 font-mono">
                                <x-ui.button variant="secondary" icon="key-round" onclick="genererMotDePasseBoutique()">Générer</x-ui.button>
                            </div>
                            <x-ui.field-error name="owner_password" />
                            <p class="mt-1.5 text-xs text-slate-500">Si vide, un mot de passe sécurisé sera généré.</p>
                        </div>
                    </div>
                </x-ui.card>

                {{-- Abonnement --}}
                <x-ui.card title="Abonnement">
                    <div class="grid gap-4">
                        <x-ui.select name="type_abonnement" label="Type d'abonnement *" required>
                            <option value="">Sélectionner</option>
                            @foreach ($typesAbonnement as $valeur => $libelle)
                                <option value="{{ $valeur }}" @selected(old('type_abonnement') === $valeur)>{{ $libelle }}</option>
                            @endforeach
                        </x-ui.select>
                        <div>
                            <x-ui.input name="montant_abonnement" type="number" step="0.01" label="Montant de l'abonnement (FCFA) *" :value="old('montant_abonnement', 0)" required class="font-mono" />
                            <p class="mt-1.5 text-xs text-slate-500">Ce montant sera utilisé pour le suivi de l'abonnement.</p>
                        </div>
                    </div>
                </x-ui.card>
            </div>
        </div>

        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-ui.button :href="route('admin.boutiques.index')" variant="secondary">Annuler</x-ui.button>
            <x-ui.button type="submit" icon="save">Créer la boutique</x-ui.button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        function genererMotDePasseBoutique() {
            const charset = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%';
            let password = '';
            for (let i = 0; i < 12; i++) {
                // Générateur cryptographique (Math.random n'est pas sûr pour un mot de passe)
                password += charset.charAt(crypto.getRandomValues(new Uint32Array(1))[0] % charset.length);
            }
            document.getElementById('owner_password').value = password;
        }
    </script>
@endpush
