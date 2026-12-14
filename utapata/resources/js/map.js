/**
 * Cartes Leaflet + OpenStreetMap. Ce module est chargé à la demande (import dynamique) :
 * il n'est téléchargé que lorsqu'une carte s'affiche.
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const ATTRIBUTION = '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

const pinIcon = (verified = true) => L.divIcon({
    className: '',
    html: `<div class="utapata-pin${verified ? '' : ' utapata-pin--unverified'}"></div>`,
    iconSize: [18, 18],
    iconAnchor: [9, 18],
    popupAnchor: [0, -18],
});

const meIcon = L.divIcon({ className: '', html: '<div class="utapata-me"></div>', iconSize: [16, 16], iconAnchor: [8, 8] });

const escapeHtml = (text) => String(text ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);

function baseMap(element, center, zoom) {
    element.replaceChildren();
    const map = L.map(element, { zoomControl: true, attributionControl: true }).setView(center, zoom);
    L.tileLayer(TILE_URL, { maxZoom: 19, attribution: ATTRIBUTION }).addTo(map);

    return map;
}

/**
 * Carte de l'accueil : un marqueur par pharmacie et la position de l'utilisateur.
 */
export function createDirectoryMap(element, center, strings) {
    const map = baseMap(element, center, 14);
    const markers = L.layerGroup().addTo(map);
    let userMarker = null;

    return {
        showItems(items) {
            markers.clearLayers();
            const points = [];

            items.filter((item) => item.lat !== null).forEach((item) => {
                const popup = `<strong>${escapeHtml(item.name)}</strong><br>${escapeHtml(item.landmark ?? item.commune)}<br>`
                    + `<a href="${escapeHtml(item.url)}" data-busy>${escapeHtml(strings.details)}</a>`
                    + (item.directions ? ` · <a href="${escapeHtml(item.directions)}" target="_blank" rel="noopener" data-track="directions" data-source="map" data-business="${Number(item.id)}">${escapeHtml(strings.directions)}</a>` : '');
                L.marker([item.lat, item.lng], { icon: pinIcon(item.verified), title: item.name }).bindPopup(popup).addTo(markers);
                points.push([item.lat, item.lng]);
            });

            if (points.length > 0 && !userMarker) {
                map.fitBounds(points, { padding: [30, 30], maxZoom: 16 });
            }
        },

        showUser(position) {
            userMarker?.remove();
            userMarker = L.marker(position, { icon: meIcon, title: strings.youAreHere }).addTo(map);
            map.setView(position, Math.max(map.getZoom(), 15));
        },

        refresh() {
            map.invalidateSize();
        },
    };
}

/**
 * Mini-carte de la fiche : un seul point.
 */
export function createPointMap(element, point, verified) {
    const map = baseMap(element, point, 17);
    L.marker(point, { icon: pinIcon(verified) }).addTo(map);

    return map;
}

/**
 * Carte du formulaire d'ajout : un point déplaçable, qu'on place en touchant la carte.
 */
export function createLocationPicker(element, center, hasPoint, onChange) {
    const map = baseMap(element, center, hasPoint ? 17 : 14);
    let marker = null;

    const place = (latlng) => {
        if (marker) {
            marker.setLatLng(latlng);
        } else {
            marker = L.marker(latlng, { icon: pinIcon(true), draggable: true }).addTo(map);
            marker.on('dragend', () => {
                const { lat, lng } = marker.getLatLng();
                onChange(lat, lng);
            });
        }
    };

    if (hasPoint) {
        place(center);
    }

    map.on('click', (event) => {
        place(event.latlng);
        onChange(event.latlng.lat, event.latlng.lng);
    });

    return {
        moveTo(point) {
            place(point);
            map.setView(point, 17);
        },

        /**
         * Affiche un point saisi à la main, sans changer le zoom (recentre seulement s'il sort de l'écran).
         */
        show(point) {
            place(point);
            if (!map.getBounds().contains(point)) {
                map.panTo(point);
            }
        },
    };
}
