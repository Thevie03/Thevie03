@extends('layouts.tw.app')

@php
    $classeChamp = 'block w-full rounded-xl border-slate-300 bg-white py-2.5 pl-3.5 pr-11 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
    // Même règle que AdminController::update : le super admin garde son email et reste toujours actif
    $estSuperAdmin = $admin->isSuperAdmin();
@endphp

@section('title', 'Modifier ' . $admin->name)

@section('content')
    <x-ui.page-header title="Modifier l'administrateur" :subtitle="$admin->name">
        <x-ui.button :href="route('admins.show', $admin)" variant="secondary" icon="eye">Voir le profil</x-ui.button>
    </x-ui.page-header>

    <form method="POST" action="{{ route('admins.update', $admin) }}" class="mx-auto max-w-3xl space-y-6"
        x-data="{ voir: false, actif: @js((bool) old('actif', $admin->actif)) }">
        @csrf
        @method('PUT')

        <x-ui.card title="Informations de l'administrateur">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="name" label="Nom complet *" :value="old('name', $admin->name)" placeholder="Ex : Jean Dupont" required autofocus />
                <div>
                    <x-ui.input type="email" name="email" label="Email *" :value="old('email', $admin->email)" placeholder="jean.dupont@example.com" required :readonly="$estSuperAdmin" />
                    @if ($estSuperAdmin)
                        <p class="mt-1.5 text-xs text-slate-500">L'email du super administrateur ne peut pas être modifié.</p>
                    @endif
                </div>
                <x-ui.input type="tel" name="telephone" label="Téléphone *" :value="old('telephone', $admin->telephone)" placeholder="+221 33 123 45 67" required />
                <div>
                    <x-ui.select name="boutique_id" label="Boutique assignée (optionnel)">
                        <option value="">Aucune (accès à toutes les boutiques)</option>
                        @foreach ($boutiques as $boutique)
                            <option value="{{ $boutique->id }}" @selected(old('boutique_id', $admin->boutique_id) == $boutique->id)>{{ $boutique->nom }}</option>
                        @endforeach
                    </x-ui.select>
                    <p class="mt-1.5 text-xs text-slate-500">Sans boutique, l'admin aura accès à toutes les boutiques.</p>
                </div>

                <div class="sm:col-span-2">
                    @if ($estSuperAdmin)
                        <p class="flex items-center gap-2 text-sm text-slate-600"><x-ui.badge tone="success" dot>Compte actif</x-ui.badge> Le super administrateur ne peut pas être désactivé.</p>
                    @else
                        <input type="hidden" name="actif" value="0">
                        <label for="actif" class="flex cursor-pointer items-center gap-3">
                            <input type="checkbox" id="actif" name="actif" value="1" x-model="actif" @checked(old('actif', $admin->actif)) class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                            <span class="text-sm font-medium" x-bind:class="actif ? 'text-emerald-700' : 'text-red-600'" x-text="actif ? 'Compte actif' : 'Compte inactif'">{{ old('actif', $admin->actif) ? 'Compte actif' : 'Compte inactif' }}</span>
                        </label>
                        <p class="mt-1 text-xs text-slate-500">Décochez pour désactiver le compte de l'administrateur.</p>
                        <x-ui.field-error name="actif" />
                    @endif
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Mot de passe">
            <p class="mb-4 flex items-center gap-2 text-sm text-slate-500"><i data-lucide="info" class="h-4 w-4"></i>Laissez vide pour conserver le mot de passe actuel.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-ui.label for="password">Nouveau mot de passe</x-ui.label>
                    <div class="relative">
                        <input x-bind:type="voir ? 'text' : 'password'" type="password" id="password" name="password" autocomplete="new-password" placeholder="Laissez vide pour conserver l'actuel" class="{{ $classeChamp }}">
                        <button type="button" x-on:click="voir = !voir" class="absolute inset-y-0 right-0 grid w-11 place-items-center text-slate-400 hover:text-slate-700" aria-label="Afficher ou masquer le mot de passe">
                            <i data-lucide="eye" class="h-4 w-4"></i>
                        </button>
                    </div>
                    <x-ui.field-error name="password" />
                    <p class="mt-1.5 text-xs text-slate-500">Minimum 8 caractères.</p>
                </div>
                <div>
                    <x-ui.label for="password_confirmation">Confirmer le nouveau mot de passe</x-ui.label>
                    <input x-bind:type="voir ? 'text' : 'password'" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" placeholder="Confirmez le nouveau mot de passe"
                        class="{{ str_replace('pr-11', 'pr-3.5', $classeChamp) }}">
                </div>
            </div>
            <dl class="mt-5 grid gap-3 border-t border-slate-100 pt-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Créé le</dt><dd class="font-medium text-slate-900">{{ $admin->created_at?->format('d/m/Y à H:i') }}</dd></div>
                <div><dt class="text-slate-500">Dernière modification</dt><dd class="font-medium text-slate-900">{{ $admin->updated_at?->format('d/m/Y à H:i') }}</dd></div>
            </dl>
        </x-ui.card>

        <div class="flex justify-end gap-2">
            <x-ui.button :href="route('admins.index')" variant="secondary">Annuler</x-ui.button>
            <x-ui.button type="submit" icon="save">Enregistrer les modifications</x-ui.button>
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
                passwordConfirmation.setCustomValidity(password.value !== '' && password.value !== passwordConfirmation.value ? 'Les mots de passe ne correspondent pas' : '');
            }

            password.addEventListener('input', validatePassword);
            passwordConfirmation.addEventListener('input', validatePassword);
        });
    </script>
@endpush
