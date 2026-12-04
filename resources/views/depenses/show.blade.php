@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    // Mêmes règles que DepenseController::autoriser()
    $u = auth()->user();
    $peutModifier = $u->canAccess('depenses', 'update');
    $peutSupprimer = $u->canAccess('depenses', 'delete');
@endphp

@section('title', 'Dépense')

@section('content')
    {{-- En-tête --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <a href="{{ route('depenses.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">← Toutes les dépenses</a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="min-w-0 break-words text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]">{{ $depense->description }}</h1>
                <x-ui.badge tone="info">{{ $depense->categorie }}</x-ui.badge>
            </div>
            <p class="mt-1 text-sm text-slate-500">Dépense du {{ $depense->date_depense?->format('d/m/Y') }}</p>
        </div>
        @if ($peutModifier || $peutSupprimer)
            <div class="flex flex-wrap items-center gap-2">
                @if ($peutModifier)
                    <x-ui.button :href="route('depenses.edit', $depense)" variant="secondary" icon="pencil">Modifier</x-ui.button>
                @endif
                @if ($peutSupprimer)
                    <x-ui.button variant="ghost" icon="trash-2" class="!text-red-600 hover:!bg-red-50" x-on:click="$dispatch('open-modal', 'supprimer-depense')">Supprimer</x-ui.button>
                @endif
            </div>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="min-w-0 space-y-6">
            <x-ui.card title="Informations de la dépense">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Montant</p>
                <p class="mt-1 font-mono text-3xl font-semibold tracking-tight text-red-700">{{ Montant::format($depense->montant) }} <span class="font-sans text-sm font-medium text-slate-500">FCFA</span></p>

                <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Date</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $depense->date_depense?->format('d/m/Y') }}</dd></div>
                    <div><dt class="text-slate-500">Catégorie</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $depense->categorie }}</dd></div>
                    <div><dt class="text-slate-500">Boutique</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $depense->boutique->nom ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Enregistrée le</dt><dd class="mt-0.5 font-medium text-slate-900">{{ $depense->created_at?->format('d/m/Y à H:i') }}</dd></div>
                </dl>
            </x-ui.card>

            @if ($depense->notes)
                <x-ui.card title="Justificatif">
                    <p class="whitespace-pre-line text-sm text-slate-700">{{ $depense->notes }}</p>
                </x-ui.card>
            @endif
        </div>

        <x-ui.card title="Saisie par">
            <div class="flex items-center gap-3">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-primary-50 text-primary-700">
                    <i data-lucide="user" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0">
                    <p class="truncate font-semibold text-slate-900">{{ $depense->user->name ?? 'Utilisateur supprimé' }}</p>
                    @if ($depense->user?->email)
                        <p class="truncate text-sm text-slate-500">{{ $depense->user->email }}</p>
                    @endif
                    @if ($depense->user?->telephone)
                        <p class="text-sm text-slate-500">{{ $depense->user->telephone }}</p>
                    @endif
                </div>
            </div>
        </x-ui.card>
    </div>

    @if ($peutSupprimer)
        <x-ui.modal name="supprimer-depense" title="Supprimer la dépense">
            <p class="text-sm text-slate-600">La dépense <span class="font-semibold text-slate-900">{{ $depense->description }}</span> sera définitivement supprimée. Cette action est irréversible.</p>
            <form method="POST" action="{{ route('depenses.destroy', $depense) }}" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-depense')">Annuler</x-ui.button>
                <x-ui.button type="submit" variant="danger">Supprimer</x-ui.button>
            </form>
        </x-ui.modal>
    @endif
@endsection
