// Runs with Node's built-in test runner (no package): node --test tests/js/invite-memory.test.mjs
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { forgetInvite, rememberInvite } from '../../resources/js/invite-memory.js';

const memory = () => {
    const data = new Map();
    return { getItem: (k) => data.get(k) ?? null, setItem: (k, v) => data.set(k, v), removeItem: (k) => data.delete(k) };
};

test('remembers an invite link for 30 days', () => {
    const s = memory();
    const day = 864e5;
    assert.equal(rememberInvite('12-abcdef01', s, 0), '12-abcdef01');
    assert.equal(rememberInvite('', s, 29 * day), '12-abcdef01');
    assert.equal(rememberInvite('', s, 31 * day), '');
});

test('a new link replaces the old one, and forgetting clears it', () => {
    const s = memory();
    rememberInvite('12-abcdef01', s, 0);
    assert.equal(rememberInvite('7-00ff00ff', s, 10), '7-00ff00ff');
    assert.equal(rememberInvite('', s, 20), '7-00ff00ff');
    forgetInvite(s);
    assert.equal(rememberInvite('', s, 30), '');
});

test('ignores codes that are not invite codes', () => {
    const s = memory();
    s.setItem('cog-invite', JSON.stringify({ ref: '<script>', at: 0 }));
    assert.equal(rememberInvite('', s, 1), '');
    assert.equal(rememberInvite('nope', s, 1), '');
    assert.equal(s.getItem('cog-invite'), null);
});
