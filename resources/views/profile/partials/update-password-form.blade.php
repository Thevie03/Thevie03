@php
    // Les erreurs de ce formulaire sont dans le sac « updatePassword » (non lu par x-ui.input)
    $erreursMdp = $errors->getBag('updatePassword');
    $champsMdp = [
        ['name' => 'current_password', 'label' => 'Mot de passe actuel', 'autocomplete' => 'current-password', 'placeholder' => 'Votre mot de passe actuel'],
        ['name' => 'password', 'label' => 'Nouveau mot de passe', 'autocomplete' => 'new-password', 'placeholder' => 'Votre nouveau mot de passe'],
        ['name' => 'password_confirmation', 'label' => 'Confirmer le mot de passe', 'autocomplete' => 'new-password', 'placeholder' => 'Confirmez le nouveau mot de passe'],
    ];
@endphp

<p class="mb-4 text-sm text-slate-500">Utilisez un mot de passe long et aléatoire pour sécuriser votre compte.</p>

<form method="post" action="{{ route('password.update') }}">
    @csrf
    @method('put')

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($champsMdp as $champ)
            @php $enErreur = $erreursMdp->has($champ['name']); @endphp
            <div @class(['sm:col-span-2' => $champ['name'] === 'current_password'])>
                <x-ui.label :for="$champ['name']">{{ $champ['label'] }}</x-ui.label>
                <input type="password" id="{{ $champ['name'] }}" name="{{ $champ['name'] }}" autocomplete="{{ $champ['autocomplete'] }}" placeholder="{{ $champ['placeholder'] }}"
                    @class(['block w-full rounded-xl bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:ring-4',
                        'border-red-400 focus:border-red-500 focus:ring-red-100' => $enErreur,
                        'border-slate-300 focus:border-primary-500 focus:ring-primary-100' => !$enErreur])>
                @if ($enErreur)
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $erreursMdp->first($champ['name']) }}</p>
                @endif
            </div>
        @endforeach
    </div>

    <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-end">
        @if (session('status') === 'password-updated')
            <p class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700 sm:mr-auto">
                <i data-lucide="circle-check" class="h-4 w-4"></i> Mot de passe mis à jour !
            </p>
        @endif
        <x-ui.button type="submit" icon="key-round">Mettre à jour le mot de passe</x-ui.button>
    </div>
</form>
