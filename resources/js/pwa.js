// Application installable : service worker, bouton « Installer », nettoyage à la déconnexion
// Doit correspondre à CACHE_PAGES dans public/sw.js
const CACHE_PAGES = 'thevie-pages';
let evenementInstallation = null;

const estIOS = /iphone|ipad|ipod/i.test(navigator.userAgent)
    || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
const estInstallee = window.matchMedia('(display-mode: standalone)').matches
    || window.navigator.standalone === true;

const signaler = () => window.dispatchEvent(new CustomEvent('pwa-changement'));

window.pwa = {
    peutInstaller: false,
    estIOS,
    estInstallee,
    async installer() {
        if (!evenementInstallation) return;
        evenementInstallation.prompt();
        await evenementInstallation.userChoice;
        evenementInstallation = null;
        window.pwa.peutInstaller = false;
        signaler();
    },
};

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    evenementInstallation = e;
    window.pwa.peutInstaller = true;
    signaler();
});

window.addEventListener('appinstalled', () => {
    evenementInstallation = null;
    window.pwa.peutInstaller = false;
    window.pwa.estInstallee = true;
    signaler();
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });

    // À la déconnexion, on retire du cache la page du point de vente de l'utilisateur
    document.addEventListener('submit', (e) => {
        if (e.target instanceof HTMLFormElement && e.target.hasAttribute('data-deconnexion')) {
            const actif = navigator.serviceWorker.controller;
            if (actif) actif.postMessage({ type: 'vider-pages' });
            // Suppression directe aussi, au cas où aucun service worker ne contrôle la page
            if ('caches' in window) caches.delete(CACHE_PAGES).catch(() => {});
        }
    });
}
