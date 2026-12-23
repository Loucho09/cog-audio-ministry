import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const css = readFileSync(new URL('../../resources/css/immersive.css', import.meta.url), 'utf8');

test('the panel text halo never applies to buttons', () => {
    const selector = css.match(/\n(:is\(\.imm-panel, \.imm-open \.imm-card\) :is\([^{]*)\{\n\s*text-shadow: 0 0/)?.[1];
    assert.ok(selector, 'halo rule not found');
    assert.match(selector, /:not\(:where\(\.imm-btn\)\)/);
});
