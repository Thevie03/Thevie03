<!DOCTYPE html>
<html lang="fr" class="theme-default h-full">
<head>
    @include('layouts.tw.partials.head')
</head>
<body class="h-full bg-white" data-layout="tw-guest">
    <div class="grid min-h-full lg:grid-cols-2">
        <aside class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-primary-600 to-primary-800 p-12 text-white lg:flex">
            <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-white/10 blur-3xl"></div>
            <a href="{{ route('accueil') }}"><x-ui.logo class="text-xl !text-white" /></a>
            <div class="relative">
                <h1 class="text-4xl font-extrabold leading-tight tracking-tight">Votre boutique,<br>sous contrôle.</h1>
                <p class="mt-4 max-w-sm text-primary-100">Ventes, stock et bénéfices en temps réel, depuis n'importe quel appareil.</p>
            </div>
            <a href="{{ route('accueil') }}#contact" class="relative rounded-2xl bg-white/10 p-4 text-sm ring-1 ring-inset ring-white/15 transition hover:bg-white/15">
                Pas encore client ? <span class="font-semibold">Demandez une démo gratuite →</span>
            </a>
        </aside>

        <main class="flex items-center justify-center px-6 py-12 sm:px-12">
            <div class="w-full max-w-sm">
                <a href="{{ route('accueil') }}" class="mb-10 block lg:hidden"><x-ui.logo class="text-xl" /></a>
                @yield('content')
                <p class="mt-10 text-center text-sm text-slate-500 lg:hidden">
                    Pas encore client ? <a href="{{ route('accueil') }}#contact" class="font-semibold text-primary-600">Demandez une démo gratuite</a>
                </p>
            </div>
        </main>
    </div>
</body>
</html>
