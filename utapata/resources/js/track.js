/**
 * Compte les clics de contact (appel, WhatsApp, itinéraire) pour les statistiques de l'admin.
 *
 * Les liens concernés portent data-track (type), data-business (id de la fiche) et data-source
 * (list, map ou page). L'envoi se fait en arrière-plan avec navigator.sendBeacon, qui survit au
 * départ vers l'appli Téléphone, WhatsApp ou Maps ; un échec (hors ligne) est simplement ignoré.
 */
const TRACK_URL = '/stats/clic';

const send = (data) => {
    try {
        if (navigator.sendBeacon && navigator.sendBeacon(TRACK_URL, data)) {
            return;
        }

        fetch(TRACK_URL, { method: 'POST', body: data, keepalive: true, credentials: 'same-origin' }).catch(() => {});
    } catch {
        // Le comptage ne doit jamais empêcher le lien de s'ouvrir.
    }
};

export function trackContactClicks() {
    document.addEventListener('click', (event) => {
        if (event.button !== 0) {
            return;
        }

        const link = event.target instanceof Element ? event.target.closest('a[data-track]') : null;

        if (!link || !link.dataset.business) {
            return;
        }

        const data = new FormData();
        data.append('business', link.dataset.business);
        data.append('type', link.dataset.track);

        if (link.dataset.source) {
            data.append('source', link.dataset.source);
        }

        send(data);
    }, true);
}
