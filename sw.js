/* Service Worker - v9.12
 * PWA support for University Bus Platform
 * - Cache-first for static assets
 * - Network-first for pages
 * - Offline fallback
 */

const CACHE_NAME = 'bus-erp-v9.12';
const STATIC_CACHE = 'bus-erp-static-v9.12';
const RUNTIME_CACHE = 'bus-erp-runtime-v9.12';

// Resources to cache on install
const STATIC_RESOURCES = [
  '/',
  '/index.php',
  '/login.php',
  '/manifest.json',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css',
  'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.min.css',
  'https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap',
];

// Install - cache static resources
self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(STATIC_CACHE).then((cache) => {
      return cache.addAll(STATIC_RESOURCES).catch(() => {
        // Ignore failures for individual resources
        return Promise.resolve();
      });
    })
  );
  self.skipWaiting();
});

// Activate - clean up old caches
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((cacheNames) => {
      return Promise.all(
        cacheNames.map((cacheName) => {
          if (cacheName !== STATIC_CACHE && cacheName !== RUNTIME_CACHE) {
            return caches.delete(cacheName);
          }
        })
      );
    })
  );
  self.clients.claim();
});

// Fetch - strategy based on resource type
self.addEventListener('fetch', (event) => {
  const request = event.request;
  const url = new URL(request.url);

  // Skip non-GET requests
  if (request.method !== 'GET') return;

  // Skip cross-origin requests (except CDNs)
  const isSameOrigin = url.origin === self.location.origin;
  const isCDN = url.hostname.includes('cdn.jsdelivr.net') ||
                url.hostname.includes('fonts.googleapis.com') ||
                url.hostname.includes('fonts.gstatic.com') ||
                url.hostname.includes('api.qrserver.com') ||
                url.hostname.includes('bwipjs-api.metafloor.com');

  if (!isSameOrigin && !isCDN) return;

  // For navigation requests (pages) - network first, fallback to cache
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request)
        .then((response) => {
          // Cache the response
          const responseClone = response.clone();
          caches.open(RUNTIME_CACHE).then((cache) => {
            cache.put(request, responseClone);
          });
          return response;
        })
        .catch(() => {
          // Offline - try cache
          return caches.match(request).then((cached) => {
            return cached || caches.match('/index.php');
          });
        })
    );
    return;
  }

  // For static assets (CSS, JS, fonts, images) - cache first, fallback to network
  if (request.destination === 'style' ||
      request.destination === 'script' ||
      request.destination === 'font' ||
      request.destination === 'image') {
    event.respondWith(
      caches.match(request).then((cached) => {
        return cached || fetch(request).then((response) => {
          // Cache successful responses
          if (response && response.status === 200) {
            const responseClone = response.clone();
            caches.open(STATIC_CACHE).then((cache) => {
              cache.put(request, responseClone);
            });
          }
          return response;
        });
      })
    );
    return;
  }

  // For API/AJAX requests - network only (don't cache)
  if (url.pathname.includes('/ajax/')) {
    return;
  }

  // Default: try cache, then network
  event.respondWith(
    caches.match(request).then((cached) => {
      return cached || fetch(request);
    })
  );
});

// Message handler - for skipWaiting
self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});
