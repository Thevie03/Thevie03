@extends('layouts.tw.app')

@php
    use App\Support\LibellesVente;
    use App\Support\Montant;

    $devise = $boutique->devise ?? 'FCFA';
    $peutSupprimer = auth()->user()->isSuperAdmin();
    $dataCount = $dataCount ?? [];
    $hasData = collect($dataCount)->contains(fn ($n) => $n > 0);
    $donneesRefusees = (array) session('boutique_data', []);
    $libellesDonnees = [
        'ventes' => ['Ventes', 'receipt'],
        'produits' => ['Produits', 'package'],
        'depenses' => ['Dépenses', 'banknote'],
        'utilisateurs' => ['Utilisateurs', 'users'],
        'categories' => ['Catégories', 'tags'],
        'clients' => ['Clients', 'user'],
        'fournisseurs' => ['Fournisseurs', 'truck'],
        'caisses' => ['Caisses', 'wallet'],
    ];
@endphp

@section('title', $boutique->nom)

@section('content')
    <x-ui.page-header :title="$boutique->nom" subtitle="Détails et supervision de la boutique.">
        <x-ui.button :href="route('admin.boutiques.index')" variant="secondary" icon="arrow-left">Retour</x-ui.button>
        <x-ui.button :href="route('admin.boutiques.supervision', $boutique->id)" icon="layout-dashboard">Superviser</x-ui.button>
    </x-ui.page-header>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Chiffre d'affaires" :value="Montant::format($stats['chiffre_affaires'] ?? 0)" :unit="$devise" icon="trending-up" tone="success" />
        <x-ui.stat label="Produits / articles" :value="Montant::format($stats['produits_total'] ?? 0)" icon="package" />
        <x-ui.stat label="Ventes" :value="Montant::format($stats['ventes_total'] ?? 0)" icon="receipt" />
        <x-ui.stat label="Dépenses" :value="Montant::format($stats['depenses_total'] ?? 0)" :unit="$devise" icon="banknote" tone="danger" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Informations --}}
        <x-ui.card title="Informations">
            <dl class="grid gap-x-4 gap-y-3 text-sm sm:grid-cols-[9rem_minmax(0,1fr)]">
                <dt class="font-medium text-slate-500">Nom</dt>
                <dd class="font-semibold text-slate-900">{{ $boutique->nom }}</dd>
                <dt class="font-medium text-slate-500">Propriétaire</dt>
                <dd>
                    <p class="text-slate-900">{{ $boutique->owner?->name ?? '—' }}</p>
                    <p class="text-xs text-slate-500">{{ $boutique->owner?->email ?? '' }}</p>
                </dd>
                <dt class="font-medium text-slate-500">Adresse</dt>
                <dd class="text-slate-700">{{ $boutique->adresse ?? 'Non définie' }}</dd>
                <dt class="font-medium text-slate-500">Téléphone</dt>
                <dd class="text-slate-700">{{ $boutique->telephone ?? '—' }}</dd>
                <dt class="font-medium text-slate-500">Email</dt>
                <dd class="break-all text-slate-700">{{ $boutique->email ?? '—' }}</dd>
                <dt class="font-medium text-slate-500">Devise</dt>
                <dd><x-ui.badge tone="info">{{ $devise }}</x-ui.badge></dd>
                <dt class="font-medium text-slate-500">Statut</dt>
                <dd>
                    @if ($boutique->actif)
                        <x-ui.badge tone="success" dot>Active</x-ui.badge>
                    @else
                        <x-ui.badge tone="danger" dot>Inactive</x-ui.badge>
                    @endif
                </dd>
                <dt class="font-medium text-slate-500">Création</dt>
                <dd class="text-slate-700">{{ $boutique->created_at?->format('d/m/Y H:i') }}</dd>
            </dl>
            <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                <x-ui.button :href="route('admin.boutiques.edit', $boutique)" icon="pencil">Modifier</x-ui.button>
                @if ($peutSupprimer)
                    <x-ui.button variant="danger" icon="trash-2" x-data x-on:click="$dispatch('open-modal', 'supprimer-boutique')">Supprimer</x-ui.button>
                @endif
            </div>
        </x-ui.card>

        {{-- Dernières ventes --}}
        <x-ui.card title="Dernières ventes" :padding="false">
            @if ($boutique->ventes->count())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm [&_td]:px-5 [&_td]:py-3 [&_th]:whitespace-nowrap [&_th]:px-5 [&_th]:py-3 [&_th]:text-left [&_th]:text-[11px] [&_th]:font-semibold [&_th]:uppercase [&_th]:tracking-wider [&_th]:text-slate-500">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th>Date</th>
                                <th class="!text-right">Total</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach ($boutique->ventes as $vente)
                                @php [$libelle, $ton] = LibellesVente::statut($vente); @endphp
                                <tr>
                                    <td class="whitespace-nowrap">{{ $vente->created_at?->format('d/m/Y H:i') }}</td>
                                    <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($vente->total_final) }} {{ $devise }}</td>
                                    <td><x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-ui.empty-state icon="receipt" title="Aucune vente" />
            @endif
        </x-ui.card>
    </div>

    {{-- Données de la boutique --}}
    @if (count($dataCount))
        <x-ui.card title="Données de la boutique" class="mt-6">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($libellesDonnees as $cle => [$libelle, $icone])
                    @if (array_key_exists($cle, $dataCount))
                        <div class="flex items-center gap-3 rounded-xl border border-slate-200 p-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary-600">
                                <i data-lucide="{{ $icone }}" class="h-4 w-4"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="font-mono text-lg font-semibold text-slate-900">{{ Montant::format($dataCount[$cle]) }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $libelle }}</p>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </x-ui.card>
    @endif

    {{-- Suppression --}}
    @if ($peutSupprimer)
        <x-ui.modal name="supprimer-boutique" title="Supprimer la boutique" :show="count($donneesRefusees) > 0">
            <div x-data="{ force: false, avecDonnees: @js($hasData) }">
                @if (count($donneesRefusees))
                    <div class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-inset ring-amber-600/20">
                        <p class="font-semibold">Cette boutique contient des données :</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($donneesRefusees as $type => $count)
                                @if ($count > 0)
                                    <li>{{ ($libellesDonnees[$type][0] ?? ucfirst($type)) }} : {{ $count }}</li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endif

                <p class="text-sm text-slate-600">Êtes-vous sûr de vouloir supprimer la boutique <span class="font-semibold text-slate-900">« {{ $boutique->nom }} »</span> ?</p>

                <form method="POST" action="{{ route('admin.boutiques.destroy', $boutique) }}" class="mt-4"
                    x-on:submit="if (avecDonnees && !force) { $event.preventDefault(); alert(@js('Veuillez cocher la case de confirmation pour supprimer la boutique avec ses données.')); return; }
                        if (!confirm(avecDonnees && force ? @js('Êtes-vous ABSOLUMENT SÛR de vouloir supprimer cette boutique et TOUTES ses données ? Cette action est irréversible !') : @js('Êtes-vous sûr de vouloir supprimer cette boutique ?'))) $event.preventDefault()">
                    @csrf
                    @method('DELETE')

                    @if ($hasData)
                        <div class="flex items-start gap-3 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-inset ring-red-600/20">
                            <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
                            <p><span class="font-semibold">Attention !</span> Cette boutique contient des données (ventes, produits, dépenses, utilisateurs). La suppression supprimera également toutes ces données de manière définitive.</p>
                        </div>
                        <label class="mt-3 flex items-start gap-3 rounded-xl border border-slate-200 p-3 text-sm">
                            <input type="checkbox" name="force" value="1" x-model="force" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-red-600 focus:ring-red-500">
                            <span class="font-semibold text-slate-900">Je comprends et je souhaite supprimer la boutique avec toutes ses données</span>
                        </label>
                    @else
                        <input type="hidden" name="force" value="0">
                    @endif

                    <p class="mt-3 flex items-start gap-2 text-xs text-slate-500">
                        <i data-lucide="info" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                        Cette action est irréversible. Les utilisateurs associés seront désassociés de la boutique.
                    </p>

                    <div class="mt-5 flex justify-end gap-2">
                        <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-boutique')">Annuler</x-ui.button>
                        <x-ui.button type="submit" variant="danger" icon="trash-2" x-bind:disabled="avecDonnees && !force">Supprimer définitivement</x-ui.button>
                    </div>
                </form>
            </div>
        </x-ui.modal>
    @endif
@endsection
