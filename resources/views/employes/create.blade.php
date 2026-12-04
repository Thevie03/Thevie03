@extends('layouts.tw.app')

@php
    $u = auth()->user();
    $estProprietaire = $u->isOwner();
    $boutiqueProprietaire = $estProprietaire ? $u->boutique : null;
    $nombreEmployesActuels = (int) ($nombreEmployesActuels ?? 0);
    $employesRestants = max(0, 2 - $nombreEmployesActuels);
    $limiteAtteinte = $estProprietaire && $nombreEmployesActuels >= 2;
    $roleInitial = $u->isSuperAdmin() ? old('role', 'employe') : 'employe';
@endphp

@section('title', 'Nouvel employé')

@section('content')
    <x-ui.page-header title="Nouvel employé" subtitle="Créez un compte et choisissez ce que l'employé peut faire.">
        <x-ui.button :href="route('employes.index')" variant="ghost" icon="arrow-left">Retour</x-ui.button>
    </x-ui.page-header>

    <form method="POST" action="{{ route('employes.store') }}" novalidate x-data="{ role: @js($roleInitial), voir: false }" class="space-y-6">
        @csrf

        <x-ui.card title="Informations de l'employé">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="name" label="Nom complet *" :value="old('name')" placeholder="Ex : Aminata Koné" required autofocus />
                <x-ui.input name="email" type="email" label="Email *" :value="old('email')" placeholder="aminata@exemple.com" required />
                <x-ui.input name="telephone" type="tel" label="Téléphone *" :value="old('telephone')" placeholder="+225 07 00 00 00 00" required />

                {{-- Boutique --}}
                <div>
                    @if ($estProprietaire)
                        @if ($boutiqueProprietaire)
                            <x-ui.label for="boutique_affichee">Boutique assignée</x-ui.label>
                            <div id="boutique_affichee" class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-700">
                                <i data-lucide="store" class="h-4 w-4 text-slate-400"></i>
                                <span class="truncate">{{ $boutiqueProprietaire->nom }}</span>
                            </div>
                            <input type="hidden" name="boutique_id" value="{{ $boutiqueProprietaire->id }}">
                            <x-ui.field-error name="boutique_id" />
                        @else
                            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-inset ring-red-600/20">
                                Aucune boutique assignée. Contactez l'administrateur.
                            </div>
                        @endif
                    @else
                        <x-ui.select name="boutique_id" label="Boutique assignée" x-ref="boutique" x-bind:required="role !== 'admin'">
                            <option value="">Aucune (accès à toutes les boutiques)</option>
                            @foreach ($boutiques as $boutique)
                                <option value="{{ $boutique->id }}" @selected((string) old('boutique_id') === (string) $boutique->id)>{{ $boutique->nom }}</option>
                            @endforeach
                        </x-ui.select>
                        <p class="mt-1.5 text-xs text-slate-500" x-text="role === 'admin' ? 'Optionnel : laisser vide pour un accès à toutes les boutiques' : 'Obligatoire pour un employé'">Obligatoire pour un employé</p>
                    @endif
                </div>

                {{-- Type de compte : super admin uniquement --}}
                @if ($u->isSuperAdmin())
                    <div>
                        <x-ui.select name="role" label="Type de compte *" required x-model="role" x-on:change="if (role === 'admin' && $refs.boutique) $refs.boutique.value = ''">
                            <option value="employe" @selected(old('role', 'employe') === 'employe')>Employé</option>
                            <option value="admin" @selected(old('role') === 'admin')>Administrateur</option>
                        </x-ui.select>
                        <p class="mt-1.5 text-xs text-slate-500">Employé : accès selon les permissions. Administrateur : accès complet.</p>
                    </div>
                @else
                    <input type="hidden" name="role" value="employe">
                @endif
            </div>

            {{-- Limite d'employés (propriétaire) --}}
            @if ($estProprietaire && $boutiqueProprietaire)
                @if ($limiteAtteinte)
                    <div class="mt-4 flex items-start gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-inset ring-amber-600/20">
                        <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
                        <p><strong>Limite atteinte :</strong> vous avez déjà {{ $nombreEmployesActuels }}/2 employés pour cette boutique. Vous ne pouvez plus en créer.</p>
                    </div>
                @else
                    <div class="mt-4 flex items-start gap-3 rounded-xl bg-primary-50 px-4 py-3 text-sm text-primary-800 ring-1 ring-inset ring-primary-600/20">
                        <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0"></i>
                        <p><strong>Limite :</strong> vous avez actuellement {{ $nombreEmployesActuels }}/2 employés. Vous pouvez encore en créer {{ $employesRestants }}.</p>
                    </div>
                @endif
            @endif
        </x-ui.card>

        <x-ui.card title="Mot de passe">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-ui.input name="password" type="password" label="Mot de passe *" required autocomplete="new-password" x-bind:type="voir ? 'text' : 'password'" />
                    <p class="mt-1.5 text-xs text-slate-500">Minimum 8 caractères.</p>
                </div>
                <x-ui.input name="password_confirmation" type="password" label="Confirmer le mot de passe *" required autocomplete="new-password" x-bind:type="voir ? 'text' : 'password'" />
            </div>
            <label class="mt-3 inline-flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" x-model="voir" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                Afficher les mots de passe
            </label>
        </x-ui.card>

        <x-ui.card title="Permissions">
            <div x-show="role === 'admin'" x-cloak class="flex items-start gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-inset ring-amber-600/20">
                <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0"></i>
                <p>Les administrateurs possèdent toutes les permissions et voient toutes les boutiques. Cette section ne concerne que les employés.</p>
            </div>
            <div x-show="role !== 'admin'">
                @include('employes.partials.permissions', ['coches' => old('permissions', [])])
            </div>
        </x-ui.card>

        <div class="flex items-start gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600 ring-1 ring-inset ring-slate-200">
            <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400"></i>
            <p>L'employé se connectera avec son email et son mot de passe. Il n'aura accès qu'à sa boutique et aux modules autorisés.</p>
        </div>

        <div class="flex justify-end gap-2">
            <x-ui.button :href="route('employes.index')" variant="secondary">Annuler</x-ui.button>
            <x-ui.button type="submit" icon="save" :disabled="$limiteAtteinte">Créer l'employé</x-ui.button>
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
            const verifier = () => confirmation.setCustomValidity(mdp.value !== confirmation.value ? 'Les mots de passe ne correspondent pas' : '');
            mdp.addEventListener('input', verifier);
            confirmation.addEventListener('input', verifier);
        });
    </script>
@endpush
