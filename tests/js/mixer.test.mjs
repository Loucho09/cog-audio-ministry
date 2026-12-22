// Mixer simulator model + DSP (resources/js/training/mixer). Node's built-in runner, no package:
//   node --test tests/js/mixer.test.mjs
// Also run from Pest (tests/Feature/Training/MixerModelTest.php).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { biquad, compReduction, dbToFader, faderToDb, gateCurve, magnitudeDb, sumDb } from '../../resources/js/training/mixer/dsp.js';
import { createMixer, sectionSwitch } from '../../resources/js/training/mixer/model.js';
import { songFileProblem, songLengthProblem } from '../../resources/js/training/mixer/song.js';

const close = (a, b, eps = 1e-6, msg) => assert.ok(Math.abs(a - b) <= eps, msg ?? `${a} != ${b}`);
const defs = [{ source: 'vocal' }, { source: 'guitar' }, { source: 'keys' }];
const run = (mx, seconds, step = 1 / 60) => {
    for (let t = 0; t < seconds; t += step) mx.tick(step);
};

test('peaking EQ: magnitude at the centre frequency equals the set gain', () => {
    for (const [f, g, q] of [[1000, 6, 1.4], [250, -9, 4], [3150, 15, 0.7], [80, -15, 2]]) {
        close(magnitudeDb(biquad('peaking', f, g, q), f), g, 1e-6, `${f} Hz ${g} dB`);
    }
    close(magnitudeDb(biquad('peaking', 1000, 12, 2), 20), 0, 0.05, 'far from the band is flat');
});

test('shelves reach their gain far into the shelf, half of it at the corner; low cut is -3 dB at its corner', () => {
    close(magnitudeDb(biquad('lowshelf', 200, 9), 20), 9, 0.2);
    close(magnitudeDb(biquad('lowshelf', 200, 9), 200), 4.5, 0.01);
    close(magnitudeDb(biquad('highshelf', 5000, -6), 20000), -6, 0.3);
    close(magnitudeDb(biquad('highpass', 100), 100), -3.01, 0.01);
    assert.ok(magnitudeDb(biquad('highpass', 100), 25) < -20);
});

test('fader law: X32 points and a round trip', () => {
    close(faderToDb(0.75), 0);
    close(faderToDb(1), 10);
    close(faderToDb(0.5), -10);
    close(faderToDb(0.25), -30);
    close(faderToDb(0.0625), -60);
    close(faderToDb(0), -90);
    for (const db of [-80, -60, -45, -30, -12, -10, -3, 0, 4.5, 10]) close(faderToDb(dbToFader(db)), db, 1e-9, `${db}`);
});

test('setParam clamps, emits change events and rejects unknown controls', () => {
    const mx = createMixer(defs);
    const events = [];
    const off = mx.on((e) => events.push(e));
    assert.equal(mx.setParam('ch2.eq.band2.gain', 6), 6);
    assert.equal(mx.setParam('ch2.eq.band2.gain', 40), 15);
    mx.setParam('ch2.eq.band2.gain', 15); // unchanged: no event
    mx.setParam('ch1.mute', 1);
    assert.deepEqual(events, [
        { type: 'change', path: 'ch2.eq.band2.gain', value: 6, prev: 0 },
        { type: 'change', path: 'ch2.eq.band2.gain', value: 15, prev: 6 },
        { type: 'change', path: 'ch1.mute', value: true, prev: false },
    ]);
    for (const bad of ['ch4.gain', 'ch1.nope', 'ch1.eq.band2.type', 'ch1.eq', 'main']) assert.throws(() => mx.setParam(bad, 1), /Unknown control/, bad);
    assert.throws(() => mx.setParam('screen', 'nope'), /Bad value/);
    assert.throws(() => mx.setParam('ch1.fader', 'loud'), /Bad value/);
    mx.getState().ch1.fader = 99; // a copy
    assert.equal(mx.getParam('ch1.fader'), -10);
    off();
    mx.reset();
    assert.equal(mx.getParam('ch2.eq.band2.gain'), 0);
    assert.equal(events.length, 3);
});

test('mute and solo in place decide what main hears', () => {
    const mx = createMixer(defs);
    assert.deepEqual([0, 1, 2].map(mx.audible), [true, true, true]);
    mx.setParam('ch2.solo', true);
    assert.deepEqual([0, 1, 2].map(mx.audible), [false, true, false]);
    mx.setParam('ch2.mute', true);
    assert.equal(mx.audible(1), false, 'a muted solo stays silent');
    mx.setParam('ch2.mute', false);
    run(mx, 1);
    assert.equal(mx.meters().ch[0].out.now, -Infinity);
    assert.ok(mx.meters().ch[1].out.lvl > -60);
    close(mx.meters().main.lvl, mx.meters().ch[1].out.lvl + 0, 1e-9, 'main = the soloed channel at 0 dB main fader');
    mx.setParam('main.mute', true);
    run(mx, 0.1);
    assert.equal(mx.meters().main.now, -Infinity);
});

test('gain and fader move the meters; EQ boost raises the level', () => {
    const a = createMixer([{ source: 'keys' }]);
    const b = createMixer([{ source: 'keys' }]);
    b.setParam('ch1.gain', 36);
    b.setParam('ch1.fader', 0);
    run(a, 0.5);
    run(b, 0.5);
    close(b.meters().ch[0].in.lvl - a.meters().ch[0].in.lvl, 6, 1e-6);
    close(b.meters().ch[0].out.lvl - a.meters().ch[0].out.lvl, 16, 1e-6);
    b.setParam('ch1.eq.band2.freq', 260);
    b.setParam('ch1.eq.band2.gain', 12);
    run(b, 0.1);
    assert.ok(b.meters().ch[0].pre > a.meters().ch[0].pre + 6 + 3, 'boost at the strongest partial lifts the level');
});

test('gate: static curve, then opens on the vocal and closes in the pause', () => {
    assert.equal(gateCurve(-20, -40, 30), -20);
    assert.equal(gateCurve(-50, -40, 30), -80);
    const mx = createMixer([{ source: 'vocal' }]);
    mx.setParam('ch1.gate.on', true);
    mx.setParam('ch1.gate.thr', -30);
    mx.setParam('ch1.gate.hold', 10);
    mx.setParam('ch1.gate.release', 20);
    run(mx, 1); // singing
    assert.equal(mx.meters().ch[0].gateOpen, true);
    run(mx, 4.3); // t ~ 5.3 s: the pause between phrases (bleed only)
    assert.equal(mx.meters().ch[0].gateOpen, false);
    close(mx.meters().ch[0].gateGain, -40, 0.01);
});

test('compressor: reduction math and the live gain-reduction meter', () => {
    assert.equal(compReduction(-30, -20, 4), 0);
    close(compReduction(-8, -20, 4), 9);
    close(compReduction(0, -20, 2), 10);
    const mx = createMixer([{ source: 'keys' }]);
    mx.setParam('ch1.dyn.on', true);
    mx.setParam('ch1.dyn.thr', -30);
    mx.setParam('ch1.dyn.ratio', 4);
    mx.setParam('ch1.dyn.attack', 0);
    run(mx, 0.5);
    const { gr, key } = mx.meters().ch[0];
    close(gr, compReduction(key, -30, 4), 1e-9);
    assert.ok(gr > 5);
});

test('sends: pre follows the channel before the fader, post after it', () => {
    const mx = createMixer([{ source: 'keys' }]);
    mx.setParam('ch1.send1.level', 0);
    mx.setParam('ch1.send2.level', 0);
    mx.setParam('ch1.send2.pre', true);
    mx.setParam('ch1.fader', -20);
    run(mx, 0.2);
    const { bus, ch } = mx.meters();
    close(bus[1].lvl, ch[0].pre, 1e-9);
    close(bus[0].lvl, ch[0].pre - 20, 1e-9);
    assert.equal(bus[2].lvl, -Infinity);
    close(sumDb([-6, -6]), -3 + 0.0103, 0.01);
});

test('simulated feedback: rings only when set up, and a narrow cut on the ring stops it', () => {
    const mx = createMixer([{ source: 'speech' }, { source: 'vocal' }]);
    const ring = () => mx.meters().ch[0].ring;
    mx.setParam('ch1.fader', 0);
    assert.equal(ring(), -Infinity, 'no ring frequency: never rings (free simulator)');
    mx.setParam('ch1.ring', 1250);
    close(ring(), 6, 1e-9, 'gain 30, faders 0 dB, flat EQ: 6 dB over');
    run(mx, 1);
    const loud = mx.meters().ch[0].out.lvl;

    mx.setParam('ch1.eq.band3.q', 7);
    mx.setParam('ch1.eq.band3.gain', -6);
    assert.ok(ring() > 0, 'cut at 2.5k: the wrong pitch, still rings');
    mx.setParam('ch1.eq.band3.freq', 1250);
    assert.ok(!(ring() > 0), 'a 6 dB narrow cut on the ring stops it');
    run(mx, 3);
    assert.ok(mx.meters().ch[0].out.lvl < loud - 3, 'the ring tone left the channel meter');

    mx.setParam('ch1.eq.band3.gain', 6);
    close(ring(), 12, 1e-6, 'a boost on the ring makes it louder');
    mx.setParam('ch1.eq.band3.gain', 0);
    mx.setParam('ch1.fader', -7);
    assert.ok(!(ring() > 0), 'pulling the fader down also stops it');
    mx.setParam('ch1.fader', 0);
    mx.setParam('ch1.mute', true);
    assert.equal(ring(), -Infinity, 'a muted channel cannot ring');
    mx.setParam('ch1.mute', false);
    mx.setParam('main.fader', -10);
    assert.ok(!(ring() > 0), 'the main fader is part of the loop');
    assert.equal(mx.meters().ch[1].ring, -Infinity, 'other channels are unaffected');
});

test('external input (own song): drives the input meter, gate and compressor; null and reset bring the source back', () => {
    const mx = createMixer([{ source: 'playback' }, { source: 'keys' }]);
    const plain = createMixer([{ source: 'playback' }, { source: 'keys' }]); // same clock, never fed: the simulated source to compare against
    const both = (s) => (run(mx, s), run(plain, s));
    const ch = (i = 0) => mx.meters().ch[i];
    mx.setExternalInput(0, -14);
    both(0.5);
    close(ch().in.now, -14, 1e-9, 'default gain 30 dB: heard at the file level');
    mx.setParam('ch1.gain', 36);
    both(0.1);
    close(ch().in.now, -8, 1e-9, '+6 dB of gain lifts it 6 dB');
    close(ch(1).in.now, plain.meters().ch[1].in.now, 1e-9, 'other channels keep their source');
    mx.setExternalInput(0, 3 + 30 - 36);
    both(0.1);
    assert.ok(ch().in.clip > 0, 'over 0 dBFS lights clip');

    mx.setParam('ch1.gain', 30);
    mx.setParam('ch1.gate.on', true);
    mx.setParam('ch1.gate.thr', -30);
    mx.setParam('ch1.gate.hold', 10);
    mx.setParam('ch1.gate.release', 20);
    mx.setExternalInput(0, -20);
    both(0.3);
    assert.equal(ch().gateOpen, true);
    mx.setExternalInput(0, -45);
    both(0.5);
    assert.equal(ch().gateOpen, false, 'quiet part under the threshold: gate closes');
    mx.setExternalInput(0, -Infinity);
    both(0.5);
    assert.equal(ch().in.now, -Infinity, 'paused song = silence, no NaN');
    assert.equal(ch().gateOpen, false);

    mx.setParam('ch1.gate.on', false);
    mx.setParam('ch1.dyn.on', true);
    mx.setParam('ch1.dyn.thr', -20);
    mx.setParam('ch1.dyn.ratio', 4);
    mx.setParam('ch1.dyn.attack', 0);
    mx.setExternalInput(0, -8);
    both(0.2);
    assert.ok(ch().gr > 0, 'above the threshold: the compressor turns it down');
    close(ch().gr, compReduction(ch().key, -20, 4), 1e-9);
    mx.setExternalInput(0, -30);
    mx.setParam('ch1.dyn.release', 5);
    both(0.5);
    close(ch().gr, 0, 1e-3, 'below the threshold: no reduction');

    mx.setExternalInput(0, null);
    both(0.2);
    close(ch().in.now, plain.meters().ch[0].in.now, 1e-9, 'null: back to the simulated source');
    assert.notEqual(ch().in.now, -14);
    mx.setExternalInput(0, -14);
    mx.reset();
    mx.tick(1 / 60);
    plain.tick(1 / 60);
    close(ch().in.now, plain.meters().ch[0].in.now, 1e-9, 'reset clears the external input');

    const events = [];
    mx.on((e) => events.push(e.type));
    mx.setExternalInput(0, -10);
    assert.deepEqual(events, [], 'no events: it is set every frame');
    for (const bad of [[-1, 0], [2, 0], [0.5, 0]]) assert.throws(() => mx.setExternalInput(...bad), /Unknown channel/);
    assert.throws(() => mx.setExternalInput(0, 'loud'), /Bad level/);
    assert.throws(() => mx.setExternalInput(0, Infinity), /Bad level/);
});

test('heard: audible, fader up and the main mix on', () => {
    const mx = createMixer(defs);
    const heard = () => mx.meters().ch.map((c) => c.heard);
    assert.deepEqual(heard(), [true, true, true]);
    mx.setParam('ch2.solo', true);
    assert.deepEqual(heard(), [false, true, false]);
    mx.setParam('ch2.fader', -90);
    assert.deepEqual(heard(), [false, false, false]);
    mx.setParam('ch2.solo', false);
    mx.setParam('main.mute', true);
    assert.deepEqual(heard(), [false, false, false]);
});

test('your song: file size, type and length limits', () => {
    const mb = 1024 * 1024;
    const file = (type, name = 'Amazing Grace.mp3', size = mb) => songFileProblem({ size, type, name });
    assert.equal(file('audio/mpeg', 'a.mp3', 25 * mb), null, 'exactly 25 MB is allowed');
    assert.equal(file('audio/mpeg', 'a.mp3', 25 * mb + 1), 'too_big');
    for (const type of ['audio/mpeg', 'audio/mp4', 'audio/wav', 'audio/ogg']) assert.equal(file(type, 'song'), null, type);
    assert.equal(file('', 'Amazing Grace.MP3'), null, 'no type: trust an audio name');
    assert.equal(file('', 'notes.pdf'), 'not_audio');
    assert.equal(file('video/mp4', 'track.m4a'), null, 'audio-only MP4 tagged as video');
    assert.equal(file('video/ogg', 'track.ogg'), null, 'audio-only Ogg tagged as video');
    assert.equal(file('video/mp4', 'clip.mov'), 'not_audio');
    assert.equal(file('video/ogg', 'track.m4a'), 'not_audio');
    assert.equal(file('video/webm', 'track.weba'), 'not_audio');
    assert.equal(file('image/png', 'cover.mp3'), 'not_audio', 'a real type wins over the name');

    assert.equal(songLengthProblem(10 * 60), null, 'exactly 10 minutes is allowed');
    assert.equal(songLengthProblem(10 * 60 + 1), 'too_long');
    assert.equal(songLengthProblem(0.5), null);
    assert.equal(songLengthProblem(NaN), 'bad_file');
    assert.equal(songLengthProblem(Infinity), 'bad_file');
});

test('sectionSwitch: gate, dynamics and low-cut knobs know their ON switch, other controls have none', () => {
    const mx = createMixer(defs);
    for (const [path, on] of [['ch2.gate.thr', 'ch2.gate.on'], ['ch1.dyn.ratio', 'ch1.dyn.on'], ['ch3.lowcut.freq', 'ch3.lowcut.on']]) {
        assert.equal(sectionSwitch(path), on);
        assert.equal(mx.getParam(on), false, `${on} starts off, so its knobs would do nothing`);
    }
    for (const path of ['ch1.gate.on', 'ch1.gain', 'ch1.fader', 'ch1.eq.band1.gain', 'ch1.send1.level', 'main.fader']) assert.equal(sectionSwitch(path), null, path);
});
