@php
    $themeClasse = in_array($theme ?? null, config('thevie.themes'), true) ? $theme : 'default';
@endphp
<!DOCTYPE html>
<html lang="fr" class="theme-{{ $themeClasse }} h-full">
<head>
    @include('layouts.tw.partials.head')
</head>
<body class="h-full" x-data="{ sidebar: false }" data-layout="tw-app">
    @include('layouts.tw.partials.panier-enregistre')

    {{-- Fond du tiroir mobile --}}
    <div x-cloak x-show="sidebar" x-transition.opacity class="fixed inset-0 z-40 bg-slate-900/40 lg:hidden" x-on:click="sidebar = false"></div>

    @include('layouts.tw.partials.sidebar')

    <div class="lg:pl-72">
        @include('layouts.tw.partials.topbar')
        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <x-ui.bandeau-hors-ligne />
            <x-ui.flash />
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
