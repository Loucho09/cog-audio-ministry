// Runs with Node's built-in test runner (no package): node --test tests/js/parse-label.test.mjs
// Also run from Pest (tests/Feature/Equipment/ParseLabelTest.php).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { parseLabel, labelPath } from '../../resources/js/equipment/parse-label.js';

const origin = 'https://audio.example.org';
const token = 'aB3dE5gH7jK9mN1pQ3sT5vX7zA9cE1gH';

test('accepts our label URL', () => {
    assert.equal(parseLabel(`${origin}/e/${token}`, origin), token);
    assert.equal(parseLabel(`  ${origin}/e/${token}/  `, origin), token);
    assert.equal(parseLabel(`${origin}/e/${token}?from=label`, origin), token);
});

test('rejects other hosts, schemes and ports', () => {
    for (const text of [
        `https://evil.example.com/e/${token}`,
        `https://audio.example.org.evil.com/e/${token}`,
        `http://audio.example.org/e/${token}`,
        `https://audio.example.org:8443/e/${token}`,
        `https://user:pass@audio.example.org/e/${token}`,
        `javascript:alert(1)//${origin}/e/${token}`,
        `data:text/html,${origin}/e/${token}`,
    ]) {
        assert.equal(parseLabel(text, origin), null, text);
    }
});

test('rejects other paths and bad tokens', () => {
    for (const text of [
        `${origin}/x/${token}`,
        `${origin}/e/${token}/borrow`,
        `${origin}/e/${token.slice(1)}`,
        `${origin}/e/${token}A`,
        `${origin}/e/${token.slice(1)}-`,
        `${origin}/e/`,
        `/e/${token}`,
        token,
        'EQ-0012',
        '',
    ]) {
        assert.equal(parseLabel(text, origin), null, text);
    }
});

test('rejects non-strings, huge input and a bad origin', () => {
    assert.equal(parseLabel(null, origin), null);
    assert.equal(parseLabel(42, origin), null);
    assert.equal(parseLabel(`${origin}/e/${token}`.padEnd(3000, 'a'), origin), null);
    assert.equal(parseLabel(`${origin}/e/${token}`, 'not a url'), null);
});

test('supports an app served under a sub path', () => {
    const sub = 'https://example.org/audio/';
    assert.equal(parseLabel(`https://example.org/audio/e/${token}`, sub), token);
    assert.equal(parseLabel(`https://example.org/e/${token}`, sub), null);
    assert.equal(labelPath(token, sub), `/audio/e/${token}`);
    assert.equal(labelPath(token, origin), `/e/${token}`);
});
