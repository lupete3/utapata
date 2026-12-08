/**
 * Service worker d'Utapata.
 *
 * - Pages (accueil, fiches) : réseau d'abord ; si le réseau est lent (plus de 4 s) ou absent, la dernière
 *   version enregistrée est affichée. L'accueil contient toute la liste : elle reste donc consultable hors ligne.
 * - Fichiers compilés (/build), images, icônes : cache d'abord (leurs noms changent à chaque version).
 * - Tuiles de carte, administration, formulaires (POST) : jamais mis en cache.
 *
 * Changer CACHE_VERSION efface les anciens caches au prochain chargement.
 */
const CACHE_VERSION = 'v1';
const STATIC_CACHE = `utapata-static-${CACHE_VERSION}`;
const PAGES_CACHE = `utapata-pages-${CACHE_VERSION}`;
const OFFLINE_URL = '/offline.html';
const NETWORK_TIMEOUT_MS = 4000;
const MAX_PAGES = 60;

const PRECACHE = [OFFLINE_URL, '/favicon.svg', '/images/logo-mark.svg', '/images/icon-192.png'];

/** Chemins jamais mis en cache : administration et ses dépendances. */
const BYPASS_PREFIXES = ['/admin', '/livewire', '/filament', '/js/filament', '/css/filament', '/up'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key.startsWith('utapata-') && ![STATIC_CACHE, PAGES_CACHE].includes(key)).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

/** Une réponse peut être enregistrée si elle est complète, de notre site, et sans « no-store ». */
function isCacheable(response) {
    return response && response.ok && response.type === 'basic' && !(response.headers.get('Cache-Control') ?? '').includes('no-store');
}

/** Garde au plus MAX_PAGES pages enregistrées (les plus anciennes partent d'abord). */
async function trimPages() {
    const cache = await caches.open(PAGES_CACHE);
    const keys = await cache.keys();
    await Promise.all(keys.slice(0, Math.max(0, keys.length - MAX_PAGES)).map((key) => cache.delete(key)));
}

/** Adresse de la page sans paramètres (« ?source=pwa ») : une seule copie par page. */
function pageKey(url) {
    const clean = new URL(url);
    clean.search = '';

    return clean.href;
}

async function savePage(url, response) {
    if (!isCacheable(response)) {
        return;
    }
    const cache = await caches.open(PAGES_CACHE);
    await cache.put(pageKey(url), response);
    await trimPages();
}

async function handleNavigation(request) {
    const network = fetch(request).then(async (response) => {
        await savePage(request.url, response.clone());

        return response;
    });

    network.catch(() => {});
    const timeout = new Promise((resolve) => setTimeout(resolve, NETWORK_TIMEOUT_MS));

    try {
        const fast = await Promise.race([network, timeout]);
        if (fast) {
            return fast;
        }
        const cached = await caches.match(pageKey(request.url));

        return cached ?? (await network);
    } catch {
        return (await caches.match(pageKey(request.url))) ?? (await caches.match(OFFLINE_URL));
    }
}

async function handleStatic(request) {
    const cached = await caches.match(request);
    if (cached) {
        return cached;
    }
    const response = await fetch(request);
    if (isCacheable(response)) {
        const cache = await caches.open(STATIC_CACHE);
        await cache.put(request, response.clone());
    }

    return response;
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin || BYPASS_PREFIXES.some((prefix) => url.pathname.startsWith(prefix))) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(handleNavigation(request));

        return;
    }

    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/images/') || /\.(svg|png|ico|webp)$/.test(url.pathname)) {
        event.respondWith(handleStatic(request));
    }
});

/**
 * La page demande d'enregistrer sa propre adresse et ses fichiers dès la première visite
 * (avant l'installation du service worker, ces requêtes ne sont pas passées par lui).
 */
self.addEventListener('message', (event) => {
    if (event.data?.type !== 'cache-current-page') {
        return;
    }

    const { pageUrl, assetUrls = [] } = event.data;
    event.waitUntil((async () => {
        try {
            const response = await fetch(pageUrl, { credentials: 'same-origin' });
            await savePage(pageUrl, response);
            const staticCache = await caches.open(STATIC_CACHE);
            await Promise.all(assetUrls
                .filter((asset) => new URL(asset).origin === self.location.origin)
                .map((asset) => staticCache.match(asset).then((hit) => hit ?? staticCache.add(asset)).catch(() => {})));
        } catch {
            // Hors ligne au moment de la demande : rien à enregistrer.
        }
    })());
});
