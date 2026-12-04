<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#4f46e5">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
@auth
<meta name="utilisateur" content="{{ auth()->id() }}" data-nom="{{ auth()->user()?->name }}">
@endauth
<title>@hasSection('title')@yield('title') · @endif{{ config('thevie.nom') }}</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
