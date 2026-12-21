// Other ways to get a song into the mixer (brain/Features/mixer-song-sources.md): the share handler in public/sw.js, reading the shared
// song back (song.js) and the iPhone app's "From my Music" answer. Node's built-in runner, no package:
//   node --test tests/js/mixer-song-sources.test.mjs
// Also run from Pest (tests/Feature/MixerSongSourcesTest.php).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import { musicAnswer, SHARED_CACHE, SHARED_KEY, sharedFlag, songFileProblem, takeSharedSong } from '../../resources/js/training/mixer/song.js';

const ORIGIN = 'https://cogaudioministry.online';

/** A CacheStorage with just what the two sides use. */
function fakeCaches() {
    const stores = new Map();
    const key = (k) => new URL(typeof k === 'string' ? k : k.url, ORIGIN).href;
    return {
        stores,
        async open(name) {
            if (!stores.has(name)) stores.set(name, new Map());
            const store = stores.get(name);
            return { put: async (k, response) => void store.set(key(k), response), match: async (k) => store.get(key(k)) };
        },
        async match(k, { cacheName } = {}) {
            return stores.get(cacheName)?.get(key(k));
        },
        async delete(name) {
            return stores.delete(name);
        },
    };
}

/** Runs public/sw.js as the browser would, with its listeners caught. */
function loadWorker() {
    const on = {};
    const caches = fakeCaches();
    const self = { location: new URL(`${ORIGIN}/sw.js`), addEventListener: (name, f) => (on[name] = f), registration: {}, clients: {} };
    vm.runInNewContext(readFileSync(new URL('../../public/sw.js', import.meta.url), 'utf8'), { self, caches, Response, URL, console });
    return { on, caches };
}

/** Fires a fetch event; returns the response, or 'untouched' when the worker leaves it to the network. */
async function fire(worker, request) {
    let answer = 'untouched';
    worker.on.fetch({ request, respondWith: (promise) => (answer = promise) });
    return answer;
}

const share = (form) => new Request(`${ORIGIN}/training/simulator/share`, { method: 'POST', body: form });
const songForm = (file) => {
    const form = new FormData();
    form.append('song', file);
    return form;
};

test('the worker only answers a POST to the share address of its own site', async () => {
    const worker = loadWorker();
    for (const request of [
        new Request(`${ORIGIN}/training/simulator`),
        new Request(`${ORIGIN}/training/simulator/share`),
        new Request(`${ORIGIN}/dashboard`, { method: 'POST', body: 'x' }),
        new Request(`${ORIGIN}/training/simulator/share/x`, { method: 'POST', body: 'x' }),
        new Request(`${ORIGIN}/training/simulator/share?x=1`, { method: 'POST', body: 'x' }),
        new Request('https://elsewhere.example/training/simulator/share', { method: 'POST', body: 'x' }),
    ]) {
        assert.equal(await fire(worker, request), 'untouched', `${request.method} ${request.url}`);
    }
    assert.equal(worker.caches.stores.size, 0, 'nothing kept');
});

test('a shared song is kept (replacing the last one) and the mixer opens with ?shared=1', async () => {
    const worker = loadWorker();
    await fire(worker, share(songForm(new File(['old'], 'Old.mp3', { type: 'audio/mpeg' }))));
    const response = await fire(worker, share(songForm(new File(['new song'], 'Amazing Grace.mp3', { type: 'audio/mpeg' }))));

    assert.equal(response.status, 303);
    assert.equal(response.headers.get('Location'), `${ORIGIN}/training/simulator?shared=1`);
    assert.deepEqual([...worker.caches.stores.keys()], [SHARED_CACHE], 'one cache, the name song.js reads');
    assert.equal(worker.caches.stores.get(SHARED_CACHE).size, 1, 'one song only');

    const file = await takeSharedSong(worker.caches);
    assert.equal(file.name, 'Amazing Grace.mp3');
    assert.equal(file.type, 'audio/mpeg');
    assert.equal(await file.text(), 'new song');
    assert.equal(songFileProblem(file), null, 'goes through the same checks as a picked file');
    assert.equal(worker.caches.stores.size, 0, 'deleted once read');
    assert.equal(await takeSharedSong(worker.caches), null, 'only once');
});

test('a file with no type keeps no type, so the name still decides', async () => {
    const worker = loadWorker();
    await fire(worker, share(songForm(new File(['x'], 'Hymn.m4a'))));
    const file = await takeSharedSong(worker.caches);
    assert.equal(file.type, '');
    assert.equal(songFileProblem(file), null);
});

test('no file, or a form that cannot be read: the mixer opens without the flag and nothing is kept', async () => {
    const worker = loadWorker();
    const text = new FormData();
    text.append('song', 'just text');
    for (const request of [share(new FormData()), share(text), new Request(`${ORIGIN}/training/simulator/share`, { method: 'POST', body: 'not a form' })]) {
        const response = await fire(worker, request);
        assert.equal(response.status, 303);
        assert.equal(response.headers.get('Location'), `${ORIGIN}/training/simulator`);
    }
    assert.equal(worker.caches.stores.size, 0);
});

test('the push and notification code is still there', () => {
    const { on } = loadWorker();
    assert.deepEqual(Object.keys(on).sort(), ['activate', 'fetch', 'install', 'notificationclick', 'push']);
});

test('reading the shared song: none kept, or no Cache Storage at all, is null', async () => {
    assert.equal(await takeSharedSong(fakeCaches()), null);
    assert.equal(await takeSharedSong(undefined), null);
    assert.equal(SHARED_KEY, '/training/simulator/shared-song');
});

test('the shared flag is read and taken off the address, other parts stay', () => {
    assert.deepEqual(sharedFlag(`${ORIGIN}/training/simulator?shared=1`), { flag: '1', address: '/training/simulator' });
    assert.deepEqual(sharedFlag(`${ORIGIN}/training/simulator?shared=again&lang=tl#song`), { flag: 'again', address: '/training/simulator?lang=tl#song' });
    assert.deepEqual(sharedFlag(`${ORIGIN}/training/simulator`), { flag: null, address: '/training/simulator' });
});

test('the iPhone answer: a cogsong address loads, locked and denied are said, cancelled says nothing, anything else is a bad file', () => {
    assert.deepEqual(musicAnswer({ url: 'cogsong://song/1F0C.m4a', name: 'Amazing Grace.m4a' }), { url: 'cogsong://song/1F0C.m4a', name: 'Amazing Grace.m4a' });
    assert.deepEqual(musicAnswer({ url: 'cogsong://song/1F0C.m4a' }), { url: 'cogsong://song/1F0C.m4a', name: 'song.m4a' });
    assert.deepEqual(musicAnswer({ error: 'locked' }), { problem: 'locked' });
    assert.deepEqual(musicAnswer({ error: 'denied' }), { problem: 'denied' });
    assert.equal(musicAnswer({ error: 'cancelled' }), null);
    for (const odd of [{ error: 'failed' }, { url: 'https://elsewhere.example/a.mp3' }, { url: 'javascript:alert(1)' }, null, undefined, 'x']) {
        assert.deepEqual(musicAnswer(odd), { problem: 'bad_file' }, JSON.stringify(odd));
    }
});
