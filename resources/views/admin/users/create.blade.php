@extends('layouts.tw.app')

@php
    $devises = ['FCFA' => 'FCFA (Franc CFA)', 'EUR' => 'EUR (Euro)', 'USD' => 'USD (Dollar US)', 'XOF' => 'XOF (Franc Ouest-Africain)'];
    $typesAbonnement = [
        'mensuel' => 'Mensuel',
        'trimestriel' => 'Trimestriel (3 mois)',
        'semestriel' => 'Semestriel (6 mois)',
        'annuel' => 'Annuel',
        'acquisition_definitive' => 'Acquisition définitive',
    ];
    $champ = 'block w-full min-w-0 flex-1 rounded-xl bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:ring-4';
    $champOk = 'border-slate-300 focus:border-primary-500 focus:ring-primary-100';
    $champErreur = 'border-red-400 focus:border-red-500 focus:ring-red-100';
    $oeil = 'grid w-10 shrink-0 place-items-center rounded-xl text-slate-500 ring-1 ring-inset ring-slate-200 hover:bg-slate-50';
@endphp

@section('title', 'Nouveau client')

@section('content')
    <x-ui.page-header title="Créer un nouveau client" subtitle="Créez un compte utilisateur avec sa boutique et son abonnement.">
        <x-ui.button :href="route('admin.users.index')" variant="secondary" icon="arrow-left">Retour</x-ui.button>
    </x-ui.page-header>

    <form method="POST" action="{{ route('admin.users.store') }}" id="createUserForm">
        @csrf

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Compte --}}
            <x-ui.card title="Informations personnelles">
                <div class="grid gap-4">
                    <x-ui.input name="name" label="Nom complet *" :value="old('name')" required placeholder="Ex : Jean Dupont" />
                    <x-ui.input name="email" type="email" label="Email *" :value="old('email')" required placeholder="exemple@email.com" />
                    <x-ui.input name="telephone" label="Téléphone *" :value="old('telephone')" required placeholder="+225 XX XX XX XX XX" />
                    <div x-data="{ visible: false }">
                        <x-ui.label for="password">Mot de passe *</x-ui.label>
                        <div class="flex gap-2">
                            <input type="password" :type="visible ? 'text' : 'password'" name="password" id="password" required autocomplete="new-password" placeholder="Minimum 8 caractères"
                                class="{{ $champ }} {{ $errors->has('password') ? $champErreur : $champOk }}">
                            <button type="button" class="{{ $oeil }}" x-on:click="visible = !visible" :aria-label="visible ? 'Masquer' : 'Afficher'"><i data-lucide="eye" class="h-4 w-4"></i></button>
                        </div>
                        <x-ui.field-error name="password" />
                        <p class="mt-1.5 text-xs text-slate-500">Le mot de passe sera remis au client.</p>
                    </div>
                    <div x-data="{ visible: false }">
                        <x-ui.label for="password_confirmation">Confirmer le mot de passe *</x-ui.label>
                        <div class="flex gap-2">
                            <input type="password" :type="visible ? 'text' : 'password'" name="password_confirmation" id="password_confirmation" required autocomplete="new-password" placeholder="Répétez le mot de passe"
                                class="{{ $champ }} {{ $champOk }}">
                            <button type="button" class="{{ $oeil }}" x-on:click="visible = !visible" :aria-label="visible ? 'Masquer' : 'Afficher'"><i data-lucide="eye" class="h-4 w-4"></i></button>
                        </div>
                    </div>
                </div>
            </x-ui.card>

            {{-- Boutique --}}
            <x-ui.card title="Informations boutique">
                <div class="grid gap-4">
                    <x-ui.input name="boutique_nom" label="Nom de la boutique *" :value="old('boutique_nom')" required placeholder="Ex : Ma Boutique" />
                    <x-ui.input name="boutique_adresse" label="Adresse" :value="old('boutique_adresse')" placeholder="Adresse complète de la boutique" />
                    <x-ui.select name="devise" label="Devise">
                        @foreach ($devises as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected(old('devise', 'FCFA') === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
            </x-ui.card>
        </div>

        {{-- Abonnement --}}
        <x-ui.card title="Abonnement initial" class="mt-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-ui.select name="type_abonnement" label="Type d'abonnement *" required>
                    @foreach ($typesAbonnement as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected(old('type_abonnement') === $valeur)>{{ $libelle }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input name="montant" type="number" step="0.01" min="0" label="Montant (FCFA)" :value="old('montant', 0)" placeholder="0" class="font-mono" />
                <x-ui.input name="date_debut" type="date" label="Date de début *" :value="old('date_debut', now()->format('Y-m-d'))" required />
                <div>
                    <x-ui.input name="date_expiration" type="date" label="Date d'expiration" :value="old('date_expiration')" />
                    <p class="mt-1.5 text-xs text-slate-500">Laissez vide pour un calcul automatique.</p>
                </div>
            </div>
        </x-ui.card>

        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-ui.button :href="route('admin.users.index')" variant="secondary">Annuler</x-ui.button>
            <x-ui.button type="submit" icon="user-plus">Créer le client</x-ui.button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        // Calcul indicatif de la date d'expiration selon le type d'abonnement (si le champ est vide)
        (function () {
            const type = document.getElementById('type_abonnement');
            const debut = document.getElementById('date_debut');
            const expiration = document.getElementById('date_expiration');
            if (!type || !debut || !expiration) return;

            // Une date saisie à la main est respectée ; une date calculée est recalculée si le type change
            let calculee = false;
            const calculer = () => {
                // L'acquisition définitive n'expire pas : pas d'échéance (le serveur l'ignore de toute façon)
                if (type.value === 'acquisition_definitive') {
                    expiration.value = '';
                    expiration.disabled = true;
                    calculee = true;
                    return;
                }
                expiration.disabled = false;
                if (!debut.value || (expiration.value && !calculee)) return;
                const fin = new Date(debut.value);
                const mois = { mensuel: 1, trimestriel: 3, semestriel: 6, annuel: 12 }[type.value] ?? 1;
                fin.setMonth(fin.getMonth() + mois);
                expiration.value = fin.toISOString().split('T')[0];
                calculee = true;
            };

            type.addEventListener('change', calculer);
            debut.addEventListener('change', calculer);
            expiration.addEventListener('input', () => { calculee = false; });
        })();
    </script>
@endpush
