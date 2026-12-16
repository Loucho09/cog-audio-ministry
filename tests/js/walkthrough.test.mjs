import { test } from "node:test";
import assert from "node:assert/strict";
import { placeCard } from "../../resources/js/walkthrough.js";

const viewport = { width: 390, height: 800 };
const card = { width: 360, height: 200 };

test("with nothing to point at, the card sits in the middle", () => {
    const where = placeCard({ target: null, card, viewport, phone: true });
    assert.equal(where.dock, "center");
    assert.equal(where.top, 300);
});

test("on phones the card floats at the bottom, or at the top when the spotlight is low (the bottom tabs)", () => {
    assert.equal(
        placeCard({
            target: { top: 100, left: 20, width: 300, height: 80 },
            card,
            viewport,
            phone: true,
        }).dock,
        "bottom",
    );
    assert.equal(
        placeCard({
            target: { top: 730, left: 20, width: 60, height: 60 },
            card,
            viewport,
            phone: true,
        }).dock,
        "top",
    );
});

test("on computers the card goes under the spotlight, over it when there is no room, and never off screen", () => {
    const wide = { width: 1280, height: 800 };
    const under = placeCard({
        target: { top: 100, left: 1200, width: 60, height: 40 },
        card,
        viewport: wide,
        phone: false,
    });
    assert.equal(under.top, 154);
    assert.equal(under.left, 1280 - 360 - 12);

    const over = placeCard({
        target: { top: 700, left: 100, width: 200, height: 60 },
        card,
        viewport: wide,
        phone: false,
    });
    assert.equal(over.top, 700 - 14 - 200);
});

test("steps that point somewhere point at a marker, never at nothing", async () => {
    const { TARGETS } = await import("../../resources/js/walkthrough.js");
    for (const tour of Object.values(TARGETS)) {
        for (const selector of Object.values(tour))
            assert.ok(selector.length > 2);
    }
});
