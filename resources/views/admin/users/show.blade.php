@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $statutsAbonnement = [
        'actif' => ['Actif', 'success'],
        'suspendu' => ['Suspendu', 'warning'],
        'expire' => ['Expiré', 'danger'],
    ];
    $statutsPaiement = ['confirme' => 'success', 'refuse' => 'danger'];
    $modesPaiement = [
        'mobile_money' => 'Mobile Money',
        'especes' => 'Espèces',
        'carte_bancaire' => 'Carte bancaire',
        'virement' => 'Virement',
        'cheque' => 'Chèque',
    ];
    $typesAbonnement = [
        'mensuel' => 'Mensuel',
        'trimestriel' => 'Trimestriel (3 mois)',
        'semestriel' => 'Semestriel (6 mois)',
        'annuel' => 'Annuel',
        'acquisition_definitive' => 'Acquisition définitive',
    ];
    $aboActif = $user->abonnementActif;
    $paiementsAbonnement = $aboActif ? $aboActif->paiements()->latest('date_paiement')->get() : collect();
    // Les deux formulaires partagent les champs montant/notes : un champ caché _formulaire dit lequel a été envoyé
    $formulaireEnvoye = old('_formulaire');
    $erreurAbonnement = $formulaireEnvoye === 'abonnement' && $errors->any();
    $ancienAbonnement = fn (string $champ, $defaut = null) => $formulaireEnvoye === 'abonnement' ? old($champ, $defaut) : $defaut;
    $ancienPaiement = fn (string $champ, $defaut = null) => $formulaireEnvoye === 'paiement' ? old($champ, $defaut) : $defaut;
    $erreurMotDePasse = $errors->has('password');
    $champLecture = 'block w-full min-w-0 flex-1 rounded-xl border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900';
    $petitBouton = 'grid w-10 shrink-0 place-items-center rounded-xl text-slate-500 ring-1 ring-inset ring-slate-200 hover:bg-slate-50';
@endphp

@section('title', $user->name)

@section('content')
    <x-ui.page-header :title="$user->name" :subtitle="$user->email">
        <x-ui.button :href="route('admin.users.index')" variant="secondary" icon="arrow-left">Retour</x-ui.button>
        <x-ui.button :href="route('admin.users.edit', $user)" variant="secondary" icon="pencil">Modifier</x-ui.button>
        <form method="POST" action="{{ route('admin.users.suspend', $user) }}">
            @csrf
            @if ($user->actif)
                <x-ui.button type="submit" variant="danger" icon="user-x">Suspendre</x-ui.button>
            @else
                <x-ui.button type="submit" icon="user-check">Réactiver</x-ui.button>
            @endif
        </form>
    </x-ui.page-header>

    {{-- Identifiants de connexion --}}
    <x-ui.card title="Identifiants de connexion">
        <x-slot:actions>
            <x-ui.button variant="secondary" size="sm" icon="printer" onclick="imprimerIdentifiants()">Imprimer</x-ui.button>
        </x-slot:actions>
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="grid gap-4">
                <div x-data="{ copie: false }">
                    <x-ui.label for="login-url">URL de connexion</x-ui.label>
                    <div class="flex gap-2">
                        <input type="text" id="login-url" value="{{ url('/login') }}" readonly class="{{ $champLecture }}">
                        <button type="button" class="{{ $petitBouton }}" title="Copier" aria-label="Copier l'URL de connexion"
                            x-on:click="navigator.clipboard.writeText(document.getElementById('login-url').value); copie = true; setTimeout(() => copie = false, 2000)">
                            <i data-lucide="copy" class="h-4 w-4" x-show="!copie"></i>
                            <i data-lucide="check" class="h-4 w-4 text-emerald-700" x-show="copie" x-cloak></i>
                        </button>
                    </div>
                </div>
                <div x-data="{ copie: false }">
                    <x-ui.label for="user-email">Email</x-ui.label>
                    <div class="flex gap-2">
                        <input type="text" id="user-email" value="{{ $user->email }}" readonly class="{{ $champLecture }} font-semibold">
                        <button type="button" class="{{ $petitBouton }}" title="Copier" aria-label="Copier l'email"
                            x-on:click="navigator.clipboard.writeText(document.getElementById('user-email').value); copie = true; setTimeout(() => copie = false, 2000)">
                            <i data-lucide="copy" class="h-4 w-4" x-show="!copie"></i>
                            <i data-lucide="check" class="h-4 w-4 text-emerald-700" x-show="copie" x-cloak></i>
                        </button>
                    </div>
                </div>
                <div>
                    <x-ui.label for="password-display">Mot de passe</x-ui.label>
                    <div class="flex gap-2">
                        <input type="text" id="password-display" value="••••••••" readonly class="{{ $champLecture }} font-mono">
                        <x-ui.button variant="secondary" icon="refresh-cw" x-data x-on:click="$dispatch('open-modal', 'reinitialiser-mdp')">Réinitialiser</x-ui.button>
                    </div>
                    <p class="mt-1.5 text-xs text-slate-500">Le mot de passe ne peut pas être affiché pour des raisons de sécurité.</p>
                </div>
            </div>
            <div class="flex flex-col items-center justify-center rounded-2xl bg-slate-50 p-6 text-center">
                <span class="grid h-16 w-16 place-items-center rounded-2xl bg-primary-50 text-primary-600">
                    <i data-lucide="store" class="h-7 w-7"></i>
                </span>
                <p class="mt-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Boutique</p>
                <p class="mt-1 text-lg font-bold text-primary-700">{{ $user->boutique?->nom ?? 'Non définie' }}</p>
                @if ($user->boutique?->adresse)
                    <p class="mt-1 flex items-center gap-1 text-sm text-slate-500"><i data-lucide="map-pin" class="h-3.5 w-3.5"></i>{{ $user->boutique->adresse }}</p>
                @endif
            </div>
        </div>
    </x-ui.card>

    {{-- Chiffres clés --}}
    <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Chiffre d'affaires" :value="Montant::format($stats['ventes_total'] ?? 0)" unit="FCFA" icon="trending-up" tone="success" />
        <x-ui.stat label="Dépenses" :value="Montant::format($stats['depenses_total'] ?? 0)" unit="FCFA" icon="trending-down" tone="danger" />
        <x-ui.stat label="Produits / articles actifs" :value="Montant::format($stats['produits_actifs'] ?? 0)" icon="package" />
        <x-ui.stat label="Stock total" :value="Montant::format($stats['stock_total'] ?? 0)" icon="boxes" hint="Unités en stock" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Boutique --}}
        <x-ui.card title="Informations boutique">
            <dl class="grid gap-x-4 gap-y-3 text-sm sm:grid-cols-[8rem_minmax(0,1fr)]">
                <dt class="font-medium text-slate-500">Nom</dt>
                <dd class="font-semibold text-slate-900">{{ $user->boutique?->nom ?? 'Non défini' }}</dd>
                <dt class="font-medium text-slate-500">Adresse</dt>
                <dd class="text-slate-700">{{ $user->boutique?->adresse ?? 'Non renseignée' }}</dd>
                <dt class="font-medium text-slate-500">Téléphone</dt>
                <dd class="text-slate-700">{{ $user->boutique?->telephone ?? 'Non renseigné' }}</dd>
                <dt class="font-medium text-slate-500">Email</dt>
                <dd class="break-all text-slate-700">{{ $user->boutique?->email ?? 'Non renseigné' }}</dd>
                <dt class="font-medium text-slate-500">Devise</dt>
                <dd><x-ui.badge tone="neutral">{{ $user->boutique?->devise ?? 'FCFA' }}</x-ui.badge></dd>
            </dl>
        </x-ui.card>

        {{-- Abonnement actif --}}
        <x-ui.card title="Abonnement">
            @if ($aboActif)
                @php [$libelle, $ton] = $statutsAbonnement[$aboActif->statut] ?? [ucfirst((string) $aboActif->statut), 'neutral']; @endphp
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-lg font-bold text-slate-900">{{ $aboActif->type_label }}</p>
                        @if ($aboActif->type_abonnement !== 'acquisition_definitive')
                            <p class="text-sm text-slate-500">Expire le {{ $aboActif->date_expiration?->format('d/m/Y') ?? '—' }}</p>
                        @else
                            <p class="text-sm text-slate-500">Accès permanent</p>
                        @endif
                    </div>
                    <x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge>
                </div>

                {{-- Enregistrer un paiement --}}
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <h4 class="mb-3 flex items-center gap-2 text-sm font-semibold text-slate-900"><i data-lucide="banknote" class="h-4 w-4 text-emerald-700"></i>Enregistrer un paiement</h4>
                    <form method="POST" action="{{ route('admin.abonnements.paiements.store', $aboActif) }}" class="grid gap-3 sm:grid-cols-2">
                        @csrf
                        <input type="hidden" name="_formulaire" value="paiement">
                        <x-ui.input name="montant" id="paiement-montant" type="number" step="0.01" label="Montant (FCFA) *" :value="$ancienPaiement('montant', $aboActif->montant ?? '')" required placeholder="0" class="font-mono" />
                        <x-ui.select name="mode_paiement" id="paiement-mode" label="Mode de paiement *" required>
                            @foreach ($modesPaiement as $valeur => $libelleMode)
                                <option value="{{ $valeur }}">{{ $libelleMode }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.input name="date_paiement" id="paiement-date" type="date" label="Date de paiement *" :value="now()->format('Y-m-d')" required />
                        <x-ui.input name="reference" id="paiement-reference" label="Référence" placeholder="N° de transaction" />
                        <div class="sm:col-span-2">
                            <x-ui.textarea name="notes" id="paiement-notes" label="Notes" placeholder="Notes supplémentaires (optionnel)" />
                        </div>
                        <div class="flex justify-end sm:col-span-2">
                            <x-ui.button type="submit" icon="save">Enregistrer le paiement</x-ui.button>
                        </div>
                    </form>
                </div>

                {{-- Paiements de cet abonnement --}}
                @if ($paiementsAbonnement->count())
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <h4 class="mb-3 text-sm font-semibold text-slate-900">Historique des paiements</h4>
                        <x-ui.table>
                            <x-slot:head>
                                <th>Date</th>
                                <th class="!text-right">Montant</th>
                                <th>Mode</th>
                                <th>Référence</th>
                                <th>Statut</th>
                            </x-slot:head>
                            @foreach ($paiementsAbonnement as $paiement)
                                <tr>
                                    <td class="whitespace-nowrap">{{ $paiement->date_paiement?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($paiement->montant) }}</td>
                                    <td class="whitespace-nowrap">{{ $modesPaiement[$paiement->mode_paiement] ?? ucfirst(str_replace('_', ' ', (string) $paiement->mode_paiement)) }}</td>
                                    <td><span class="font-mono text-xs">{{ $paiement->reference ?? '—' }}</span></td>
                                    <td><x-ui.badge :tone="$statutsPaiement[$paiement->statut] ?? 'warning'" dot>{{ ucfirst(str_replace('_', ' ', (string) $paiement->statut)) }}</x-ui.badge></td>
                                </tr>
                            @endforeach
                        </x-ui.table>
                    </div>
                @endif
            @else
                <div class="flex items-start gap-2 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-inset ring-amber-600/20">
                    <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
                    <p>Aucun abonnement actif.</p>
                </div>
            @endif
        </x-ui.card>
    </div>

    {{-- Historique des abonnements --}}
    <section id="abonnements" class="mt-6 scroll-mt-24">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-semibold text-slate-900">Historique des abonnements</h2>
            <x-ui.button size="sm" icon="plus" x-data x-on:click="$dispatch('open-modal', 'nouvel-abonnement')">Ajouter un abonnement</x-ui.button>
        </div>
        @if ($user->abonnements->count())
            <x-ui.table>
                <x-slot:head>
                    <th>Type</th>
                    <th>Début</th>
                    <th>Expiration</th>
                    <th class="!text-right">Montant</th>
                    <th>Statut</th>
                    <th class="!text-right">Changer le statut</th>
                </x-slot:head>
                @foreach ($user->abonnements as $abonnement)
                    @php [$libelle, $ton] = $statutsAbonnement[$abonnement->statut] ?? [ucfirst((string) $abonnement->statut), 'neutral']; @endphp
                    <tr>
                        <td class="whitespace-nowrap font-medium text-slate-900">{{ $abonnement->type_label }}</td>
                        <td class="whitespace-nowrap">{{ $abonnement->date_debut?->format('d/m/Y') ?? '—' }}</td>
                        <td class="whitespace-nowrap">{{ $abonnement->date_expiration?->format('d/m/Y') ?? '—' }}</td>
                        <td class="whitespace-nowrap text-right font-mono">{{ Montant::format($abonnement->montant) }}</td>
                        <td><x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge></td>
                        <td>
                            <form method="POST" action="{{ route('admin.abonnements.update', $abonnement) }}" class="flex items-center justify-end gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="statut" aria-label="Statut de l'abonnement" class="block rounded-xl border-slate-300 py-1.5 pl-3 pr-8 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                                    <option value="actif" @selected($abonnement->statut === 'actif')>Actif</option>
                                    <option value="suspendu" @selected($abonnement->statut === 'suspendu')>Suspendu</option>
                                    <option value="expire" @selected($abonnement->statut === 'expire')>Expiré</option>
                                </select>
                                <button type="submit" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-slate-500 ring-1 ring-inset ring-slate-200 hover:bg-slate-50 hover:text-slate-900" title="Enregistrer" aria-label="Enregistrer le statut">
                                    <i data-lucide="save" class="h-4 w-4"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @else
            <x-ui.card>
                <x-ui.empty-state icon="history" title="Pas encore d'historique" />
            </x-ui.card>
        @endif
    </section>

    {{-- Nouvel abonnement / renouvellement --}}
    <x-ui.modal name="nouvel-abonnement" title="Ajouter ou renouveler un abonnement" max-width="max-w-xl" :show="$erreurAbonnement">
        <form method="POST" action="{{ route('admin.users.abonnements.store', $user) }}" class="grid gap-4 sm:grid-cols-2">
            @csrf
            <input type="hidden" name="_formulaire" value="abonnement">
            @if ($erreurAbonnement)
                <ul class="space-y-1 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-inset ring-red-600/20 sm:col-span-2">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
            <x-ui.select name="type_abonnement" id="abonnement-type" label="Type d'abonnement *" required>
                @foreach ($typesAbonnement as $valeur => $libelleType)
                    <option value="{{ $valeur }}" @selected($ancienAbonnement('type_abonnement') === $valeur)>{{ $libelleType }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select name="statut" id="abonnement-statut" label="Statut">
                <option value="">Par défaut (actif)</option>
                <option value="actif" @selected($ancienAbonnement('statut') === 'actif')>Actif</option>
                <option value="suspendu" @selected($ancienAbonnement('statut') === 'suspendu')>Suspendu</option>
                <option value="expire" @selected($ancienAbonnement('statut') === 'expire')>Expiré</option>
            </x-ui.select>
            <x-ui.input name="date_debut" id="abonnement-debut" type="date" label="Date de début *" :value="$ancienAbonnement('date_debut', now()->format('Y-m-d'))" required />
            <div>
                <x-ui.input name="date_expiration" id="abonnement-expiration" type="date" label="Date d'expiration" :value="$ancienAbonnement('date_expiration')" />
                <p class="mt-1.5 text-xs text-slate-500">Laissez vide pour un calcul automatique (ignorée pour une acquisition définitive, qui n'expire pas).</p>
            </div>
            <x-ui.input name="montant" id="abonnement-montant" type="number" step="0.01" min="0" label="Montant (FCFA)" :value="$ancienAbonnement('montant')" placeholder="0" class="font-mono" />
            <div class="sm:col-span-2">
                <x-ui.textarea name="notes" id="abonnement-notes" label="Notes" :value="$ancienAbonnement('notes')" maxlength="500" />
            </div>
            <div class="flex justify-end gap-2 sm:col-span-2">
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'nouvel-abonnement')">Annuler</x-ui.button>
                <x-ui.button type="submit" icon="save">Enregistrer l'abonnement</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    {{-- Réinitialisation du mot de passe --}}
    <x-ui.modal name="reinitialiser-mdp" title="Réinitialiser le mot de passe" :show="$erreurMotDePasse">
        <form id="reset-password-form" method="POST" action="{{ route('admin.users.reset-password', $user) }}" x-data="{ visible: false }" class="grid gap-4">
            @csrf
            <div>
                <x-ui.label for="new-password">Nouveau mot de passe</x-ui.label>
                <div class="flex gap-2">
                    <input type="password" :type="visible ? 'text' : 'password'" name="password" id="new-password" required minlength="8" autocomplete="new-password"
                        @class(['block w-full min-w-0 flex-1 rounded-xl bg-white px-3.5 py-2.5 font-mono text-sm text-slate-900 shadow-sm focus:ring-4',
                            'border-red-400 focus:border-red-500 focus:ring-red-100' => $erreurMotDePasse,
                            'border-slate-300 focus:border-primary-500 focus:ring-primary-100' => !$erreurMotDePasse])>
                    <x-ui.button variant="secondary" icon="key-round" onclick="genererMotDePasse()">Générer</x-ui.button>
                    <button type="button" class="{{ $petitBouton }}" x-on:click="visible = !visible" :aria-label="visible ? 'Masquer' : 'Afficher'"><i data-lucide="eye" class="h-4 w-4"></i></button>
                </div>
                <x-ui.field-error name="password" />
                <p class="mt-1.5 text-xs text-slate-500">Minimum 8 caractères.</p>
            </div>
            <div>
                <x-ui.label for="password-confirmation">Confirmer le mot de passe</x-ui.label>
                <input type="password" :type="visible ? 'text' : 'password'" name="password_confirmation" id="password-confirmation" required autocomplete="new-password"
                    class="block w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 font-mono text-sm text-slate-900 shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
            </div>
            <div class="flex justify-end gap-2">
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'reinitialiser-mdp')">Annuler</x-ui.button>
                <x-ui.button type="submit" icon="save">Réinitialiser</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
@endsection

@push('scripts')
    <script>
        function genererMotDePasse() {
            const length = 12;
            const charset = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
            let password = '';
            for (let i = 0; i < length; i++) {
                // Générateur cryptographique (Math.random n'est pas sûr pour un mot de passe)
                password += charset.charAt(crypto.getRandomValues(new Uint32Array(1))[0] % charset.length);
            }
            document.getElementById('new-password').value = password;
            document.getElementById('password-confirmation').value = password;
        }

        function imprimerIdentifiants() {
            // Les valeurs saisies sont échappées avant d'être écrites dans la fenêtre d'impression
            const echapper = (v) => String(v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const userName = echapper(@json($user->name));
            const boutiqueNom = echapper(@json($user->boutique?->nom ?? 'Non définie'));
            const userEmail = echapper(@json($user->email));
            const loginUrl = echapper(window.location.origin + '/login');
            const date = new Date().toLocaleDateString('fr-FR');

            const fenetre = window.open('', '_blank');
            if (!fenetre) return;
            fenetre.document.write(`<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Identifiants de connexion - ${userName}</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 40px; background: white; color: #0f172a; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #334155; padding-bottom: 20px; }
        .header h1 { margin: 0; }
        .credentials { background: #f8fafc; padding: 30px; border-radius: 8px; margin: 20px 0; border: 1px solid #e2e8f0; }
        .credential-item { margin: 20px 0; padding: 15px; background: white; border-radius: 5px; }
        .label { font-weight: bold; color: #475569; font-size: 14px; margin-bottom: 5px; }
        .value { font-size: 18px; font-weight: 600; }
        .footer { margin-top: 40px; text-align: center; color: #64748b; font-size: 12px; border-top: 1px solid #e2e8f0; padding-top: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Identifiants de connexion</h1>
        <p style="color: #64748b; margin: 10px 0 0 0;">Boutique : ${boutiqueNom}</p>
    </div>
    <div class="credentials">
        <div class="credential-item"><div class="label">URL de connexion :</div><div class="value">${loginUrl}</div></div>
        <div class="credential-item"><div class="label">Email :</div><div class="value">${userEmail}</div></div>
        <div class="credential-item"><div class="label">Mot de passe :</div><div class="value" style="color: #dc2626;">Contactez l'administrateur pour obtenir le mot de passe</div></div>
    </div>
    <div class="footer">
        <p><strong>Ces identifiants sont confidentiels. Ne les partagez pas.</strong></p>
        <p>Généré le ${date}</p>
    </div>
</body>
</html>`);
            fenetre.document.close();
            fenetre.print();
        }
    </script>
@endpush
