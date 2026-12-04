@extends('layouts.tw.public')

@php
    use App\Support\Contact;
    use App\Support\Formules;
    use App\Support\Montant;

    $contact = config('thevie.contact');
    $formules = Formules::all();
    $demo = Contact::whatsappUrl('Bonjour TheVie, je souhaite une démo de l\'application de caisse.');
    $fonctionnalites = [
        ['shopping-cart', 'Point de vente rapide', 'Encaissez en espèces, Mobile Money ou carte. Paiements partiels et suivi des soldes.'],
        ['warehouse', 'Stock en temps réel', 'Entrées, sorties et alertes automatiques avant la rupture.'],
        ['trending-up', 'Rapports & bénéfices', "Chiffre d'affaires, dépenses et marge. Export PDF et Excel."],
        ['user-cog', 'Employés & droits', "Chaque employé n'accède qu'à ce que vous autorisez."],
        ['receipt', 'Factures professionnelles', 'Factures et tickets à votre logo, imprimables ou en PDF.'],
        ['users', 'Clients & fournisseurs', 'Historique, soldes et coordonnées au même endroit.'],
    ];
    $faq = [
        ['Faut-il une connexion internet ?', "Oui. TheVie est une application en ligne : vos données sont accessibles partout et ne se perdent pas si votre appareil tombe en panne."],
        ['Mes données sont-elles en sécurité ?', "L'accès est protégé par mot de passe et chaque boutique ne voit que ses propres données. Des sauvegardes de vos données sont possibles."],
        ['Puis-je gérer plusieurs boutiques ?', "Un abonnement couvre une boutique. Contactez-nous pour en ajouter d'autres."],
        ['Comment se passe le paiement ?', 'Contactez-nous : nous vous indiquerons les modes de paiement disponibles.'],
    ];
@endphp

@section('title', 'Logiciel de caisse et de gestion de stock pour boutiques')

@push('head')
    <meta name="description" content="TheVie : caisse, stock, rapports et gestion des employés pour votre boutique. Démo gratuite.">
    <meta property="og:title" content="TheVie — La caisse qui fait grandir votre boutique">
    <meta property="og:description" content="Encaissez, suivez votre stock et vos bénéfices en temps réel. Démo gratuite.">
    <meta property="og:type" content="website">
@endpush

@section('content')
    {{-- En-tête --}}
    <header x-data="{ menu: false }" class="sticky top-0 z-40 border-b border-slate-100 bg-white/85 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('accueil') }}"><x-ui.logo class="text-lg" /></a>
            <nav class="hidden items-center gap-7 text-sm font-medium text-slate-600 md:flex">
                <a href="#fonctionnalites" class="hover:text-slate-900">Fonctionnalités</a>
                <a href="#tarifs" class="hover:text-slate-900">Tarifs</a>
                <a href="#faq" class="hover:text-slate-900">FAQ</a>
                <a href="{{ route('login') }}" class="hover:text-slate-900">Se connecter</a>
                <x-ui.button href="#contact" size="sm">Demander une démo</x-ui.button>
            </nav>
            <button type="button" class="rounded-lg p-2 text-slate-600 md:hidden" x-on:click="menu = !menu" aria-label="Menu">
                <i data-lucide="menu" class="h-5 w-5"></i>
            </button>
        </div>
        <div x-cloak x-show="menu" x-transition class="border-t border-slate-100 bg-white px-4 pb-4 md:hidden">
            <nav class="flex flex-col gap-1 pt-2 text-sm font-medium text-slate-700" x-on:click="menu = false">
                <a href="#fonctionnalites" class="rounded-lg px-3 py-2 hover:bg-slate-50">Fonctionnalités</a>
                <a href="#tarifs" class="rounded-lg px-3 py-2 hover:bg-slate-50">Tarifs</a>
                <a href="#faq" class="rounded-lg px-3 py-2 hover:bg-slate-50">FAQ</a>
                <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 hover:bg-slate-50">Se connecter</a>
                <x-ui.button href="#contact" class="mt-2">Demander une démo</x-ui.button>
            </nav>
        </div>
    </header>

    <main>
        {{-- Accueil --}}
        <section class="overflow-hidden bg-gradient-to-b from-primary-50/60 to-white">
            <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:py-24">
                <div>
                    <span class="inline-flex rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-600/20">Caisse · Stock · Rapports</span>
                    <h1 class="mt-5 text-4xl font-extrabold leading-[1.05] tracking-tight text-slate-900 sm:text-5xl">
                        La caisse qui fait <span class="text-primary-600">grandir</span> votre boutique.
                    </h1>
                    <p class="mt-5 max-w-xl text-lg leading-relaxed text-slate-600">
                        Encaissez en quelques secondes, suivez votre stock et vos bénéfices en temps réel, et gardez le contrôle sur vos employés — depuis votre ordinateur, tablette ou téléphone.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <x-ui.button href="#contact" icon="arrow-right">Demander une démo</x-ui.button>
                        <x-ui.button :href="$demo" variant="secondary" icon="message-circle" target="_blank" rel="noopener">Écrire sur WhatsApp</x-ui.button>
                    </div>
                    <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-500">
                        <li class="flex items-center gap-1.5"><i data-lucide="check" class="h-4 w-4 text-emerald-700"></i>Démo gratuite</li>
                        <li class="flex items-center gap-1.5"><i data-lucide="shield-check" class="h-4 w-4 text-emerald-700"></i>Données sécurisées</li>
                        <li class="flex items-center gap-1.5"><i data-lucide="monitor-smartphone" class="h-4 w-4 text-emerald-700"></i>Ordinateur, tablette et téléphone</li>
                    </ul>
                </div>

                {{-- Aperçu stylisé de l'application (HTML/CSS) --}}
                <div class="relative" aria-hidden="true">
                    <div class="absolute -inset-6 -z-10 rounded-[2rem] bg-primary-100/50 blur-2xl"></div>
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-primary-900/10">
                        <div class="flex gap-1.5 border-b border-slate-100 px-4 py-3">
                            <span class="h-2.5 w-2.5 rounded-full bg-slate-200"></span><span class="h-2.5 w-2.5 rounded-full bg-slate-200"></span><span class="h-2.5 w-2.5 rounded-full bg-slate-200"></span>
                        </div>
                        <div class="grid grid-cols-[110px_1fr] sm:grid-cols-[140px_1fr]">
                            <div class="space-y-2 border-r border-slate-100 p-3">
                                <x-ui.logo class="block pb-2 text-[11px]" />
                                <div class="rounded-lg bg-primary-50 px-2 py-1.5 text-[11px] font-semibold text-primary-700">Tableau de bord</div>
                                @foreach (['Point de vente', 'Ventes', 'Produits', 'Stock', 'Rapports'] as $item)
                                    <div class="px-2 py-1 text-[11px] text-slate-500">{{ $item }}</div>
                                @endforeach
                            </div>
                            <div class="space-y-3 bg-slate-50 p-3 sm:p-4">
                                <div class="grid grid-cols-3 gap-2">
                                    @foreach ([['Ventes du jour', '245 000'], ['Bénéfice', '68 400'], ['Alertes stock', '3']] as [$l, $v])
                                        <div class="rounded-xl border border-slate-200 bg-white p-2">
                                            <p class="truncate text-[9px] font-semibold uppercase tracking-wider text-slate-500">{{ $l }}</p>
                                            <p class="mt-1 font-mono text-sm font-semibold">{{ $v }}</p>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="flex h-28 items-end gap-2 rounded-xl border border-slate-200 bg-white p-3">
                                    @foreach ([40, 55, 48, 70, 60, 82, 95] as $i => $h)
                                        <span class="flex-1 rounded-t {{ $i === 6 ? 'bg-primary-600' : 'bg-primary-200' }}" style="height: {{ $h }}%"></span>
                                    @endforeach
                                </div>
                                <div class="space-y-1.5 rounded-xl border border-slate-200 bg-white p-3 text-[11px]">
                                    <div class="flex justify-between"><span class="font-mono text-slate-500">V-0142</span><span class="rounded-full bg-emerald-50 px-2 font-semibold text-emerald-700">Payée</span></div>
                                    <div class="flex justify-between"><span class="font-mono text-slate-500">V-0141</span><span class="rounded-full bg-amber-50 px-2 font-semibold text-amber-800">Partiel</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Fonctionnalités --}}
        <section id="fonctionnalites" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-20 sm:px-6">
            <div class="max-w-2xl">
                <h2 class="text-3xl font-extrabold tracking-tight text-slate-900">Tout ce qu'il faut pour gérer votre commerce</h2>
                <p class="mt-3 text-lg text-slate-600">Un seul outil pour vendre, suivre et décider.</p>
            </div>
            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($fonctionnalites as [$icone, $titre, $texte])
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 transition hover:border-primary-200 hover:shadow-lg hover:shadow-primary-900/5">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-primary-50 text-primary-600"><i data-lucide="{{ $icone }}" class="h-5 w-5"></i></span>
                        <h3 class="mt-4 text-base font-semibold text-slate-900">{{ $titre }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $texte }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Comment ça marche --}}
        <section class="bg-slate-50">
            <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
                <h2 class="text-3xl font-extrabold tracking-tight text-slate-900">Opérationnel en 3 étapes</h2>
                <div class="mt-12 grid gap-8 md:grid-cols-3">
                    @foreach ([['Contactez-nous', 'Une démo gratuite, adaptée à votre activité.'], ['Nous créons votre compte', 'Votre boutique est prête à recevoir vos produits et vos employés.'], ['Vous vendez', 'Encaissez dès le premier jour, depuis n\'importe quel appareil.']] as $i => [$titre, $texte])
                        <div>
                            <span class="font-mono text-3xl font-semibold text-primary-600">0{{ $i + 1 }}</span>
                            <h3 class="mt-3 text-lg font-semibold text-slate-900">{{ $titre }}</h3>
                            <p class="mt-1.5 text-slate-600">{{ $texte }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Tarifs --}}
        <section id="tarifs" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-20 sm:px-6">
            <div class="max-w-2xl">
                <h2 class="text-3xl font-extrabold tracking-tight text-slate-900">Des tarifs simples, sans surprise</h2>
                <p class="mt-3 text-lg text-slate-600">Toutes les fonctionnalités dans chaque formule.</p>
            </div>
            <div class="mt-12 grid gap-6 lg:grid-cols-3">
                @foreach ($formules as $formule)
                    <div @class([
                        'relative flex flex-col rounded-2xl bg-white p-7',
                        'border-2 border-primary-600 shadow-xl shadow-primary-900/10' => $formule['mise_en_avant'],
                        'border border-slate-200' => !$formule['mise_en_avant'],
                    ])>
                        @if ($formule['mise_en_avant'])
                            <span class="absolute -top-3 right-6 rounded-full bg-primary-600 px-3 py-1 text-xs font-semibold text-white">Le plus avantageux</span>
                        @endif
                        <h3 class="text-sm font-semibold text-slate-500">{{ $formule['nom'] }}</h3>
                        <p class="mt-3 flex flex-wrap items-baseline gap-x-2">
                            <span class="whitespace-nowrap font-mono text-4xl font-semibold tracking-tight text-slate-900">{{ Montant::format($formule['prix']) }}</span>
                            <span class="text-sm text-slate-500">FCFA / {{ $formule['periode'] }}</span>
                        </p>
                        <p class="mt-2 min-h-[1.25rem] text-sm font-semibold text-emerald-700">
                            @if ($formule['economie'] > 0)
                                Économisez {{ Montant::format($formule['economie']) }} FCFA
                                @if ($formule['mois'] >= 12)
                                    <span class="font-normal text-slate-500">· soit {{ Montant::format($formule['prix_par_mois']) }} FCFA / mois</span>
                                @endif
                            @endif
                        </p>
                        <ul class="mt-6 flex-1 space-y-3 text-sm text-slate-700">
                            <li class="flex gap-2"><i data-lucide="check" class="h-5 w-5 shrink-0 text-primary-600"></i>Toutes les fonctionnalités</li>
                            <li class="flex gap-2"><i data-lucide="check" class="h-5 w-5 shrink-0 text-primary-600"></i>{{ config('thevie.utilisateurs') }}</li>
                            <li class="flex gap-2"><i data-lucide="check" class="h-5 w-5 shrink-0 text-primary-600"></i>Démo gratuite avant de vous engager</li>
                        </ul>
                        <x-ui.button :href="Contact::whatsappUrl('Bonjour TheVie, je suis intéressé(e) par la formule ' . $formule['nom'] . '.')"
                            :variant="$formule['mise_en_avant'] ? 'primary' : 'secondary'" class="mt-8 w-full" target="_blank" rel="noopener">
                            Choisir
                        </x-ui.button>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- FAQ --}}
        <section id="faq" class="scroll-mt-20 bg-slate-50">
            <div class="mx-auto max-w-3xl px-4 py-20 sm:px-6">
                <h2 class="text-3xl font-extrabold tracking-tight text-slate-900">Questions fréquentes</h2>
                <div class="mt-10 divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
                    @foreach ($faq as [$question, $reponse])
                        <div x-data="{ open: false }">
                            <button type="button" class="flex w-full items-center justify-between gap-4 px-6 py-5 text-left font-semibold text-slate-900" x-on:click="open = !open" :aria-expanded="open">
                                {{ $question }}
                                <i data-lucide="chevron-down" class="h-5 w-5 shrink-0 text-slate-400 transition" :class="open && 'rotate-180'"></i>
                            </button>
                            <div x-cloak x-show="open" x-transition class="px-6 pb-5 text-slate-600">{{ $reponse }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Contact --}}
        <section id="contact" class="scroll-mt-20 px-4 py-20 sm:px-6">
            <div class="mx-auto max-w-5xl rounded-3xl bg-gradient-to-br from-primary-600 to-primary-800 px-6 py-14 text-center text-white sm:px-12">
                <h2 class="text-3xl font-extrabold tracking-tight">Prêt à moderniser votre boutique ?</h2>
                <p class="mt-3 text-primary-100">Démo gratuite et sans engagement. Réponse rapide sur WhatsApp.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <a href="{{ $demo }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-primary-700 shadow-sm hover:bg-primary-50">
                        <i data-lucide="message-circle" class="h-4 w-4"></i>WhatsApp · {{ $contact['telephone'] }}
                    </a>
                    <a href="tel:{{ $contact['telephone_lien'] }}" class="inline-flex items-center gap-2 rounded-xl px-5 py-3 text-sm font-semibold ring-1 ring-inset ring-white/40 hover:bg-white/10">
                        <i data-lucide="phone" class="h-4 w-4"></i>Appeler
                    </a>
                    <a href="mailto:{{ $contact['email'] }}" class="inline-flex items-center gap-2 rounded-xl px-5 py-3 text-sm font-semibold ring-1 ring-inset ring-white/40 hover:bg-white/10">
                        <i data-lucide="mail" class="h-4 w-4"></i>{{ $contact['email'] }}
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-slate-100">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 py-8 text-sm text-slate-500 sm:flex-row sm:px-6">
            <x-ui.logo class="text-sm" />
            <p>© {{ date('Y') }} {{ config('thevie.nom') }} · <a href="{{ route('login') }}" class="hover:text-slate-900">Se connecter</a></p>
        </div>
    </footer>
@endsection
