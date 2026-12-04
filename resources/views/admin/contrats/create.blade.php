@extends('layouts.tw.app')

@php
    $types = ['standard' => 'Standard', 'premium' => 'Premium', 'entreprise' => 'Entreprise', 'personnalise' => 'Personnalisé'];
@endphp

@section('title', 'Nouveau contrat')

@section('content')
    <x-ui.page-header title="Nouveau contrat" subtitle="Téléverser un contrat signé avec une boutique.">
        <x-ui.button :href="route('admin.contrats.index')" variant="secondary" icon="arrow-left">Retour</x-ui.button>
    </x-ui.page-header>

    <form action="{{ route('admin.contrats.store') }}" method="POST" enctype="multipart/form-data" class="mx-auto max-w-3xl">
        @csrf

        <x-ui.card title="Informations du contrat">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-ui.select name="boutique_id" label="Boutique *" required>
                        <option value="">Sélectionner une boutique</option>
                        @foreach ($boutiques as $boutique)
                            <option value="{{ $boutique->id }}" @selected(old('boutique_id') == $boutique->id)>{{ $boutique->nom }} - {{ $boutique->owner?->name ?? 'N/A' }}</option>
                        @endforeach
                    </x-ui.select>
                </div>

                <div class="sm:col-span-2">
                    <x-ui.select name="type_contrat" label="Type de contrat *" required>
                        @foreach ($types as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected(old('type_contrat') == $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </x-ui.select>
                </div>

                <x-ui.input type="date" name="date_signature" label="Date de signature *" :value="old('date_signature', date('Y-m-d'))" required />
                <div>
                    <x-ui.input type="date" name="date_expiration" label="Date d'expiration" :value="old('date_expiration')" />
                    <p class="mt-1.5 text-xs text-slate-500">Laisser vide si le contrat n'a pas de date d'expiration.</p>
                </div>

                <div class="sm:col-span-2">
                    <x-ui.input type="number" name="montant" label="Montant (FCFA)" step="0.01" min="0" :value="old('montant')" placeholder="0.00" />
                </div>

                <div class="sm:col-span-2">
                    <x-ui.input type="file" name="fichier_contrat" label="Fichier du contrat *" accept=".pdf,.doc,.docx" required
                        class="file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-primary-700" />
                    <p class="mt-1.5 text-xs text-slate-500">Formats acceptés : PDF, DOC, DOCX (10 Mo maximum).</p>
                </div>

                <div class="sm:col-span-2">
                    <x-ui.textarea name="notes" label="Notes" rows="4" :value="old('notes')" placeholder="Notes supplémentaires sur le contrat…" />
                </div>
            </div>
        </x-ui.card>

        <div class="mt-6 flex justify-end gap-2">
            <x-ui.button :href="route('admin.contrats.index')" variant="secondary">Annuler</x-ui.button>
            <x-ui.button type="submit" icon="save">Enregistrer le contrat</x-ui.button>
        </div>
    </form>
@endsection
