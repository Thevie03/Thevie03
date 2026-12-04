<form id="send-verification" method="post" action="{{ route('verification.send') }}">
    @csrf
</form>

<form method="post" action="{{ route('profile.update') }}">
    @csrf
    @method('patch')

    <div class="grid gap-4 sm:grid-cols-2">
        <x-ui.input name="name" label="Nom complet" :value="old('name', $user->name)" required autofocus autocomplete="name" placeholder="Votre nom complet" />
        <x-ui.input name="email" type="email" label="Adresse email" :value="old('email', $user->email)" required autocomplete="username" placeholder="votre@email.com" />
    </div>

    @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && !$user->hasVerifiedEmail())
        <div class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-inset ring-amber-600/20">
            <span class="font-semibold">Email non vérifié.</span>
            <button form="send-verification" class="ml-1 font-semibold text-primary-700 underline hover:text-primary-800">
                Renvoyer l'email de vérification
            </button>
        </div>

        @if (session('status') === 'verification-link-sent')
            <div class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-inset ring-emerald-600/20">
                Un nouveau lien de vérification a été envoyé à votre adresse email.
            </div>
        @endif
    @endif

    <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-end">
        @if (session('status') === 'profile-updated')
            <p class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700 sm:mr-auto">
                <i data-lucide="circle-check" class="h-4 w-4"></i> Profil mis à jour avec succès !
            </p>
        @endif
        <x-ui.button type="submit" icon="save">Enregistrer les modifications</x-ui.button>
    </div>
</form>
