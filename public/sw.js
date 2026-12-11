/*
 * Phone messages (brain/Features/phone-push.md). Shows a message and opens its page; nothing else. It has no "fetch" handler and keeps no
 * copies of pages, so signed-in pages never stay on the phone. Registered by resources/js/phone-push.js when someone taps "Turn on".
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

// Always shows something, also for a message that cannot be read: iPhones stop the messages of a site that stays silent.
self.addEventListener('push', (event) => {
    let message = {};
    try {
        message = event.data?.json() ?? {};
    } catch {
        // Not our format: the plain title below.
    }

    event.waitUntil(
        self.registration.showNotification(String(message.title || 'COG Audio'), {
            body: String(message.body || ''),
            icon: '/images/app-icon-192.png',
            lang: message.lang || 'en',
            tag: message.tag || undefined,
            data: { url: message.data?.url },
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    event.waitUntil(open(ownPage(event.notification.data?.url)));
});

/** Only pages of this site; anything else opens the list of messages. */
function ownPage(url) {
    try {
        const page = new URL(String(url || '/notifications'), self.location.origin);
        if (page.origin === self.location.origin) return page.href;
    } catch {
        // Not an address.
    }

    return new URL('/notifications', self.location.origin).href;
}

/** In the window that is already open when there is one, else in a new one. */
async function open(url) {
    const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    const current = windows.find((client) => client.focused) ?? windows.find((client) => client.visibilityState === 'visible') ?? windows[0];

    if (current) {
        try {
            return await ((await current.navigate(url)) ?? current).focus();
        } catch {
            // Some browsers do not allow it for this window.
        }
    }

    return self.clients.openWindow(url);
}
