@extends('layouts.tw.app')

@php
    use App\Support\Montant;
    use Illuminate\Support\Str;

    $filtresActifs = request()->hasAny(['type_action', 'date_debut', 'date_fin', 'user_id', 'numero_vente', 'recherche']);
    $champ = 'block w-full rounded-xl border-slate-300 py-2.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
@endphp

@section('title', 'Historique des modifications')

@section('content')
    <x-ui.page-header title="Historique des modifications" subtitle="Traçabilité des modifications et suppressions de ventes." />

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Total actions" :value="Montant::format($stats['total'])" icon="history" />
        <x-ui.stat label="Modifications" :value="Montant::format($stats['modifications'])" icon="pencil" tone="warning" />
        <x-ui.stat label="Suppressions" :value="Montant::format($stats['suppressions'])" icon="trash-2" tone="danger" />
        <x-ui.stat label="Aujourd'hui" :value="Montant::format($stats['aujourd_hui'])" icon="calendar" tone="success" />
    </div>

    {{-- Filtres --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
        <form method="GET" action="{{ route('historique.ventes.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <x-ui.label for="type_action">Type d'action</x-ui.label>
                <select id="type_action" name="type_action" class="{{ $champ }} pl-3.5 pr-9">
                    <option value="">Tous</option>
                    <option value="modification" @selected(request('type_action') === 'modification')>Modifications</option>
                    <option value="suppression" @selected(request('type_action') === 'suppression')>Suppressions</option>
                </select>
            </div>
            <div>
                <x-ui.label for="date_debut">Date de début</x-ui.label>
                <input type="date" id="date_debut" name="date_debut" value="{{ request('date_debut') }}" class="{{ $champ }}">
            </div>
            <div>
                <x-ui.label for="date_fin">Date de fin</x-ui.label>
                <input type="date" id="date_fin" name="date_fin" value="{{ request('date_fin') }}" class="{{ $champ }}">
            </div>
            <div>
                <x-ui.label for="user_id">Auteur</x-ui.label>
                <select id="user_id" name="user_id" class="{{ $champ }} pl-3.5 pr-9">
                    <option value="">Tous</option>
                    @foreach ($users as $userItem)
                        <option value="{{ $userItem->id }}" @selected((string) request('user_id') === (string) $userItem->id)>{{ $userItem->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-ui.label for="numero_vente">Numéro de vente</x-ui.label>
                <input type="text" id="numero_vente" name="numero_vente" value="{{ request('numero_vente') }}" placeholder="V-20251116-0001" class="{{ $champ }} px-3.5">
            </div>
            <div class="sm:col-span-2">
                <x-ui.label for="recherche">Rechercher</x-ui.label>
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" id="recherche" name="recherche" value="{{ request('recherche') }}" placeholder="Utilisateur, boutique, changements…" class="{{ $champ }} pl-10 pr-3.5">
                </div>
            </div>
            <div class="flex items-end gap-2">
                <x-ui.button type="submit" icon="search" class="flex-1 lg:flex-none">Rechercher</x-ui.button>
                @if ($filtresActifs)
                    <x-ui.button :href="route('historique.ventes.index')" variant="ghost">Réinitialiser</x-ui.button>
                @endif
            </div>
        </form>
    </div>

    {{-- Liste --}}
    <h2 class="mt-8 text-sm font-semibold text-slate-900">Historique <span class="font-mono text-slate-500">({{ $historiques->total() }})</span></h2>
    @if ($historiques->count())
        <x-ui.table class="mt-3">
            <x-slot:head>
                <th>Date</th>
                <th>Type</th>
                <th>Vente</th>
                <th>Auteur</th>
                <th>Boutique</th>
                <th>Changements</th>
                <th class="!text-right">Détails</th>
            </x-slot:head>

            @foreach ($historiques as $historique)
                <tr>
                    <td class="whitespace-nowrap">
                        <p class="font-medium text-slate-900">{{ $historique->created_at->format('d/m/Y') }}</p>
                        <p class="font-mono text-xs text-slate-500">{{ $historique->created_at->format('H:i:s') }}</p>
                    </td>
                    <td>
                        @if ($historique->type_action === 'modification')
                            <x-ui.badge tone="warning" dot>Modification</x-ui.badge>
                        @else
                            <x-ui.badge tone="danger" dot>Suppression</x-ui.badge>
                        @endif
                    </td>
                    <td class="whitespace-nowrap font-mono text-sm font-semibold text-slate-900">{{ $historique->numero_vente }}</td>
                    <td>
                        <p class="whitespace-nowrap font-medium text-slate-900">{{ $historique->user?->name ?? 'Utilisateur supprimé' }}</p>
                        @if ($historique->user?->email)<p class="text-xs text-slate-500">{{ $historique->user->email }}</p>@endif
                    </td>
                    <td class="whitespace-nowrap text-slate-600">{{ $historique->boutique?->nom ?? '—' }}</td>
                    <td>
                        @if ($historique->changements)
                            <p class="max-w-xs text-xs text-slate-600" title="{{ $historique->changements }}">{{ Str::limit($historique->changements, 100) }}</p>
                        @else
                            <span class="text-slate-500">—</span>
                        @endif
                    </td>
                    <td>
                        <div class="flex justify-end">
                            <a href="{{ route('historique.ventes.show', $historique) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" title="Voir les détails" aria-label="Voir les détails de l'action sur {{ $historique->numero_vente }}">
                                <i data-lucide="eye" class="h-4 w-4"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <div class="mt-4">{{ $historiques->withQueryString()->links('pagination::tailwind') }}</div>
    @else
        <x-ui.card class="mt-3">
            <x-ui.empty-state icon="history" title="Aucun historique trouvé">
                {{ $filtresActifs ? 'Aucune modification ou suppression ne correspond à vos critères.' : 'Les modifications et suppressions de ventes apparaîtront ici.' }}
            </x-ui.empty-state>
        </x-ui.card>
    @endif
@endsection
