@extends('layouts.tw.guest')

@section('title', 'Nouveau mot de passe')

@section('content')
    <h2 class="text-2xl font-bold tracking-tight text-slate-900">Nouveau mot de passe</h2>
    <p class="mt-1 text-sm text-slate-500">Choisissez un mot de passe d'au moins 8 caractères.</p>

    <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-ui.input name="email" type="email" label="Adresse email" :value="old('email', $request->email)" required autocomplete="username" />
        <x-ui.input name="password" type="password" label="Nouveau mot de passe" required autocomplete="new-password" />
        <x-ui.input name="password_confirmation" type="password" label="Confirmer le mot de passe" required autocomplete="new-password" />
        <x-ui.button type="submit" class="w-full">Enregistrer</x-ui.button>
    </form>
@endsection
