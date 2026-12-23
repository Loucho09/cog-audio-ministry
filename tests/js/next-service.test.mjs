import { test } from 'node:test';
import assert from 'node:assert/strict';
import { farDate, manilaNow, nextStart } from '../../resources/js/home/next-service.js';

const at = (iso) => manilaNow(new Date(`${iso}:00+08:00`));
const wed = { day: '3', time: '18:00', from: '', until: '' };

test('a weekly service is next today, live for its window, then next week', () => {
    assert.equal(nextStart(wed, at('2026-12-23T12:00'), 90), at('2026-12-23T18:00'));
    assert.equal(nextStart(wed, at('2026-12-23T19:29'), 90), at('2026-12-23T18:00'));
    assert.equal(nextStart(wed, at('2026-12-23T19:30'), 90), at('2026-12-30T18:00'));
});

test('a late service is still live after midnight', () => {
    assert.equal(nextStart({ day: 6, time: '23:30' }, at('2026-11-29T00:10'), 90), at('2026-11-28T23:30'));
});

test('a paused service starts on its resume date, and the date is shown', () => {
    const now = at('2026-12-23T12:00');
    const start = nextStart({ ...wed, from: '2027-02-03' }, now, 90);
    assert.equal(start, at('2027-02-03T18:00'));
    assert.equal(farDate(start, now), 'Feb 3');
    assert.equal(farDate(at('2026-12-23T18:00'), now), '');
});

test('an ended service has no next start', () => {
    const slot = { ...wed, until: '2026-12-23' };
    assert.equal(nextStart(slot, at('2026-12-23T18:30'), 90), at('2026-12-23T18:00'));
    assert.equal(nextStart(slot, at('2026-12-23T20:00'), 90), null);
});
