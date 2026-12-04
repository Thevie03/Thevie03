@extends('layouts.tw.guest')

@section('title', 'Connexion')

@section('content')
    <h2 class="text-2xl font-bold tracking-tight text-slate-900">Connexion</h2>
    <p class="mt-1 text-sm text-slate-500">Heureux de vous revoir.</p>

    @if (session('status'))
        <div class="mt-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-inset ring-emerald-600/20">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf
        <x-ui.input name="email" type="email" label="Adresse email" :value="old('email')" required autofocus autocomplete="username" placeholder="vous@boutique.com" />
        <x-ui.input name="password" type="password" label="Mot de passe" required autocomplete="current-password" />

        <div class="flex items-center justify-between gap-3 text-sm">
            <label class="inline-flex items-center gap-2 text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                Se souvenir de moi
            </label>
            <a href="{{ route('password.request') }}" class="font-medium text-primary-600 hover:text-primary-700">Mot de passe oublié ?</a>
        </div>

        <x-ui.button type="submit" class="w-full">Se connecter</x-ui.button>
    </form>
@endsection
