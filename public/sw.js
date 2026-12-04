/* Service worker TheVie : installation, fichiers statiques et point de vente hors ligne.
   Changer la version ci-dessous invalide les anciens caches au prochain déploiement. */
const CACHE_STATIQUE = 'thevie-statique-v2';
const CACHE_PAGES = 'thevie-pages';
const PAGE_POS = '/ventes/pos/interface';
// Au-delà de ce délai sans réponse du réseau, le point de vente en cache est servi
const DELAI_RESEAU_POS = 4000;
const DELAI_DEPASSE = Symbol('delai-depasse');
const PAGE_HORS_LIGNE = '/hors-ligne.html';
const FICHIERS_FIXES = [
    PAGE_HORS_LIGNE,
    '/manifest.webmanifest',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/icon-maskable-512.png',
    '/icons/apple-touch-icon.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil((async () => {
        const cache = await caches.open(CACHE_STATIQUE);
        const urls = new Set(FICHIERS_FIXES);
        try {
            const reponse = await fetch('/build/manifest.json', { cache: 'no-store' });
            const manifeste = await reponse.json();
            Object.values(manifeste).forEach((entree) => {
                if (entree.file) urls.add('/build/' + entree.file);
                (entree.css || []).forEach((css) => urls.add('/build/' + css));
            });
        } catch (e) {
            // Sans manifeste de build, on met quand même en cache les fichiers fixes
        }
        await cache.addAll([...urls]);

        // Page du point de vente rafraîchie avec ce build : l'activation supprime les fichiers de l'ancien
        // build, une ancienne page en cache pointerait vers eux (point de vente hors ligne cassé)
        try {
            const reponsePos = await fetch(PAGE_POS, { credentials: 'same-origin', cache: 'no-store' });
            if (reponsePos.status === 200 && reponsePos.type === 'basic' && !reponsePos.redirected) {
                const pages = await caches.open(CACHE_PAGES);
                await pages.put(PAGE_POS, reponsePos);
            } else {
                // Session expirée, autre utilisateur, erreur serveur : pas de page périmée en cache
                await caches.delete(CACHE_PAGES);
            }
        } catch (e) {
            // Réseau indisponible : l'ancienne page ne fonctionnerait plus avec les nouveaux fichiers
            await caches.delete(CACHE_PAGES);
        }

        await self.skipWaiting();
    })());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const noms = await caches.keys();
        await Promise.all(
            noms
                .filter((nom) => nom.startsWith('thevie-') && nom !== CACHE_STATIQUE && nom !== CACHE_PAGES)
                .map((nom) => caches.delete(nom))
        );
        await self.clients.claim();
    })());
});

self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'vider-pages') {
        event.waitUntil(caches.delete(CACHE_PAGES));
    }
});

self.addEventListener('fetch', (event) => {
    const requete = event.request;
    if (requete.method !== 'GET') return;

    const url = new URL(requete.url);
    if (url.origin !== self.location.origin) return;

    // Fichiers statiques : cache d'abord
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(
            caches.match(requete).then(async (enCache) => {
                if (enCache) return enCache;
                const reponse = await fetch(requete);
                // Mise en cache au passage : les nouveaux fichiers d'un déploiement servent ensuite hors ligne
                if (reponse.status === 200 && reponse.type === 'basic') {
                    const copie = reponse.clone();
                    event.waitUntil(caches.open(CACHE_STATIQUE).then((cache) => cache.put(requete, copie)));
                }
                return reponse;
            })
        );
        return;
    }

    // Point de vente : réseau d'abord ; cache si le réseau échoue ou ne répond pas dans le délai
    // (Wi-Fi connecté mais sans internet : la requête peut rester bloquée longtemps)
    if (url.pathname === PAGE_POS) {
        let majCache = null;
        const reseau = fetch(requete).then((reponse) => {
            if (reponse.status === 200 && reponse.type === 'basic' && !reponse.redirected) {
                const copie = reponse.clone();
                majCache = caches.open(CACHE_PAGES).then((cache) => cache.put(PAGE_POS, copie));
            } else if (reponse.type === 'opaqueredirect' || reponse.redirected || reponse.status === 401 || reponse.status === 419) {
                // Session expirée ou autre utilisateur : on ne garde pas la page de l'utilisateur précédent
                majCache = caches.delete(CACHE_PAGES);
            }
            return reponse;
        });
        // Mise à jour (ou purge) du cache menée à terme même si la page en cache a déjà été servie
        event.waitUntil(reseau.then(() => majCache).catch(() => {}));

        event.respondWith((async () => {
            let minuterie;
            const delai = new Promise((resolve) => {
                minuterie = setTimeout(() => resolve(DELAI_DEPASSE), DELAI_RESEAU_POS);
            });
            try {
                const premiere = await Promise.race([reseau, delai]);
                if (premiere !== DELAI_DEPASSE) return premiere;
                // Réseau trop lent : page en cache si elle existe, sinon on continue d'attendre le réseau
                const enCache = await caches.match(PAGE_POS, { cacheName: CACHE_PAGES });
                return enCache || await reseau;
            } catch (e) {
                const enCache = await caches.match(PAGE_POS, { cacheName: CACHE_PAGES });
                return enCache || caches.match(PAGE_HORS_LIGNE, { cacheName: CACHE_STATIQUE });
            } finally {
                clearTimeout(minuterie);
            }
        })());
        return;
    }

    // Autres navigations : réseau, page « hors connexion » en secours (jamais de page connectée en cache)
    if (requete.mode === 'navigate') {
        event.respondWith(
            fetch(requete).catch(() => caches.match(PAGE_HORS_LIGNE, { cacheName: CACHE_STATIQUE }))
        );
    }
    // Le reste : réseau uniquement
});
