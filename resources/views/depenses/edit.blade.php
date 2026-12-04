@extends('layouts.tw.app')

@section('title', 'Modifier la dépense')

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-ui.page-header title="Modifier la dépense" :subtitle="'Enregistrée le ' . ($depense->created_at?->format('d/m/Y à H:i') ?? '—')">
            <x-ui.button :href="route('depenses.show', $depense)" variant="secondary" icon="arrow-left">Retour</x-ui.button>
        </x-ui.page-header>

        <x-ui.card title="Informations de la dépense">
            <form method="POST" action="{{ route('depenses.update', $depense) }}">
                @csrf
                @method('PUT')
                @include('depenses.partials.form', ['depense' => $depense])

                <div class="mt-6 flex justify-end gap-2">
                    <x-ui.button :href="route('depenses.show', $depense)" variant="secondary">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="save">Enregistrer</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
@endsection
