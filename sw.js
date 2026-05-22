// Disable and unregister any existing service worker.
self.addEventListener('install', event => {
  self.skipWaiting();
});

self.addEventListener('activate', event => {
  event.waitUntil(
    Promise.all([
      self.registration.unregister(),
      self.clients.claim()
    ])
  );
});

self.addEventListener('fetch', event => {
  // No interception; let the network handle everything.
});

