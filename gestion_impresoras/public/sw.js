// gestion_impresoras/public/sw.js

// Incrementamos la versión una vez más para forzar la actualización completa.
const CACHE_NAME = 'gdi-impresoras-cache-v3'; 

// Lista de recursos ESTATICOS que son seguros de cachear en la instalación.
// Hemos quitado login.php y cualquier otra página PHP que cause redirecciones.
const urlsToCacheOnInstall = [
  '/gestion_impresoras/public/', // La URL base
  '/gestion_impresoras/public/css/style.css',
  '/gestion_impresoras/public/css/dashboard.css',
  '/gestion_impresoras/logo.png',
  '/gestion_impresoras/favicon.ico'
  // No añadimos scripts PHP aquí.
];

// Evento de instalación: guarda los recursos estáticos.
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('Cache v3 abierto y guardando recursos estáticos.');
        return cache.addAll(urlsToCacheOnInstall);
      })
  );
  self.skipWaiting(); // Forzamos al nuevo SW a activarse inmediatamente.
});

// Evento de activación: limpia cachés antiguas.
self.addEventListener('activate', event => {
  const cacheWhitelist = [CACHE_NAME];
  event.waitUntil(
    caches.keys().then(cacheNames => {
      return Promise.all(
        cacheNames.map(cacheName => {
          if (cacheWhitelist.indexOf(cacheName) === -1) {
            console.log('Borrando caché antigua:', cacheName);
            return caches.delete(cacheName);
          }
        })
      );
    })
  );
});

// Evento de fetch: estrategia "Network falling back to cache".
self.addEventListener('fetch', event => {
  // Solo interceptamos peticiones GET (no POST de formularios, etc.)
  if (event.request.method !== 'GET') {
    return;
  }
  
  event.respondWith(
    // 1. Primero, intenta ir a la red.
    fetch(event.request)
      .then(networkResponse => {
        // Si la petición a la red es exitosa, la guardamos en caché y la devolvemos.
        const responseToCache = networkResponse.clone();
        caches.open(CACHE_NAME)
          .then(cache => {
            // Solo cacheamos respuestas válidas (no errores 404, 500, ni redirecciones opacas)
            if(responseToCache.ok) {
              cache.put(event.request, responseToCache);
            }
          });
        return networkResponse;
      })
      .catch(() => {
        // 2. Si la red falla (estás offline), busca en la caché.
        return caches.match(event.request)
          .then(cachedResponse => {
            // Si encontramos una respuesta en caché, la devolvemos.
            if (cachedResponse) {
              return cachedResponse;
            }
            // Opcional: Podríamos devolver una página "offline.html" genérica aquí.
          });
      })
  );
});