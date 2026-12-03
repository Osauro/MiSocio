const CACHE_NAME = 'misocio-v18';

// Recursos estáticos a cachear en instalación
const PRECACHE_URLS = [
    '/offline',
    '/assets/images/icon-192.png',
    '/assets/images/icon-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_URLS).catch(() => {}))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k))
            ))
            .then(() => self.clients.claim())
    );
});

// Estrategia: Network First para navegación, Cache First para assets estáticos
// Ignora explícitamente peticiones no-GET, Livewire y endpoints de notificaciones/push
self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;

    const url = new URL(event.request.url);
    if (url.origin !== location.origin) return;

    if (
        url.pathname === '/manifest.json' ||
        url.pathname.startsWith('/livewire') ||
        url.pathname.startsWith('/api/operaciones-pendientes') ||
        url.pathname.startsWith('/api/push-subscriptions')
    ) {
        return;
    }

    // Assets estáticos: Network First con fallback a Cache para css/js propios (evita estilos viejos)
    // y Cache First para imágenes y fuentes
    if (event.request.destination === 'image' || event.request.destination === 'font') {
        event.respondWith(
            caches.match(event.request).then((cached) => {
                if (cached) return cached;
                return fetch(event.request).then((response) => {
                    if (response.ok) {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(event.request, clone));
                    }
                    return response;
                });
            })
        );
        return;
    }

    if (event.request.destination === 'style' || event.request.destination === 'script') {
        event.respondWith(
            fetch(event.request)
                .then((response) => {
                    if (response.ok) {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(event.request, clone));
                    }
                    return response;
                })
                .catch(() => caches.match(event.request))
        );
        return;
    }

    // Navegación: Network First con fallback offline
    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request).catch(() =>
                caches.match('/offline') || caches.match('/')
            )
        );
    }
});

// =========================================================================
// Web Push en segundo plano (VAPID)
// =========================================================================
self.addEventListener('push', (event) => {
    let payload = {};
    try {
        payload = event.data ? event.data.json() : {};
    } catch (e) {
        payload = {
            title: 'MiSocio · Operación pendiente',
            body: event.data ? event.data.text() : 'Tienes una operación pendiente por finalizar.',
        };
    }

    const title = payload.title || 'MiSocio · Alerta';
    const data = Object.assign({ url: '/ventas' }, payload.data || {});
    const options = {
        body: payload.body || 'Tienes una operación pendiente por finalizar.',
        icon: payload.icon || '/assets/images/icon-192.png',
        badge: payload.badge || '/assets/images/icon-192.png',
        tag: payload.tag || 'misocio-push-pendiente',
        renotify: true,
        requireInteraction: payload.requireInteraction !== false,
        vibrate: payload.vibrate || [220, 100, 220],
        actions: payload.actions || [
            { action: 'abrir', title: 'Finalizar ahora' },
        ],
        data,
    };

    event.waitUntil(
        Promise.all([
            self.registration.showNotification(title, options),
            self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
                clients.forEach((client) => {
                    client.postMessage({ type: 'PUSH_PENDIENTE_RECIBIDO', payload });
                });
            }),
        ])
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = (event.notification.data && event.notification.data.url) || '/ventas';
    const fullUrl = new URL(targetUrl, self.location.origin).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            for (const client of clientList) {
                if (client.url === fullUrl && 'focus' in client) {
                    return client.focus();
                }
            }
            for (const client of clientList) {
                if ('navigate' in client && 'focus' in client) {
                    return client.navigate(fullUrl).then((c) => c && c.focus ? c.focus() : null);
                }
            }
            if (self.clients.openWindow) {
                return self.clients.openWindow(fullUrl);
            }
        })
    );
});

self.addEventListener('message', (event) => {
    const msg = event.data || {};
    if (msg.type === 'SKIP_WAITING') {
        self.skipWaiting();
    } else if (msg.type === 'SHOW_NOTIFICATION' && msg.title) {
        self.registration.showNotification(msg.title, {
            body: msg.body || '',
            icon: msg.icon || '/assets/images/icon-192.png',
            badge: '/assets/images/icon-192.png',
            tag: msg.tag || 'misocio-local',
            renotify: true,
            requireInteraction: true,
            data: { url: msg.url || '/ventas' },
        });
    }
});
