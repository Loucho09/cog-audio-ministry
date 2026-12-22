import { test } from "node:test";
import assert from "node:assert/strict";
import { register } from "node:module";

// join-form.js imports its neighbours without ".js" (Vite resolves that, Node does not).
register(`data:text/javascript,export const resolve = (s, c, next) => next(s.startsWith("./") && !s.endsWith(".js") ? s + ".js" : s, c);`);
const { default: joinForm } = await import("../../resources/js/join-form.js");

test("the why-disabled hint is the step's first failing rule, unless that error already shows", () => {
    const form = joinForm({ roles: ["sound"], branches: [], services: [] });

    assert.equal(form.stepHint(), "Please choose at least one place to serve.");

    form.step = 2;
    assert.equal(form.stepHint(), "Please add your first and last name.");
    form.touch("full_name");
    assert.equal(form.stepHint(), "");

    form.step = 1;
    form.data.roles = ["sound"];
    assert.equal(form.stepHint(), "");
});
