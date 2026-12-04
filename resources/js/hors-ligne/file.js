// File des ventes faites hors connexion, conservée dans IndexedDB (survit à la fermeture de
// l'onglet et au redémarrage). Une vente n'en sort que lorsque le serveur l'a enregistrée.
import { createStore, del, entries, get, set, update } from 'idb-keyval';

const store = createStore('thevie', 'ventes-en-attente');
const CLE_COMPTEUR = '__compteur';

export const signalerChangement = (detail = {}) => {
    window.dispatchEvent(new CustomEvent('hors-ligne:maj', { detail }));
};

// Demande au navigateur de ne pas effacer les données de l'appareil (file des ventes) en cas de
// manque d'espace. Une seule demande par page ; le résultat est ignoré (la file fonctionne sans).
let persistanceDemandee = false;
function demanderPersistance() {
    if (persistanceDemandee) return;
    persistanceDemandee = true;
    try {
        const demande = navigator.storage?.persist?.();
        if (demande && typeof demande.catch === 'function') demande.catch(() => {});
    } catch (e) {
        // Navigateur sans API de stockage persistant : rien à faire
    }
}

export async function ajouter(vente) {
    if (!vente || typeof vente.uuid !== 'string' || vente.uuid === '' || vente.uuid === CLE_COMPTEUR) {
        throw new Error('Vente hors ligne sans identifiant');
    }
    await set(vente.uuid, vente, store);
    demanderPersistance();
    signalerChangement();
}

export async function lister() {
    const toutes = await entries(store);
    return toutes
        .filter(([cle, valeur]) => cle !== CLE_COMPTEUR && valeur && typeof valeur === 'object')
        .map(([, valeur]) => valeur)
        .sort((a, b) => String(a.vendu_le).localeCompare(String(b.vendu_le)));
}

export async function retirer(uuid) {
    if (uuid === CLE_COMPTEUR) return;
    await del(uuid, store);
    signalerChangement();
}

// Met à jour (ou efface avec null) le message d'erreur d'une vente encore en attente
// origine 'jeton' : refus global (abonnement…), effacé dès qu'un jeton est de nouveau obtenu
export async function marquerErreur(uuid, erreur, origine = null) {
    const vente = await get(uuid, store);
    if (!vente) return;
    if ((vente.erreur ?? null) === (erreur ?? null) && (vente.erreur_origine ?? null) === (erreur ? origine : null)) return;
    if (erreur) {
        vente.erreur = erreur;
        if (origine) vente.erreur_origine = origine;
        else delete vente.erreur_origine;
    } else {
        delete vente.erreur;
        delete vente.erreur_origine;
    }
    await set(uuid, vente, store);
    signalerChangement();
}

// « HL-0001 », « HL-0002 »… : compteur propre à l'appareil, incrémenté dans une transaction
export async function prochainNumeroProvisoire() {
    let numero = 0;
    await update(CLE_COMPTEUR, (valeur) => {
        numero = (Number.isInteger(valeur) ? valeur : 0) + 1;
        return numero;
    }, store);
    return 'HL-' + String(numero).padStart(4, '0');
}
