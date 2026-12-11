// Runs with Node's built-in test runner (no package): node --test tests/js/phone-push.test.mjs
// Also run from Pest (tests/Feature/PhonePush/PhonePushPagesTest.php).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import { isIos, phoneState } from '../../resources/js/phone-push.js';

const base = { ios: false, standalone: false, supported: true, permission: 'default', saved: false };

test('states', () => {
    assert.equal(phoneState(base), 'off');
    assert.equal(phoneState({ ...base, permission: 'granted', saved: true }), 'on');
    assert.equal(phoneState({ ...base, permission: 'granted' }), 'off', 'the server turned it off');
    assert.equal(phoneState({ ...base, permission: 'denied', saved: true }), 'blocked');
    assert.equal(phoneState({ ...base, supported: false }), 'unsupported');
    assert.equal(phoneState({ ...base, ios: true, supported: false }), 'install');
    assert.equal(phoneState({ ...base, ios: true, standalone: true }), 'off');
    assert.equal(phoneState({ ...base, ios: true, standalone: true, supported: false }), 'unsupported', 'iOS older than 16.4');
});

test('iPhones and iPads', () => {
    assert.equal(isIos({ userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)' }), true);
    assert.equal(isIos({ userAgent: 'Macintosh', platform: 'MacIntel', maxTouchPoints: 5 }), true);
    assert.equal(isIos({ userAgent: 'Macintosh', platform: 'MacIntel', maxTouchPoints: 0 }), false);
    assert.equal(isIos({ userAgent: 'Mozilla/5.0 (Linux; Android 15)', platform: 'Linux armv8l', maxTouchPoints: 5 }), false);
});

/** public/sw.js with a fake browser around it. */
function worker({ windows = [] } = {}) {
    const handlers = {};
    const log = { shown: [], opened: [] };
    const self = {
        location: { origin: 'https://audio.example.org' },
        addEventListener: (name, fn) => (handlers[name] = fn),
        skipWaiting() {},
        registration: { showNotification: async (title, options) => log.shown.push({ title, ...options }) },
        clients: { claim: async () => {}, matchAll: async () => windows, openWindow: async (url) => log.opened.push(url) },
    };
    vm.runInNewContext(readFileSync(new URL('../../public/sw.js', import.meta.url), 'utf8'), { self, URL });
    const fire = async (name, event) => {
        let work;
        handlers[name]({ ...event, waitUntil: (promise) => (work = promise) });
        await work;
    };

    return { handlers, log, fire, tap: (url) => fire('notificationclick', { notification: { close() {}, data: { url } } }) };
}

test('every push shows something', async () => {
    const { log, fire } = worker();
    await fire('push', { data: { json: () => ({ title: 'New duty', body: 'Sat', tag: 'n1', data: { url: '/notifications/n1/open' } }) } });
    await fire('push', { data: null });
    await fire('push', { data: { json: () => JSON.parse('not json') } });
    await fire('push', { data: { json: () => null } });
    assert.deepEqual(log.shown.map((n) => n.title), ['New duty', 'COG Audio', 'COG Audio', 'COG Audio']);
    assert.equal(log.shown[0].data.url, '/notifications/n1/open');
});

test('a tap opens only pages of this site', async () => {
    const { log, tap } = worker();
    for (const url of ['/notifications/n1/open', 'https://evil.test/x', '//evil.test/x', 'javascript:alert(1)', undefined]) await tap(url);
    assert.deepEqual(log.opened, ['https://audio.example.org/notifications/n1/open', ...Array(4).fill('https://audio.example.org/notifications')]);
});

test('a tap uses the open window, or a new one when the browser refuses', async () => {
    const used = [];
    const client = { visibilityState: 'visible', navigate: async (url) => (used.push(url), client), focus: async () => used.push('focus') };
    const open = worker({ windows: [client] });
    await open.tap('/notifications/n1/open');
    assert.deepEqual(used, ['https://audio.example.org/notifications/n1/open', 'focus']);
    assert.deepEqual(open.log.opened, []);

    const refused = worker({ windows: [{ navigate: async () => { throw new TypeError('no'); } }] });
    await refused.tap('/settings');
    assert.deepEqual(refused.log.opened, ['https://audio.example.org/settings']);
});
