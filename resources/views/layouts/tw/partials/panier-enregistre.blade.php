{{-- Vente du point de vente confirmée par le serveur : le panier sauvegardé sur l'appareil (même uuid)
     est effacé. Jusque-là il est conservé, pour qu'un rechargement après une coupure ne fasse pas
     ressaisir la vente sous un nouvel identifiant. S'exécute avant la restauration du panier du POS. --}}
@if (is_string(session('vente_uuid_enregistree')) && session('vente_uuid_enregistree') !== '')
    <script data-vente-uuid-enregistree="{{ session('vente_uuid_enregistree') }}">
        (function () {
            var script = document.currentScript;
            var uuid = script ? script.getAttribute('data-vente-uuid-enregistree') : null;
            if (!uuid) return;
            try {
                var brut = localStorage.getItem('vente_pos_panier_encours');
                var sauvegarde = brut ? JSON.parse(brut) : null;
                if (sauvegarde && sauvegarde.uuid === uuid) {
                    localStorage.removeItem('vente_pos_panier_encours');
                }
            } catch (e) {
                // Stockage indisponible ou illisible : rien à effacer
            }
        })();
    </script>
@endif
