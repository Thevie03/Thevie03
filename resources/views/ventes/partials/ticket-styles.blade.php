<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Prévenir les coupures de texte */
        * {
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
        }

        /* S'assurer que tout reste dans les limites */
        html {
            width: 100%;
            overflow-x: hidden;
        }

        body {
            font-family: 'Arial', 'DejaVu Sans', sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #000;
            background: white;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            overflow-x: hidden;
        }

        .facture {
            width: 80mm;
            /* Largeur standard pour imprimante ticket 80mm */
            max-width: 80mm;
            min-width: 80mm;
            margin: 0 auto;
            padding: 2mm 3mm;
            background: white;
            box-sizing: border-box;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
            hyphens: auto;
            overflow: hidden;
            position: relative;
        }

        .header {
            text-align: center;
            border-bottom: 4px solid #000;
            padding-bottom: 14px;
            margin-bottom: 20px;
        }

        .logo {
            margin-bottom: 8px;
        }

        .logo img {
            max-width: 60mm;
            max-height: 30mm;
            object-fit: contain;
        }

        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: #000;
            margin-bottom: 5px;
            letter-spacing: 0.3px;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
            hyphens: auto;
            line-height: 1.2;
            max-width: 100%;
        }

        .boutique-info {
            font-size: 10px;
            color: #000;
            line-height: 1.3;
            font-weight: 600;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
            max-width: 100%;
        }

        .facture-info {
            display: block;
            margin-bottom: 12px;
            font-size: 10px;
            font-weight: 700;
            width: 100%;
            max-width: 100%;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
        }

        .facture-info>div {
            margin-bottom: 3px;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
            max-width: 100%;
        }

        .facture-info .label {
            font-weight: bold;
        }

        .client-info {
            margin-bottom: 12px;
            font-size: 10px;
            font-weight: 600;
            line-height: 1.4;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
            max-width: 100%;
        }

        .client-info>div {
            margin-bottom: 2px;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
            max-width: 100%;
        }

        .client-info .label {
            font-weight: bold;
        }

        .produits {
            margin-bottom: 10px;
        }

        .produit-row {
            display: block;
            width: 100%;
            margin-bottom: 5px;
            font-size: 10px;
            line-height: 1.4;
            font-weight: 500;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
        }

        .produit-ligne {
            display: flex;
            align-items: flex-start;
            width: 100%;
            margin-bottom: 2px;
        }

        .produit-nom {
            flex: 1 1 auto;
            min-width: 0;
            padding-right: 3px;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
            hyphens: auto;
            white-space: normal;
            line-height: 1.3;
            font-size: 10px;
        }

        .produit-quantite {
            flex: 0 0 22px;
            text-align: center;
            font-weight: 700;
            white-space: nowrap;
            font-size: 10px;
        }

        .produit-prix {
            flex: 0 0 38px;
            text-align: right;
            font-weight: 600;
            white-space: nowrap;
            padding-left: 2px;
            font-size: 10px;
        }

        .produit-total {
            flex: 0 0 42px;
            text-align: right;
            font-weight: bold;
            white-space: nowrap;
            padding-left: 2px;
            font-size: 10px;
        }

        .separator {
            border-top: 2px solid #000;
            margin: 12px 0;
        }

        .totaux {
            margin-bottom: 10px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 12px;
            font-weight: 600;
            width: 100%;
            max-width: 100%;
        }

        .total-final {
            font-weight: bold;
            font-size: 16px;
            border-top: 3px solid #000;
            padding-top: 8px;
            margin-top: 8px;
            letter-spacing: 1px;
        }

        .paiement {
            margin-bottom: 14px;
            font-size: 12px;
            font-weight: 700;
        }

        .paiement .label {
            font-weight: bold;
        }

        .footer {
            text-align: center;
            font-size: 9px;
            color: #000;
            border-top: 2px solid #000;
            padding-top: 12px;
            margin-top: 14px;
            line-height: 1.5;
            font-weight: 600;
        }

        .merci {
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            margin: 14px 0;
            letter-spacing: 1px;
        }

        @media print {
            @page {
                size: 80mm auto;
                margin: 0 auto;
                padding: 0;
            }

            html,
            body {
                width: 100%;
                margin: 0 auto;
                padding: 0;
                display: flex;
                justify-content: center;
            }

            * {
                box-sizing: border-box;
            }

            body {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                display: flex !important;
                justify-content: center !important;
                align-items: flex-start !important;
            }

            .facture {
                width: 80mm !important;
                max-width: 80mm !important;
                min-width: 80mm !important;
                margin: 0 auto !important;
                padding: 2mm 3mm !important;
                word-wrap: break-word !important;
                overflow-wrap: break-word !important;
                word-break: break-word !important;
                overflow: hidden !important;
            }

            * {
                max-width: 100% !important;
                box-sizing: border-box !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                word-wrap: break-word !important;
                overflow-wrap: break-word !important;
            }

            p,
            div,
            span,
            td,
            th {
                word-wrap: break-word !important;
                overflow-wrap: break-word !important;
                word-break: break-word !important;
            }

            .produit-row {
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            .produit-ligne {
                display: flex !important;
                width: 100% !important;
                max-width: 100% !important;
                flex-wrap: nowrap !important;
            }

            .produit-nom {
                flex: 1 1 auto !important;
                min-width: 0 !important;
                max-width: none !important;
            }

            .produit-quantite,
            .produit-prix,
            .produit-total {
                flex-shrink: 0 !important;
            }

            .no-print {
                display: none !important;
            }
        }

        .print-buttons {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }

        .print-buttons button {
            margin: 0 5px;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }

        .btn-print {
            background: #dc2626;
            color: white;
        }

        .btn-close {
            background: #6c757d;
            color: white;
        }
    </style>
