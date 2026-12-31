/* Simple offline-first-ish service worker for PWA shell.
   Note: does not cache POST requests. */

const CACHE_NAME = 'ace-admin-v3';

const PRECACHE_URLS = [
  '/',
  '/dashboard',
  '/offline.html',
  '/manifest.webmanifest',
  '/icons/ace-mark.png',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_URLS)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    Promise.all([
      caches.keys().then((keys) =>
        Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
      ),
      self.clients.claim(),
    ])
  );
});

// Pages fetched ahead of a click. Kept in memory only, and briefly, so lists stay current.
const PREPARED_MS = 30000;
const prepared = new Map();

function dropPrepared() {
  prepared.forEach((page) => page.abort.abort());
  prepared.clear();
}

self.addEventListener('message', (event) => {
  const url = event.data && event.data.prepare;
  if (!url || new URL(url).origin !== self.location.origin) return;

  const known = prepared.get(url);
  if (known && Date.now() - known.at < PREPARED_MS) return;

  const abort = new AbortController();
  const res = fetch(url, { signal: abort.signal, headers: { Accept: 'text/html' } }).catch(() => null);
  prepared.set(url, { at: Date.now(), abort, res });
  event.waitUntil(res);
});

async function openPage(req) {
  const page = prepared.get(req.url);
  prepared.delete(req.url);
  if (page && Date.now() - page.at < PREPARED_MS) {
    const res = await page.res;
    // A redirect (such as an expired login) has to be followed by the browser itself
    if (res && res.ok && !res.redirected) return res;
  }
  return fetch(req);
}

self.addEventListener('fetch', (event) => {
  const req = event.request;
  const url = new URL(req.url);

  // Saving something can change any page
  if (req.method !== 'GET') dropPrepared();

  // Only handle same-origin GET
  if (req.method !== 'GET' || url.origin !== self.location.origin) return;

  // Network-first for navigations (HTML), fallback to cache/offline page
  if (req.mode === 'navigate' || (req.headers.get('accept') || '').includes('text/html')) {
    event.respondWith(
      openPage(req)
        .then((res) => {
          const copy = res.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(req, copy)).catch(() => {});
          return res;
        })
        .catch(async () => {
          const cached = await caches.match(req);
          return cached || (await caches.match('/offline.html'));
        })
    );
    return;
  }

  // Everything else must be fresh: a cached page would hand out an old form token
  if (!/^\/(build|icons)\//.test(url.pathname)) return;

  // Cache-first for static assets
  event.respondWith(
    caches.match(req).then((cached) => {
      if (cached) return cached;
      return fetch(req).then((res) => {
        const copy = res.clone();
        caches.open(CACHE_NAME).then((cache) => cache.put(req, copy)).catch(() => {});
        return res;
      });
    })
  );
});

