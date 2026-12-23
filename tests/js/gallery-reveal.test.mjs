// Run with: node --test tests/js/*.mjs
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { revealGallery } from '../../resources/js/immersive/gallery-reveal.js';

function fakeList(top) {
    const names = new Set();
    return {
        classList: { add: (n) => names.add(n), replace: (a, b) => names.delete(a) && names.add(b) },
        getBoundingClientRect: () => ({ top, bottom: top + 400 }),
        names,
    };
}

function fakeWindow(reduce) {
    const win = {
        innerHeight: 900,
        matchMedia: () => ({ matches: reduce }),
        observers: [],
        IntersectionObserver: class {
            constructor(callback) {
                this.callback = callback;
                this.connected = true;
                win.observers.push(this);
            }
            observe() {}
            disconnect() {
                this.connected = false;
            }
        },
    };
    return win;
}

test('a gallery below the fold waits, then wipes in once', () => {
    const list = fakeList(2000);
    const win = fakeWindow(false);
    revealGallery(list, win);
    assert.deepEqual([...list.names], ['imm-await']);

    win.observers[0].callback([{ isIntersecting: true }]);
    assert.deepEqual([...list.names], ['imm-wipe']);
    assert.equal(win.observers[0].connected, false);
});

test('reduced motion, no observer, already on screen or no gallery: nothing is ever hidden', () => {
    for (const [list, win] of [
        [fakeList(2000), fakeWindow(true)],
        [fakeList(2000), { ...fakeWindow(false), IntersectionObserver: undefined }],
        [fakeList(100), fakeWindow(false)],
    ]) {
        revealGallery(list, win);
        assert.equal(list.names.size, 0);
    }
    revealGallery(null, fakeWindow(false));
});
