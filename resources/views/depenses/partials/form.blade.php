{{-- Champs communs création / modification d'une dépense. $depense est null en création. --}}
@php
    $d = $depense ?? null;
    $categoriesProposees = ['Loyer', 'Électricité', 'Eau', 'Transport', 'Fournitures', 'Marketing', 'Maintenance', 'Formation', 'Autres'];
    $categorieChoisie = old('categorie', $d?->categorie);
    $boutiqueChoisie = old('boutique_id', $d ? $d->boutique_id : session('boutique_active'));
@endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-ui.input name="description" label="Description *" :value="old('description', $d?->description)" placeholder="Ex : paiement loyer, achat fournitures…" required autofocus />
    </div>
    <x-ui.select name="categorie" label="Catégorie *" required>
        <option value="">Sélectionnez une catégorie</option>
        @foreach ($categoriesProposees as $cat)
            <option value="{{ $cat }}" @selected($categorieChoisie == $cat)>{{ $cat }}</option>
        @endforeach
        {{-- Catégorie existante hors liste : conservée pour ne pas la perdre à l'enregistrement --}}
        @if (filled($categorieChoisie) && !in_array($categorieChoisie, $categoriesProposees, true))
            <option value="{{ $categorieChoisie }}" selected>{{ $categorieChoisie }}</option>
        @endif
    </x-ui.select>
    <x-ui.input name="montant" type="number" step="0.01" min="0.01" label="Montant (FCFA) *" :value="old('montant', $d?->montant)" placeholder="0" required />
    <x-ui.input name="date" type="date" label="Date *" :value="old('date', $d?->date_depense?->format('Y-m-d') ?? date('Y-m-d'))" required />
    <x-ui.select name="boutique_id" label="Boutique *" required>
        <option value="">Sélectionnez une boutique</option>
        @foreach ($boutiques->filter() as $boutique)
            <option value="{{ $boutique->id }}" @selected($boutiqueChoisie == $boutique->id)>{{ $boutique->nom }}</option>
        @endforeach
    </x-ui.select>
    <div class="sm:col-span-2">
        <x-ui.textarea name="justificatif" label="Justificatif (optionnel)" rows="3" :value="old('justificatif', $d?->notes)" placeholder="Ajoutez des détails ou justifications pour cette dépense…" />
        <p class="mt-1.5 text-xs text-slate-500">Ex : numéro de facture, nom du fournisseur, etc.</p>
    </div>
</div>
