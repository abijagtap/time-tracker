// Bump the version when the offline page changes. Keep caches separate for subdirectory installs.
const prefix = 'timefold-' + self.registration.scope + '-offline-';
const version = prefix + '1';
const offline = new URL('offline.html', self.registration.scope).href;

self.addEventListener('install', event => {
    event.waitUntil((async () => {
        const response = await fetch(offline, { cache: 'no-store' });
        if (!response.ok || !(await response.clone().text()).includes('id="timefold-offline"')) {
            throw new Error('Offline page unavailable');
        }
        const cache = await caches.open(version);
        await cache.put(offline, response);
        await self.skipWaiting();
    })());
});

self.addEventListener('activate', event => {
    event.waitUntil((async () => {
        for (const key of await caches.keys()) {
            if (key.startsWith(prefix) && key !== version) await caches.delete(key);
        }
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', event => {
    const request = event.request;
    if (request.mode !== 'navigate' || request.method !== 'GET') return;

    event.respondWith(fetch(request).catch(async () => {
        const cache = await caches.open(version);
        return (await cache.match(offline)) || Response.error();
    }));
});
