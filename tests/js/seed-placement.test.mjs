// Run with: node --test tests/js/*.mjs
// The About chapter's seed of light must sit fully right of the panel, or not show at all.
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { seedPlacement } from '../../resources/js/immersive/seed-placement.js';

test('the whole shape fits between the panel and the screen edge', () => {
    for (const [width, height, cardRight] of [[1440, 900, 1280], [1920, 1080, 1520]]) {
        const { x, scale, alpha } = seedPlacement(width, height, cardRight);
        const centre = ((x + 1) / 2) * width;
        const radius = scale * 0.59 * height;

        assert.ok(alpha > 0);
        assert.ok(centre - radius >= cardRight, `${width}: overlaps the panel`);
        assert.ok(centre + radius <= width, `${width}: leaves the screen`);
    }
});

test('no room beside the panel: the shape fades out', () => {
    assert.equal(seedPlacement(1024, 768, 995).alpha, 0);
});
