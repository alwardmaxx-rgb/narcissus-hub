// Staff app service worker: makes the app installable and opens it when a notification is tapped.
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });
self.addEventListener('fetch', function () {});
self.addEventListener('notificationclick', function (e) {
  e.notification.close();
  e.waitUntil(self.clients.matchAll({ type: 'window' }).then(function (list) {
    for (var i = 0; i < list.length; i++) if (list[i].url.indexOf('/staff') > -1) return list[i].focus();
    return self.clients.openWindow('/staff');
  }));
});
