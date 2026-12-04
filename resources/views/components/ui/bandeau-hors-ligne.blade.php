{{-- Ventes faites hors connexion : état de la file et de l'envoi (resources/js/hors-ligne/bandeau.js).
     Masqué quand il n'y a rien à dire. --}}
<div data-bandeau-hors-ligne x-data="bandeauHorsLigne" x-cloak x-show="visible" class="mb-4 space-y-2" role="status" aria-live="polite">
    <div x-show="afficherHorsConnexion" class="flex items-start gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900 ring-1 ring-inset ring-amber-600/20">
        <i data-lucide="wifi-off" class="mt-0.5 h-4 w-4 shrink-0"></i>
        <p class="min-w-0 flex-1" x-text="texteHorsConnexion"></p>
    </div>

    <div x-show="afficherSession" class="flex items-start gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900 ring-1 ring-inset ring-amber-600/20">
        <i data-lucide="lock" class="mt-0.5 h-4 w-4 shrink-0"></i>
        <p class="min-w-0 flex-1" x-text="texteSession"></p>
    </div>

    <div x-show="afficherEnAttente" class="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-xl bg-primary-50 px-4 py-3 text-sm text-primary-900 ring-1 ring-inset ring-primary-600/20">
        <i data-lucide="cloud-upload" class="h-4 w-4 shrink-0"></i>
        <p class="min-w-0 flex-1 font-medium" x-text="texteEnAttente"></p>
        <button type="button" x-on:click="envoyerMaintenant()" x-bind:disabled="envoi"
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-primary-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-100 disabled:pointer-events-none disabled:opacity-50">
            <span x-text="envoi ? 'Envoi…' : 'Envoyer maintenant'">Envoyer maintenant</span>
        </button>
    </div>

    <template x-for="refus in refusees" x-bind:key="'refus-' + refus.cle">
        <div class="flex items-start gap-3 rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-800 ring-1 ring-inset ring-red-600/20">
            <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <p class="min-w-0 flex-1 break-words" x-text="refus.texte"></p>
        </div>
    </template>

    <template x-for="autre in autres" x-bind:key="'autre-' + autre.cle">
        <div class="flex items-start gap-3 rounded-xl bg-slate-100 px-4 py-3 text-sm font-medium text-slate-800 ring-1 ring-inset ring-slate-300">
            <i data-lucide="user" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <p class="min-w-0 flex-1 break-words" x-text="autre.texte"></p>
        </div>
    </template>

    <div x-show="envoyees > 0" x-transition.opacity class="flex items-start gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 ring-1 ring-inset ring-emerald-600/20">
        <i data-lucide="circle-check" class="mt-0.5 h-4 w-4 shrink-0"></i>
        <p class="min-w-0 flex-1" x-text="texteEnvoyees"></p>
    </div>
</div>
