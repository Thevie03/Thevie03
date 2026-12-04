@extends('layouts.tw.app')

@section('title', 'Nouvelle dépense')

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-ui.page-header title="Nouvelle dépense" subtitle="Enregistrez une charge ou un frais de la boutique.">
            <x-ui.button :href="route('depenses.index')" variant="secondary" icon="arrow-left">Retour à la liste</x-ui.button>
        </x-ui.page-header>

        <x-ui.card title="Informations de la dépense">
            <form method="POST" action="{{ route('depenses.store') }}">
                @csrf
                @include('depenses.partials.form', ['depense' => null])

                <p class="mt-5 flex gap-2.5 rounded-xl bg-primary-50 p-3 text-sm text-primary-700">
                    <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0"></i>
                    <span>Cette dépense sera automatiquement associée à votre compte et à la boutique sélectionnée.</span>
                </p>

                <div class="mt-6 flex justify-end gap-2">
                    <x-ui.button :href="route('depenses.index')" variant="secondary">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="save">Enregistrer la dépense</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
@endsection
