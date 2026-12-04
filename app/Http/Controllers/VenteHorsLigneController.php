<?php

namespace App\Http\Controllers;

use App\Exceptions\VenteHorsLigneRefusee;
use App\Services\VenteHorsLigneService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VenteHorsLigneController extends Controller
{
    public function store(Request $request, VenteHorsLigneService $service): JsonResponse
    {
        $donnees = $request->validate([
            'uuid' => 'required|uuid',
            'numero_provisoire' => 'required|string|max:20',
            'vendu_le' => 'required|date',
            'vendeur_id' => 'required|integer',
            'client_id' => 'nullable|integer',
            'remise' => 'nullable|integer|min:0',
            'notes' => 'nullable|string|max:500',
            'lignes' => 'required|array|min:1',
            'lignes.*.produit_id' => 'required|integer',
            'lignes.*.nom' => 'required|string|max:255',
            'lignes.*.prix_unitaire' => 'required|integer|min:0',
            'lignes.*.quantite' => 'required|integer|min:1',
            'paiements' => 'array',
            'paiements.*.mode' => 'in:especes,mobile_money,carte',
            'paiements.*.montant' => 'integer|min:0',
        ]);

        if ((int) $donnees['vendeur_id'] !== (int) $request->user()->id) {
            return response()->json(['message' => 'Cette vente a été saisie par un autre utilisateur.'], 403);
        }

        try {
            $vente = $service->enregistrer($request->user(), $donnees);
        } catch (VenteHorsLigneRefusee $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json([
            'uuid' => $vente->uuid_hors_ligne,
            'numero_vente' => $vente->numero_vente,
            'a_verifier' => (bool) $vente->a_verifier,
        ]);
    }

    public function jeton(Request $request): JsonResponse
    {
        return response()->json([
            'jeton' => csrf_token(),
            'utilisateur_id' => $request->user()->id,
        ]);
    }
}
