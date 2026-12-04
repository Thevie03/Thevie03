@extends('layouts.tw.app')

@php
    $u = auth()->user();
    $roleInitial = $u->isSuperAdmin() ? old('role', $employe->role) : 'employe';
    $actif = (bool) old('actif', $employe->actif);
@endphp

@section('title', 'Modifier un employé')

@section('content')
    <x-ui.page-header :title="'Modifier ' . $employe->name" subtitle="Informations, statut, mot de passe et permissions du compte.">
        <x-ui.button :href="route('employes.show', $employe)" variant="secondary" icon="eye">Voir le profil</x-ui.button>
    </x-ui.page-header>

    <form method="POST" action="{{ route('employes.update', $employe) }}" novalidate x-data="{ role: @js($roleInitial), voir: false, actif: @js($actif) }" class="space-y-6">
        @csrf
        @method('PUT')

        <x-ui.card title="Informations de l'employé">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="name" label="Nom complet *" :value="old('name', $employe->name)" required autofocus />
                <x-ui.input name="email" type="email" label="Email *" :value="old('email', $employe->email)" required />
                <x-ui.input name="telephone" type="tel" label="Téléphone *" :value="old('telephone', $employe->telephone)" required />

                <div>
                    <x-ui.select name="boutique_id" label="Boutique assignée" x-ref="boutique" x-bind:required="role !== 'admin'">
                        <option value="">Aucune (accès à toutes les boutiques)</option>
                        @foreach ($boutiques as $boutique)
                            <option value="{{ $boutique->id }}" @selected((string) old('boutique_id', $employe->boutique_id) === (string) $boutique->id)>{{ $boutique->nom }}</option>
                        @endforeach
                    </x-ui.select>
                    <p class="mt-1.5 text-xs text-slate-500" x-text="role === 'admin' ? 'Optionnel : laisser vide pour un accès à toutes les boutiques' : 'Obligatoire pour un employé'">Obligatoire pour un employé</p>
                </div>

                @if ($u->isSuperAdmin())
                    <div>
                        <x-ui.select name="role" label="Type de compte *" required x-model="role" x-on:change="if (role === 'admin') $refs.boutique.value = ''">
                            <option value="employe" @selected(old('role', $employe->role) === 'employe')>Employé</option>
                            <option value="admin" @selected(old('role', $employe->role) === 'admin')>Administrateur</option>
                        </x-ui.select>
                        <p class="mt-1.5 text-xs text-slate-500">Employé : accès selon les permissions. Administrateur : accès complet.</p>
                    </div>
                @else
                    <input type="hidden" name="role" value="employe">
                @endif

                {{-- Statut --}}
                <div class="sm:col-span-2">
                    <label for="actif" class="inline-flex cursor-pointer items-center gap-3">
                        <input type="checkbox" id="actif" name="actif" value="1" x-model="actif" @checked($actif) class="peer sr-only">
                        <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-emerald-500 peer-checked:after:translate-x-5 peer-focus-visible:ring-4 peer-focus-visible:ring-primary-100"></span>
                        <span class="text-sm font-medium text-slate-900" x-text="actif ? 'Compte actif' : 'Compte inactif'">{{ $actif ? 'Compte actif' : 'Compte inactif' }}</span>
                    </label>
                    <p class="mt-1 text-xs text-slate-500">Décochez pour désactiver le compte de l'employé.</p>
                    <x-ui.field-error name="actif" />
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Mot de passe">
            <p class="mb-4 text-sm text-slate-500">Laissez vide pour conserver le mot de passe actuel.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-ui.input name="password" type="password" label="Nouveau mot de passe" autocomplete="new-password" placeholder="Laisser vide pour conserver l'actuel" x-bind:type="voir ? 'text' : 'password'" />
                    <p class="mt-1.5 text-xs text-slate-500">Minimum 8 caractères.</p>
                </div>
                <x-ui.input name="password_confirmation" type="password" label="Confirmer le nouveau mot de passe" autocomplete="new-password" x-bind:type="voir ? 'text' : 'password'" />
            </div>
            <label class="mt-3 inline-flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" x-model="voir" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                Afficher les mots de passe
            </label>
            <p class="mt-4 border-t border-slate-100 pt-4 text-xs text-slate-500">
                Créé le {{ $employe->created_at?->format('d/m/Y à H:i') }} · Dernière modification le {{ $employe->updated_at?->format('d/m/Y à H:i') }}
            </p>
        </x-ui.card>

        <x-ui.card title="Permissions">
            <div x-show="role === 'admin'" x-cloak class="flex items-start gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-inset ring-amber-600/20">
                <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0"></i>
                <p>Les administrateurs possèdent toutes les permissions et voient toutes les boutiques. Cette section ne concerne que les employés.</p>
            </div>
            <div x-show="role !== 'admin'">
                @include('employes.partials.permissions', ['coches' => old('permissions', $userPermissions)])
            </div>
        </x-ui.card>

        <div class="flex justify-end gap-2">
            <x-ui.button :href="route('employes.index')" variant="secondary">Annuler</x-ui.button>
            <x-ui.button type="submit" icon="save">Enregistrer les modifications</x-ui.button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        // Avertir si la confirmation ne correspond pas (contrôle aussi fait par le serveur)
        document.addEventListener('DOMContentLoaded', () => {
            const mdp = document.getElementById('password');
            const confirmation = document.getElementById('password_confirmation');
            if (!mdp || !confirmation) return;
            const verifier = () => confirmation.setCustomValidity(mdp.value !== '' && mdp.value !== confirmation.value ? 'Les mots de passe ne correspondent pas' : '');
            mdp.addEventListener('input', verifier);
            confirmation.addEventListener('input', verifier);
        });
    </script>
@endpush
