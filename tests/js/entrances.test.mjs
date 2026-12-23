// Run with: node --test tests/js/*.mjs
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { initEntrances, initScrollBar } from '../../resources/js/immersive/entrances.js';

function fakeElement() {
    const names = new Set();
    return {
        names,
        classList: {
            add: (n) => names.add(n),
            replace: (a, b) => names.delete(a) && names.add(b),
            toggle: (n, on) => (on ? names.add(n) : names.delete(n)),
        },
    };
}

function fakeWindow({ reduce = false, io = true } = {}) {
    const win = {
        innerHeight: 900,
        scrollY: 0,
        listeners: {},
        matchMedia: () => ({ matches: reduce }),
        addEventListener: (name, fn) => (win.listeners[name] = fn),
        observed: [],
    };
    if (io) {
        win.IntersectionObserver = class {
            constructor(callback) {
                win.fire = (target, isIntersecting, top) => callback([{ target, isIntersecting, boundingClientRect: { top } }]);
            }
            observe(el) {
                win.observed.push(el);
            }
            unobserve(el) {
                win.observed = win.observed.filter((o) => o !== el);
            }
        };
    }
    return win;
}

const docWith = (...elements) => ({ querySelectorAll: () => elements });

test('a section below the screen waits, then enters once', () => {
    const el = fakeElement();
    const win = fakeWindow();
    initEntrances(docWith(el), win);
    assert.equal(el.names.size, 0, 'nothing is hidden before the observer reports');

    win.fire(el, false, 2000);
    assert.deepEqual([...el.names], ['imm-await']);

    win.fire(el, true, 800);
    assert.deepEqual([...el.names], ['imm-in']);
    assert.equal(win.observed.length, 0);
});

test('a section already on screen, or scrolled past, is never hidden', () => {
    const [seen, passed] = [fakeElement(), fakeElement()];
    const win = fakeWindow();
    initEntrances(docWith(seen, passed), win);
    win.fire(seen, true, 100);
    win.fire(passed, false, -700);
    assert.equal(seen.names.size + passed.names.size, 0);
});

test('reduced motion or no IntersectionObserver: nothing is observed or hidden', () => {
    for (const win of [fakeWindow({ reduce: true }), fakeWindow({ io: false })]) {
        const el = fakeElement();
        initEntrances(docWith(el), win);
        assert.equal(el.names.size, 0);
        assert.equal(win.observed.length, 0);
    }
});

test('the app page-entrance attribute [data-enter] is left alone, and no section means no observer', () => {
    const [app, own] = [fakeElement(), fakeElement()];
    const win = fakeWindow();
    const bySelector = { '[data-enter]': [app], '[data-imm-enter]': [own] };
    initEntrances({ querySelectorAll: (s) => bySelector[s] ?? [] }, win);
    assert.deepEqual(win.observed, [own]);

    let built = 0;
    const idle = fakeWindow();
    idle.IntersectionObserver = class {
        constructor() {
            built++;
        }
    };
    initEntrances(docWith(), idle);
    assert.equal(built, 0);
});

test('the login header turns solid only once the page is scrolled', () => {
    const bar = fakeElement();
    const win = fakeWindow();
    initScrollBar({ querySelector: () => bar }, win);
    assert.equal(bar.names.has('imm-solid-bar'), false);

    win.scrollY = 40;
    win.listeners.scroll();
    assert.equal(bar.names.has('imm-solid-bar'), true);

    win.scrollY = 0;
    win.listeners.scroll();
    assert.equal(bar.names.has('imm-solid-bar'), false);

    initScrollBar({ querySelector: () => null }, win);
});
