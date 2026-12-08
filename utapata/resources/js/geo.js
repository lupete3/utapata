/**
 * Outils de géolocalisation, sans dépendance : calculés dans le téléphone, même hors ligne.
 */

const EARTH_RADIUS_METERS = 6371000;

const toRadians = (degrees) => (degrees * Math.PI) / 180;

/**
 * Distance « à vol d'oiseau » entre deux points, en mètres (formule de Haversine).
 */
export function distanceInMeters(lat1, lng1, lat2, lng2) {
    const dLat = toRadians(lat2 - lat1);
    const dLng = toRadians(lng2 - lng1);
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRadians(lat1)) * Math.cos(toRadians(lat2)) * Math.sin(dLng / 2) ** 2;

    return 2 * EARTH_RADIUS_METERS * Math.asin(Math.sqrt(a));
}

/**
 * « 350 m », « 1,2 km », selon la langue de la page.
 */
export function formatDistance(meters) {
    if (meters === null || meters === undefined) {
        return '';
    }

    const locale = window.utapata?.locale ?? 'fr';

    if (meters < 1000) {
        return `${Math.max(10, Math.round(meters / 10) * 10)} m`;
    }

    return `${new Intl.NumberFormat(locale, { maximumFractionDigits: meters < 10000 ? 1 : 0 }).format(meters / 1000)} km`;
}

/**
 * Texte en minuscules sans accents, pour une recherche tolérante (« grace » trouve « Grâce »).
 */
export function normalize(text) {
    return (text ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

/**
 * Position actuelle du téléphone, sous forme de promesse.
 */
export function getPosition(options = { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 }) {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject({ code: 2 });

            return;
        }

        navigator.geolocation.getCurrentPosition(resolve, reject, options);
    });
}
