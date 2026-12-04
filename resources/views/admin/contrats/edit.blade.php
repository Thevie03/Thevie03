@extends('layouts.tw.app')

@php
    $types = ['standard' => 'Standard', 'premium' => 'Premium', 'entreprise' => 'Entreprise', 'personnalise' => 'Personnalisé'];
    $statuts = ['actif' => 'Actif', 'expire' => 'Expiré', 'resilie' => 'Résilié', 'en_attente' => 'En attente'];
@endphp

@section('title', 'Modifier le contrat ' . $contrat->numero_contrat)

@section('content')
    <x-ui.page-header title="Modifier le contrat" :subtitle="$contrat->numero_contrat">
        <x-ui.button :href="route('admin.contrats.show', $contrat)" variant="secondary" icon="arrow-left">Retour</x-ui.button>
    </x-ui.page-header>

    <form action="{{ route('admin.contrats.update', $contrat) }}" method="POST" enctype="multipart/form-data" class="mx-auto max-w-3xl">
        @csrf
        @method('PUT')

        <x-ui.card title="Informations du contrat">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-ui.select name="boutique_id" label="Boutique *" required>
                        <option value="">Sélectionner une boutique</option>
                        @foreach ($boutiques as $boutique)
                            <option value="{{ $boutique->id }}" @selected(old('boutique_id', $contrat->boutique_id) == $boutique->id)>{{ $boutique->nom }} - {{ $boutique->owner?->name ?? 'N/A' }}</option>
                        @endforeach
                    </x-ui.select>
                </div>

                <x-ui.select name="type_contrat" label="Type de contrat *" required>
                    @foreach ($types as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected(old('type_contrat', $contrat->type_contrat) == $valeur)>{{ $libelle }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select name="statut" label="Statut *" required>
                    @foreach ($statuts as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected(old('statut', $contrat->statut) == $valeur)>{{ $libelle }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.input type="date" name="date_signature" label="Date de signature *" :value="old('date_signature', $contrat->date_signature?->format('Y-m-d'))" required />
                <x-ui.input type="date" name="date_expiration" label="Date d'expiration" :value="old('date_expiration', $contrat->date_expiration?->format('Y-m-d'))" />

                <div class="sm:col-span-2">
                    <x-ui.input type="number" name="montant" label="Montant (FCFA)" step="0.01" min="0" :value="old('montant', $contrat->montant)" placeholder="0.00" />
                </div>

                <div class="sm:col-span-2">
                    <x-ui.input type="file" name="fichier_contrat" label="Fichier du contrat" accept=".pdf,.doc,.docx"
                        class="file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-primary-700" />
                    <p class="mt-1.5 text-xs text-slate-500">Laisser vide pour conserver le fichier actuel. Formats acceptés : PDF, DOC, DOCX (10 Mo maximum).</p>
                    @if ($contrat->fichier_contrat)
                        <div class="mt-3 flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 px-3 py-2 text-sm">
                            <i data-lucide="file-text" class="h-4 w-4 text-slate-500"></i>
                            <span class="text-slate-500">Fichier actuel :</span>
                            <span class="min-w-0 truncate font-medium text-slate-900">{{ basename($contrat->fichier_contrat) }}</span>
                            <a href="{{ route('admin.contrats.download', $contrat) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-semibold text-primary-700 hover:underline">
                                <i data-lucide="eye" class="h-4 w-4"></i>Voir
                            </a>
                        </div>
                    @endif
                </div>

                <div class="sm:col-span-2">
                    <x-ui.textarea name="notes" label="Notes" rows="4" :value="old('notes', $contrat->notes)" placeholder="Notes supplémentaires sur le contrat…" />
                </div>
            </div>
        </x-ui.card>

        <div class="mt-6 flex justify-end gap-2">
            <x-ui.button :href="route('admin.contrats.show', $contrat)" variant="secondary">Annuler</x-ui.button>
            <x-ui.button type="submit" icon="save">Enregistrer les modifications</x-ui.button>
        </div>
    </form>
@endsection
