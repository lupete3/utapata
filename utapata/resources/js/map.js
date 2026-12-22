/**
 * Cartes Leaflet + OpenStreetMap. Ce module est chargé à la demande (import dynamique) :
 * il n'est téléchargé que lorsqu'une carte s'affiche.
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { formatDistance } from './geo';

const TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const ATTRIBUTION = '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

const pinIcon = (verified = true) => L.divIcon({
    className: '',
    html: `<div class="utapata-pin${verified ? '' : ' utapata-pin--unverified'}"></div>`,
    iconSize: [18, 18],
    iconAnchor: [9, 18],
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
 * Détails d'une pharmacie, affichés dans la bulle de la carte.
 */
function popupHtml(item, strings) {
    const place = [item.commune, item.quartier, item.avenue].filter(Boolean).map(escapeHtml).join(' · ');
    const badge = item.verified ? `✓ ${strings.verified}` : strings.unverified;
    const contact = (type, href, label, newTab) => (href
        ? `<a href="${escapeHtml(href)}"${newTab ? ' target="_blank" rel="noopener"' : ''} data-track="${type}" data-source="map" data-business="${Number(item.id)}">${escapeHtml(label)}</a>`
        : '');

    return `<strong class="utapata-popup__name">${escapeHtml(item.name)}</strong>`
        + `<div class="utapata-popup__badges"><span class="${item.verified ? 'badge-verified' : 'badge-unverified'}">${escapeHtml(badge)}</span>`
        + (item.distance === null ? '' : `<b>${escapeHtml(formatDistance(item.distance))}</b>`) + '</div>'
        + `<div>${place}</div>`
        + (item.landmark ? `<div>${escapeHtml(item.landmark)}</div>` : '')
        + '<div class="utapata-popup__links">'
        + `<a href="${escapeHtml(item.url)}" data-busy>${escapeHtml(strings.details)}</a>`
        + contact('directions', item.directions, strings.directions, true)
        + contact('call', item.tel, strings.call, false)
        + contact('whatsapp', item.whatsapp, 'WhatsApp', true)
        + '</div>';
}

/**
 * Carte de l'accueil : un marqueur par pharmacie et la position de l'utilisateur.
 * Une seule pharmacie à la fois est mise en avant (marqueur agrandi et bulle de détails) ;
 * onActiveChange reçoit son id, ou null quand la bulle se ferme.
 */
export function createDirectoryMap(element, center, strings, onActiveChange) {
    const map = baseMap(element, center, 14);
    const markers = L.layerGroup().addTo(map);
    const entries = new Map();
    let userMarker = null;
    let active = null;
    let hasFittedOnce = false;

    const setHighlighted = (marker, highlighted) => {
        marker.getElement()?.firstElementChild?.classList.toggle('utapata-pin--active', highlighted);
        marker.setZIndexOffset(highlighted ? 1000 : 0);
    };

    /**
     * movesMap : déplace la carte si la bulle sort du cadre. Désactivé au survol d'un marqueur,
     * sinon il glisserait sous le pointeur.
     */
    const activate = (id, movesMap) => {
        const entry = entries.get(id);

        if (!entry || (active?.id === id && !movesMap)) {
            return;
        }

        const popup = L.popup({
            className: 'utapata-popup',
            offset: [0, -32],
            maxWidth: 250,
            autoPan: movesMap,
            // Évite les boutons de zoom, sauf sur téléphone où la bulle occupe presque toute la largeur.
            autoPanPaddingTopLeft: [map.getSize().x < 400 ? 16 : 52, 16],
            autoPanPaddingBottomRight: [16, 16],
        }).setLatLng(entry.marker.getLatLng()).setContent(popupHtml(entry.item, strings));

        // Ouvrir une bulle ferme la précédente, ce qui remet son marqueur à sa taille normale.
        popup.openOn(map);
        active = { id, popup, marker: entry.marker };
        setHighlighted(entry.marker, true);
        onActiveChange(id);
    };

    map.on('popupclose', ({ popup }) => {
        if (active?.popup === popup) {
            setHighlighted(active.marker, false);
            active = null;
            onActiveChange(null);
        }
    });

    return {
        showItems(items) {
            map.closePopup();
            markers.clearLayers();
            entries.clear();
            const points = [];

            items.filter((item) => item.lat !== null).forEach((item) => {
                const marker = L.marker([item.lat, item.lng], { icon: pinIcon(item.verified), title: item.name })
                    .on('mouseover', () => activate(item.id, false))
                    .on('click', () => activate(item.id, true))
                    .on('keypress', (event) => event.originalEvent.key === 'Enter' && activate(item.id, true))
                    .addTo(markers);
                entries.set(item.id, { item, marker });
                points.push([item.lat, item.lng]);
            });

            if (points.length > 0 && !userMarker) {
                // Premier cadrage sans animation : elle annulerait un centrage demandé juste après (highlight).
                map.fitBounds(points, { padding: [30, 30], maxZoom: 16, animate: hasFittedOnce });
                hasFittedOnce = true;
            }
        },

        /**
         * Met une pharmacie en avant depuis la liste ; centered : recentre et rapproche la carte sur elle.
         */
        highlight(id, { centered = false } = {}) {
            const entry = entries.get(id);

            if (entry && centered) {
                map.setView(entry.marker.getLatLng(), Math.max(map.getZoom(), 16), { animate: false });
            }

            activate(id, true);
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
