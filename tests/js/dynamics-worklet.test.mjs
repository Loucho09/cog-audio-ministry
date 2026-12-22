/** The real gate and compressor of a song channel (resources/js/training/mixer/dynamics.worklet.js), fed with samples. */
import assert from 'node:assert/strict';
import test from 'node:test';

const RATE = 48000;
let Processor;
globalThis.sampleRate = RATE;
globalThis.AudioWorkletProcessor = class {
    port = { postMessage: (data) => (this.said = data) };
};
globalThis.registerProcessor = (_, cls) => (Processor = cls);
await import('../../resources/js/training/mixer/dynamics.worklet.js');

const dbfs = (db) => 10 ** (db / 20);
/** Runs a processor over a 1 kHz tone whose peak level (dBFS) is levelAt(ms); returns the gain (dB) applied at each ms. */
function run(kind, params, levelAt, ms, channels = 1) {
    const p = new Processor({ processorOptions: { kind } });
    p.port.onmessage({ data: params });
    const gains = [];
    for (let at = 0; at < (ms * RATE) / 1000; at += 128) {
        const input = Array.from({ length: channels }, () =>
            Float32Array.from({ length: 128 }, (_, i) => dbfs(levelAt(((at + i) * 1000) / RATE)) * Math.sin((2 * Math.PI * 1000 * (at + i)) / RATE + 0.1)),
        );
        const output = input.map(() => new Float32Array(128));
        assert.equal(p.process([input], [output]), true);
        const peak = input[0].reduce((best, v, i) => (Math.abs(v) > Math.abs(input[0][best]) ? i : best), 0);
        gains[Math.floor(((at + peak) * 1000) / RATE)] = 20 * Math.log10(Math.abs(output.at(-1)[peak] / input[0][peak]));
    }
    return { p, at: (t) => gains.slice(t).find((g) => g !== undefined) };
}
const comp = { on: true, thr: -30, ratio: 10, attack: 10, release: 100, makeup: 0 };
const gate = { on: true, thr: -30, range: 60, attack: 0, hold: 20, release: 50 };

test('compressor: the attack knob sets how fast it turns down, and the ratio sets how far', () => {
    // Peak -6 dBFS = -9 dB RMS: 21 dB over the threshold at 10:1 = 18.9 dB of reduction.
    const fast = run('comp', { ...comp, attack: 0 }, () => -6, 400);
    const slow = run('comp', { ...comp, attack: 100 }, () => -6, 400);
    assert.ok(fast.at(12) < -17, 'attack 0: down almost at once');
    assert.ok(slow.at(12) > -4 && slow.at(100) < -10, 'attack 100 ms: lets the start through');
    assert.ok(Math.abs(fast.at(390) + 18.9) < 0.4, `settles at ${fast.at(390)}`);
    assert.ok(Math.abs(run('comp', comp, () => -40, 300).at(290)) < 0.05, 'under the threshold: untouched');
    assert.ok(Math.abs(run('comp', { ...comp, makeup: 6 }, () => -40, 300).at(290) - 6) < 0.05, 'makeup lifts it');
});

test('gate: opens at once, holds, then closes by its range', () => {
    const { at, p } = run('gate', gate, (t) => (t < 200 ? -6 : -50), 800);
    assert.ok(at(8) > -0.5, 'the first note is not cut');
    assert.ok(at(210) > -1, 'still open while it holds');
    assert.ok(at(790) < -58, 'closed by the range');
    assert.equal(p.said.open, false);
    assert.ok(Math.abs(p.said.gain + 60) < 1, 'and says so to the meters');
});

test('off passes the sound through, stereo stays stereo, silence is no NaN, null ends it', () => {
    assert.ok(Math.abs(run('gate', { ...gate, on: false }, () => -60, 200).at(190)) < 0.01);
    assert.ok(run('comp', comp, () => -6, 200, 2).at(190) < -15, 'the second side is turned down too');
    const { p } = run('comp', comp, () => -Infinity, 100);
    assert.deepEqual(p.said, { key: -Infinity, gain: -0, open: true });
    p.port.onmessage({ data: null });
    assert.equal(p.process([[]], [[new Float32Array(128)]]), false);
});
