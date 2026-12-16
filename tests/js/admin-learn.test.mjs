import { test } from "node:test";
import assert from "node:assert/strict";
import { readConfig, saveStep, startIndex } from "../../resources/js/admin-learn.js";

test("a guide opens on the saved step, and on step 1 when finished or started over", () => {
    assert.equal(startIndex({ step: 3, completed: false }, false), 3);
    assert.equal(startIndex({ step: 3, completed: true }, false), 0);
    assert.equal(startIndex({ step: 3, completed: false }, true), 0);
    assert.equal(startIndex(null, false), 0);
});

test("every step is posted as JSON, and a failed save never stops the guide", async () => {
    let sent;
    const ok = await saveStep("/admin-learn/members/progress", { step: 2, total: 6 }, async (url, options) => {
        sent = { url, options };
        return { ok: true, json: async () => ({ percent: 50 }) };
    });
    assert.deepEqual(ok, { percent: 50 });
    assert.equal(sent.options.method, "POST");
    assert.equal(sent.options.keepalive, true);
    assert.deepEqual(JSON.parse(sent.options.body), { step: 2, total: 6 });

    assert.equal(await saveStep("/x", {}, async () => ({ ok: false })), null);
    assert.equal(await saveStep("/x", {}, async () => { throw new Error("offline"); }), null);
});

test("the page's guide is read from base64 UTF-8 JSON, and bad data gives an empty guide", () => {
    const encoded = Buffer.from(JSON.stringify({ key: "members", name: "Members – à" })).toString("base64");
    assert.deepEqual(readConfig(encoded), { key: "members", name: "Members – à" });
    assert.deepEqual(readConfig("%%%"), {});
    assert.deepEqual(readConfig(undefined), {});
});
