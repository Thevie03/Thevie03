@php
    // Les erreurs de ce formulaire sont dans le sac « userDeletion » : on rouvre la fenêtre si besoin
    $erreursSuppression = $errors->getBag('userDeletion');
@endphp

<p class="text-sm text-slate-600">
    Une fois votre compte supprimé, toutes vos données seront définitivement supprimées. Téléchargez avant tout ce que
    vous souhaitez conserver.
</p>

<x-ui.button variant="danger" icon="trash-2" class="mt-4 w-full" x-data="" x-on:click="$dispatch('open-modal', 'supprimer-compte')">
    Supprimer mon compte
</x-ui.button>

<x-ui.modal name="supprimer-compte" title="Confirmer la suppression du compte" :show="$erreursSuppression->isNotEmpty()">
    <form method="post" action="{{ route('profile.destroy') }}">
        @csrf
        @method('delete')

        <div class="flex gap-3 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-inset ring-red-600/20">
            <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <p><span class="font-semibold">Attention !</span> Cette action est irréversible : votre compte et vos données seront définitivement supprimés.</p>
        </div>

        <div class="mt-4">
            <x-ui.label for="password_suppression">Mot de passe</x-ui.label>
            <input type="password" id="password_suppression" name="password" required placeholder="Entrez votre mot de passe pour confirmer" autocomplete="current-password"
                @class(['block w-full rounded-xl bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:ring-4',
                    'border-red-400 focus:border-red-500 focus:ring-red-100' => $erreursSuppression->has('password'),
                    'border-slate-300 focus:border-primary-500 focus:ring-primary-100' => !$erreursSuppression->has('password')])>
            @if ($erreursSuppression->has('password'))
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $erreursSuppression->first('password') }}</p>
            @endif
        </div>

        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'supprimer-compte')">Annuler</x-ui.button>
            <x-ui.button type="submit" variant="danger" icon="trash-2">Supprimer définitivement</x-ui.button>
        </div>
    </form>
</x-ui.modal>
