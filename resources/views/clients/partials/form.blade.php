{{-- Champs communs création / modification d'un client. $client est null en création. --}}
@php($c = $client ?? null)
<div class="grid gap-4 sm:grid-cols-2">
    <x-ui.input name="prenom" label="Prénom *" :value="old('prenom', $c?->prenom)" required />
    <x-ui.input name="nom" label="Nom" :value="old('nom', $c?->nom)" />
    <x-ui.input name="email" type="email" label="Email" :value="old('email', $c?->email)" placeholder="exemple@gmail.com" />
    <x-ui.input name="telephone" label="Téléphone" :value="old('telephone', $c?->telephone)" />
    <x-ui.select name="sexe" label="Sexe">
        <option value="">Sélectionner</option>
        <option value="M" @selected(old('sexe', $c?->sexe) === 'M')>Masculin</option>
        <option value="F" @selected(old('sexe', $c?->sexe) === 'F')>Féminin</option>
    </x-ui.select>
    <x-ui.input name="date_naissance" type="date" label="Date de naissance"
        :value="old('date_naissance', $c?->date_naissance ? \Illuminate\Support\Carbon::parse($c->date_naissance)->format('Y-m-d') : null)" />
    <div class="sm:col-span-2">
        <x-ui.textarea name="adresse" label="Adresse" rows="2" :value="old('adresse', $c?->adresse)" />
    </div>
    <x-ui.input name="ville" label="Ville" :value="old('ville', $c?->ville)" />
    <div class="grid grid-cols-2 gap-4">
        <x-ui.input name="code_postal" label="Code postal" :value="old('code_postal', $c?->code_postal)" />
        <x-ui.input name="pays" label="Pays" :value="old('pays', $c?->pays ?? 'Mali')" />
    </div>
    <div class="sm:col-span-2">
        <x-ui.textarea name="notes" label="Notes" rows="3" :value="old('notes', $c?->notes)" placeholder="Notes sur le client…" />
    </div>
</div>
