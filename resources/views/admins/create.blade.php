@extends('layouts.tw.app')

@php
    $classeChamp = 'block w-full rounded-xl border-slate-300 bg-white py-2.5 pl-3.5 pr-11 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
@endphp

@section('title', 'Nouvel administrateur')

@section('content')
    <x-ui.page-header title="Nouvel administrateur" subtitle="L'administrateur aura accès à toutes les fonctionnalités du système.">
        <x-ui.button :href="route('admins.index')" variant="secondary" icon="arrow-left">Retour</x-ui.button>
    </x-ui.page-header>

    <form method="POST" action="{{ route('admins.store') }}" class="mx-auto max-w-3xl space-y-6" x-data="{ voir: false }">
        @csrf

        <x-ui.card title="Informations de l'administrateur">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="name" label="Nom complet *" :value="old('name')" placeholder="Ex : Jean Dupont" required autofocus />
                <x-ui.input type="email" name="email" label="Email *" :value="old('email')" placeholder="jean.dupont@example.com" required />
                <x-ui.input type="tel" name="telephone" label="Téléphone *" :value="old('telephone')" placeholder="+221 33 123 45 67" required />
                <div>
                    <x-ui.select name="boutique_id" label="Boutique assignée (optionnel)">
                        <option value="">Aucune (accès à toutes les boutiques)</option>
                        @foreach ($boutiques as $boutique)
                            <option value="{{ $boutique->id }}" @selected(old('boutique_id') == $boutique->id)>{{ $boutique->nom }}</option>
                        @endforeach
                    </x-ui.select>
                    <p class="mt-1.5 text-xs text-slate-500">Sans boutique, l'admin aura accès à toutes les boutiques.</p>
                </div>

                <div>
                    <x-ui.label for="password">Mot de passe *</x-ui.label>
                    <div class="relative">
                        <input x-bind:type="voir ? 'text' : 'password'" type="password" id="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $classeChamp }}">
                        <button type="button" x-on:click="voir = !voir" class="absolute inset-y-0 right-0 grid w-11 place-items-center text-slate-400 hover:text-slate-700" aria-label="Afficher ou masquer le mot de passe">
                            <i data-lucide="eye" class="h-4 w-4"></i>
                        </button>
                    </div>
                    <x-ui.field-error name="password" />
                    <p class="mt-1.5 text-xs text-slate-500">Minimum 8 caractères.</p>
                </div>
                <div>
                    <x-ui.label for="password_confirmation">Confirmer le mot de passe *</x-ui.label>
                    <input x-bind:type="voir ? 'text' : 'password'" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                        class="{{ str_replace('pr-11', 'pr-3.5', $classeChamp) }}">
                </div>

                <div class="sm:col-span-2">
                    <input type="hidden" name="actif" value="0">
                    <label for="actif" class="flex cursor-pointer items-center gap-3">
                        <input type="checkbox" id="actif" name="actif" value="1" @checked(old('actif', true)) class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                        <span class="text-sm font-medium text-slate-900">Compte actif</span>
                    </label>
                    <x-ui.field-error name="actif" />
                </div>
            </div>
        </x-ui.card>

        <div class="flex items-start gap-3 rounded-2xl bg-emerald-50 p-4 text-sm text-emerald-900">
            <i data-lucide="shield-check" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <div>
                <p><strong>Permissions complètes :</strong> l'administrateur créé aura automatiquement <strong>toutes les permissions</strong> du système. Il pourra :</p>
                <ul class="mt-2 list-inside list-disc space-y-0.5">
                    <li>Gérer les produits, ventes, stock et dépenses</li>
                    <li>Accéder à tous les rapports et statistiques</li>
                    <li>Gérer les employés et leurs permissions</li>
                    <li>Gérer les boutiques (si aucune boutique spécifique n'est assignée)</li>
                    <li>Accéder à toutes les fonctionnalités administratives</li>
                </ul>
            </div>
        </div>
        <div class="flex items-start gap-3 rounded-2xl bg-primary-50 p-4 text-sm text-primary-800">
            <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <p><strong>Note :</strong> l'administrateur se connectera avec son email et son mot de passe. Contrairement aux employés, il n'a pas besoin de permissions spécifiques : il a accès à tout par défaut.</p>
        </div>

        <div class="flex justify-end gap-2">
            <x-ui.button :href="route('admins.index')" variant="secondary">Annuler</x-ui.button>
            <x-ui.button type="submit" icon="save">Créer l'administrateur</x-ui.button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        // Validation en temps réel de la confirmation du mot de passe
        document.addEventListener('DOMContentLoaded', function () {
            const password = document.getElementById('password');
            const passwordConfirmation = document.getElementById('password_confirmation');

            function validatePassword() {
                passwordConfirmation.setCustomValidity(password.value !== passwordConfirmation.value ? 'Les mots de passe ne correspondent pas' : '');
            }

            password.addEventListener('input', validatePassword);
            passwordConfirmation.addEventListener('input', validatePassword);
        });
    </script>
@endpush
