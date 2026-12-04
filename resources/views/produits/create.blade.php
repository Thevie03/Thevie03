@extends('layouts.tw.app')

@section('title', 'Nouveau produit')

@section('content')
    <x-ui.page-header title="Nouveau produit" subtitle="Ajoutez une référence à votre catalogue et à votre stock.">
        <x-ui.button :href="route('produits.index')" variant="secondary" icon="arrow-left">Retour aux produits</x-ui.button>
    </x-ui.page-header>

    <div class="mx-auto max-w-3xl">
        <x-ui.card title="Informations du produit">
            <form method="POST" action="{{ route('produits.store') }}" enctype="multipart/form-data">
                @csrf

                @include('produits.partials.formulaire', ['produit' => null])

                <div class="mt-6 flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                    <x-ui.button :href="route('produits.index')" variant="secondary">Annuler</x-ui.button>
                    <x-ui.button type="submit" icon="save">Créer le produit</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
@endsection

@push('scripts')
    <script>
        // Liste des catégories selon la boutique choisie
        document.addEventListener('DOMContentLoaded', function() {
            const categorieSelect = document.getElementById('categorie');
            const boutiqueSelect = document.getElementById('boutique_id');
            const categoriesInfo = document.getElementById('categories-info');
            const categoriesParBoutique = @json($categoriesParBoutique);
            const selectedInitial = categorieSelect ? categorieSelect.getAttribute('data-selected') : '';
            const urlCategories = @js(route('categories.create'));

            function lienCategories(texte) {
                const lien = document.createElement('a');
                lien.href = urlCategories;
                lien.className = 'font-medium text-primary-700 hover:underline';
                lien.textContent = texte;
                return lien;
            }

            function mettreAJourCategories(boutiqueId) {
                if (!categorieSelect) {
                    return;
                }

                const key = boutiqueId !== undefined && boutiqueId !== null && boutiqueId !== '' ? String(boutiqueId) : '';
                const categories = categoriesParBoutique.hasOwnProperty(key) ? categoriesParBoutique[key] : [];
                const valeurActuelle = categorieSelect.value;

                categorieSelect.innerHTML = '<option value="">Sélectionnez une catégorie</option>';

                categories.forEach(category => {
                    const option = document.createElement('option');
                    option.value = category.nom;
                    option.textContent = category.nom;

                    if ((valeurActuelle && category.nom === valeurActuelle) ||
                        (!valeurActuelle && selectedInitial && category.nom === selectedInitial)) {
                        option.selected = true;
                    }

                    categorieSelect.appendChild(option);
                });

                categoriesInfo.replaceChildren();
                if (categories.length === 0) {
                    categoriesInfo.className = 'mt-1.5 text-xs font-medium text-amber-700';
                    categoriesInfo.append('Aucune catégorie disponible pour cette boutique. ', lienCategories('Créer une catégorie'), '.');
                } else {
                    categoriesInfo.className = 'mt-1.5 text-xs text-slate-500';
                    categoriesInfo.append('Choisissez la catégorie qui correspond le mieux à votre produit. ', lienCategories('Gérer les catégories'), '.');
                }
            }

            if (boutiqueSelect) {
                boutiqueSelect.addEventListener('change', function() {
                    mettreAJourCategories(this.value);
                });

                const valeurInitiale = boutiqueSelect.value || @js((string) ($boutiqueId ?? ''));
                mettreAJourCategories(valeurInitiale);
            }
        });
    </script>
@endpush
