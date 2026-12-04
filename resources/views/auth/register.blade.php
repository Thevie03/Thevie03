@extends('layouts.tw.guest')

@section('title', 'Créer un compte')

@section('content')
    <h2 class="text-2xl font-bold tracking-tight text-slate-900">Créer un compte</h2>
    <p class="mt-1 text-sm text-slate-500">Rejoignez l'équipe GestionCaisse.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5" x-data="{ voir: false }">
        @csrf
        <x-ui.input name="name" label="Nom complet" :value="old('name')" required autofocus autocomplete="name" placeholder="Votre nom complet" />
        <x-ui.input name="email" type="email" label="Adresse email" :value="old('email')" required autocomplete="username" placeholder="vous@boutique.com" />
        <x-ui.input name="password" type="password" label="Mot de passe" required autocomplete="new-password" x-bind:type="voir ? 'text' : 'password'" />
        <x-ui.input name="password_confirmation" type="password" label="Confirmer le mot de passe" required autocomplete="new-password" x-bind:type="voir ? 'text' : 'password'" />

        <label class="inline-flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" x-model="voir" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
            Afficher les mots de passe
        </label>

        <label class="flex items-start gap-2 text-sm text-slate-600">
            <input id="terms" type="checkbox" required class="mt-0.5 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
            <span>J'accepte les conditions d'utilisation et la politique de confidentialité.</span>
        </label>

        <x-ui.button type="submit" icon="user-plus" class="w-full">Créer mon compte</x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Déjà un compte ?
        <a href="{{ route('login') }}" class="font-semibold text-primary-600 hover:text-primary-700">Se connecter</a>
    </p>
@endsection
