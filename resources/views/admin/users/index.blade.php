@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $filtre = request()->filled('search') || request()->filled('statut');
    $bouton = 'grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900';
@endphp

@section('title', 'Gestion des commerçants')

@section('content')
    <div x-data="{ cible: { nom: '', email: '', url: '' }, mdp: { email: '', url: '' } }">
        <x-ui.page-header title="Gestion des commerçants" subtitle="Gérez les comptes clients et leurs abonnements.">
            <x-ui.button :href="route('admin.users.create')" icon="user-plus">Nouveau commerçant</x-ui.button>
        </x-ui.page-header>

        {{-- Chiffres clés --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
            <x-ui.stat label="Total commerçants" :value="Montant::format($stats['total'] ?? 0)" icon="users" />
            <x-ui.stat label="Commerçants actifs" :value="Montant::format($stats['actifs'] ?? 0)" icon="user-check" tone="success" />
            <x-ui.stat label="Commerçants suspendus" :value="Montant::format($stats['suspendus'] ?? 0)" icon="user-x" tone="danger" class="col-span-2 xl:col-span-1" />
        </div>

        {{-- Filtres --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid gap-3 md:grid-cols-[minmax(0,1fr)_200px_auto]">
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Nom, email, téléphone…" aria-label="Rechercher"
                        class="block w-full rounded-xl border-slate-300 py-2.5 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                </div>
                <select name="statut" id="statut" aria-label="Statut" class="block w-full rounded-xl border-slate-300 py-2.5 pl-3.5 pr-9 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                    <option value="">Tous les statuts</option>
                    <option value="actif" @selected(request('statut') === 'actif')>Actifs</option>
                    <option value="inactif" @selected(request('statut') === 'inactif')>Suspendus</option>
                </select>
                <div class="flex gap-2">
                    <x-ui.button type="submit" icon="filter" class="flex-1 md:flex-none">Filtrer</x-ui.button>
                    @if ($filtre)
                        <x-ui.button :href="route('admin.users.index')" variant="ghost">Réinitialiser</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tableau --}}
        @if ($users->count())
            <x-ui.table class="mt-6">
                <x-slot:head>
                    <th>Commerçant</th>
                    <th>Contact</th>
                    <th>Boutique</th>
                    <th>Compte</th>
                    <th>Abonnement</th>
                    <th>Dernière connexion</th>
                    <th class="!text-right">Actions</th>
                </x-slot:head>

                @foreach ($users as $user)
                    @php $abo = $user->abonnementActif; @endphp
                    <tr>
                        <td>
                            <div class="flex min-w-[11rem] items-center gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-primary-50 text-sm font-bold text-primary-700">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.users.show', $user) }}" class="font-semibold text-slate-900 hover:text-primary-700">{{ $user->name }}</a>
                                    <p class="font-mono text-xs text-slate-500">{{ $user->telephone ?? '—' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap text-slate-700">{{ $user->email }}</td>
                        <td>
                            <p class="whitespace-nowrap font-medium text-slate-900">{{ $user->boutique?->nom ?? 'Non défini' }}</p>
                            <p class="font-mono text-xs text-slate-500">{{ $user->boutique?->devise ?? 'FCFA' }}</p>
                        </td>
                        <td>
                            @if ($user->actif)
                                <x-ui.badge tone="success" dot>Actif</x-ui.badge>
                            @else
                                <x-ui.badge tone="danger" dot>Suspendu</x-ui.badge>
                            @endif
                        </td>
                        <td>
                            @if ($abo)
                                <x-ui.badge tone="info">{{ $abo->type_label }}</x-ui.badge>
                                <p class="mt-1 whitespace-nowrap text-xs text-slate-500">Expire le {{ $abo->date_expiration?->format('d/m/Y') ?? '—' }}</p>
                            @else
                                <x-ui.badge tone="danger" dot>Aucun</x-ui.badge>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            @if ($user->last_login_at)
                                <p class="text-slate-700">{{ \Carbon\Carbon::parse($user->last_login_at)->locale('fr')->diffForHumans() }}</p>
                                <p class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($user->last_login_at)->format('d/m/Y H:i') }}</p>
                            @else
                                <x-ui.badge tone="neutral">Jamais connecté</x-ui.badge>
                            @endif
                        </td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('admin.users.show', $user) }}" class="{{ $bouton }}" title="Voir détails" aria-label="Voir {{ $user->name }}">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </a>
                                @if ($user->boutique_id)
                                    <a href="{{ route('admin.boutiques.supervision', $user->boutique_id) }}" class="{{ $bouton }}" title="Superviser la boutique" aria-label="Superviser la boutique de {{ $user->name }}">
                                        <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
                                    </a>
                                @endif
                                <a href="{{ route('admin.users.edit', $user) }}" class="{{ $bouton }}" title="Modifier" aria-label="Modifier {{ $user->name }}">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </a>
                                <button type="button" class="{{ $bouton }}" title="Réinitialiser le mot de passe" aria-label="Réinitialiser le mot de passe de {{ $user->name }}"
                                    x-on:click="mdp = { email: @js($user->email), url: @js(route('admin.users.reset-password', $user)) }; $dispatch('open-modal', 'reinitialiser-mdp')">
                                    <i data-lucide="key-round" class="h-4 w-4"></i>
                                </button>
                                <a href="{{ route('admin.users.show', $user) }}#abonnements" class="{{ $bouton }}" title="Gérer l'abonnement" aria-label="Gérer l'abonnement de {{ $user->name }}">
                                    <i data-lucide="credit-card" class="h-4 w-4"></i>
                                </a>
                                <form method="POST" action="{{ route('admin.users.suspend', $user) }}">
                                    @csrf
                                    <button type="submit" title="{{ $user->actif ? 'Suspendre' : 'Réactiver' }}" aria-label="{{ ($user->actif ? 'Suspendre ' : 'Réactiver ') . $user->name }}"
                                        @class(['grid h-8 w-8 place-items-center rounded-lg text-slate-500',
                                            'hover:bg-amber-50 hover:text-amber-700' => $user->actif,
                                            'hover:bg-emerald-50 hover:text-emerald-700' => !$user->actif])>
                                        <i data-lucide="{{ $user->actif ? 'user-x' : 'user-check' }}" class="h-4 w-4"></i>
                                        <span class="sr-only">{{ $user->actif ? 'Suspendre' : 'Réactiver' }}</span>
                                    </button>
                                </form>
                                <button type="button" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600" title="Supprimer" aria-label="Supprimer {{ $user->name }}"
                                    x-on:click="cible = { nom: @js($user->name), email: @js($user->email), url: @js(route('admin.users.destroy', $user)) }; $dispatch('open-modal', 'supprimer-commercant')">
                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $users->withQueryString()->links('pagination::tailwind') }}</div>
        @else
            <x-ui.card class="mt-6">
                <x-ui.empty-state icon="users" title="Aucun commerçant trouvé">
                    @if ($filtre)
                        Aucun commerçant ne correspond à ces filtres.
                    @else
                        Créez le premier compte commerçant.
                    @endif
                </x-ui.empty-state>
            </x-ui.card>
        @endif

        {{-- Réinitialisation du mot de passe --}}
        <x-ui.modal name="reinitialiser-mdp" title="Réinitialiser le mot de passe">
            <form method="POST" :action="mdp.url" x-data="{ visible: false }">
                @csrf
                <div class="flex items-start gap-2 rounded-xl bg-primary-50 px-3.5 py-2.5 text-sm text-primary-800">
                    <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0"></i>
                    <p>Réinitialisation du mot de passe pour : <span class="font-semibold" x-text="mdp.email"></span></p>
                </div>
                <div class="mt-4 grid gap-4">
                    <div>
                        <x-ui.label for="new-password">Nouveau mot de passe</x-ui.label>
                        <div class="flex gap-2">
                            <input type="password" :type="visible ? 'text' : 'password'" name="password" id="new-password" required minlength="8" autocomplete="new-password"
                                class="block w-full min-w-0 flex-1 rounded-xl border-slate-300 bg-white px-3.5 py-2.5 font-mono text-sm text-slate-900 shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                            <x-ui.button variant="secondary" icon="key-round" onclick="genererMotDePasse('new-password', 'password-confirmation')">Générer</x-ui.button>
                            <button type="button" class="grid w-10 shrink-0 place-items-center rounded-xl text-slate-500 ring-1 ring-inset ring-slate-200 hover:bg-slate-50" x-on:click="visible = !visible" :aria-label="visible ? 'Masquer' : 'Afficher'">
                                <i data-lucide="eye" class="h-4 w-4"></i>
                            </button>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-500">Minimum 8 caractères.</p>
                    </div>
                    <div>
                        <x-ui.label for="password-confirmation">Confirmer le mot de passe</x-ui.label>
                        <input type="password" :type="visible ? 'text' : 'password'" name="password_confirmation" id="password-confirmation" required autocomplete="new-password"
                            class="block w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 font-mono text-sm text-slate-900 shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                    </div>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'reinitialiser-mdp')">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="save">Réinitialiser</x-ui.button>
                </div>
            </form>
        </x-ui.modal>

        {{-- Suppression --}}
        <x-ui.modal name="supprimer-commercant" title="Confirmer la suppression">
            <div class="flex items-start gap-3 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-inset ring-red-600/20">
                <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
                <p><span class="font-semibold">Attention !</span> Cette action est irréversible.</p>
            </div>
            <dl class="mt-4 grid grid-cols-[5rem_minmax(0,1fr)] gap-y-1 text-sm">
                <dt class="text-slate-500">Nom</dt><dd class="font-semibold text-slate-900" x-text="cible.nom"></dd>
                <dt class="text-slate-500">Email</dt><dd class="break-all text-slate-700" x-text="cible.email"></dd>
            </dl>
            <p class="mt-3 text-sm text-slate-600">La boutique associée et les données liées (abonnements, paramètres) seront également supprimées.
                <span class="font-semibold text-red-700">Les ventes, produits et dépenses doivent être supprimés ou transférés avant la suppression.</span></p>
            <form method="POST" :action="cible.url" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-commercant')">Annuler</x-ui.button>
                <x-ui.button type="submit" variant="danger" icon="trash-2">Supprimer définitivement</x-ui.button>
            </form>
        </x-ui.modal>
    </div>
@endsection

@push('scripts')
    <script>
        function genererMotDePasse(champ, confirmation) {
            const length = 12;
            const charset = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
            let password = '';
            for (let i = 0; i < length; i++) {
                // Générateur cryptographique (Math.random n'est pas sûr pour un mot de passe)
                password += charset.charAt(crypto.getRandomValues(new Uint32Array(1))[0] % charset.length);
            }
            document.getElementById(champ).value = password;
            document.getElementById(confirmation).value = password;
        }
    </script>
@endpush
