// Envoi au serveur des ventes faites hors connexion.
// Règle absolue : une vente ne quitte la file que sur une réponse 200 du serveur qui confirme son uuid.
// Toute autre réponse (session expirée, abonnement, refus, erreur serveur, réseau) la conserve.
import { lister, marquerErreur, retirer, signalerChangement } from './file';

const URL_JETON = '/ventes/hors-ligne/jeton';
const URL_ENVOI = '/ventes/hors-ligne';
const INTERVALLE_ENVOI = 30000;
const MESSAGE_ABONNEMENT = "Abonnement expiré : ventes conservées sur l'appareil";
// Seuls ces champs partent au serveur (les autres servent au ticket et au bandeau)
const CHAMPS_ENVOYES = ['uuid', 'numero_provisoire', 'vendu_le', 'vendeur_id', 'client_id', 'remise', 'notes', 'lignes', 'paiements'];

// État partagé avec le bandeau : erreur du dernier envoi ('session', 'reseau', 'abonnement', 'serveur' ou null)
export const etat = { erreur: null, envoi: false };

export function utilisateurCourant() {
    const meta = document.querySelector('meta[name="utilisateur"]');
    if (!meta) return null;
    const id = parseInt(meta.getAttribute('content'), 10);
    if (!Number.isInteger(id) || id <= 0) return null;
    return { id, nom: meta.dataset.nom || '' };
}

const memeUtilisateur = (vente, utilisateur) => Number(vente.vendeur_id) === utilisateur.id;

async function requete(url, options, delai) {
    const controle = new AbortController();
    const minuterie = setTimeout(() => controle.abort(), delai);
    try {
        return await fetch(url, {
            credentials: 'same-origin',
            redirect: 'manual', // une redirection vers /login ne doit jamais être suivie (réponse 200 trompeuse)
            cache: 'no-store',
            ...options,
            signal: controle.signal,
        });
    } finally {
        clearTimeout(minuterie);
    }
}

const sessionPerdue = (reponse) => reponse.type === 'opaqueredirect'
    || reponse.status === 401
    || reponse.status === 419
    || (reponse.redirected && new URL(reponse.url, window.location.origin).pathname === '/login');

async function lireMessage(reponse) {
    try {
        const donnees = await reponse.json();
        if (donnees && donnees.errors && typeof donnees.errors === 'object') {
            const premiere = Object.values(donnees.errors)[0];
            if (Array.isArray(premiere) && typeof premiere[0] === 'string') return premiere[0];
        }
        if (donnees && typeof donnees.message === 'string' && donnees.message !== '') return donnees.message;
    } catch (e) {
        // Réponse sans JSON
    }
    return null;
}

/**
 * Récupère un jeton CSRF frais (et vérifie la session).
 * @returns {Promise<{statut: 'ok'|'reseau'|'session'|'abonnement'|'serveur', jeton?: string, utilisateurId?: number}>}
 */
export async function recupererJeton(delai = 8000) {
    if (!navigator.onLine) return { statut: 'reseau' };
    let reponse;
    try {
        reponse = await requete(URL_JETON, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        }, delai);
    } catch (e) {
        return { statut: 'reseau' };
    }
    if (sessionPerdue(reponse)) return { statut: 'session' };
    if (reponse.status === 402) return { statut: 'abonnement' };
    // 403 : abonnement suspendu ou accès retiré (message du serveur gardé pour le bandeau)
    if (reponse.status === 403) return { statut: 'refuse', message: (await lireMessage(reponse)) || 'Accès refusé par le serveur' };
    if (reponse.status !== 200) return { statut: 'serveur' };
    try {
        const donnees = await reponse.json();
        const utilisateurId = parseInt(donnees.utilisateur_id, 10);
        if (typeof donnees.jeton !== 'string' || donnees.jeton === '' || !Number.isInteger(utilisateurId)) {
            return { statut: 'serveur' };
        }
        return { statut: 'ok', jeton: donnees.jeton, utilisateurId };
    } catch (e) {
        return { statut: 'serveur' };
    }
}

// Test fait par le point de vente au clic sur « Encaisser ».
// @returns {Promise<{statut: string, jeton?: string, utilisateurId?: number}>} : avec 'ok', un jeton CSRF frais
export async function testerConnexion() {
    return recupererJeton(5000);
}

function corpsEnvoye(vente) {
    const corps = {};
    CHAMPS_ENVOYES.forEach((champ) => {
        corps[champ] = vente[champ] ?? null;
    });
    return corps;
}

async function envoyerFile() {
    const utilisateur = utilisateurCourant();
    const ventes = await lister();
    const resultat = (envoyees, erreur) => ({ envoyees, restantes: ventes.length - envoyees, erreur });

    if (!utilisateur) return resultat(0, 'session');

    // Une vente n'est envoyée que par son propre vendeur (le serveur le vérifie aussi)
    const miennes = ventes.filter((vente) => memeUtilisateur(vente, utilisateur));
    if (miennes.length === 0) return resultat(0, null);

    const jeton = await recupererJeton();
    if (jeton.statut === 'abonnement') {
        // La route du jeton est elle-même soumise à l'abonnement : on le signale sur chaque vente gardée
        // (les ventes restent dans la file ; seul le message change)
        for (const vente of miennes) await marquerErreur(vente.uuid, MESSAGE_ABONNEMENT, 'jeton');
        return resultat(0, 'abonnement');
    }
    if (jeton.statut === 'refuse') {
        for (const vente of miennes) await marquerErreur(vente.uuid, jeton.message, 'jeton');
        return resultat(0, 'refuse');
    }
    if (jeton.statut !== 'ok') return resultat(0, jeton.statut);
    // Page affichée pour un utilisateur, session ouverte pour un autre : on n'envoie rien
    if (jeton.utilisateurId !== utilisateur.id) return resultat(0, 'session');

    // Accès de nouveau possible : les messages posés au niveau du jeton (abonnement…) n'ont plus lieu d'être
    for (const vente of miennes) {
        if (vente.erreur_origine === 'jeton' || vente.erreur === MESSAGE_ABONNEMENT) {
            await marquerErreur(vente.uuid, null);
            delete vente.erreur;
            delete vente.erreur_origine;
        }
    }

    let envoyees = 0;
    for (const vente of miennes) {
        let reponse;
        try {
            reponse = await requete(URL_ENVOI, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': jeton.jeton,
                },
                body: JSON.stringify(corpsEnvoye(vente)),
            }, 20000);
        } catch (e) {
            return resultat(envoyees, 'reseau'); // la vente reste : un renvoi est sans risque (uuid)
        }

        if (reponse.status === 200 && reponse.type !== 'opaqueredirect' && !reponse.redirected) {
            let donnees = null;
            try {
                donnees = await reponse.json();
            } catch (e) {
                donnees = null;
            }
            if (donnees && typeof donnees.uuid === 'string' && donnees.uuid.toLowerCase() === vente.uuid.toLowerCase()) {
                await retirer(vente.uuid);
                envoyees++;
                continue;
            }
            return resultat(envoyees, 'serveur'); // 200 inattendu : on garde la vente
        }

        if (sessionPerdue(reponse)) return resultat(envoyees, 'session');

        if (reponse.status === 402) {
            await marquerErreur(vente.uuid, MESSAGE_ABONNEMENT);
            return resultat(envoyees, 'abonnement');
        }

        if ([403, 409, 422].includes(reponse.status)) {
            // Refus définitif pour cette vente : on la garde avec le message, et on passe à la suivante
            await marquerErreur(vente.uuid, (await lireMessage(reponse)) || 'Vente refusée par le serveur');
            continue;
        }

        return resultat(envoyees, 'serveur'); // 5xx, 429… : on réessaiera plus tard
    }

    return resultat(envoyees, null);
}

// Un seul envoi à la fois, y compris entre plusieurs onglets (navigator.locks quand il existe)
let envoiEnCours = null;

async function envoyerAvecVerrou() {
    etat.envoi = true;
    signalerChangement();
    let resultat;
    try {
        resultat = navigator.locks && navigator.locks.request
            ? await navigator.locks.request('thevie-envoi-hors-ligne', envoyerFile)
            : await envoyerFile();
    } catch (e) {
        console.error('Envoi des ventes hors ligne :', e);
        let restantes = 0;
        try {
            restantes = (await lister()).length;
        } catch (erreurLecture) {
            restantes = 0;
        }
        resultat = { envoyees: 0, restantes, erreur: 'serveur' };
    } finally {
        etat.envoi = false;
    }
    etat.erreur = resultat.erreur;
    signalerChangement({ envoi: resultat });
    return resultat;
}

/** @returns {Promise<{envoyees: number, restantes: number, erreur: ?string}>} */
export function envoyer() {
    if (!envoiEnCours) {
        envoiEnCours = envoyerAvecVerrou().finally(() => {
            envoiEnCours = null;
        });
    }
    return envoiEnCours;
}

// Envoi automatique : au chargement si en ligne, au retour de la connexion, puis toutes les 30 s
// tant que des ventes de l'utilisateur connecté attendent
export function demarrer() {
    const utilisateur = utilisateurCourant();
    if (!utilisateur) return;

    const tenter = async () => {
        if (!navigator.onLine || envoiEnCours) return;
        try {
            const ventes = await lister();
            if (ventes.some((vente) => memeUtilisateur(vente, utilisateur))) await envoyer();
        } catch (e) {
            // IndexedDB indisponible : rien à envoyer depuis cet appareil
        }
    };

    window.addEventListener('online', () => {
        signalerChangement();
        tenter();
    });
    window.addEventListener('offline', () => signalerChangement());
    setInterval(tenter, INTERVALLE_ENVOI);
    tenter();
}
