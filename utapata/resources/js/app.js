import Alpine from 'alpinejs';
import { distanceInMeters, formatDistance, getPosition, normalize } from './geo';

/**
 * Bukavu, centre-ville : point de départ des cartes quand on ne connaît pas la position.
 */
const BUKAVU_CENTER = [-2.5083, 28.8608];

const strings = () => window.utapata?.strings ?? {};

/**
 * Charge Leaflet seulement quand une carte est affichée (économise les données sur la liste).
 */
const loadMap = () => import('./map');

/**
 * Message d'erreur lisible pour une erreur de géolocalisation.
 */
function locationErrorMessage(error) {
    return error?.code === 1 ? strings().locationDenied : strings().locationUnavailable;
}

/**
 * Accueil : recherche, filtre par commune, tri par distance, carte.
 */
Alpine.data('directory', () => ({
    items: [],
    query: '',
    commune: '',
    view: 'list',
    position: null,
    locating: false,
    locationError: '',
    mapMessage: strings().mapLoading,
    map: null,
    strings: strings(),

    init() {
        const raw = document.getElementById('directory-data')?.textContent ?? '[]';
        this.items = JSON.parse(raw).map((item) => ({
            ...item,
            distance: null,
            searchText: normalize([item.name, item.commune, item.quartier, item.avenue, item.landmark].filter(Boolean).join(' ')),
        }));

        if (window.matchMedia('(min-width: 1024px)').matches) {
            this.renderMap();
        }

        navigator.permissions?.query({ name: 'geolocation' }).then((status) => {
            if (status.state === 'granted') {
                this.locate();
            }
        }).catch(() => {});

        this.$watch('results', () => this.map?.showItems(this.results));
    },

    get results() {
        const query = normalize(this.query);

        return this.items
            .filter((item) => (this.commune === '' || item.communeSlug === this.commune) && (query === '' || item.searchText.includes(query)))
            .sort((a, b) => {
                if (a.premium !== b.premium) {
                    return a.premium ? -1 : 1;
                }
                if (a.distance !== null && b.distance !== null) {
                    return a.distance - b.distance;
                }
                if (a.distance !== b.distance) {
                    return a.distance === null ? 1 : -1;
                }

                return a.name.localeCompare(b.name);
            });
    },

    formatDistance,

    async locate() {
        this.locating = true;
        this.locationError = '';

        try {
            const { latitude, longitude } = (await getPosition()).coords;
            this.position = [latitude, longitude];
            this.items.forEach((item) => {
                item.distance = item.lat === null ? null : distanceInMeters(latitude, longitude, item.lat, item.lng);
            });
            this.map?.showUser(this.position);
        } catch (error) {
            this.locationError = locationErrorMessage(error);
        } finally {
            this.locating = false;
        }
    },

    showList() {
        this.view = 'list';
    },

    showMap() {
        this.view = 'map';
        this.renderMap();
    },

    async renderMap() {
        if (this.map) {
            this.$nextTick(() => this.map.refresh());

            return;
        }

        try {
            const { createDirectoryMap } = await loadMap();
            await this.$nextTick();
            this.map = createDirectoryMap(this.$refs.map, BUKAVU_CENTER, strings());
            this.map.showItems(this.results);
            if (this.position) {
                this.map.showUser(this.position);
            }
        } catch {
            this.mapMessage = strings().mapOffline;
        }
    },
}));

/**
 * Fiche : distance depuis l'utilisateur, mini-carte, partage.
 */
Alpine.data('businessPage', (business) => ({
    distance: null,
    shared: false,
    mapMessage: strings().mapLoading,

    async init() {
        if (business.lat === null) {
            return;
        }

        navigator.permissions?.query({ name: 'geolocation' }).then(async (status) => {
            if (status.state === 'granted') {
                const { latitude, longitude } = (await getPosition()).coords;
                this.distance = distanceInMeters(latitude, longitude, business.lat, business.lng);
            }
        }).catch(() => {});

        try {
            const { createPointMap } = await loadMap();
            createPointMap(this.$refs.map, [business.lat, business.lng], business.verified);
        } catch {
            this.mapMessage = strings().mapOffline;
        }
    },

    formatDistance,

    async share() {
        const data = { title: business.name, url: window.location.href };

        try {
            if (navigator.share) {
                await navigator.share(data);

                return;
            }
            await navigator.clipboard.writeText(data.url);
            this.shared = true;
            setTimeout(() => (this.shared = false), 2500);
        } catch {
            // Partage annulé par l'utilisateur : rien à faire.
        }
    },
}));

/**
 * Formulaire d'ajout : quartiers selon la commune, position par GPS ou sur la carte.
 */
Alpine.data('addBusinessForm', (options) => ({
    communes: options.communes,
    communeId: options.communeId ? String(options.communeId) : '',
    quartierId: options.quartierId ? String(options.quartierId) : '',
    lat: options.lat ?? '',
    lng: options.lng ?? '',
    accuracy: null,
    locating: false,
    locationError: '',
    mapMessage: strings().mapLoading,
    picker: null,
    strings: strings(),

    async init() {
        this.$watch('communeId', () => {
            if (!this.quartiers.some((quartier) => String(quartier.id) === String(this.quartierId))) {
                this.quartierId = '';
            }
        });

        try {
            const { createLocationPicker } = await loadMap();
            const start = this.hasPoint() ? [Number(this.lat), Number(this.lng)] : null;
            this.picker = createLocationPicker(this.$refs.map, start ?? BUKAVU_CENTER, start !== null, (lat, lng) => {
                this.lat = lat.toFixed(7);
                this.lng = lng.toFixed(7);
            });
        } catch {
            this.mapMessage = strings().mapOffline;
        }

        const showTypedPoint = () => {
            if (this.picker && this.hasPoint()) {
                this.picker.show([Number(this.lat), Number(this.lng)]);
            }
        };
        this.$watch('lat', showTypedPoint);
        this.$watch('lng', showTypedPoint);
    },

    get quartiers() {
        return this.communes.find((commune) => String(commune.id) === String(this.communeId))?.quartiers ?? [];
    },

    hasPoint() {
        return this.lat !== '' && this.lng !== '' && !Number.isNaN(Number(this.lat)) && !Number.isNaN(Number(this.lng));
    },

    async useMyPosition() {
        this.locating = true;
        this.locationError = '';

        try {
            const { latitude, longitude, accuracy } = (await getPosition({ enableHighAccuracy: true, timeout: 20000, maximumAge: 0 })).coords;
            this.lat = latitude.toFixed(7);
            this.lng = longitude.toFixed(7);
            this.accuracy = Math.round(accuracy);
            this.picker?.moveTo([latitude, longitude]);
        } catch (error) {
            this.locationError = locationErrorMessage(error);
        } finally {
            this.locating = false;
        }
    },
}));

window.Alpine = Alpine;
Alpine.start();
