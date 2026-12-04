@extends('layouts.tw.guest')

@section('title', 'Mot de passe oublié')

@section('content')
    <h2 class="text-2xl font-bold tracking-tight text-slate-900">Mot de passe oublié</h2>
    <p class="mt-1 text-sm text-slate-500">Indiquez votre adresse email : nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>

    @if (session('status'))
        <div class="mt-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-inset ring-emerald-600/20">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf
        <x-ui.input name="email" type="email" label="Adresse email" :value="old('email')" required autofocus />
        <x-ui.button type="submit" class="w-full">Envoyer le lien</x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="font-medium text-primary-600 hover:text-primary-700">← Retour à la connexion</a></p>
@endsection
