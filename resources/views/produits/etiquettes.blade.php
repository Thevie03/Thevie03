@php
    use App\Support\CodeBarre;
    use App\Support\Montant;

    $format = CodeBarre::format($produit->code_produit);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    @section('title', 'Étiquettes · ' . $produit->nom)
    @include('layouts.tw.partials.head')
    <style>
        @page { size: A4; margin: 8mm; }
        @media print {
            .etiquette { break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-slate-100 font-sans text-slate-900 antialiased print:bg-white">
    {{-- Barre d'outils (non imprimée) --}}
    <div class="sticky top-0 z-10 border-b border-slate-200 bg-white/95 backdrop-blur print:hidden">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-slate-900">Étiquettes code-barres · {{ $produit->nom }}</p>
                <p class="font-mono text-xs text-slate-500">{{ $produit->code_produit }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('produits.etiquettes', $produit) }}" class="flex items-center gap-2">
                    <label for="quantite" class="text-sm text-slate-600">Nombre</label>
                    <input type="number" id="quantite" name="quantite" min="1" max="200" value="{{ $quantite }}"
                        class="w-20 rounded-xl border-slate-300 py-2 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100">
                    <x-ui.button type="submit" variant="secondary" icon="refresh-cw">Mettre à jour</x-ui.button>
                </form>
                <x-ui.button :href="route('produits.show', $produit)" variant="secondary" icon="arrow-left">Retour</x-ui.button>
                <x-ui.button icon="printer" onclick="window.print()">Imprimer</x-ui.button>
            </div>
        </div>
    </div>

    <main class="mx-auto max-w-5xl p-4 print:max-w-none print:p-0">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 print:grid-cols-3 print:gap-2">
            @for ($i = 0; $i < $quantite; $i++)
                <div class="etiquette flex flex-col items-center rounded-lg border border-dashed border-slate-300 bg-white px-2 py-2 text-center print:rounded-none">
                    <p class="w-full truncate text-xs font-semibold">{{ $produit->nom }}</p>
                    <svg class="h-auto w-full max-w-[220px]" data-code-barre="{{ $produit->code_produit }}" data-format="{{ $format }}"
                        data-hauteur="48" data-largeur="1.6" data-taille-police="12" role="img" aria-label="Code-barres {{ $produit->code_produit }}"></svg>
                    <p class="font-mono text-sm font-bold">{{ Montant::format($produit->prix_vente) }} FCFA</p>
                </div>
            @endfor
        </div>
    </main>
</body>
</html>
