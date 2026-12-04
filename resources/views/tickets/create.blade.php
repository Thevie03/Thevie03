@extends('layouts.tw.app')

@section('title', 'Nouvelle demande')

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-ui.page-header title="Nouvelle demande d'assistance" subtitle="Signalez un bug, demandez de l'aide ou posez une question.">
            <x-ui.button :href="route('tickets.index')" variant="secondary" icon="arrow-left">Retour</x-ui.button>
        </x-ui.page-header>

        <x-ui.card>
            <p class="mb-5 flex gap-2.5 rounded-xl bg-primary-50 p-3 text-sm text-primary-700">
                <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0"></i>
                <span>Notre équipe THEVIE vous répondra dans les plus brefs délais.</span>
            </p>

            <form method="POST" action="{{ route('tickets.store') }}" class="space-y-4">
                @csrf
                <x-ui.input name="sujet" label="Sujet *" :value="old('sujet')" placeholder="Ex : problème de connexion" required />

                <div>
                    <x-ui.select name="priorite" label="Priorité *" required>
                        <option value="normale" @selected(old('priorite', 'normale') === 'normale')>Normale</option>
                        <option value="faible" @selected(old('priorite') === 'faible')>Faible</option>
                        <option value="elevee" @selected(old('priorite') === 'elevee')>Élevée</option>
                        <option value="urgente" @selected(old('priorite') === 'urgente')>Urgente</option>
                    </x-ui.select>
                    <ul class="mt-2 grid gap-1 text-xs text-slate-500 sm:grid-cols-2">
                        <li><strong class="text-slate-700">Urgente :</strong> problème bloquant l'utilisation</li>
                        <li><strong class="text-slate-700">Élevée :</strong> problème important mais non bloquant</li>
                        <li><strong class="text-slate-700">Normale :</strong> question ou problème mineur</li>
                        <li><strong class="text-slate-700">Faible :</strong> suggestion ou amélioration</li>
                    </ul>
                </div>

                <div>
                    <x-ui.textarea name="message" label="Description détaillée *" rows="8" :value="old('message')" placeholder="Décrivez votre problème ou votre demande en détail…" required minlength="10" />
                    <p class="mt-1.5 text-xs text-slate-500">Minimum 10 caractères. Soyez le plus précis possible pour nous aider à mieux vous assister.</p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.button :href="route('tickets.index')" variant="secondary">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="send">Envoyer la demande</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
@endsection
