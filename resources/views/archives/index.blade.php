@extends('layouts.tw.app')

@php
    $u = auth()->user();
    $tailleLisible = function ($octets) {
        $unites = ['octets', 'Ko', 'Mo', 'Go', 'To'];
        $taille = (float) $octets;
        $i = 0;
        while ($taille >= 1024 && $i < count($unites) - 1) {
            $taille /= 1024;
            $i++;
        }
        return number_format($taille, $i === 0 ? 0 : 2, ',', ' ') . ' ' . $unites[$i];
    };
@endphp

@section('title', 'Archives')

@section('content')
    <div x-data="{ cible: { nom: '', url: '' } }">
        <x-ui.page-header title="Archives" subtitle="Exportez une sauvegarde de vos données et retrouvez vos archives.">
            @can('import', \App\Models\Archive::class)
                <x-ui.button :href="route('archives.import.create')" variant="secondary" icon="upload">Importer une archive</x-ui.button>
            @endcan
        </x-ui.page-header>

        <div class="grid gap-6 xl:grid-cols-3">
            {{-- Nouvel export --}}
            <x-ui.card title="Nouvel export d'archive">
                <p class="text-sm text-slate-500">L'archive est générée immédiatement puis téléchargée automatiquement.</p>

                <form action="{{ route('archives.store') }}" method="POST" class="mt-5 space-y-4"
                    @if ($u->isSuperAdmin()) x-data="{ type: @js((string) old('archive_type', '')) }" @endif>
                    @csrf

                    @if ($u->isSuperAdmin())
                        {{-- Super admin : choix du type d'archivage --}}
                        <x-ui.select name="archive_type" label="Type d'archivage *" required x-model="type">
                            <option value="">— Sélectionnez un type —</option>
                            <option value="boutique_specific" @selected(old('archive_type') === 'boutique_specific')>Une boutique spécifique</option>
                            <option value="all_boutiques" @selected(old('archive_type') === 'all_boutiques')>Toutes les boutiques</option>
                            <option value="system_data" @selected(old('archive_type') === 'system_data')>Données système (THEVIE)</option>
                        </x-ui.select>

                        <div x-show="type === 'boutique_specific'" x-cloak>
                            <x-ui.select name="boutique_id" label="Boutique *" x-bind:required="type === 'boutique_specific'" x-bind:disabled="type !== 'boutique_specific'">
                                <option value="">— Choisir une boutique —</option>
                                @foreach ($boutiques ?? [] as $boutique)
                                    <option value="{{ $boutique->id }}" @selected((string) old('boutique_id') === (string) $boutique->id)>{{ $boutique->nom }}</option>
                                @endforeach
                            </x-ui.select>
                        </div>

                        <div x-show="type === 'system_data'" x-cloak class="flex gap-3 rounded-xl bg-primary-50 px-4 py-3 text-sm text-primary-800 ring-1 ring-inset ring-primary-600/20">
                            <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0"></i>
                            <p><span class="font-semibold">Données système :</span> contrats, abonnements, paiements, boutiques, paramètres système et utilisateurs.</p>
                        </div>
                        <div x-show="type === 'all_boutiques'" x-cloak class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-inset ring-amber-600/20">
                            <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
                            <p><span class="font-semibold">Attention :</span> toutes les données opérationnelles de toutes les boutiques (ventes, produits, clients…).</p>
                        </div>

                        {{-- Indicateurs envoyés selon le type choisi (comme l'ancien script) --}}
                        <input type="hidden" name="archive_system_data" value="1" disabled x-bind:disabled="type !== 'system_data'">
                        <input type="hidden" name="archive_all_boutiques" value="1" disabled x-bind:disabled="type !== 'all_boutiques'">
                    @else
                        {{-- Propriétaire : sa boutique uniquement --}}
                        <div class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700 ring-1 ring-inset ring-slate-200">
                            <i data-lucide="store" class="h-4 w-4 shrink-0 text-slate-500"></i>
                            <p><span class="font-semibold">Votre boutique :</span> {{ $u->boutique->nom ?? 'Non définie' }}</p>
                        </div>
                        <input type="hidden" name="archive_type" value="boutique_specific">
                        <input type="hidden" name="boutique_id" value="{{ $u->boutique_id }}">
                    @endif

                    <label class="flex items-start gap-3 text-sm text-slate-700">
                        <input type="checkbox" id="encrypt" name="encrypt" value="1" class="mt-0.5 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                        <span>Chiffrer l'archive <span class="text-slate-500">(optionnel)</span></span>
                    </label>

                    <x-ui.button type="submit" icon="archive" class="w-full">Lancer l'export</x-ui.button>
                </form>
            </x-ui.card>

            {{-- Tâches récentes --}}
            <x-ui.card title="Tâches récentes" :padding="false" class="xl:col-span-2">
                @if ($tasks->isEmpty())
                    <x-ui.empty-state icon="hourglass" title="Aucune tâche récente">Aucun export ni import récent.</x-ui.empty-state>
                @else
                    <x-ui.table class="!rounded-none !border-0">
                        <x-slot:head>
                            <th>Type</th>
                            <th>Statut</th>
                            <th>Progression</th>
                            <th>Utilisateur</th>
                            <th>Début</th>
                            <th>Fin</th>
                        </x-slot:head>
                        @foreach ($tasks as $task)
                            <tr>
                                <td><x-ui.badge :tone="$task->type === 'export' ? 'info' : 'neutral'">{{ $task->type === 'export' ? 'Export' : 'Import' }}</x-ui.badge></td>
                                <td>
                                    @include('archives.partials.statut-tache')
                                    @if ($task->message)
                                        <p class="mt-1 max-w-xs text-xs text-slate-500">{{ $task->message }}</p>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex w-28 items-center gap-2">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full bg-primary-500" style="width: {{ max(0, min(100, (int) $task->progress)) }}%"></div>
                                        </div>
                                        <span class="font-mono text-xs text-slate-500">{{ (int) $task->progress }} %</span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">{{ $task->user?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap">{{ $task->started_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="whitespace-nowrap">{{ $task->finished_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @endif
            </x-ui.card>
        </div>

        {{-- Archives disponibles --}}
        <h2 class="mt-8 mb-3 text-base font-semibold text-slate-900">Archives disponibles</h2>
        @if ($archives->count())
            <x-ui.table>
                <x-slot:head>
                    <th>Fichier</th>
                    <th class="!text-right">Taille</th>
                    <th>Empreinte</th>
                    <th>Créé par</th>
                    <th>Date</th>
                    <th class="!text-right">Actions</th>
                </x-slot:head>
                @foreach ($archives as $archive)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2">
                                <i data-lucide="archive" class="h-4 w-4 shrink-0 text-slate-400"></i>
                                <span class="break-all font-medium text-slate-900">{{ $archive->filename }}</span>
                            </div>
                        </td>
                        <td class="whitespace-nowrap text-right font-mono">{{ $archive->size ? $tailleLisible($archive->size) : '—' }}</td>
                        <td><code class="block max-w-[14rem] truncate font-mono text-xs text-slate-500" title="{{ $archive->checksum }}">{{ $archive->checksum ?? '—' }}</code></td>
                        <td class="whitespace-nowrap">{{ $archive->user?->name ?? '—' }}</td>
                        <td class="whitespace-nowrap">{{ $archive->created_at?->format('d/m/Y H:i') }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('archives.download', $archive) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Télécharger" aria-label="Télécharger {{ $archive->filename }}">
                                    <i data-lucide="download" class="h-4 w-4"></i>
                                </a>
                                <button type="button" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600" title="Supprimer" aria-label="Supprimer {{ $archive->filename }}"
                                    x-on:click="cible = { nom: @js($archive->filename), url: @js(route('archives.destroy', $archive)) }; $dispatch('open-modal', 'supprimer-archive')">
                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $archives->withQueryString()->links('pagination::tailwind') }}</div>
        @else
            <x-ui.card>
                <x-ui.empty-state icon="archive" title="Aucune archive">Aucune archive générée pour le moment.</x-ui.empty-state>
            </x-ui.card>
        @endif

        <x-ui.modal name="supprimer-archive" title="Supprimer l'archive">
            <p class="text-sm text-slate-600">L'archive <span class="break-all font-semibold text-slate-900" x-text="cible.nom"></span> sera définitivement supprimée.</p>
            <form method="POST" :action="cible.url" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-archive')">Annuler</x-ui.button>
                <x-ui.button type="submit" variant="danger">Supprimer</x-ui.button>
            </form>
        </x-ui.modal>
    </div>
@endsection
