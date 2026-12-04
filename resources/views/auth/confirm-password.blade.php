@extends('layouts.tw.guest')

@section('title', 'Confirmation')

@section('content')
    <h2 class="text-2xl font-bold tracking-tight text-slate-900">Confirmez votre mot de passe</h2>
    <p class="mt-1 text-sm text-slate-500">Cette zone est sécurisée : confirmez votre mot de passe pour continuer.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5">
        @csrf
        <x-ui.input name="password" type="password" label="Mot de passe" required autocomplete="current-password" />
        <x-ui.button type="submit" class="w-full">Confirmer</x-ui.button>
    </form>
@endsection
