@extends('layouts.tw.app')

@php
    $extension = strtolower(pathinfo((string) $contrat->fichier_contrat, PATHINFO_EXTENSION));
@endphp

@section('title', 'Contrat ' . $contrat->numero_contrat)

@section('content')
    <x-ui.page-header title="Visualisation du contrat" :subtitle="$contrat->numero_contrat . ' - ' . ($contrat->boutique?->nom ?? '—')">
        <x-ui.button :href="route('admin.contrats.show', $contrat)" variant="secondary" icon="arrow-left">Retour</x-ui.button>
        <x-ui.button :href="route('admin.contrats.download', $contrat)" icon="download">Télécharger</x-ui.button>
    </x-ui.page-header>

    <x-ui.card :padding="false" class="overflow-hidden">
        @if ($extension === 'pdf')
            {{-- Affichage PDF : même route de visualisation, en mode inline --}}
            <iframe src="{{ route('admin.contrats.view', $contrat) }}?inline=1" class="block h-[80vh] w-full border-0" title="Contrat PDF">
                <p>Votre navigateur ne supporte pas l'affichage des PDF.
                    <a href="{{ route('admin.contrats.download', $contrat) }}">Télécharger le fichier</a>
                </p>
            </iframe>
        @elseif (in_array($extension, ['doc', 'docx']))
            {{-- Sécurité : lien Google Docs Viewer retiré (les contrats sont stockés en privé
                 et ne doivent pas être transmis à un service tiers via une URL publique) --}}
            <x-ui.empty-state icon="file-text" title="Document Word" class="py-16">
                Les documents Word ne peuvent pas être affichés directement dans le navigateur.
            </x-ui.empty-state>
            <div class="flex justify-center pb-12">
                <x-ui.button :href="route('admin.contrats.download', $contrat)" icon="download">Télécharger le document</x-ui.button>
            </div>
        @else
            <x-ui.empty-state icon="file-text" title="Format non supporté" class="py-16">
                Ce type de fichier ne peut pas être affiché directement dans le navigateur.
            </x-ui.empty-state>
            <div class="flex justify-center pb-12">
                <x-ui.button :href="route('admin.contrats.download', $contrat)" icon="download">Télécharger le fichier</x-ui.button>
            </div>
        @endif
    </x-ui.card>
@endsection
