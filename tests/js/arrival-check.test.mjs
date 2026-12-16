// Runs with Node's built-in test runner (no package): node --test tests/js/arrival-check.test.mjs
// Also run from Pest (tests/Feature/ArrivalAlerts/ArrivalWebTest.php).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { areaAt, distanceMeters, isNativeApp, safeLink } from '../../resources/js/arrival-check.js';

const church = { id: 7, latitude: 14.3295571, longitude: 120.9408217, radius: 100 };
const other = { id: 9, latitude: 14.33, longitude: 120.95, radius: 50 };
// About 0.0009 degrees of latitude is 100 m.
const at = (metersNorth, accuracy = 10) => ({ latitude: church.latitude + metersNorth / 111195, longitude: church.longitude, accuracy });

test('distance is right to the meter for short walks', () => {
    assert.ok(Math.abs(distanceMeters(church, at(80)) - 80) < 1);
    assert.equal(Math.round(distanceMeters(church, church)), 0);
});

test('inside the circle finds the church, outside does not', () => {
    assert.equal(areaAt([church, other], at(60))?.id, 7);
    assert.equal(areaAt([church, other], at(180)), null);
});

test('a rough fix may count up to 50 m extra, a very rough one never counts', () => {
    assert.equal(areaAt([church], at(130, 40))?.id, 7);
    assert.equal(areaAt([church], at(130, 10)), null);
    assert.equal(areaAt([church], at(0, 800)), null);
    assert.equal(areaAt([church], { latitude: church.latitude, longitude: church.longitude, accuracy: NaN }), null);
});

test('the nearest church wins when circles overlap', () => {
    const near = { id: 1, latitude: church.latitude + 40 / 111195, longitude: church.longitude, radius: 100 };
    assert.equal(areaAt([church, near], at(45))?.id, 1);
});

test('only our own apps count as the app', () => {
    const androidApp = 'android-app://online.cogaudioministry.app';
    assert.equal(isNativeApp({ userAgent: 'Mozilla/5.0 (iPhone) COGAudioApp-iOS/3', referrer: '', androidApp }), true);
    assert.equal(isNativeApp({ userAgent: 'Mozilla/5.0 (Linux; Android 14)', referrer: androidApp, androidApp }), true);
    assert.equal(isNativeApp({ userAgent: 'Mozilla/5.0 (Linux; Android 14)', referrer: 'android-app://com.google.android.googlequicksearchbox/', androidApp }), false);
    assert.equal(isNativeApp({ userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0) Safari/604.1', referrer: '', androidApp }), false);
});

test('the pop-up opens only this site or https links', () => {
    const origin = 'https://cogaudioministry.online';
    assert.equal(safeLink(origin + '/schedule', origin), origin + '/schedule');
    assert.equal(safeLink('https://example.org/x', origin), 'https://example.org/x');
    assert.equal(safeLink('javascript:alert(1)', origin), null);
    assert.equal(safeLink('http://example.org', origin), null);
    assert.equal(safeLink(null, origin), null);
});
