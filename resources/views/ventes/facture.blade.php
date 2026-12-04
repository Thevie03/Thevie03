<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture {{ $vente->numero_vente }}</title>
    <!--
        TICKET CAISSE OPTIMISÉ POUR IMPRIMANTE 80mm
        Format standard pour imprimantes thermiques de tickets
        Optimisé pour : XPRINTER XP Q200
        Compatible avec : Epson TM-T20, Star TSP, Bixolon SRP, etc.
        Largeur papier : 80mm (standard)
    -->
    @include('ventes.partials.ticket-styles')
</head>

<body>
    <div class="no-print print-buttons">
        <button class="btn-print" onclick="window.print()">
            <i class="fas fa-print"></i> Imprimer
        </button>
        <button class="btn-close" onclick="window.close()">
            <i class="fas fa-times"></i> Fermer
        </button>
    </div>

    <div class="facture">
        <!-- En-tête -->
        <div class="header">
            @if ($vente->boutique->logo)
                <div class="logo">
                    <img src="{{ $vente->boutique->logo }}" alt="{{ $vente->boutique->nom }}" />
                </div>
            @endif
            <div class="company-name">{{ $vente->boutique->nom }}</div>
            <div class="boutique-info">
                {{ $vente->boutique->adresse }}<br>
                Tel: {{ $vente->boutique->telephone }}
                @if ($vente->boutique->email)
                    <br>Email: {{ $vente->boutique->email }}
                @endif
            </div>
        </div>

        <!-- Informations de la facture -->
        <div class="facture-info">
            <div><span class="label">Facture:</span> {{ $vente->numero_vente }}</div>
            <div><span class="label">Date:</span> {{ $vente->created_at->format('d/m/Y H:i') }}</div>
        </div>

        <!-- Informations client et vendeur -->
        <div class="client-info">
            @if ($vente->client)
                <div><span class="label">Client:</span> {{ $vente->client->nom_complet }}</div>
                @if ($vente->client->telephone)
                    <div><span class="label">Tél:</span> {{ $vente->client->telephone }}</div>
                @endif
            @else
                <div><span class="label">Vente anonyme</span></div>
            @endif
            <div><span class="label">Vendeur:</span> {{ $vente->user->name }}</div>
        </div>

        <!-- Produits -->
        <div class="produits">
            <div class="produit-ligne"
                style="font-weight: bold; border-bottom: 3px solid #000; padding-bottom: 4px; margin-bottom: 4px; font-size: 10px;">
                <div class="produit-nom" style="white-space: normal;">Produit</div>
                <div class="produit-quantite">Qté</div>
                <div class="produit-prix">Prix</div>
                <div class="produit-total">Total</div>
            </div>

            @foreach ($vente->venteDetails as $detail)
                <div class="produit-ligne">
                    <div class="produit-nom">{{ $detail->produit->nom }}</div>
                    <div class="produit-quantite">{{ $detail->quantite }}</div>
                    <div class="produit-prix">{{ number_format($detail->prix_unitaire, 0, ',', ' ') }}</div>
                    <div class="produit-total">{{ number_format($detail->sous_total, 0, ',', ' ') }}</div>
                </div>
            @endforeach
        </div>

        <div class="separator"></div>

        <!-- Totaux -->
        <div class="totaux">
            <div class="total-row">
                <span>Sous-total:</span>
                <span>{{ number_format($vente->total, 0, ',', ' ') }} FCFA</span>
            </div>

            @if ($vente->remise > 0)
                <div class="total-row">
                    <span>Remise:</span>
                    <span>-{{ number_format($vente->remise, 0, ',', ' ') }} FCFA</span>
                </div>
            @endif

            <div class="total-row total-final">
                <span>TOTAL:</span>
                <span>{{ number_format($vente->total_final, 0, ',', ' ') }} FCFA</span>
            </div>
        </div>

        @if ($vente->statut_paiement == 'partiel' && $vente->solde_restant > 0)
            <!-- Section paiement partiel -->
            <div class="paiement-partiel"
                style="background: #fff3cd; border: 2px solid #ffc107; padding: 8px; margin: 10px 0; border-radius: 3px;">
                <div
                    style="text-align: center; font-weight: bold; color: #856404; margin-bottom: 6px; font-size: 13px;">
                    ⚠️ PAIEMENT PARTIEL
                </div>
                <div style="font-size: 11px; line-height: 1.5; font-weight: 600;">
                    <div style="margin-bottom: 5px;">
                        <strong>Payé:</strong> {{ number_format($vente->montant_paye, 0, ',', ' ') }} FCFA
                    </div>
                    <div style="margin-bottom: 5px;">
                        <strong>Reste:</strong> <span style="color: #dc2626; font-size: 13px; font-weight: bold;">
                            {{ number_format($vente->solde_restant, 0, ',', ' ') }} FCFA</span>
                    </div>
                    <div
                        style="margin-top: 10px; padding-top: 6px; border-top: 3px solid #ffc107; text-align: center; font-weight: bold; color: #dc2626; font-size: 12px;">
                        A payer: {{ number_format($vente->solde_restant, 0, ',', ' ') }} FCFA
                    </div>
                </div>
            </div>
        @endif

        <!-- Mode de paiement -->
        <div class="paiement">
            <div><span class="label">Mode de paiement:</span>
                @switch($vente->mode_paiement)
                    @case('especes')
                        Espèces
                    @break

                    @case('mobile_money')
                        Mobile Money
                    @break

                    @case('carte')
                        Carte bancaire
                    @break
                @endswitch
            </div>
        </div>

        @if ($vente->notes)
            <div class="notes" style="margin-bottom: 15px; font-size: 11px; font-weight: 600;">
                <div><span class="label">Notes:</span> {{ $vente->notes }}</div>
            </div>
        @endif

        <!-- Message de remerciement -->
        <div class="merci">
            Merci pour votre achat !
        </div>

        <!-- Pied de page -->
        <div class="footer">
            <div>GestionCaisse - Système de gestion de caisse</div>
            <div>Facture générée le {{ now()->format('d/m/Y à H:i:s') }}</div>
            <div>Pour toute réclamation, conserver cette facture</div>
            <div style="margin-top: 8px; font-size: 8px;">Protection de données personnelles</div>
        </div>
    </div>

    <!-- Script pour l'impression automatique -->
    <script>
        // Impression automatique au chargement de la page
        window.onload = function() {
            // Attendre un peu pour que la page se charge complètement
            setTimeout(function() {
                window.print();
            }, 500);
        };

        // Gérer la fermeture après impression
        window.onafterprint = function() {
            // Optionnel : fermer la fenêtre après impression
            // window.close();
        };
    </script>
</body>

</html>
