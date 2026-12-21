/*
 * Phone messages (brain/Features/phone-push.md): shows a message and opens its page. Registered by resources/js/phone-push.js when someone
 * taps "Turn on", and by the mixer simulator page (resources/js/training/mixer/ui.js; registering asks for nothing and turns on no messages).
 *
 * Its one "fetch" handler takes only a song shared to the app (Android "Share to COG Audio", brain/Features/mixer-song-sources.md): a POST to
 * SHARE_PATH. It keeps that one song in its own cache (SHARED_CACHE, one entry, replaced by the next share) until the mixer page reads and
 * deletes it, and sends the page there. The song is never sent to the server. Every other request is left alone (no respondWith): it keeps no
 * copies of pages, so signed-in pages never stay on the phone.
 */
const SHARE_PATH = '/training/simulator/share';
const MIXER_PATH = '/training/simulator';
// Also in resources/js/training/mixer/song.js, which reads and deletes it.
const SHARED_CACHE = 'cog-shared-song';
const SHARED_KEY = '/training/simulator/shared-song';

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

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'POST' || request.url !== new URL(SHARE_PATH, self.location.origin).href) return;

    event.respondWith(keepSharedSong(request));
});

/** Keeps the shared song for the mixer page, then opens it there (303: the page is opened with GET). Never fails: no song, no flag. */
async function keepSharedSong(request) {
    const mixer = new URL(MIXER_PATH, self.location.origin);
    try {
        const song = (await request.formData()).get('song');
        if (song && typeof song === 'object') {
            // Content-Type comes from the file. "No type" (octet-stream in a form) is kept as none, so the page goes by the name (song.js).
            const body = song.type === 'application/octet-stream' ? song.slice(0, song.size, '') : song;
            const kept = new Response(body, { headers: { 'X-Song-Name': encodeURIComponent(song.name || '') } });
            await (await caches.open(SHARED_CACHE)).put(SHARED_KEY, kept);
            mixer.searchParams.set('shared', '1');
        }
    } catch {
        // Not a form, or the phone has no room for it: the mixer opens without the song.
    }

    return Response.redirect(mixer.href, 303);
}
