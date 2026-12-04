{{--
    Champs communs aux formulaires de création et de modification d'un produit.
    Paramètres : $produit (null en création), $categories, $boutiques, $user, $boutiqueId (création), $fournisseurs (création)
--}}
@php
    $produit = $produit ?? null;
    $categorieChoisie = old('categorie', $produit?->categorie);
    $boutiqueCourante = $produit ? $produit->boutique_id : ($boutiqueId ?? null);
    $champ = 'block w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-100';
@endphp

<div class="space-y-5">
    <div class="grid gap-4 sm:grid-cols-2">
        <x-ui.input name="nom" label="Nom du produit *" :value="old('nom', $produit?->nom)" required />

        <div>
            <x-ui.select name="categorie" label="Catégorie *" data-selected="{{ $categorieChoisie }}" required>
                <option value="">Sélectionnez une catégorie</option>
                @foreach ($categories ?? [] as $category)
                    @php $nomCategorie = data_get($category, 'nom'); @endphp
                    <option value="{{ $nomCategorie }}" @selected((string) $categorieChoisie === (string) $nomCategorie)>{{ $nomCategorie }}</option>
                @endforeach
            </x-ui.select>
            <p class="mt-1.5 text-xs text-slate-500" id="categories-info">
                @if ($produit)
                    Sélectionnez la catégorie associée à ce produit pour la boutique choisie.
                @else
                    Choisissez la catégorie qui correspond le mieux à votre produit.
                    <a href="{{ route('categories.create') }}" class="font-medium text-primary-700 hover:underline">Créer une nouvelle catégorie</a>
                @endif
            </p>
        </div>
    </div>

    <x-ui.textarea name="description" label="Description" :value="old('description', $produit?->description)" />

    {{-- Code-barres : généré automatiquement (EAN-13 interne) ; peut être remplacé en scannant le code fabricant.
         La touche Entrée envoyée par la douchette ne doit pas soumettre le formulaire. --}}
    <div>
        <x-ui.label for="code_produit">Code-barres</x-ui.label>
        <div class="flex gap-2">
            <div class="min-w-0 flex-1">
                <x-ui.input name="code_produit" maxlength="64" autocomplete="off" class="font-mono"
                    placeholder="Scannez ou saisissez le code du produit"
                    :value="old('code_produit', $produit?->code_produit ?? \App\Support\CodeBarre::generer())"
                    onkeydown="if (event.key === 'Enter') event.preventDefault();" />
            </div>
            <x-ui.button variant="secondary" icon="refresh-cw" class="shrink-0 self-start"
                onclick="document.getElementById('code_produit').value = window.genererCodeBarre()">Nouveau code</x-ui.button>
        </div>
        <p class="mt-1.5 text-xs text-slate-500">Généré automatiquement. Si le produit a déjà un code-barres fabricant, scannez-le ici pour le remplacer.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <x-ui.input type="number" name="prix_vente" label="Prix de vente (FCFA) *" step="0.01" min="0" :value="old('prix_vente', $produit?->prix_vente)" required />
        <div>
            <x-ui.input type="number" name="prix_achat" label="Prix d'achat (FCFA) — optionnel" step="0.01" min="0" placeholder="0"
                :value="old('prix_achat', $produit ? $produit->prix_achat : 0)" />
            <p class="mt-1.5 text-xs text-slate-500">Sert à calculer la marge.</p>
        </div>
    </div>

    {{-- Marge calculée (mise à jour par le script ci-dessous) --}}
    <div>
        <p class="mb-1.5 block text-sm font-medium text-slate-700">Marge calculée</p>
        <div id="marge-display" class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm">
            <span class="text-slate-500">Saisissez le prix de vente pour voir la marge</span>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <x-ui.input type="number" name="quantite_stock" label="Quantité en stock *" min="0" :value="old('quantite_stock', $produit ? $produit->quantite_stock : 0)" required />
        <x-ui.input type="number" name="stock_minimum" label="Stock minimum *" min="0" :value="old('stock_minimum', $produit ? $produit->stock_minimum : 5)" required />

        {{-- Boutique : seul le super admin la choisit (le contrôleur impose la sienne aux autres) --}}
        <div>
            @if ($user->isSuperAdmin())
                <x-ui.select name="boutique_id" label="Boutique *" required>
                    <option value="">Sélectionnez une boutique</option>
                    @foreach ($boutiques as $boutique)
                        <option value="{{ $boutique->id }}" @selected((string) old('boutique_id', $boutiqueCourante) === (string) $boutique->id)>{{ $boutique->nom }}</option>
                    @endforeach
                </x-ui.select>
            @else
                <x-ui.label for="boutique_id">Boutique</x-ui.label>
                <input type="hidden" name="boutique_id" value="{{ $boutiqueCourante }}">
                <select id="boutique_id" disabled class="{{ $champ }} bg-slate-50 pr-9 text-slate-600">
                    <option value="{{ $boutiqueCourante }}" selected>{{ $user->boutique?->nom }}</option>
                </select>
                <x-ui.field-error name="boutique_id" />
            @endif
        </div>

        @unless ($produit)
            <x-ui.select name="fournisseur_id" label="Fournisseur">
                <option value="">Aucun (optionnel)</option>
                @forelse ($fournisseurs ?? [] as $fournisseur)
                    <option value="{{ $fournisseur->id }}" @selected((string) old('fournisseur_id') === (string) $fournisseur->id)>{{ $fournisseur->nom }}</option>
                @empty
                    <option value="" disabled>Aucun fournisseur disponible</option>
                @endforelse
            </x-ui.select>
        @endunless
    </div>

    {{-- Image --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
        @if ($produit?->image)
            <div class="shrink-0">
                <p class="mb-1.5 block text-sm font-medium text-slate-700">Image actuelle</p>
                <img src="{{ asset('images/produits/' . basename($produit->image)) }}" alt="{{ $produit->nom }}" class="h-28 w-28 rounded-xl object-cover ring-1 ring-slate-200">
            </div>
        @endif
        <div class="min-w-0 flex-1">
            <x-ui.label for="image">{{ $produit?->image ? "Remplacer l'image" : 'Image du produit' }}</x-ui.label>
            <input type="file" id="image" name="image" accept="image/*"
                class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-600 shadow-sm file:mr-3 file:border-0 file:bg-primary-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-primary-700 hover:file:bg-primary-100 focus:outline-none focus:ring-4 focus:ring-primary-100">
            <p class="mt-1.5 text-xs text-slate-500">
                Formats acceptés : JPEG, PNG, JPG, GIF (2 Mo maximum).
                @if ($produit?->image)
                    <span class="font-medium text-amber-700">Laissez vide pour conserver l'image actuelle.</span>
                @endif
            </p>
            <x-ui.field-error name="image" />
        </div>
    </div>

    @if ($produit)
        <label class="flex items-center gap-3 text-sm font-medium text-slate-700">
            <input type="checkbox" id="actif" name="actif" value="1" @checked(old('actif', $produit->actif))
                class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
            Produit actif
        </label>
    @endif
</div>

@push('scripts')
    <script>
        // Calcul de la marge en direct
        document.addEventListener('DOMContentLoaded', function() {
            const prixAchat = document.getElementById('prix_achat');
            const prixVente = document.getElementById('prix_vente');
            const margeDisplay = document.getElementById('marge-display');

            function calculerMarge() {
                const achat = parseFloat(prixAchat.value) || 0;
                const vente = parseFloat(prixVente.value) || 0;

                if (vente > 0) {
                    if (achat > 0) {
                        const marge = vente - achat;
                        const pourcentage = ((marge / achat) * 100).toFixed(1);
                        const couleur = marge >= 0 ? 'text-emerald-700' : 'text-red-600';
                        margeDisplay.innerHTML = `
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="font-mono text-lg font-semibold ${couleur}">${marge.toLocaleString()} FCFA</p>
                                    <p class="text-xs text-slate-500">${pourcentage} % de marge</p>
                                </div>
                                <div class="text-right text-xs text-slate-500">
                                    <p>Prix d'achat : ${achat.toLocaleString()} FCFA</p>
                                    <p>Prix de vente : ${vente.toLocaleString()} FCFA</p>
                                </div>
                            </div>
                        `;
                    } else {
                        margeDisplay.innerHTML = `
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="font-mono text-lg font-semibold text-slate-900">${vente.toLocaleString()} FCFA</p>
                                    <p class="text-xs text-slate-500">Prix de vente</p>
                                </div>
                                <div class="text-right text-xs text-slate-500">
                                    <p>Prix d'achat non renseigné</p>
                                    <p>Marge non calculable</p>
                                </div>
                            </div>
                        `;
                    }
                } else {
                    margeDisplay.innerHTML = '<span class="text-slate-500">Saisissez le prix de vente pour voir la marge</span>';
                }
            }

            calculerMarge();
            prixAchat.addEventListener('input', calculerMarge);
            prixVente.addEventListener('input', calculerMarge);
        });
    </script>
@endpush
