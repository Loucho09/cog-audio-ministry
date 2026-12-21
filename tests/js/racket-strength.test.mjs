// Racket string hints (resources/js/immersive/racket-field.js). Run: node --test tests/js/
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { strengthOf } from '../../resources/js/immersive/racket-field.js';

const level = (pw) => strengthOf(pw, 15).level;

test('empty, weak, common and strong', () => {
    assert.equal(level(''), 'empty');
    assert.equal(level('quiet mixer sunday'), 'strong');
    assert.equal(level('QuietMixerSunday'), 'strong');
    assert.equal(level('quiet mixer'), 'weak');
    assert.deepEqual(strengthOf('mixer', 15), { level: 'weak', need: 2 });
    assert.equal(level('mixer sound board'), 'strong');
});

test('common patterns are caught, even when long', () => {
    for (const pw of ['password1', 'Password1!', 'qwerty', 'abc123', 'aaaaaaaaaaaaaaaa', 'summer2024', 'my password is long', 'abcabcabcabc', 'quiet 12345 mixer sunday']) {
        assert.equal(level(pw), 'common', pw);
    }
});
