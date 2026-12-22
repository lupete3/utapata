import Alpine from 'alpinejs';
import { preventDoubleClicks } from './busy';
import { trackContactClicks } from './track';
import { distanceInMeters, formatDistance, getPosition, normalize } from './geo';

/**
 * Bukavu, centre-ville : point de départ des cartes quand on ne connaît pas la position.
 */
const BUKAVU_CENTER = [-2.5083, 28.8608];

const strings = () => window.utapata?.strings ?? {};

/**
 * Nombre de cartes ajoutées à la liste à chaque fois qu'on approche du bas.
 * Toutes les fiches restent sur le téléphone (recherche, distance, hors ligne) : seul l'affichage
 * est progressif, pour ne pas créer des centaines de cartes d'un coup sur les petits téléphones.
 */
const LIST_PAGE_SIZE = 20;

/**
 * Distance (en pixels) avant le bas de la liste à laquelle on ajoute la tranche suivante.
 */
const LIST_PRELOAD_MARGIN_PX = 600;

/**
 * Temps d'arrêt sur une pharmacie de la liste avant de la montrer sur la carte : évite que la carte
 * s'agite quand le pointeur ne fait que traverser la liste.
 */
const HOVER_DELAY_MS = 120;

/**
 * Observateurs du bas de liste, gardés hors des données Alpine (un objet du navigateur
 * enveloppé dans la réactivité d'Alpine ne fonctionne plus).
 */
const listEndObservers = new WeakMap();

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
    results: [],
    visibleCount: LIST_PAGE_SIZE,
    query: '',
    commune: '',
    view: 'list',
    position: null,
    locating: false,
    locationError: '',
    mapMessage: strings().mapLoading,
    map: null,
    mapLoading: null,
    activeId: null,
    hoverTimer: null,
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

        // Liste filtrée et triée, recalculée seulement quand la recherche, la commune ou les distances changent.
        Alpine.effect(() => {
            this.results = this.filterAndSort();
        });

        this.$watch('results', () => this.map?.showItems(this.results));
        this.$watch('query', () => this.resetVisibleCount());
        this.$watch('commune', () => this.resetVisibleCount());

        // Les x-ref ne sont disponibles qu'une fois le composant affiché.
        this.$nextTick(() => this.observeListEnd());
    },

    get visibleResults() {
        return this.results.slice(0, this.visibleCount);
    },

    get remainingCount() {
        return Math.max(0, this.results.length - this.visibleCount);
    },

    resetVisibleCount() {
        this.visibleCount = LIST_PAGE_SIZE;
    },

    showMore() {
        if (this.remainingCount === 0) {
            return;
        }

        this.visibleCount += LIST_PAGE_SIZE;

        // L'observateur ne prévient que quand le bas de liste entre ou sort de l'écran : ce passage
        // peut être manqué quand on ajoute des cartes tout en bas. Le réobserver force une nouvelle
        // vérification ; s'il est encore proche (grand écran, défilement rapide), la tranche suivante suit.
        this.$nextTick(() => {
            const end = this.$refs.listEnd;
            const observer = end ? listEndObservers.get(end) : null;

            if (observer) {
                observer.unobserve(end);
                observer.observe(end);
            }
        });
    },

    observeListEnd() {
        const end = this.$refs.listEnd;

        if (!('IntersectionObserver' in window) || !end) {
            return;
        }

        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                this.showMore();
            }
        }, { rootMargin: `0px 0px ${LIST_PRELOAD_MARGIN_PX}px 0px` });

        observer.observe(end);
        listEndObservers.set(end, observer);
    },

    filterAndSort() {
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

    /**
     * Survol (ou focus clavier) d'une pharmacie de la liste, quand la carte est affichée à côté.
     */
    previewOnMap(item) {
        this.cancelPreview();

        if (item.lat === null || !this.map || this.$refs.map.offsetParent === null) {
            return;
        }

        this.hoverTimer = setTimeout(() => this.map.highlight(item.id), HOVER_DELAY_MS);
    },

    cancelPreview() {
        clearTimeout(this.hoverTimer);
    },

    /**
     * Équivalent du survol au toucher : ouvre l'onglet Carte, centré sur la pharmacie.
     */
    async openOnMap(item) {
        this.view = 'map';
        await this.renderMap();
        this.$refs.map.scrollIntoView({ block: 'center' });
        this.map?.highlight(item.id, { centered: true });
    },

    /**
     * Retour à la liste : on retrouve la pharmacie qu'on regardait sur la carte.
     */
    showList() {
        this.view = 'list';

        if (this.activeId !== null) {
            this.$nextTick(() => document.getElementById(`pharmacie-${this.activeId}`)?.scrollIntoView({ block: 'center' }));
        }
    },

    showMap() {
        this.view = 'map';
        this.renderMap();
    },

    async renderMap() {
        if (this.map) {
            await this.$nextTick();
            this.map.refresh();

            return;
        }

        // Un seul chargement à la fois : une deuxième carte effacerait la première.
        this.mapLoading ??= this.createMap().finally(() => (this.mapLoading = null));
        await this.mapLoading;
    },

    async createMap() {
        try {
            const { createDirectoryMap } = await loadMap();
            await this.$nextTick();
            this.map = createDirectoryMap(this.$refs.map, BUKAVU_CENTER, strings(), (id) => (this.activeId = id));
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

/**
 * Proposition d'installation (Android / Chrome) : l'événement peut arriver avant Alpine, on le garde ici.
 */
let deferredInstallPrompt = null;
window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;
    window.dispatchEvent(new CustomEvent('utapata:installable'));
});

const INSTALL_DISMISSED_KEY = 'utapata-install-dismissed-at';
const INSTALL_DISMISS_DAYS = 30;

const isStandalone = () => window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
const isIos = () => /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

function installRecentlyDismissed() {
    const dismissedAt = Number(localStorage.getItem(INSTALL_DISMISSED_KEY) ?? 0);

    return Date.now() - dismissedAt < INSTALL_DISMISS_DAYS * 24 * 60 * 60 * 1000;
}

/**
 * Bandeaux communs à toutes les pages : hors ligne, installation, tutoriel iPhone.
 */
Alpine.data('appShell', (generatedAt) => ({
    online: navigator.onLine,
    canInstall: false,
    showIosHint: false,
    savedAtLabel: '',

    init() {
        window.addEventListener('online', () => (this.online = true));
        window.addEventListener('offline', () => (this.online = false));

        const savedAt = new Date(generatedAt);
        if (!Number.isNaN(savedAt.getTime())) {
            this.savedAtLabel = new Intl.DateTimeFormat(window.utapata?.locale ?? 'fr', { dateStyle: 'medium', timeStyle: 'short' }).format(savedAt);
        }

        if (isStandalone() || installRecentlyDismissed()) {
            return;
        }

        this.canInstall = deferredInstallPrompt !== null;
        window.addEventListener('utapata:installable', () => (this.canInstall = true));
        window.addEventListener('appinstalled', () => (this.canInstall = false));
        this.showIosHint = isIos();
    },

    async install() {
        if (!deferredInstallPrompt) {
            return;
        }
        deferredInstallPrompt.prompt();
        await deferredInstallPrompt.userChoice;
        deferredInstallPrompt = null;
        this.canInstall = false;
    },

    dismiss() {
        localStorage.setItem(INSTALL_DISMISSED_KEY, String(Date.now()));
        this.canInstall = false;
        this.showIosHint = false;
    },
}));

/**
 * Service worker : met la page et ses fichiers de côté pour la consultation hors ligne.
 */
if ('serviceWorker' in navigator) {
    window.addEventListener('load', async () => {
        try {
            await navigator.serviceWorker.register('/sw.js');
            const registration = await navigator.serviceWorker.ready;
            const assetUrls = performance.getEntriesByType('resource')
                .map((entry) => entry.name)
                .filter((url) => url.startsWith(`${location.origin}/build/`));
            registration.active?.postMessage({ type: 'cache-current-page', pageUrl: location.href, assetUrls });
        } catch {
            // Navigateur sans service worker ou page non sécurisée (HTTP) : l'appli marche quand même en ligne.
        }
    });
}

preventDoubleClicks();
trackContactClicks();

window.Alpine = Alpine;
Alpine.start();
