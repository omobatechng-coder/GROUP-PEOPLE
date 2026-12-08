// TEAMHUB Safe Service Worker
// SECURITY: Caches ONLY public non-sensitive static UI assets (CSS, JS, SVG logos).
// NEVER caches authenticated HTML pages, private HR documents, employee directories, or API responses.
const CACHE_NAME = 'teamhub-static-v3';
const STATIC_ASSETS = [
  '/vendor/chart.umd.min.js',
  '/vendor/lucide.min.js',
  '/images/teamhub-logo.svg',
  '/images/companies/sol-taylor.svg',
  '/images/companies/meat-connoisseur.svg',
  '/images/companies/ware-log.svg'
];

self.addEventListener('install', (event) => {
  self.skipWaiting();
  event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)).catch(() => {}));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;
  const url = new URL(event.request.url);
  const isPublicStatic =
    url.pathname.startsWith('/css/') ||
    url.pathname.startsWith('/js/') ||
    url.pathname.startsWith('/vendor/') ||
    url.pathname.startsWith('/images/companies/') ||
    url.pathname === '/images/teamhub-logo.svg';

  if (!isPublicStatic) return; // Never intercept or cache private HR pages or files

  event.respondWith(
    fetch(event.request).catch(() => caches.match(event.request))
  );
});
