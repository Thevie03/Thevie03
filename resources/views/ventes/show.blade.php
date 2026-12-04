@extends('layouts.tw.app')

@php
    use App\Support\LibellesVente;
    use App\Support\Montant;

    $u = auth()->user();
    // Mêmes règles que VenteController / PaiementVenteController
    $peutGerer = $u->isSuperAdmin() || ($u->isOwner() && (int) $vente->boutique_id === (int) $u->boutique_id);
    $peutSupprimerPaiement = $u->isSuperAdmin() || $u->isOwner();

    [$libelle, $ton] = LibellesVente::statut($vente);
    $reste = LibellesVente::resteDu($vente);
    $paye = max(0, (float) $vente->total_final - $reste);
    $progression = (float) $vente->total_final > 0 ? (int) round($paye / (float) $vente->total_final * 100) : 100;
    $modes = $vente->paiements->groupBy('mode_paiement');
    $erreurPaiement = isset($errors) && ($errors->has('montant') || $errors->has('mode_paiement') || $errors->has('notes'));
@endphp

@section('title', 'Vente ' . $vente->numero_vente)

@section('content')
    {{-- En-tête --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <a href="{{ route('ventes.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">← Historique des ventes</a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="font-mono text-2xl font-semibold tracking-tight text-slate-900">{{ $vente->numero_vente }}</h1>
                <x-ui.badge :tone="$ton" dot>{{ $libelle }}</x-ui.badge>
            </div>
            <p class="mt-1 text-sm text-slate-500">{{ $vente->created_at->locale('fr')->translatedFormat('l j F Y \à H:i') }}</p>
            @if ($vente->numero_provisoire)
                <p class="mt-0.5 font-mono text-sm text-slate-500">Hors ligne : {{ $vente->numero_provisoire }}</p>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.dropdown width="w-48">
                <x-slot:trigger>
                    <x-ui.button variant="secondary" icon="receipt">Imprimer</x-ui.button>
                </x-slot:trigger>
                <x-slot:content>
                    <a href="{{ route('ventes.imprimer', $vente) }}" target="_blank" rel="noopener" class="block rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Ticket simple</a>
                    <a href="{{ route('ventes.imprimer', ['vente' => $vente, 'type' => 'professionnelle']) }}" target="_blank" rel="noopener" class="block rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Facture pro</a>
                </x-slot:content>
            </x-ui.dropdown>
            @if ($peutGerer)
                <x-ui.button :href="route('ventes.edit', $vente)" variant="secondary" icon="settings">Modifier</x-ui.button>
                <x-ui.button variant="ghost" class="!text-red-600 hover:!bg-red-50" x-on:click="$dispatch('open-modal', 'supprimer-vente')">Supprimer</x-ui.button>
            @endif
        </div>
    </div>

    {{-- Vente hors ligne : à vérifier / vérifiée --}}
    @if ($vente->a_verifier)
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:p-5">
            <div class="flex items-start gap-3">
                <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-700"></i>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-amber-900">Vente à vérifier</p>
                    <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-amber-900">
                        @foreach ($vente->motifs_verification ?? [] as $motif)
                            <li>{{ $motif }}</li>
                        @endforeach
                    </ul>
                    @if ($peutGerer)
                        <form method="POST" action="{{ route('ventes.verifier', $vente) }}" class="mt-4">
                            @csrf
                            @method('PATCH')
                            <x-ui.button type="submit" icon="circle-check">Marquer comme vérifiée</x-ui.button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @elseif ($vente->verifiee_le)
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
            <i data-lucide="shield-check" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-700"></i>
            <div class="min-w-0">
                <p class="font-semibold">Vérifiée par {{ $vente->verificateur->name ?? '—' }} le {{ $vente->verifiee_le->format('d/m/Y H:i') }}</p>
                @if (!empty($vente->motifs_verification))
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($vente->motifs_verification as $motif)
                            <li>{{ $motif }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
        {{-- Articles --}}
        <div class="min-w-0 space-y-6">
            <x-ui.card title="Articles" :padding="false">
                <x-ui.table class="!rounded-none !border-0">
                    <x-slot:head>
                        <th>Produit</th>
                        <th class="!text-right">Qté</th>
                        <th class="hidden !text-right sm:table-cell">Prix unitaire</th>
                        <th class="!text-right">Sous-total</th>
                    </x-slot:head>
                    @foreach ($vente->venteDetails as $detail)
                        <tr>
                            <td>
                                <p class="font-semibold text-slate-900">{{ $detail->produit->nom ?? 'Produit supprimé' }}</p>
                                <p class="text-xs text-slate-500">{{ $detail->produit->categorie ?? '' }}</p>
                            </td>
                            <td class="text-right font-mono">{{ $detail->quantite }}</td>
                            <td class="hidden whitespace-nowrap text-right font-mono sm:table-cell">{{ Montant::format($detail->prix_unitaire) }}</td>
                            <td class="whitespace-nowrap text-right font-mono font-semibold text-slate-900">{{ Montant::format($detail->sous_total) }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
                <dl class="space-y-1.5 border-t border-slate-100 px-5 py-4 text-sm">
                    <div class="flex justify-between text-slate-500"><dt>Sous-total</dt><dd class="font-mono">{{ Montant::format($vente->total) }} FCFA</dd></div>
                    @if ($vente->remise > 0)
                        <div class="flex justify-between text-slate-500"><dt>Remise</dt><dd class="font-mono text-emerald-700">−{{ Montant::format($vente->remise) }} FCFA</dd></div>
                    @endif
                    <div class="flex items-baseline justify-between pt-1">
                        <dt class="font-semibold text-slate-900">Total</dt>
                        <dd class="font-mono text-2xl font-semibold tracking-tight text-slate-900">{{ Montant::format($vente->total_final) }} <span class="font-sans text-sm font-medium text-slate-500">FCFA</span></dd>
                    </div>
                </dl>
            </x-ui.card>

            @if ($vente->notes)
                <x-ui.card title="Notes">
                    <p class="whitespace-pre-line text-sm text-slate-700">{{ $vente->notes }}</p>
                </x-ui.card>
            @endif
        </div>

        {{-- Paiement et informations --}}
        <div class="space-y-6">
            <x-ui.card title="Paiement">
                <div class="flex items-baseline justify-between text-sm">
                    <span class="text-slate-500">Payé</span>
                    <span class="font-mono font-semibold text-slate-900">{{ Montant::format($paye) }} / {{ Montant::format($vente->total_final) }}</span>
                </div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                    <div @class(['h-full rounded-full', 'bg-emerald-500' => $reste <= 0, 'bg-amber-500' => $reste > 0]) style="width: {{ $progression }}%"></div>
                </div>
                @if ($reste > 0)
                    <p class="mt-3 flex items-baseline justify-between text-sm">
                        <span class="font-medium text-amber-800">Reste à payer</span>
                        <span class="font-mono text-lg font-semibold text-amber-800">{{ Montant::format($reste) }} FCFA</span>
                    </p>
                    <x-ui.button class="mt-4 w-full" icon="plus" x-on:click="$dispatch('open-modal', 'encaisser-paiement')">Encaisser un paiement</x-ui.button>
                @endif

                <div class="mt-5 border-t border-slate-100 pt-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        Paiements reçus @if ($modes->count() > 1)· mixte @endif
                    </p>
                    @forelse ($vente->paiements as $paiement)
                        <div class="flex items-center gap-3 border-b border-slate-100 py-2.5 last:border-0">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-slate-900">{{ LibellesVente::mode($paiement->mode_paiement) }}</p>
                                <p class="truncate text-xs text-slate-500" title="{{ $paiement->notes }}">{{ $paiement->created_at->format('d/m/Y H:i') }}@if ($paiement->notes) · {{ $paiement->notes }}@endif</p>
                            </div>
                            <span class="font-mono text-sm font-semibold text-slate-900">{{ Montant::format($paiement->montant) }}</span>
                            @if ($peutSupprimerPaiement)
                                <form method="POST" action="{{ route('paiements.destroy', $paiement) }}" onsubmit="return confirm('Supprimer ce paiement ?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="grid h-7 w-7 place-items-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Supprimer ce paiement">
                                        <i data-lucide="x" class="h-4 w-4"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="py-2 text-sm text-slate-500">Aucun paiement enregistré.</p>
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card title="Informations">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Client</dt><dd class="text-right font-medium text-slate-900">{{ $vente->client->nom_complet ?? 'Vente anonyme' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Vendeur</dt><dd class="text-right font-medium text-slate-900">{{ $vente->user->name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Boutique</dt><dd class="text-right font-medium text-slate-900">{{ $vente->boutique->nom ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Articles</dt><dd class="font-mono font-medium text-slate-900">{{ $vente->venteDetails->sum('quantite') }}</dd></div>
                </dl>
            </x-ui.card>
        </div>
    </div>

    {{-- Encaisser un paiement : rouverte automatiquement si le serveur a refusé le montant --}}
    @if ($reste > 0)
        <x-ui.modal name="encaisser-paiement" title="Encaisser un paiement" :show="$erreurPaiement">
            <div class="mb-4 grid grid-cols-3 gap-2 rounded-xl bg-slate-50 p-3 text-center">
                <div><p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total</p><p class="font-mono text-sm font-semibold">{{ Montant::format($vente->total_final) }}</p></div>
                <div><p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Payé</p><p class="font-mono text-sm font-semibold">{{ Montant::format($paye) }}</p></div>
                <div><p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Reste</p><p class="font-mono text-sm font-semibold text-amber-800">{{ Montant::format($reste) }}</p></div>
            </div>
            <form id="form-encaisser" method="POST" action="{{ route('paiements.store', $vente) }}" class="space-y-4"
                x-data="{ montant: @js(old('montant', '')), reste: @js($reste) }"
                x-on:submit="if (parseFloat(montant) > reste) { $event.preventDefault(); $refs.depassement.classList.remove('hidden'); }">
                @csrf
                <div>
                    <x-ui.input name="montant" type="number" step="0.01" min="0.01" label="Montant (FCFA)" x-model="montant" required />
                    <p x-ref="depassement" class="mt-1.5 hidden text-xs font-medium text-red-600">Le montant ne peut pas dépasser le reste à payer ({{ Montant::format($reste) }} FCFA).</p>
                    <button type="button" class="mt-1.5 text-xs font-semibold text-primary-700 hover:underline" x-on:click="montant = reste; $refs.depassement.classList.add('hidden')">Encaisser la totalité du reste</button>
                </div>
                <x-ui.select name="mode_paiement" label="Mode de paiement" required>
                    <option value="">Choisir…</option>
                    <option value="especes" @selected(old('mode_paiement') === 'especes')>Espèces</option>
                    <option value="mobile_money" @selected(old('mode_paiement') === 'mobile_money')>Mobile Money</option>
                    <option value="carte" @selected(old('mode_paiement') === 'carte')>Carte bancaire</option>
                </x-ui.select>
                <x-ui.textarea name="notes" label="Notes (optionnel)" :value="old('notes')" rows="2" />
                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'encaisser-paiement')">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="check">Enregistrer le paiement</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endif

    @if ($peutGerer)
        <x-ui.modal name="supprimer-vente" title="Supprimer la vente">
            <p class="text-sm text-slate-600">La vente <span class="font-mono font-semibold text-slate-900">{{ $vente->numero_vente }}</span> sera supprimée et le stock des produits sera restauré.</p>
            <form method="POST" action="{{ route('ventes.destroy', $vente) }}" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-vente')">Annuler</x-ui.button>
                <x-ui.button type="submit" variant="danger">Supprimer</x-ui.button>
            </form>
        </x-ui.modal>
    @endif
@endsection
