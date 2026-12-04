@extends('layouts.tw.app')

@php
    use App\Models\ParametreSysteme;

    $devise = old('devise_defaut', ParametreSysteme::get('devise_defaut'));
    $logo = ParametreSysteme::get('app_logo');
    $devises = ['FCFA' => 'FCFA', 'EUR' => 'EUR (€)', 'USD' => 'USD ($)', 'XOF' => 'XOF'];
@endphp

@section('title', 'Paramètres du système')

@section('content')
    <x-ui.page-header title="Paramètres du système" subtitle="Configuration générale de l'application." />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <form method="POST" action="{{ route('admin.parametres.update') }}" enctype="multipart/form-data" class="min-w-0 space-y-6">
            @csrf

            <x-ui.card title="Paramètres généraux">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="app_nom" label="Nom de l'application" :value="old('app_nom', ParametreSysteme::get('app_nom', config('app.name')))" required />

                    <x-ui.select name="devise_defaut" label="Devise par défaut" required>
                        @foreach ($devises as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected($devise === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </x-ui.select>

                    <div class="sm:col-span-2">
                        <x-ui.input type="file" name="app_logo" label="Logo de l'application" accept="image/*"
                            class="file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-primary-700" />
                        @if ($logo)
                            <div class="mt-2 flex items-center gap-3 text-xs text-slate-500">
                                Logo actuel :
                                <img src="{{ asset($logo) }}" alt="Logo" class="h-10 w-auto rounded-lg ring-1 ring-slate-200">
                            </div>
                        @endif
                    </div>

                    <x-ui.input type="number" name="periode_essai_jours" label="Période d'essai (jours)" min="0"
                        :value="old('periode_essai_jours', ParametreSysteme::get('periode_essai_jours', 30))" required />
                    <x-ui.input type="number" name="rappel_abonnement_jours" label="Rappel avant expiration (jours)" min="1"
                        :value="old('rappel_abonnement_jours', ParametreSysteme::get('rappel_abonnement_jours', 7))" required />

                    <div class="sm:col-span-2">
                        <x-ui.textarea name="message_rappel_abonnement" label="Message automatique de rappel d'abonnement" rows="3" required
                            :value="old('message_rappel_abonnement', ParametreSysteme::get('message_rappel_abonnement', 'Votre abonnement expire bientôt. Veuillez le renouveler pour continuer à utiliser nos services.'))" />
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Conditions générales d'utilisation (CGU)">
                {{-- Le super admin saisit les CGU en HTML : le champ affiche le code source, échappé --}}
                <x-ui.textarea name="cgu" id="cgu_textarea" label="Contenu des CGU *" rows="20" required class="font-mono !text-xs"
                    :value="old('cgu', ParametreSysteme::get('cgu', ''))" />
                <p class="mt-1.5 flex items-center gap-1 text-xs text-slate-500">
                    <i data-lucide="info" class="h-3.5 w-3.5"></i>
                    Vous pouvez utiliser du HTML pour formater le texte. Les modifications seront visibles dans toutes les boutiques après enregistrement.
                </p>
                <div class="mt-4 flex items-start gap-2 rounded-xl bg-emerald-50 px-3.5 py-3 text-sm text-emerald-800">
                    <i data-lucide="circle-check" class="mt-0.5 h-4 w-4 shrink-0"></i>
                    <p><strong>Information :</strong> les CGU modifiées ici seront automatiquement mises à jour dans le tableau de bord de toutes les boutiques. N'oubliez pas de mentionner que chaque administrateur de boutique peut créer au maximum <strong>2 employés</strong> pour sa boutique.</p>
                </div>
            </x-ui.card>

            <div class="flex justify-end gap-2">
                <x-ui.button type="submit" icon="save">Enregistrer les paramètres</x-ui.button>
            </div>
        </form>

        <x-ui.card title="Informations" class="h-fit">
            <p class="text-sm text-slate-600">Les paramètres modifiés ici affectent l'ensemble du système. Vérifiez-les bien avant d'enregistrer.</p>
            <p class="mt-4 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Paramètres disponibles</p>
            <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-slate-600">
                <li>Nom et logo de l'application</li>
                <li>Devise par défaut</li>
                <li>Durée de la période d'essai</li>
                <li>Rappels d'abonnement</li>
                <li>Conditions générales</li>
            </ul>
        </x-ui.card>
    </div>
@endsection
