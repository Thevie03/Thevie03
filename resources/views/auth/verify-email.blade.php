@extends('layouts.tw.guest')

@section('title', 'Vérification de l\'email')

@section('content')
    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-primary-50 text-primary-700">
        <i data-lucide="mail" class="h-6 w-6"></i>
    </span>
    <h2 class="mt-5 text-2xl font-bold tracking-tight text-slate-900">Vérifiez votre adresse email</h2>
    <p class="mt-2 text-sm text-slate-500">
        Merci pour votre inscription ! Avant de commencer, confirmez votre adresse email en cliquant sur le lien que nous
        venons de vous envoyer. Si vous ne l'avez pas reçu, nous pouvons vous en envoyer un autre.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="mt-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-inset ring-emerald-600/20">
            Un nouveau lien de vérification a été envoyé à l'adresse email indiquée lors de l'inscription.
        </div>
    @endif

    <div class="mt-8 space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button type="submit" icon="send" class="w-full">Renvoyer l'email de vérification</x-ui.button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="ghost" icon="log-out" class="w-full">Se déconnecter</x-ui.button>
        </form>
    </div>
@endsection
