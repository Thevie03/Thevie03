@extends('layouts.tw.app')

@section('title', 'Mon profil')

@section('content')
    <x-ui.page-header title="Mon profil" subtitle="Gérez vos informations personnelles et la sécurité de votre compte." />

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="Informations du profil">
                @include('profile.partials.update-profile-information-form')
            </x-ui.card>

            <x-ui.card title="Mot de passe">
                @include('profile.partials.update-password-form')
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Thème de la boutique">
                @include('profile.partials.update-theme-form')
            </x-ui.card>

            {{-- Zone de danger (masquée pour le super admin et les propriétaires : suppression refusée côté serveur) --}}
            @if (!$user->isSuperAdmin() && !$user->isOwner())
                <div class="rounded-2xl border border-red-200 bg-white">
                    <div class="flex items-center gap-2 border-b border-red-100 px-5 py-4">
                        <i data-lucide="alert-triangle" class="h-4 w-4 text-red-600"></i>
                        <h3 class="text-sm font-semibold text-red-700">Zone de danger</h3>
                    </div>
                    <div class="p-5">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
