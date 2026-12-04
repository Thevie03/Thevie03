// Données Alpine du bandeau hors ligne (resources/views/components/ui/bandeau-hors-ligne.blade.php).
// Les textes sont affichés avec x-text (jamais interprétés comme du HTML).
import { lister } from './file';
import { envoyer, etat, utilisateurCourant } from './synchro';

const regrouper = (ventes, cle) => {
    const groupes = new Map();
    ventes.forEach((vente) => {
        const valeur = cle(vente);
        groupes.set(valeur, (groupes.get(valeur) || 0) + 1);
    });
    return [...groupes.entries()].map(([valeur, nombre]) => ({ valeur, nombre }));
};

export default () => ({
    enLigne: navigator.onLine,
    mesVentes: 0,
    enAttente: 0,
    refusees: [],
    autres: [],
    erreurSession: false,
    envoi: false,
    envoyees: 0,
    minuterieEnvoyees: null,
    lecture: 0,

    init() {
        window.addEventListener('hors-ligne:maj', (e) => this.actualiser(e.detail || {}));
        this.actualiser({});
    },

    async actualiser(detail) {
        this.enLigne = navigator.onLine;
        this.envoi = etat.envoi;
        this.erreurSession = etat.erreur === 'session';

        if (detail.envoi && detail.envoi.envoyees > 0) {
            this.envoyees = detail.envoi.envoyees;
            clearTimeout(this.minuterieEnvoyees);
            this.minuterieEnvoyees = setTimeout(() => {
                this.envoyees = 0;
            }, 5000);
        }

        const numero = ++this.lecture;
        let ventes = [];
        try {
            ventes = await lister();
        } catch (e) {
            ventes = [];
        }
        if (numero !== this.lecture) return; // une lecture plus récente est en cours
        const moi = utilisateurCourant();
        const miennes = moi ? ventes.filter((v) => Number(v.vendeur_id) === moi.id) : [];
        const autres = moi ? ventes.filter((v) => Number(v.vendeur_id) !== moi.id) : ventes;

        this.mesVentes = miennes.length;
        this.enAttente = miennes.filter((v) => !v.erreur).length;
        this.refusees = regrouper(miennes.filter((v) => v.erreur), (v) => String(v.erreur))
            .map(({ valeur, nombre }) => ({ cle: valeur, texte: `${nombre} vente(s) refusée(s) : ${valeur}` }));
        this.autres = regrouper(autres, (v) => String(v.vendeur_nom || 'un autre vendeur'))
            .map(({ valeur, nombre }) => ({ cle: valeur, texte: `${nombre} vente(s) de ${valeur} en attente — ${valeur} doit se reconnecter` }));
        // Icônes des lignes ajoutées par x-for
        this.$nextTick(() => window.renderIcons && window.renderIcons());
    },

    get texteHorsConnexion() {
        return `Hors connexion — ${this.mesVentes} vente(s) en attente d'envoi`;
    },
    get texteSession() {
        return `Reconnectez-vous pour envoyer ${this.mesVentes} vente(s) en attente`;
    },
    get texteEnAttente() {
        return `${this.enAttente} vente(s) en attente d'envoi`;
    },
    get texteEnvoyees() {
        return `${this.envoyees} vente(s) envoyée(s)`;
    },

    get afficherHorsConnexion() {
        return !this.enLigne;
    },
    get afficherSession() {
        return this.enLigne && this.erreurSession && this.mesVentes > 0;
    },
    get afficherEnAttente() {
        return this.enLigne && !this.erreurSession && this.enAttente > 0;
    },
    get visible() {
        return this.afficherHorsConnexion || this.afficherSession || this.afficherEnAttente
            || this.refusees.length > 0 || this.autres.length > 0 || this.envoyees > 0;
    },

    async envoyerMaintenant() {
        if (this.envoi) return;
        this.envoi = true;
        try {
            await envoyer();
        } finally {
            this.envoi = etat.envoi;
        }
    },
});
