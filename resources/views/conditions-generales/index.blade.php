@extends('layouts.tw.app')

@php
    // HTML de confiance, saisi par le super admin dans les paramètres système
    $cguFromDb = \App\Models\ParametreSysteme::get('cgu', '');
@endphp

@section('title', "Conditions générales d'utilisation")

@section('content')
    <x-ui.page-header title="Conditions générales d'utilisation" subtitle="À lire et accepter pour utiliser l'application." />

    @if ($acceptation)
        <div class="mb-6 flex items-center gap-3 rounded-2xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-inset ring-emerald-600/20">
            <i data-lucide="badge-check" class="h-5 w-5 shrink-0"></i>
            <p>Vous avez accepté les conditions générales d'utilisation le <span class="font-semibold">{{ $acceptation->accepted_at?->format('d/m/Y à H:i') }}</span>.</p>
        </div>
    @endif

    <x-ui.card>
        <div class="max-h-[32rem] overflow-y-auto rounded-xl bg-slate-50 p-5 text-sm leading-relaxed text-slate-700 ring-1 ring-inset ring-slate-200
            [&_h1]:mt-6 [&_h1]:text-lg [&_h1]:font-bold [&_h1]:text-slate-900 [&_h2]:mt-6 [&_h2]:text-base [&_h2]:font-bold [&_h2]:text-slate-900
            [&_h3]:mt-6 [&_h3]:font-semibold [&_h3]:text-slate-900 [&_h4]:mt-5 [&_h4]:font-semibold [&_h4]:text-slate-900 [&_h5]:mt-5 [&_h5]:font-semibold [&_h5]:text-slate-900
            [&_p]:mt-2 [&_ul]:mt-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:mt-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_li]:mt-1 [&_strong]:text-slate-900 [&_a]:font-medium [&_a]:text-primary-700 [&_a]:underline
            [&>*:first-child]:mt-0">
            @if (!empty($cguFromDb))
                {!! $cguFromDb !!}
            @else
                <h3>1. Objet</h3>
                <p>Les présentes Conditions Générales d'Utilisation (ci-après « CGU ») ont pour objet de définir les conditions d'accès et d'utilisation de l'application GestionCaisse développée par THEVIE.</p>

                <h3>2. Acceptation des conditions</h3>
                <p>L'utilisation de l'application GestionCaisse implique l'acceptation pleine et entière des présentes CGU. En accédant et en utilisant l'application, vous reconnaissez avoir lu, compris et accepté d'être lié par ces conditions.</p>

                <h3>3. Description du service</h3>
                <p>GestionCaisse est une application de gestion de caisse permettant aux boutiques et commerçants de gérer leurs ventes, stocks, clients, fournisseurs et autres aspects de leur activité commerciale.</p>

                <h3>4. Inscription et compte utilisateur</h3>
                <p>Pour utiliser l'application, vous devez créer un compte. Vous êtes responsable de la confidentialité de vos identifiants et de toutes les activités qui se produisent sous votre compte. Vous vous engagez à nous informer immédiatement de toute utilisation non autorisée de votre compte.</p>

                <h3>4.1. Gestion des employés</h3>
                <p><strong>Chaque administrateur de boutique peut créer et gérer un maximum de 2 employés pour sa boutique.</strong> Cette limite est fixe et ne peut être dépassée. L'administrateur de boutique est responsable de la gestion de ses employés et de leurs accès au système.</p>

                <h3>5. Abonnements et paiements</h3>
                <p>L'utilisation de l'application peut être soumise à un abonnement payant. Les tarifs et modalités de paiement sont définis dans les conditions d'abonnement. Les paiements sont effectués selon les modalités convenues et doivent être effectués dans les délais impartis.</p>

                <h3>6. Obligations de l'utilisateur</h3>
                <p>Vous vous engagez à :</p>
                <ul>
                    <li>Utiliser l'application conformément à sa destination et aux lois en vigueur</li>
                    <li>Ne pas tenter d'accéder de manière non autorisée à l'application ou à ses systèmes</li>
                    <li>Ne pas utiliser l'application à des fins illégales ou frauduleuses</li>
                    <li>Respecter les droits de propriété intellectuelle de THEVIE</li>
                    <li>Maintenir la confidentialité de vos identifiants</li>
                </ul>

                <h3>7. Protection des données personnelles</h3>
                <p>THEVIE s'engage à protéger vos données personnelles conformément à la réglementation en vigueur. Les données collectées sont utilisées uniquement dans le cadre de la fourniture du service et ne sont pas partagées avec des tiers sans votre consentement, sauf obligation légale.</p>

                <h3>8. Propriété intellectuelle</h3>
                <p>L'application GestionCaisse, son code source, son design, ses logos et tous les éléments qui la composent sont la propriété exclusive de THEVIE et sont protégés par les lois sur la propriété intellectuelle.</p>

                <h3>9. Disponibilité du service</h3>
                <p>THEVIE s'efforce d'assurer une disponibilité maximale de l'application, mais ne peut garantir une disponibilité à 100 %. Des interruptions peuvent survenir pour maintenance, mises à jour ou pour des raisons indépendantes de notre volonté.</p>

                <h3>10. Limitation de responsabilité</h3>
                <p>THEVIE ne pourra être tenu responsable des dommages directs ou indirects résultant de l'utilisation ou de l'impossibilité d'utiliser l'application, y compris la perte de données ou de profits.</p>

                <h3>11. Résiliation</h3>
                <p>THEVIE se réserve le droit de suspendre ou résilier votre accès à l'application en cas de non-respect des présentes CGU, de non-paiement de l'abonnement ou pour toute autre raison légitime.</p>

                <h3>12. Modification des CGU</h3>
                <p>THEVIE se réserve le droit de modifier les présentes CGU à tout moment. Les modifications seront notifiées aux utilisateurs et l'utilisation continue de l'application après notification vaut acceptation des nouvelles conditions.</p>

                <h3>13. Droit applicable et juridiction</h3>
                <p>Les présentes CGU sont régies par le droit applicable. Tout litige relatif à leur interprétation ou à leur exécution relève de la compétence des tribunaux compétents.</p>

                <h3>14. Contact</h3>
                <p>Pour toute question concernant les présentes CGU, vous pouvez nous contacter via les moyens de contact fournis dans l'application.</p>
            @endif
        </div>

        <div class="mt-5 flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-inset ring-amber-600/20">
            <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <p><span class="font-semibold">Important :</span> en acceptant ces conditions, vous reconnaissez avoir lu et compris l'ensemble des clauses ci-dessus et vous vous engagez à les respecter.</p>
        </div>

        <form action="{{ route('conditions-generales.accept') }}" method="POST" id="acceptForm" x-data="{ coche: @js((bool) $acceptation) }"
            class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
            @csrf
            <label class="flex items-start gap-3 text-sm font-medium text-slate-800">
                <input type="checkbox" id="acceptCheckbox" x-model="coche" class="mt-0.5 rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                    @if ($acceptation) checked disabled @else required @endif>
                J'ai lu et j'accepte les conditions générales d'utilisation
            </label>
            @if ($acceptation)
                <x-ui.button type="submit" icon="circle-check" disabled>Déjà accepté</x-ui.button>
            @else
                <x-ui.button type="submit" icon="circle-check" x-bind:disabled="!coche">Accepter les conditions</x-ui.button>
            @endif
        </form>
    </x-ui.card>
@endsection
