@extends('layouts.tw.app')

@php
    $u = auth()->user();
    $boutiqueActiveId = session('boutique_active');
    if ($boutiques->count() == 1) {
        $titre = $boutiques->first()->nom;
    } else {
        $titre = $boutiqueActiveId ? (\App\Models\Boutique::find($boutiqueActiveId)?->nom ?? 'Boutiques') : 'Boutiques';
    }
@endphp

@section('title', 'Boutiques')

@section('content')
    <x-ui.page-header :title="$titre" subtitle="Sélectionnez une boutique pour travailler dessus ou personnalisez-la." />

    @if ($boutiques->count())
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($boutiques as $boutique)
                @php
                    // Le contrôleur n'autorise la modification qu'au super admin et au propriétaire de la boutique
                    $peutModifier = $u->isSuperAdmin() || (int) $boutique->owner_id === (int) $u->id;
                    $estActive = (int) $boutiqueActiveId === (int) $boutique->id;
                @endphp
                <div @class(['flex flex-col rounded-2xl border bg-white p-5 transition hover:shadow-md',
                    'border-primary-300 ring-4 ring-primary-50' => $estActive, 'border-slate-200' => !$estActive])>
                    <div class="flex items-start gap-4">
                        @if ($boutique->logo)
                            <img src="{{ $boutique->logo }}" alt="Logo {{ $boutique->nom }}" class="h-14 w-14 shrink-0 rounded-xl object-contain ring-1 ring-slate-200">
                        @else
                            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary-700">
                                <i data-lucide="store" class="h-6 w-6"></i>
                            </span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <h2 class="truncate text-base font-semibold text-slate-900" title="{{ $boutique->nom }}">{{ $boutique->nom }}</h2>
                            @if ($estActive)
                                <x-ui.badge tone="success" dot class="mt-1">Boutique active</x-ui.badge>
                            @endif
                        </div>
                    </div>

                    @if ($boutique->description)
                        <p class="mt-3 line-clamp-3 text-sm text-slate-500">{{ $boutique->description }}</p>
                    @endif

                    <div class="mt-auto flex gap-2 pt-5">
                        <x-ui.button :href="route('boutiques.select', $boutique->id)" icon="check" class="flex-1">Sélectionner</x-ui.button>
                        @if ($peutModifier)
                            <x-ui.button :href="route('boutiques.edit', $boutique)" variant="secondary" icon="pencil" aria-label="Modifier {{ $boutique->nom }}">Modifier</x-ui.button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <x-ui.card>
            <x-ui.empty-state icon="store" title="Aucune boutique">
                Aucune boutique n'est associée à votre compte. Contactez l'administrateur.
            </x-ui.empty-state>
        </x-ui.card>
    @endif
@endsection
