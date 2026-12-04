<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Vente;
use App\Models\VenteDetail;
use App\Models\Produit;
use App\Models\Caisse;
use App\Models\HistoriqueModificationVente;
use App\Models\PaiementVente;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VenteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        // Pour les propriétaires/employés, la boutique active est toujours leur propre boutique
        if (!$boutiqueId && ($user->isOwner() || $user->isEmploye())) {
            $boutiqueId = $user->boutique_id;
        }

        $applyCommonFilters = function ($query) use ($user, $boutiqueId, $request) {
            if ($user->isEmploye() || $user->isOwner()) {
                $query->where('boutique_id', $user->boutique_id);
            } elseif ($boutiqueId) {
                $query->where('boutique_id', $boutiqueId);
            }

            if ($request->filled('date_debut')) {
                $query->whereDate('created_at', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('created_at', '<=', $request->date_fin);
            }

            if ($request->filled('recherche')) {
                $search = trim($request->recherche);
                $query->where(function($subQuery) use ($search) {
                    $subQuery->where('numero_vente', 'like', "%{$search}%")
                        ->orWhere('numero_provisoire', 'like', "%{$search}%")
                        ->orWhereHas('client', function($clientQuery) use ($search) {
                            $clientQuery->where(function($q) use ($search) {
                                $q->where('nom', 'like', "%{$search}%")
                                  ->orWhere('prenom', 'like', "%{$search}%")
                                  ->orWhere('email', 'like', "%{$search}%")
                                  ->orWhere('telephone', 'like', "%{$search}%");
                            });
                        })
                        ->orWhereHas('user', function($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        })
                        ->orWhereHas('boutique', function($boutiqueQuery) use ($search) {
                            $boutiqueQuery->where('nom', 'like', "%{$search}%");
                        });
                });
            }
        };

        // Construire la requête
        $baseQuery = Vente::with(['user', 'boutique', 'client', 'venteDetails.produit', 'facture', 'paiements']);
        $applyCommonFilters($baseQuery);

        if ($request->filled('mode_paiement')) {
            $mode = $request->mode_paiement;
            $baseQuery->where(function ($query) use ($mode) {
                $query->whereHas('paiements', function ($paiementQuery) use ($mode) {
                    $paiementQuery->where('mode_paiement', $mode);
                })->orWhere(function ($subQuery) use ($mode) {
                    $subQuery->doesntHave('paiements')->where('mode_paiement', $mode);
                });
            });
        }

        // Nombre de ventes hors ligne à vérifier (indépendant du filtre « À vérifier » lui-même)
        $nbAVerifier = (clone $baseQuery)->where('a_verifier', true)->count();

        if ($request->boolean('a_verifier')) {
            $baseQuery->where('a_verifier', true);
        }

        // Optimisation : Select uniquement les colonnes nécessaires pour la liste
        $ventes = (clone $baseQuery)
            ->select('ventes.id', 'ventes.numero_vente', 'ventes.total_final', 'ventes.mode_paiement',
                     'ventes.statut_paiement', 'ventes.created_at', 'ventes.boutique_id', 'ventes.user_id',
                     'ventes.client_id', 'ventes.montant_paye', 'ventes.solde_restant', 'ventes.a_verifier')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        // Optimisation : Calculer toutes les statistiques en une seule requête au lieu de 5 clones
        $statsQuery = clone $baseQuery;
        $statsData = $statsQuery
            ->selectRaw('
                COUNT(*) as total_ventes,
                COALESCE(SUM(total_final), 0) as chiffre_affaires
            ')
            ->first();

        $paiementsStats = PaiementVente::select('mode_paiement', DB::raw('COALESCE(SUM(montant), 0) as total'))
            ->whereHas('vente', function ($query) use ($applyCommonFilters, $request) {
                $applyCommonFilters($query);

                if ($request->filled('mode_paiement')) {
                    $mode = $request->mode_paiement;
                    $query->where(function ($venteQuery) use ($mode) {
                        $venteQuery->whereHas('paiements', function ($paiementQuery) use ($mode) {
                            $paiementQuery->where('mode_paiement', $mode);
                        })->orWhere(function ($subQuery) use ($mode) {
                            $subQuery->doesntHave('paiements')->where('mode_paiement', $mode);
                        });
                    });
                }
            })
            ->groupBy('mode_paiement')
            ->pluck('total', 'mode_paiement');

        $stats = [
            'total_ventes' => $statsData->total_ventes ?? 0,
            'chiffre_affaires' => $statsData->chiffre_affaires ?? 0,
            'ventes_especes' => $paiementsStats['especes'] ?? 0,
            'ventes_mobile' => $paiementsStats['mobile_money'] ?? 0,
            'ventes_carte' => $paiementsStats['carte'] ?? 0,
        ];

        return view('ventes.index', compact('ventes', 'stats', 'nbAVerifier'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // La vue ventes.create n'existe pas : la création de vente se fait via l'interface POS
        if (!view()->exists('ventes.create')) {
            return redirect()->route('ventes.pos');
        }

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        // Récupérer les produits de la boutique active
        $query = Produit::where('actif', true);

        // Les propriétaires et employés ne voient que les produits de leur boutique
        if ($user->isEmploye() || $user->isOwner()) {
            $query->where('boutique_id', $user->boutique_id);
        } elseif ($boutiqueId) {
            $query->where('boutique_id', $boutiqueId);
        }

        $produits = $query->orderBy('nom')->get();

        // Vérifier si la caisse est ouverte
        $activeBoutiqueId = ($user->isEmploye() || $user->isOwner()) ? $user->boutique_id : $boutiqueId;
        $caisse = Caisse::where('boutique_id', $activeBoutiqueId)
            ->where('date', date('Y-m-d'))
            ->whereNull('solde_fermeture')
            ->first();

        return view('ventes.create', compact('produits', 'caisse'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        $boutiqueId = session('boutique_active');
        // Boutique de la vente (toujours la boutique de l'utilisateur sauf pour le super admin)
        $boutiqueVente = ($user->isEmploye() || $user->isOwner()) ? $user->boutique_id : $boutiqueId;

        if (!$boutiqueVente) {
            return back()->with('error', 'Veuillez sélectionner une boutique avant d\'enregistrer une vente.')->withInput();
        }

        // Identifiant du panier (point de vente) : un même panier n'est jamais enregistré deux fois,
        // ni par un second envoi du formulaire, ni par la file hors ligne
        $request->validate(['uuid_hors_ligne' => 'nullable|uuid']);
        $uuidPanier = $request->input('uuid_hors_ligne') ?: null;

        if ($uuidPanier && ($reponse = $this->reponseVenteDejaEnregistree($uuidPanier))) {
            return $reponse;
        }

        $request->validate([
            'produits' => 'required|array|min:1',
            'produits.*.id' => ['required', Rule::exists('produits', 'id')->where('boutique_id', $boutiqueVente)],
            'produits.*.quantite' => 'required|integer|min:1',
            'remise' => 'nullable|numeric|min:0',
            // SÉCURITÉ : le client doit appartenir à la boutique de la vente
            'client_id' => ['nullable', Rule::exists('clients', 'id')->where('boutique_id', $boutiqueVente)],
            'notes' => 'nullable|string|max:500',
            'paiements' => 'nullable|array|min:1',
            'paiements.*.mode' => 'required_with:paiements.*.montant|in:especes,mobile_money,carte',
            'paiements.*.montant' => 'nullable|numeric|min:0',
            'paiements.*.notes' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            // Calculer le total
            $total = 0;
            $produitsVendus = [];
            $produitsVerrouilles = [];
            $quantitesDemandees = [];

            foreach ($request->produits as $produitData) {
                $produitId = (int) $produitData['id'];

                // Verrouiller la ligne produit pour éviter la survente concurrente
                if (!isset($produitsVerrouilles[$produitId])) {
                    $produitsVerrouilles[$produitId] = Produit::where('boutique_id', $boutiqueVente)
                        ->lockForUpdate()
                        ->findOrFail($produitId);
                }
                $produit = $produitsVerrouilles[$produitId];

                // Cumuler les quantités si un même produit apparaît plusieurs fois
                $quantitesDemandees[$produitId] = ($quantitesDemandees[$produitId] ?? 0) + (int) $produitData['quantite'];

                // Vérifier le stock
                if ($produit->quantite_stock < $quantitesDemandees[$produitId]) {
                    throw new \DomainException("Stock insuffisant pour {$produit->nom}. Stock disponible: {$produit->quantite_stock}");
                }

                // Arrondir les calculs pour éviter les erreurs de précision float (FCFA = entiers)
                $sousTotal = round($produit->prix_vente * $produitData['quantite']);
                $total = round($total + $sousTotal);

                $produitsVendus[] = [
                    'produit' => $produit,
                    'quantite' => $produitData['quantite'],
                    'prix_unitaire' => round($produit->prix_vente), // Arrondir le prix unitaire
                    'sous_total' => $sousTotal
                ];
            }

            // Arrondir la remise et le total final
            $remise = round($request->remise ?? 0);

            // La remise ne peut pas dépasser le total de la vente
            if ($remise > $total) {
                throw new \DomainException('La remise ne peut pas dépasser le total de la vente (' . number_format($total, 0, ',', ' ') . ' FCFA).');
            }

            $totalFinal = round($total - $remise);

            $paiementsCollecte = collect($request->paiements ?? [])
                ->map(function ($paiement) {
                    return [
                        'mode' => $paiement['mode'] ?? null,
                        'montant' => isset($paiement['montant']) ? round((float) $paiement['montant']) : 0,
                        'notes' => $paiement['notes'] ?? null,
                    ];
                })
                ->filter(function ($paiement) {
                    return $paiement['mode'] !== null && $paiement['montant'] > 0;
                });

            $modeParDefaut = collect($request->paiements ?? [])->first()['mode'] ?? 'especes';

            if ($paiementsCollecte->isEmpty()) {
                $paiementsCollecte = collect([[
                    'mode' => $modeParDefaut,
                    'montant' => $totalFinal,
                    'notes' => 'Paiement initial',
                ]]);
            }

            $montantPaye = $paiementsCollecte->sum('montant');

            if ($montantPaye > $totalFinal) {
                DB::rollBack();
                return back()->with('error', 'Le total des paiements ne peut pas dépasser le montant de la facture (' . number_format($totalFinal, 0, ',', ' ') . ' FCFA).')->withInput();
            }

            $soldeRestant = max($totalFinal - $montantPaye, 0);
            $statutPaiement = $soldeRestant > 0 ? 'partiel' : 'complet';
            $modePrincipal = $paiementsCollecte->first()['mode'] ?? $modeParDefaut ?? 'especes';

            // Créer la vente
            $vente = Vente::create([
                'user_id' => $user->id,
                'boutique_id' => $boutiqueVente,
                'client_id' => $request->client_id,
                'total' => $total,
                'remise' => $remise,
                'total_final' => $totalFinal,
                'montant_paye' => $montantPaye,
                'solde_restant' => $soldeRestant,
                'statut_paiement' => $statutPaiement,
                'mode_paiement' => $modePrincipal,
                'numero_vente' => '', // Sera généré automatiquement par le modèle
                'notes' => $request->notes,
                'uuid_hors_ligne' => $uuidPanier,
            ]);

            // Enregistrer la traçabilité de tous les paiements saisis
            foreach ($paiementsCollecte as $index => $paiement) {
                if ($paiement['montant'] <= 0) {
                    continue;
                }

                PaiementVente::create([
                    'vente_id' => $vente->id,
                    'montant' => $paiement['montant'],
                    'mode_paiement' => $paiement['mode'],
                    'notes' => $paiement['notes'] ?? 'Paiement POS #' . ($index + 1),
                    'user_id' => $user->id,
                ]);
            }

            // Créer les détails de vente et mettre à jour le stock
            foreach ($produitsVendus as $produitVendu) {
                // Créer le détail de vente
                VenteDetail::create([
                    'vente_id' => $vente->id,
                    'produit_id' => $produitVendu['produit']->id,
                    'quantite' => $produitVendu['quantite'],
                    'prix_unitaire' => $produitVendu['prix_unitaire'],
                    'sous_total' => $produitVendu['sous_total'],
                ]);

                // Mettre à jour le stock
                $produitVendu['produit']->decrement('quantite_stock', $produitVendu['quantite']);

                // Créer un mouvement de stock
                $mouvement = $produitVendu['produit']->mouvementsStock()->create([
                    'type' => 'sortie',
                    'quantite' => $produitVendu['quantite'],
                    'motif' => 'Vente #' . $vente->numero_vente,
                    'user_id' => $user->id,
                    'boutique_id' => $vente->boutique_id
                ]);

                // Déclencher la notification
                NotificationService::notifierMouvementStock($mouvement, $produitVendu['produit'], $user);
            }

            DB::commit();

            $redirection = redirect()->route('ventes.show', $vente)
                ->with('success', 'Vente enregistrée avec succès !');

            // La page suivante efface le panier sauvegardé sur l'appareil (il n'est effacé qu'une fois la vente confirmée)
            return $uuidPanier ? $redirection->with('vente_uuid_enregistree', $uuidPanier) : $redirection;

        } catch (\DomainException $e) {
            // Erreur métier (stock insuffisant, remise invalide...) : message destiné à l'utilisateur
            DB::rollback();
            return back()->with('error', $e->getMessage())->withInput();
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollback();
            return back()->with('error', 'Un des produits sélectionnés est introuvable.')->withInput();
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollback();
            // Envoi concurrent du même panier : la contrainte d'unicité a joué, la vente existe déjà
            if ($uuidPanier && ($reponse = $this->reponseVenteDejaEnregistree($uuidPanier))) {
                return $reponse;
            }
            Log::error('Erreur lors de l\'enregistrement d\'une vente', ['exception' => $e]);
            return back()->with('error', 'Une erreur est survenue lors de l\'enregistrement de la vente.' . (config('app.debug') ? ' ' . $e->getMessage() : ''))->withInput();
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Erreur lors de l\'enregistrement d\'une vente', ['exception' => $e]);
            return back()->with('error', 'Une erreur est survenue lors de l\'enregistrement de la vente.' . (config('app.debug') ? ' ' . $e->getMessage() : ''))->withInput();
        }
    }

    /**
     * Réponse quand une vente porte déjà cet identifiant de panier : redirection vers elle pour son
     * vendeur, refus pour tout autre utilisateur (jamais d'accès à la vente d'un autre). Null sinon.
     */
    private function reponseVenteDejaEnregistree(string $uuid)
    {
        $existante = Vente::withoutGlobalScopes()->where('uuid_hors_ligne', $uuid)->first();

        if (!$existante) {
            return null;
        }

        if ((int) $existante->user_id !== (int) auth()->id()) {
            return back()->with('error', 'Cette vente ne peut pas être enregistrée : identifiant déjà utilisé.')->withInput();
        }

        return redirect()->route('ventes.show', $existante)
            ->with('info', 'Cette vente était déjà enregistrée.')
            ->with('vente_uuid_enregistree', $uuid);
    }

    /**
     * Display the specified resource.
     */
    public function show(Vente $vente)
    {
        $vente->load(['user', 'boutique', 'venteDetails.produit', 'paiements.user', 'verificateur']);

        // Initialiser les soldes s'ils n'existent pas encore
        if ($vente->montant_paye === null) {
            $vente->montant_paye = 0;
            $vente->solde_restant = $vente->total_final;
            $vente->statut_paiement = 'impaye';
            $vente->save();
        }

        return view('ventes.show', compact('vente'));
    }

    /**
     * Show the form for editing the specified resource (Admin seulement)
     */
    public function edit(Vente $vente)
    {
        // Vérifier que seul le super admin ou le propriétaire de la boutique peut modifier une vente
        $user = auth()->user();
        $this->autoriserGestionVente($vente, 'modifier');

        $vente->load(['venteDetails.produit', 'client', 'paiements']);
        
        // Récupérer les clients actifs de la boutique
        $clientsQuery = \App\Models\Client::where('actif', true);
        if ($user->isEmploye() || $user->isOwner()) {
            $clientsQuery->where('boutique_id', $user->boutique_id);
        } elseif ($vente->boutique_id) {
            $clientsQuery->where('boutique_id', $vente->boutique_id);
        }
        $clients = $clientsQuery->orderBy('nom')->get();

        return view('ventes.edit', compact('vente', 'clients'));
    }

    /**
     * Update the specified resource in storage (Admin ou propriétaire de boutique)
     */
    public function update(Request $request, Vente $vente)
    {
        // Vérifier que seul le super admin ou le propriétaire de la boutique peut modifier une vente
        $user = auth()->user();
        $this->autoriserGestionVente($vente, 'modifier');

        $request->validate([
            // SÉCURITÉ : le client doit appartenir à la boutique de la vente
            'client_id' => ['nullable', Rule::exists('clients', 'id')->where('boutique_id', $vente->boutique_id)],
            'remise' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
            'mode_paiement' => 'required|in:especes,mobile_money,carte',
            'statut_paiement' => 'required|in:complet,partiel,impaye',
            'details' => 'required|array|min:1',
            'details.*.id' => 'required|exists:vente_details,id',
            'details.*.produit_id' => 'required|exists:produits,id',
            'details.*.quantite' => 'required|integer|min:1',
            'details.*.prix_unitaire' => 'required|numeric|min:0',
            'details.*.sous_total' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            // Sauvegarder les données avant modification pour l'historique
            $vente->load(['venteDetails.produit', 'client']);
            $donneesAvant = [
                'client_id' => $vente->client_id,
                'client_nom' => $vente->client ? $vente->client->nom_complet : 'Anonyme',
                'remise' => $vente->remise,
                'total' => $vente->total,
                'total_final' => $vente->total_final,
                'mode_paiement' => $vente->mode_paiement,
                'statut_paiement' => $vente->statut_paiement,
                'notes' => $vente->notes,
                'produits' => $vente->venteDetails->map(function($detail) {
                    return [
                        'produit_id' => $detail->produit_id,
                        'produit_nom' => $detail->produit->nom,
                        'quantite' => $detail->quantite,
                        'prix_unitaire' => $detail->prix_unitaire,
                        'sous_total' => $detail->sous_total,
                    ];
                })->toArray(),
            ];

            $totalSansRemise = 0;
            $produitsModifies = [];
            $detailsTraites = [];

            // Mettre à jour chaque détail de vente
            foreach ($request->details as $detailData) {
                $detail = VenteDetail::lockForUpdate()->findOrFail($detailData['id']);

                // Vérifier que le détail appartient à cette vente
                if ((int) $detail->vente_id !== (int) $vente->id) {
                    throw new \DomainException('Détail de vente non autorisé.');
                }

                // Un même détail ne doit être traité qu'une seule fois (sinon le stock serait faussé)
                if (isset($detailsTraites[$detail->id])) {
                    throw new \DomainException('Détail de vente en double.');
                }
                $detailsTraites[$detail->id] = true;

                // SÉCURITÉ : le produit est celui du détail (on ignore le produit_id envoyé par le formulaire)
                // et la ligne est verrouillée pour éviter la survente concurrente
                $produit = Produit::withoutGlobalScope('tenant')
                    ->where('boutique_id', $vente->boutique_id)
                    ->lockForUpdate()
                    ->find($detail->produit_id);

                if (!$produit) {
                    throw new \DomainException('Le produit associé à une ligne de la vente est introuvable.');
                }

                $ancienneQuantite = $detail->quantite;
                $nouvelleQuantite = (int) $detailData['quantite'];
                // Arrondir le prix pour éviter les erreurs de précision float (FCFA = entiers)
                $nouveauPrix = round((float) $detailData['prix_unitaire']);
                $nouveauSousTotal = round($nouvelleQuantite * $nouveauPrix);

                // Calculer le stock disponible (stock actuel + ancienne quantité)
                $stockDisponible = $produit->quantite_stock + $ancienneQuantite;

                // Vérifier que le stock est suffisant pour la nouvelle quantité
                if ($stockDisponible < $nouvelleQuantite) {
                    throw new \DomainException("Stock insuffisant pour {$produit->nom}. Stock disponible: {$stockDisponible}, Quantité demandée: {$nouvelleQuantite}");
                }

                // Restaurer l'ancienne quantité dans le stock
                $produit->increment('quantite_stock', $ancienneQuantite);

                // Soustraire la nouvelle quantité du stock
                $produit->decrement('quantite_stock', $nouvelleQuantite);

                // Calculer la différence de quantité pour le mouvement de stock
                $differenceQuantite = $nouvelleQuantite - $ancienneQuantite;

                // Créer un mouvement de stock si la quantité a changé
                if ($differenceQuantite != 0) {
                    $produit->mouvementsStock()->create([
                        'type' => $differenceQuantite > 0 ? 'sortie' : 'ajustement',
                        'quantite' => abs($differenceQuantite),
                        'motif' => $differenceQuantite > 0
                            ? 'Modification vente #' . $vente->numero_vente . ' - Augmentation quantité'
                            : 'Modification vente #' . $vente->numero_vente . ' - Réduction quantité',
                        'user_id' => $user->id,
                        'boutique_id' => $vente->boutique_id
                    ]);
                }

                // Enregistrer les changements pour l'historique
                if ($ancienneQuantite != $nouvelleQuantite || $detail->prix_unitaire != $nouveauPrix) {
                    $produitsModifies[] = [
                        'produit_id' => $produit->id,
                        'produit_nom' => $produit->nom,
                        'ancienne_quantite' => $ancienneQuantite,
                        'nouvelle_quantite' => $nouvelleQuantite,
                        'ancien_prix' => $detail->prix_unitaire,
                        'nouveau_prix' => $nouveauPrix,
                        'ancien_sous_total' => $detail->sous_total,
                        'nouveau_sous_total' => $nouveauSousTotal,
                    ];
                }

                // Mettre à jour le détail
                $detail->update([
                    'quantite' => $nouvelleQuantite,
                    'prix_unitaire' => $nouveauPrix,
                    'sous_total' => $nouveauSousTotal,
                ]);

                // Arrondir le total à chaque ajout pour éviter les erreurs de précision
                $totalSansRemise = round($totalSansRemise + $nouveauSousTotal);
            }

            // Le total doit inclure toutes les lignes de la vente (y compris celles non envoyées par le formulaire)
            $totalSansRemise = round((float) $vente->venteDetails()->sum('sous_total'));

            // Calculer le nouveau total final (arrondir la remise et le total final)
            $remise = round($request->remise ?? 0);

            // La remise ne peut pas dépasser le total de la vente
            if ($remise > $totalSansRemise) {
                throw new \DomainException('La remise ne peut pas dépasser le total de la vente (' . number_format($totalSansRemise, 0, ',', ' ') . ' FCFA).');
            }

            $nouveauTotalFinal = round($totalSansRemise - $remise);

            // Sauvegarder les données après modification pour l'historique
            $donneesApres = [
                'client_id' => $request->client_id,
                'client_nom' => $request->client_id ? \App\Models\Client::find($request->client_id)?->nom_complet : 'Anonyme',
                'remise' => $remise,
                'total' => $totalSansRemise,
                'total_final' => $nouveauTotalFinal,
                'mode_paiement' => $request->mode_paiement,
                'statut_paiement' => $request->statut_paiement,
                'notes' => $request->notes,
            ];

            // Construire la description des changements
            $changements = [];
            if ($donneesAvant['client_id'] != $request->client_id) {
                $changements[] = "Client modifié";
            }
            if ($donneesAvant['remise'] != $remise) {
                $changements[] = "Remise modifiée : " . number_format($donneesAvant['remise'], 0, ',', ' ') . " → " . number_format($remise, 0, ',', ' ') . " FCFA";
            }
            if ($donneesAvant['mode_paiement'] != $request->mode_paiement) {
                $changements[] = "Mode de paiement modifié : " . $donneesAvant['mode_paiement'] . " → " . $request->mode_paiement;
            }
            if ($donneesAvant['statut_paiement'] != $request->statut_paiement) {
                $changements[] = "Statut de paiement modifié : " . $donneesAvant['statut_paiement'] . " → " . $request->statut_paiement;
            }
            if ($donneesAvant['total_final'] != $nouveauTotalFinal) {
                $changements[] = "Total modifié : " . number_format($donneesAvant['total_final'], 0, ',', ' ') . " → " . number_format($nouveauTotalFinal, 0, ',', ' ') . " FCFA";
            }
            if (count($produitsModifies) > 0) {
                $changements[] = count($produitsModifies) . " produit(s) modifié(s)";
            }

            // Mettre à jour la vente
            $vente->update([
                'client_id' => $request->client_id,
                'remise' => $remise,
                'total' => $totalSansRemise,
                'total_final' => $nouveauTotalFinal,
                'mode_paiement' => $request->mode_paiement,
                'statut_paiement' => $request->statut_paiement,
                'notes' => $request->notes,
            ]);

            // Recalculer le solde restant selon le statut de paiement
            $montantTotalPaye = $vente->paiements()->sum('montant');

            if ($request->statut_paiement === 'complet') {
                $vente->montant_paye = $nouveauTotalFinal;
                $vente->solde_restant = 0;
            } elseif ($request->statut_paiement === 'partiel') {
                // Conserver les paiements existants ou utiliser le montant payé actuel
                $vente->montant_paye = $montantTotalPaye > 0 ? $montantTotalPaye : ($nouveauTotalFinal / 2);
                // Le solde restant ne peut pas être négatif
                $vente->solde_restant = max($nouveauTotalFinal - $vente->montant_paye, 0);
            } else {
                // impaye
                $vente->montant_paye = 0;
                $vente->solde_restant = $nouveauTotalFinal;
            }

            $vente->save();

            // Enregistrer dans l'historique
            HistoriqueModificationVente::create([
                'type_action' => 'modification',
                'vente_id' => $vente->id,
                'numero_vente' => $vente->numero_vente,
                'user_id' => $user->id,
                'boutique_id' => $vente->boutique_id,
                'donnees_avant' => $donneesAvant,
                'donnees_apres' => $donneesApres,
                'changements' => implode(' | ', $changements),
                'produits_modifies' => $produitsModifies,
            ]);

            DB::commit();

            return redirect()->route('ventes.show', $vente)
                ->with('success', 'Vente modifiée avec succès.');
        } catch (\DomainException $e) {
            DB::rollback();
            return back()->with('error', 'Erreur lors de la modification : ' . $e->getMessage())->withInput();
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Erreur lors de la modification d\'une vente', ['vente_id' => $vente->id, 'exception' => $e]);
            return back()->with('error', 'Erreur lors de la modification de la vente.' . (config('app.debug') ? ' ' . $e->getMessage() : ''))->withInput();
        }
    }

    /**
     * Remove the specified resource from storage (Admin ou propriétaire de boutique)
     */
    public function destroy($id)
    {
        // Récupérer la vente avec vérification d'existence
        $vente = Vente::findOrFail($id);

        // Vérifier que seul le super admin ou le propriétaire de la boutique peut supprimer une vente
        $user = auth()->user();
        $this->autoriserGestionVente($vente, 'supprimer');

        DB::beginTransaction();
        try {
            // Verrouiller la vente pour éviter une double suppression concurrente (double restauration du stock)
            $vente = Vente::withoutGlobalScope('tenant')->lockForUpdate()->findOrFail($vente->id);

            // Sauvegarder les données avant suppression pour l'historique
            $vente->load(['venteDetails.produit', 'client', 'boutique']);
            $donneesAvant = [
                'client_id' => $vente->client_id,
                'client_nom' => $vente->client ? $vente->client->nom_complet : 'Anonyme',
                'remise' => $vente->remise,
                'total' => $vente->total,
                'total_final' => $vente->total_final,
                'mode_paiement' => $vente->mode_paiement,
                'statut_paiement' => $vente->statut_paiement,
                'notes' => $vente->notes,
                'montant_paye' => $vente->montant_paye,
                'solde_restant' => $vente->solde_restant,
                'produits' => $vente->venteDetails->map(function($detail) {
                    return [
                        'produit_id' => $detail->produit_id,
                        'produit_nom' => $detail->produit->nom,
                        'quantite' => $detail->quantite,
                        'prix_unitaire' => $detail->prix_unitaire,
                        'sous_total' => $detail->sous_total,
                    ];
                })->toArray(),
            ];

            $numeroVente = $vente->numero_vente;
            $boutiqueId = $vente->boutique_id;

            // Restaurer le stock des produits vendus
            foreach ($vente->venteDetails as $detail) {
                $produit = $detail->produit;
                if ($produit) {
                    // Restaurer le stock
                    $produit->increment('quantite_stock', $detail->quantite);

                    // Créer un mouvement de stock de type ajustement pour la restauration
                    $produit->mouvementsStock()->create([
                        'type' => 'ajustement',
                        'quantite' => $detail->quantite,
                        'motif' => 'Restauration stock - Suppression vente #' . $vente->numero_vente,
                        'user_id' => $user->id,
                        'boutique_id' => $vente->boutique_id
                    ]);
                }
            }

            // Supprimer la facture associée si elle existe
            if ($vente->facture) {
                $vente->facture->delete();
            }

            // Supprimer les paiements
            $vente->paiements()->delete();

            // Supprimer les détails de vente
            $vente->details()->delete();

            // Supprimer la vente
            $vente->delete();

            // Enregistrer dans l'historique AVANT le commit
            HistoriqueModificationVente::create([
                'type_action' => 'suppression',
                'vente_id' => null, // La vente n'existe plus
                'numero_vente' => $numeroVente,
                'user_id' => $user->id,
                'boutique_id' => $boutiqueId,
                'donnees_avant' => $donneesAvant,
                'donnees_apres' => null,
                'changements' => 'Vente supprimée. Stock des produits restauré.',
                'produits_modifies' => $donneesAvant['produits'],
            ]);

            DB::commit();

            return redirect()->route('ventes.index')
                ->with('success', 'Vente supprimée avec succès. Le stock des produits a été restauré.');
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Erreur lors de la suppression d\'une vente', ['vente_id' => $id, 'exception' => $e]);
            return redirect()->route('ventes.index')
                ->with('error', 'Erreur lors de la suppression de la vente.' . (config('app.debug') ? ' ' . $e->getMessage() : ''));
        }
    }

    /**
     * Marquer une vente hors ligne comme vérifiée (propriétaire de la boutique ou super admin).
     */
    public function verifier(Vente $vente)
    {
        $this->autoriserGestionVente($vente, 'vérifier');

        // Double clic, deux onglets… : la première vérification (auteur, date) est conservée
        if (!$vente->a_verifier) {
            return redirect()->route('ventes.show', $vente)->with('info', 'Cette vente est déjà vérifiée.');
        }

        $vente->update([
            'a_verifier' => false,
            'verifiee_par' => auth()->id(),
            'verifiee_le' => now(),
        ]);

        return redirect()->route('ventes.show', $vente)->with('success', 'Vente marquée comme vérifiée.');
    }

    /**
     * Vérifier que l'utilisateur peut modifier/supprimer la vente :
     * super admin, ou propriétaire de la boutique de la vente
     */
    private function autoriserGestionVente(Vente $vente, string $action): void
    {
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return;
        }

        if (!$user->isOwner()) {
            abort(403, "Accès non autorisé. Seuls les propriétaires de boutique peuvent {$action} une vente.");
        }

        if ((int) $vente->boutique_id !== (int) $user->boutique_id) {
            abort(403, "Vous ne pouvez {$action} que les ventes de votre boutique.");
        }
    }

    /**
     * Interface POS (Point of Sale)
     */
    public function pos()
    {
        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        // Récupérer les produits de la boutique active
        $query = Produit::where('actif', true)->where('quantite_stock', '>', 0);

        // Les propriétaires et employés ne voient que les produits de leur boutique
        if ($user->isEmploye() || $user->isOwner()) {
            $query->where('boutique_id', $user->boutique_id);
        } elseif ($boutiqueId) {
            $query->where('boutique_id', $boutiqueId);
        }

        $produits = $query->orderBy('nom')->get();

        // Codes-barres des produits non vendables (rupture / désactivés) : un scan doit l'expliquer
        // au lieu de proposer de créer un produit qui existe déjà
        $boutiqueProduits = ($user->isEmploye() || $user->isOwner()) ? $user->boutique_id : $boutiqueId;
        $codesIndisponibles = Produit::whereNotNull('code_produit')
            ->where(fn ($q) => $q->where('actif', false)->orWhere('quantite_stock', '<=', 0))
            ->when($boutiqueProduits, fn ($q) => $q->where('boutique_id', $boutiqueProduits))
            ->get(['nom', 'code_produit', 'actif'])
            ->mapWithKeys(fn ($p) => [mb_strtolower($p->code_produit) => $p->nom . ($p->actif ? ' est en rupture de stock.' : ' est désactivé.')]);

        // Récupérer les clients actifs de la boutique
        $clientsQuery = \App\Models\Client::where('actif', true);
        if ($user->isEmploye() || $user->isOwner()) {
            $clientsQuery->where('boutique_id', $user->boutique_id);
        } elseif ($boutiqueId) {
            $clientsQuery->where('boutique_id', $boutiqueId);
        }
        $clients = $clientsQuery->orderBy('prenom')->orderBy('nom')->get();

        // Vérifier si la caisse est ouverte
        $activeBoutiqueId = ($user->isEmploye() || $user->isOwner()) ? $user->boutique_id : $boutiqueId;
        $caisse = Caisse::where('boutique_id', $activeBoutiqueId)
            ->where('date', date('Y-m-d'))
            ->whereNull('solde_fermeture')
            ->first();

        return view('ventes.pos', compact('produits', 'clients', 'caisse', 'codesIndisponibles'));
    }

    /**
     * Imprimer une facture
     */
    public function imprimer(Vente $vente, Request $request)
    {
        // Charger la boutique avec theme_color explicitement
        $vente->load(['user', 'boutique:id,nom,theme_color,logo,adresse,telephone,email', 'client', 'venteDetails.produit']);
        
        // S'assurer que theme_color est chargé
        if ($vente->boutique && !isset($vente->boutique->theme_color)) {
            $vente->boutique = \App\Models\Boutique::select('id', 'nom', 'theme_color', 'logo', 'adresse', 'telephone', 'email')->find($vente->boutique_id);
        }

        // Déterminer le type de facture selon le paramètre
        $type = $request->get('type', 'simple');

        if ($type === 'professionnelle') {
            return view('ventes.facture-professionnelle', compact('vente'));
        }

        return view('ventes.facture', compact('vente'));
    }
}
