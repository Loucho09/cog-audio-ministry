// Runs with Node's built-in test runner (no package): node --test tests/js/android-app.test.mjs
// Also run from Pest (tests/Feature/DutyAlarm/DutyAlarmSettingsTest.php).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { isAndroid, isIphoneBrowser, leaveAfterApp } from '../../resources/js/android-app.js';

test('only Android counts', () => {
    const yes = ['Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 Chrome/143.0.0.0 Mobile Safari/537.36', 'Mozilla/5.0 (Android 14; Mobile; rv:140.0) Gecko/140.0 Firefox/140.0'];
    const no = [
        'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Version/18.0 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 Version/18.0 Safari/605.1.15',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/143.0.0.0 Safari/537.36',
        'Mozilla/5.0 (X11; CrOS x86_64 14541.0.0) AppleWebKit/537.36 Chrome/143.0.0.0 Safari/537.36',
    ];
    yes.forEach((userAgent) => assert.equal(isAndroid({ userAgent }), true, userAgent));
    no.forEach((userAgent) => assert.equal(isAndroid({ userAgent }), false, userAgent));
    assert.equal(isAndroid({}), false);
});

test('only an iPhone browser counts as an iPhone, not the iPhone app', () => {
    assert.equal(isIphoneBrowser({ userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Version/18.0 Mobile/15E148 Safari/604.1' }), true);
    assert.equal(isIphoneBrowser({ userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 26_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 COGAudioApp-iOS/1' }), false);
    assert.equal(isIphoneBrowser({ userAgent: 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/143.0.0.0 Mobile Safari/537.36' }), false);
    assert.equal(isIphoneBrowser({}), false);
});

test('Desktop site mode on an Android phone still counts', () => {
    assert.equal(isAndroid({ userAgent: 'Mozilla/5.0 (X11; Linux x86_64) Chrome/143.0.0.0 Safari/537.36', userAgentData: { platform: 'Android' } }), true);
    assert.equal(isAndroid({ userAgent: 'Mozilla/5.0 (X11; Linux x86_64)', userAgentData: { platform: 'Linux' } }), false);
});

function fakes() {
    const target = () => {
        const on = {};
        return { on, addEventListener: (name, f) => (on[name] ??= []).push(f), fire: (name) => (on[name] ?? []).forEach((f) => f()) };
    };
    const link = Object.assign(target(), { dataset: { leaveTo: '/dashboard' } });
    const page = Object.assign(target(), { visibilityState: 'visible' });
    const went = [];
    leaveAfterApp(link, page, (to) => went.push(to));
    const show = (state) => { page.visibilityState = state; page.fire('visibilitychange'); };

    return { link, page, went, show };
}

test('goes home after coming back from the app, once', () => {
    const { link, page, went, show } = fakes();
    link.fire('click');
    link.fire('click');
    show('hidden');
    show('visible');
    assert.deepEqual(went, ['/dashboard']);
    assert.equal(page.on.visibilitychange.length, 1);
});

test('stays when the app never opened', () => {
    const { link, went, show } = fakes();
    show('visible');
    link.fire('click');
    show('visible');
    assert.deepEqual(went, []);
});

test('does nothing before a tap', () => {
    const { went, show } = fakes();
    show('hidden');
    show('visible');
    assert.deepEqual(went, []);
});
