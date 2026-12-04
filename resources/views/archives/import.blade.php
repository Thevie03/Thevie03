@extends('layouts.tw.app')

@section('title', 'Importer une archive')

@section('content')
    <x-ui.page-header title="Importer une archive" subtitle="Restaurez la base de données et les fichiers à partir d'une archive exportée.">
        <x-ui.button :href="route('archives.index')" variant="ghost" icon="arrow-left">Retour aux archives</x-ui.button>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-5">
        <x-ui.card title="Fichier à restaurer" class="lg:col-span-3">
            <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-inset ring-amber-600/20">
                <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
                <p>L'import <span class="font-semibold">remplace les données existantes</span>. Assurez-vous d'avoir une sauvegarde récente.</p>
            </div>

            <form action="{{ route('archives.import.store') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf

                <div>
                    <x-ui.label for="archive">Fichier d'archive (.zip) *</x-ui.label>
                    <input type="file" id="archive" name="archive" accept=".zip" required
                        class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-700 shadow-sm file:mr-3 file:border-0 file:bg-slate-100 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200 focus:outline-none focus:ring-4 focus:ring-primary-100">
                    <x-ui.field-error name="archive" />
                </div>

                <x-ui.input name="password" type="password" label="Mot de passe de l'archive (si chiffrée)" maxlength="191" autocomplete="new-password" />

                <div>
                    <label class="flex items-start gap-3 text-sm text-slate-700">
                        <input type="checkbox" id="confirm_overwrite" name="confirm_overwrite" value="1" required
                            class="mt-0.5 rounded border-slate-300 text-red-600 focus:ring-red-500">
                        <span>Je comprends que cette opération écrase les données actuelles.</span>
                    </label>
                    <x-ui.field-error name="confirm_overwrite" />
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                    <x-ui.button :href="route('archives.index')" variant="secondary">Annuler</x-ui.button>
                    <x-ui.button type="submit" variant="danger" icon="upload">Lancer l'import</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card title="Imports récents" class="lg:col-span-2">
            @if ($tasks->isEmpty())
                <x-ui.empty-state icon="history" title="Aucun import récent" class="!py-6" />
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($tasks as $task)
                        <li class="py-3 first:pt-0 last:pb-0">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm text-slate-700">{{ $task->created_at?->format('d/m/Y H:i') }}</span>
                                @include('archives.partials.statut-tache')
                            </div>
                            <div class="mt-2 flex items-center gap-2">
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-primary-500" style="width: {{ max(0, min(100, (int) $task->progress)) }}%"></div>
                                </div>
                                <span class="font-mono text-xs text-slate-500">{{ (int) $task->progress }} %</span>
                            </div>
                            @if ($task->message)
                                <p class="mt-1 text-xs text-slate-500">{{ $task->message }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>
@endsection
