{{-- Ticket d'une vente hors ligne : rempli en JS (resources/js/hors-ligne/ticket.js, textContent uniquement)
     puis imprimé dans une iframe. Même présentation que ventes/facture.blade.php, sans logo (l'image
     peut ne pas être en cache hors connexion). --}}
@php
    // Chargée à part : les middlewares ne chargent qu'une partie des colonnes de auth()->user()->boutique
    // (boutique du vendeur : c'est elle qui recevra la vente hors ligne)
    $boutiqueTicket = auth()->user()?->boutique_id
        ? \App\Models\Boutique::select('id', 'nom', 'adresse', 'telephone', 'email')->find(auth()->user()->boutique_id)
        : null;
@endphp
<template id="ticket-hors-ligne"
    data-boutique-nom="{{ $boutiqueTicket?->nom }}"
    data-boutique-adresse="{{ $boutiqueTicket?->adresse }}"
    data-boutique-telephone="{{ $boutiqueTicket?->telephone }}"
    data-boutique-email="{{ $boutiqueTicket?->email }}">
    @include('ventes.partials.ticket-styles')
    <div class="facture">
        <div class="header">
            <div class="company-name" data-champ="boutique-nom">{{ $boutiqueTicket?->nom }}</div>
            <div class="boutique-info">
                <span data-champ="boutique-adresse">{{ $boutiqueTicket?->adresse }}</span><br>
                Tel: <span data-champ="boutique-telephone">{{ $boutiqueTicket?->telephone }}</span>
                <span data-bloc="boutique-email"><br>Email: <span data-champ="boutique-email">{{ $boutiqueTicket?->email }}</span></span>
            </div>
        </div>

        <div class="facture-info">
            <div><span class="label">Ticket:</span> <span data-champ="numero"></span></div>
            <div>Vente hors ligne — numéro définitif attribué à la synchronisation</div>
            <div><span class="label">Date:</span> <span data-champ="date"></span></div>
        </div>

        <div class="client-info">
            <div data-bloc="client"><span class="label">Client:</span> <span data-champ="client-nom"></span></div>
            <div data-bloc="client-telephone"><span class="label">Tél:</span> <span data-champ="client-telephone"></span></div>
            <div data-bloc="anonyme"><span class="label">Vente anonyme</span></div>
            <div><span class="label">Vendeur:</span> <span data-champ="vendeur"></span></div>
        </div>

        <div class="produits">
            <div class="produit-ligne"
                style="font-weight: bold; border-bottom: 3px solid #000; padding-bottom: 4px; margin-bottom: 4px; font-size: 10px;">
                <div class="produit-nom" style="white-space: normal;">Produit</div>
                <div class="produit-quantite">Qté</div>
                <div class="produit-prix">Prix</div>
                <div class="produit-total">Total</div>
            </div>
            <div class="produit-ligne" data-ligne>
                <div class="produit-nom" data-colonne="nom"></div>
                <div class="produit-quantite" data-colonne="quantite"></div>
                <div class="produit-prix" data-colonne="prix"></div>
                <div class="produit-total" data-colonne="total"></div>
            </div>
        </div>

        <div class="separator"></div>

        <div class="totaux">
            <div class="total-row">
                <span>Sous-total:</span>
                <span data-champ="sous-total"></span>
            </div>
            <div class="total-row" data-bloc="remise">
                <span>Remise:</span>
                <span data-champ="remise"></span>
            </div>
            <div class="total-row total-final">
                <span>TOTAL:</span>
                <span data-champ="total"></span>
            </div>
        </div>

        <div class="paiement-partiel" data-bloc="partiel"
            style="background: #fff3cd; border: 2px solid #ffc107; padding: 8px; margin: 10px 0; border-radius: 3px;">
            <div style="text-align: center; font-weight: bold; color: #856404; margin-bottom: 6px; font-size: 13px;">
                ⚠️ PAIEMENT PARTIEL
            </div>
            <div style="font-size: 11px; line-height: 1.5; font-weight: 600;">
                <div style="margin-bottom: 5px;"><strong>Payé:</strong> <span data-champ="paye"></span></div>
                <div style="margin-bottom: 5px;">
                    <strong>Reste:</strong> <span style="color: #dc2626; font-size: 13px; font-weight: bold;" data-champ="reste"></span>
                </div>
                <div style="margin-top: 10px; padding-top: 6px; border-top: 3px solid #ffc107; text-align: center; font-weight: bold; color: #dc2626; font-size: 12px;">
                    A payer: <span data-champ="reste"></span>
                </div>
            </div>
        </div>

        <div class="paiement">
            <div><span class="label">Mode de paiement:</span> <span data-champ="mode"></span></div>
        </div>

        <div class="notes" data-bloc="notes" style="margin-bottom: 15px; font-size: 11px; font-weight: 600;">
            <div><span class="label">Notes:</span> <span data-champ="notes"></span></div>
        </div>

        <div class="merci">
            Merci pour votre achat !
        </div>

        <div class="footer">
            <div>GestionCaisse - Système de gestion de caisse</div>
            <div>Ticket généré le <span data-champ="genere-le"></span></div>
            <div>Pour toute réclamation, conserver ce ticket</div>
            <div style="margin-top: 8px; font-size: 8px;">Protection de données personnelles</div>
        </div>
    </div>
</template>
