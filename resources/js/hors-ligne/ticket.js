// Ticket d'une vente hors ligne : <template id="ticket-hors-ligne"> (même présentation que
// ventes/facture.blade.php) rempli uniquement avec textContent, puis imprimé dans une iframe cachée.

const LIBELLES_MODES = { especes: 'Espèces', mobile_money: 'Mobile Money', carte: 'Carte bancaire' };

const entier = (valeur) => {
    const n = Math.round(Number(valeur));
    return Number.isFinite(n) ? n : 0;
};

// Même rendu que number_format($x, 0, ',', ' ')
export const formaterMontant = (valeur) => String(entier(valeur)).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');

const deuxChiffres = (n) => String(n).padStart(2, '0');

export function formaterDate(valeur) {
    const date = valeur ? new Date(valeur) : new Date();
    if (Number.isNaN(date.getTime())) return '';
    return `${deuxChiffres(date.getDate())}/${deuxChiffres(date.getMonth() + 1)}/${date.getFullYear()} `
        + `${deuxChiffres(date.getHours())}:${deuxChiffres(date.getMinutes())}`;
}

const modele = () => document.getElementById('ticket-hors-ligne');

// Coordonnées de la boutique intégrées à la page du point de vente (disponibles hors ligne)
export function boutiqueDuTicket() {
    const element = modele();
    if (!element) return null;
    return {
        nom: element.dataset.boutiqueNom || '',
        adresse: element.dataset.boutiqueAdresse || '',
        telephone: element.dataset.boutiqueTelephone || '',
        email: element.dataset.boutiqueEmail || '',
    };
}

export function calculerTotaux(vente) {
    const sousTotal = (vente.lignes || []).reduce((somme, ligne) => somme + entier(ligne.prix_unitaire) * entier(ligne.quantite), 0);
    const remise = Math.min(Math.max(entier(vente.remise), 0), sousTotal);
    const total = sousTotal - remise;
    const saisis = (vente.paiements || []).reduce((somme, p) => somme + Math.max(entier(p.montant), 0), 0);
    // Comme le serveur : sans montant saisi, la vente est réglée en totalité
    const paye = saisis > 0 ? Math.min(saisis, total) : total;
    return { sousTotal, remise, total, paye, reste: total - paye };
}

function libelleModes(vente) {
    const modes = [...new Set((vente.paiements || []).filter((p) => entier(p.montant) > 0).map((p) => p.mode))];
    if (modes.length === 0 && vente.paiements && vente.paiements[0]) modes.push(vente.paiements[0].mode);
    if (modes.length === 0) modes.push('especes');
    return modes.map((mode) => LIBELLES_MODES[mode] || String(mode)).join(', ');
}

/** Construit le contenu du ticket (DocumentFragment) à partir du modèle de la page. */
export function construireTicket(vente) {
    const element = modele();
    if (!element) throw new Error('Modèle du ticket hors ligne absent');
    const fragment = element.content.cloneNode(true);

    const remplir = (champ, valeur) => {
        fragment.querySelectorAll(`[data-champ="${champ}"]`).forEach((el) => {
            el.textContent = valeur == null ? '' : String(valeur);
        });
    };
    const garder = (bloc, visible) => {
        if (visible) return;
        fragment.querySelectorAll(`[data-bloc="${bloc}"]`).forEach((el) => el.remove());
    };

    const boutique = vente.boutique || boutiqueDuTicket() || {};
    remplir('boutique-nom', boutique.nom);
    remplir('boutique-adresse', boutique.adresse);
    remplir('boutique-telephone', boutique.telephone);
    remplir('boutique-email', boutique.email);
    garder('boutique-email', !!boutique.email);

    remplir('numero', vente.numero_provisoire);
    remplir('date', formaterDate(vente.vendu_le));

    garder('client', !!vente.client_nom);
    garder('client-telephone', !!vente.client_nom && !!vente.client_telephone);
    garder('anonyme', !vente.client_nom);
    remplir('client-nom', vente.client_nom);
    remplir('client-telephone', vente.client_telephone);
    remplir('vendeur', vente.vendeur_nom);

    const modeleLigne = fragment.querySelector('[data-ligne]');
    if (modeleLigne) {
        (vente.lignes || []).forEach((ligne) => {
            const copie = modeleLigne.cloneNode(true);
            copie.removeAttribute('data-ligne');
            const quantite = entier(ligne.quantite);
            const prix = entier(ligne.prix_unitaire);
            copie.querySelector('[data-colonne="nom"]').textContent = String(ligne.nom ?? '');
            copie.querySelector('[data-colonne="quantite"]').textContent = String(quantite);
            copie.querySelector('[data-colonne="prix"]').textContent = formaterMontant(prix);
            copie.querySelector('[data-colonne="total"]').textContent = formaterMontant(prix * quantite);
            modeleLigne.parentNode.insertBefore(copie, modeleLigne);
        });
        modeleLigne.remove();
    }

    const totaux = calculerTotaux(vente);
    remplir('sous-total', formaterMontant(totaux.sousTotal) + ' FCFA');
    remplir('remise', '-' + formaterMontant(totaux.remise) + ' FCFA');
    garder('remise', totaux.remise > 0);
    remplir('total', formaterMontant(totaux.total) + ' FCFA');
    remplir('paye', formaterMontant(totaux.paye) + ' FCFA');
    remplir('reste', formaterMontant(totaux.reste) + ' FCFA');
    garder('partiel', totaux.reste > 0);
    remplir('mode', libelleModes(vente));

    remplir('notes', vente.notes);
    garder('notes', !!vente.notes);
    remplir('genere-le', formaterDate(new Date().toISOString()));

    return fragment;
}

/** Imprime le ticket d'une vente hors ligne via une iframe cachée. */
export function imprimerTicket(vente) {
    const fragment = construireTicket(vente);

    const iframe = document.createElement('iframe');
    iframe.setAttribute('aria-hidden', 'true');
    iframe.setAttribute('tabindex', '-1');
    iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;opacity:0;pointer-events:none;';
    document.body.appendChild(iframe);

    const doc = iframe.contentDocument;
    // Squelette fixe, sans aucune donnée : le contenu est ajouté ensuite en nœuds DOM
    doc.open();
    doc.write('<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title></title></head><body></body></html>');
    doc.close();
    doc.title = 'Ticket ' + String(vente.numero_provisoire ?? '');
    doc.body.appendChild(doc.importNode(fragment, true));

    let retire = false;
    const retirer = () => {
        if (retire) return;
        retire = true;
        iframe.remove();
    };
    iframe.contentWindow.addEventListener('afterprint', () => setTimeout(retirer, 500));
    setTimeout(retirer, 120000);

    iframe.contentWindow.focus();
    iframe.contentWindow.print();
}
