{{-- Champs communs création / modification d'un fournisseur. $fournisseur est null en création.
     Ville / code postal / pays ne sont proposés qu'en modification (comme avant la migration). --}}
@php($f = $fournisseur ?? null)
<div class="grid gap-4 sm:grid-cols-2">
    <x-ui.input name="nom" label="Nom de l'entreprise *" :value="old('nom', $f?->nom)" required />
    <x-ui.input name="contact_nom" label="Nom du contact" :value="old('contact_nom', $f?->contact_nom)" />
    <x-ui.input name="email" type="email" label="Email" :value="old('email', $f?->email)" />
    <x-ui.input name="telephone" label="Téléphone" :value="old('telephone', $f?->telephone)" />
    <div class="sm:col-span-2">
        <x-ui.textarea name="adresse" label="Adresse" rows="2" :value="old('adresse', $f?->adresse)" />
    </div>
    @if ($f)
        <div class="grid gap-4 sm:col-span-2 sm:grid-cols-3">
            <x-ui.input name="ville" label="Ville" :value="old('ville', $f->ville)" />
            <x-ui.input name="code_postal" label="Code postal" :value="old('code_postal', $f->code_postal)" />
            <x-ui.input name="pays" label="Pays" :value="old('pays', $f->pays)" />
        </div>
    @endif
    <div class="sm:col-span-2">
        <x-ui.input name="site_web" type="url" label="Site web" :value="old('site_web', $f?->site_web)" placeholder="https://example.com" />
    </div>
    <div class="sm:col-span-2">
        <x-ui.textarea name="notes" label="Notes" rows="3" :value="old('notes', $f?->notes)" placeholder="Notes sur le fournisseur…" />
    </div>
</div>
