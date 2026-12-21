// Guided teaching engine (resources/js/training/guide/engine.js) against the real mixer model. Node's built-in runner:
//   node --test tests/js/
// The real guides (config training.guides + lang) are checked when GUIDE_JSON points at { guides, sources };
// tests/Feature/Training/GuidePageTest.php writes that file and runs this test through Pest (a plain run skips them).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { HOLD_S, NEUTRAL_S, WRONG_HOLD_S, createGuide, score } from '../../resources/js/training/guide/engine.js';
import { createMixer } from '../../resources/js/training/mixer/model.js';

const mixerFor = () => createMixer([{ source: 'vocal' }, { source: 'guitar' }, { source: 'speech' }, { source: 'speech' }]);

const def = {
    id: 'demo',
    setup: { 'ch2.eq.on': false },
    wrong: [{ when: { type: 'allOf', of: [{ type: 'select' }, { type: 'not', of: { type: 'select', channel: 2 } }] }, say: 'stay' }],
    steps: [
        { id: 'sel', say: 'pick 2', target: 'ch2.select', expect: { type: 'select', channel: 2 }, hint: 'hint-sel' },
        { id: 'tab', say: 'open eq', target: 'screen.eq', expect: { type: 'screen', tab: 'eq' }, wrong: [{ when: { type: 'screen' }, say: 'wrong-tab' }] },
        { id: 'on', say: 'eq on', target: 'ch2.eq.on', expect: { type: 'param', path: 'ch2.eq.on', equals: true } },
        {
            id: 'low',
            say: 'cut low',
            target: 'ch2.eq.band1.gain',
            expect: { type: 'param', path: 'ch2.eq.band1.gain', range: [-12, -3] },
            wrong: [{ when: { type: 'paramChange', pathMatch: '^ch2\\.eq\\.band1\\.gain$', direction: 'boost' }, say: 'boosted' }],
            hint: ['h1', 'h2'],
        },
        { id: 'ok', say: 'ack', target: 'guide.ack', expect: { type: 'ack' } },
    ],
};

function setup(d = def) {
    const mixer = mixerFor();
    const guide = createGuide(d, { read: mixer.getParam });
    const seen = [];
    guide.on((e) => seen.push(e));
    mixer.on((e) => guide.onEvent(e));
    Object.entries(d.setup ?? {}).forEach(([p, v]) => mixer.setParam(p, v));
    guide.start();
    return { mixer, guide, seen };
}

test('advances only on the expected action and reports done', () => {
    const { mixer, guide, seen } = setup();
    assert.equal(guide.state, 'running');
    assert.equal(guide.current().id, 'sel');
    mixer.setParam('ch1.fader', 0); // free exploring: no feedback, no step change
    assert.equal(guide.current().id, 'sel');
    assert.equal(guide.result().wrongAttempts, 0);
    mixer.setParam('sel', 2);
    assert.equal(guide.current().id, 'tab');
    mixer.setParam('screen', 'eq');
    mixer.setParam('ch2.eq.on', true);
    mixer.setParam('ch2.eq.band1.gain', -6);
    guide.onEvent({ type: 'ack' });
    assert.equal(guide.state, 'done');
    assert.equal(guide.current(), null);
    assert.deepEqual(guide.result(), { stepsDone: 5, wrongAttempts: 0, hintsUsed: 0, score: 100 });
    assert.deepEqual(seen.filter((e) => e.type === 'success').map((e) => e.step.id), ['sel', 'tab', 'on', 'low', 'ok']);
    assert.equal(seen.at(-1).type, 'done');
});

test('wrong controls give the helpful message, counted once per mistake per step', () => {
    const { mixer, guide, seen } = setup();
    mixer.setParam('sel', 3);
    assert.equal(seen.at(-1).type, 'error');
    assert.equal(seen.at(-1).say, 'stay');
    mixer.setParam('sel', 4); // same mistake again: not counted twice, message already shown
    assert.equal(guide.result().wrongAttempts, 1);
    mixer.setParam('sel', 2);
    mixer.setParam('screen', 'gate');
    assert.equal(seen.at(-1).say, 'wrong-tab');
    mixer.setParam('sel', 1); // a guide-level rule applies on every step
    assert.equal(seen.at(-1).say, 'stay');
    assert.equal(guide.result().wrongAttempts, 3);
    assert.equal(guide.current().id, 'tab', 'a wrong move never advances');
});

test('a boost on the cut step is wrong, and the rest of the drag after a pass is ignored', () => {
    const { mixer, guide } = setup();
    mixer.setParam('sel', 2);
    mixer.setParam('screen', 'eq');
    mixer.setParam('ch2.eq.on', true);
    for (const g of [1, 2, 3]) mixer.setParam('ch2.eq.band1.gain', g);
    assert.equal(guide.result().wrongAttempts, 1);
    for (const g of [0, -2, -3]) mixer.setParam('ch2.eq.band1.gain', g); // passes at -3
    assert.equal(guide.current().id, 'ok');

    // Next step forbids touching band 1, but the drag that just passed keeps firing: neutral until another control moves.
    const touchy = {
        id: 't',
        steps: [
            { id: 'a', expect: { type: 'param', path: 'ch1.eq.band1.gain', range: [-15, -3] } },
            { id: 'b', expect: { type: 'ack' }, wrong: [{ when: { type: 'paramChange', pathMatch: '^ch1\\.eq\\.band1\\.' }, say: 'leave-it' }] },
        ],
    };
    const m2 = mixerFor();
    const g2 = createGuide(touchy, { read: m2.getParam });
    m2.on((e) => g2.onEvent(e));
    g2.start();
    for (const g of [-1, -3, -4, -5]) m2.setParam('ch1.eq.band1.gain', g);
    m2.setParam('ch1.eq.band1.freq', 120);
    assert.equal(g2.result().wrongAttempts, 0);
    m2.setParam('ch1.fader', 0);
    m2.setParam('ch1.eq.band1.gain', -6);
    assert.equal(g2.result().wrongAttempts, 1);
});

test('a value already in range from exploring waits for that control to move', () => {
    const d = {
        id: 'pre',
        steps: [
            { id: 'a', expect: { type: 'select', channel: 2 } },
            { id: 'b', expect: { type: 'param', path: 'ch1.eq.band4.gain', range: [1, 6] } },
        ],
    };
    const mixer = mixerFor();
    const guide = createGuide(d, { read: mixer.getParam });
    mixer.on((e) => guide.onEvent(e));
    guide.start();
    mixer.setParam('ch1.eq.band4.gain', 3); // explored early
    mixer.setParam('sel', 2);
    mixer.setParam('ch1.fader', 0); // another control: no pass
    assert.equal(guide.current().id, 'b');
    mixer.setParam('ch1.eq.band4.gain', 3.5);
    assert.equal(guide.state, 'done');
});

test('a tab opened early passes its step on arrival, with no wrong-tab penalty', () => {
    const { mixer, guide, seen } = setup();
    mixer.setParam('screen', 'eq'); // step 1 (select): exploring
    mixer.setParam('sel', 2);
    assert.equal(guide.current().id, 'on', 'tab step passed on arrival');
    assert.equal(guide.result().wrongAttempts, 0);
    assert.ok(!seen.some((e) => e.type === 'error'));
    assert.deepEqual(seen.filter((e) => e.type === 'success').map((e) => e.step.id), ['sel', 'tab']);
});

test('an already-selected channel or switched-on param passes on arrival; resume re-checks', () => {
    const d = {
        id: 'pre-sel',
        steps: [
            { id: 'ack', expect: { type: 'ack' } },
            { id: 'sel', expect: { type: 'select', channel: 2 } },
            { id: 'on', expect: { type: 'param', path: 'ch2.eq.on', equals: false } },
            { id: 'end', expect: { type: 'ack' } },
        ],
    };
    const mixer = mixerFor();
    const guide = createGuide(d, { read: mixer.getParam });
    mixer.on((e) => guide.onEvent(e));
    guide.start();
    mixer.setParam('sel', 2);
    mixer.setParam('ch2.eq.on', false);
    guide.onEvent({ type: 'ack' });
    assert.equal(guide.current().id, 'end');
    assert.equal(guide.result().wrongAttempts, 0);

    const fresh = mixerFor();
    const again = createGuide(d, { read: fresh.getParam });
    again.restore({ id: 'pre-sel', sig: 'ack,sel,on,end', state: 'paused', index: 1, wrongAttempts: 0, hintsUsed: 0 });
    fresh.setParam('sel', 2);
    assert.equal(again.current().id, 'sel', 'paused: no advance');
    again.resume();
    assert.equal(again.current().id, 'on');
});

test('step setup is part of replay, before what earlier steps settled', () => {
    const d = {
        id: 'set',
        setup: { 'ch1.eq.on': false },
        steps: [
            { id: 'a', expect: { type: 'param', path: 'ch1.eq.band2.gain', range: [-9, -2] } },
            { id: 'b', setup: { 'ch1.eq.band2.gain': 0 }, expect: { type: 'param', path: 'ch1.eq.band2.gain', range: [-15, -4] } },
        ],
    };
    const mixer = mixerFor();
    const guide = createGuide(d, { read: mixer.getParam });
    assert.deepEqual(guide.replay(), [['ch1.eq.on', false]]);
    mixer.on((e) => guide.onEvent(e));
    guide.start();
    mixer.setParam('ch1.eq.band2.gain', -5);
    assert.deepEqual(guide.replay(), [['ch1.eq.on', false], ['ch1.eq.band2.gain', -5.5], ['ch1.eq.band2.gain', 0]]);
});

test('hints count once each and repeat the last one; score formula', () => {
    const { mixer, guide } = setup();
    assert.equal(guide.hint(), 'hint-sel');
    assert.equal(guide.hint(), 'hint-sel');
    assert.equal(guide.result().hintsUsed, 1);
    mixer.setParam('sel', 2);
    assert.equal(guide.hint(), null, 'tab step has no hint');
    mixer.setParam('screen', 'eq');
    mixer.setParam('ch2.eq.on', true);
    assert.equal(guide.hint(), 'h1');
    assert.equal(guide.hint(), 'h2');
    assert.equal(guide.hint(), 'h2');
    assert.equal(guide.result().hintsUsed, 3);
    assert.equal(guide.result().score, 70);
    assert.equal(score(0, 0), 100);
    assert.equal(score(2, 1), 80);
    assert.equal(score(30, 5), 0);
});

test('pause ignores events; resume continues', () => {
    const { mixer, guide } = setup();
    guide.pause();
    assert.equal(guide.state, 'paused');
    mixer.setParam('sel', 2);
    mixer.setParam('sel', 3);
    assert.equal(guide.current().id, 'sel');
    assert.equal(guide.result().wrongAttempts, 0);
    guide.resume();
    mixer.setParam('sel', 2);
    assert.equal(guide.current().id, 'tab');
});

test('restart resets step, mistakes and hints', () => {
    const { mixer, guide } = setup();
    guide.hint();
    mixer.setParam('sel', 3);
    mixer.setParam('sel', 2);
    mixer.reset(); // like ui.js: the old run's mixer is cleared before restart (else step 1 is already done)
    guide.restart();
    assert.equal(guide.state, 'running');
    assert.equal(guide.current().id, 'sel');
    assert.deepEqual(guide.result(), { stepsDone: 0, wrongAttempts: 0, hintsUsed: 0, score: 100 });
});

test('snapshot and restore resume paused at the same step; replay rebuilds the mixer', () => {
    const { mixer, guide } = setup();
    mixer.setParam('sel', 3);
    mixer.setParam('sel', 2);
    mixer.setParam('screen', 'eq');
    mixer.setParam('ch2.eq.on', true);
    const snap = JSON.parse(JSON.stringify(guide.snapshot()));

    const fresh = mixerFor();
    const again = createGuide(def, { read: fresh.getParam });
    assert.equal(again.restore({ ...snap, id: 'other' }), false);
    assert.equal(again.restore({ ...snap, index: 99 }), false);
    assert.equal(again.restore(snap), true);
    assert.equal(again.state, 'paused');
    assert.equal(again.current().id, 'low');
    assert.equal(again.result().wrongAttempts, 1);
    again.replay().forEach(([p, v]) => fresh.setParam(p, v));
    assert.equal(fresh.getParam('sel'), 2);
    assert.equal(fresh.getParam('screen'), 'eq');
    assert.equal(fresh.getParam('ch2.eq.on'), true);
    fresh.on((e) => again.onEvent(e));
    again.resume();
    fresh.setParam('ch2.eq.band1.gain', -5);
    assert.equal(again.current().id, 'ok');
});

/** A mixer + guide wired like ui.js: step setup is not a member action; run(s) ticks the signal and the coach. */
function play(d, sources) {
    const mixer = createMixer(sources.map((source) => ({ source })));
    const guide = createGuide(d, { read: mixer.getParam, meters: mixer.meters });
    let quiet = false;
    mixer.on((e) => quiet || guide.onEvent(e));
    guide.on((e) => {
        if (e.type !== 'step' || guide.state !== 'running') return;
        quiet = true;
        Object.entries(e.step.setup ?? {}).forEach(([p, v]) => mixer.setParam(p, v));
        quiet = false;
    });
    const ids = [];
    guide.on((e) => e.type === 'success' && ids.push(e.step.id));
    const errors = [];
    guide.on((e) => e.type === 'error' && errors.push(e.say));
    quiet = true;
    guide.replay().forEach(([p, v]) => mixer.setParam(p, v));
    quiet = false;
    guide.start();
    const run = (seconds) => {
        for (let i = 0; i < Math.round(seconds * 60); i++) mixer.tick(1 / 60); // ticks reach the guide through mixer.on
    };
    return { mixer, guide, ids, errors, run, set: mixer.setParam, ack: () => guide.onEvent({ type: 'ack' }) };
}

const meterDef = {
    id: 'meter',
    setup: { 'ch1.gain': 10 },
    steps: [
        { id: 'set', expect: { type: 'meterPeak', channel: 1, range: [-18, -6], settle: { 'ch1.gain': 26 } }, wrong: [{ when: { type: 'meterPeak', channel: 1, range: [-5.9, 40] }, say: 'hot' }] },
        { id: 'end', expect: { type: 'ack' } },
    ],
};

test('the input meter peaks at the source level plus gain (what meterPeak reads)', () => {
    const mixer = createMixer([{ source: 'speech', gain: 26 }, { source: 'vocal', gain: 26 }]);
    let max = [-Infinity, -Infinity];
    for (let i = 0; i < 600; i++) {
        mixer.tick(1 / 60);
        max = max.map((m, c) => Math.max(m, mixer.meters().ch[c].in.peak));
    }
    assert.ok(Math.abs(max[0] - (-38 + 26)) < 0.5, `speech peak ${max[0]}`);
    assert.ok(Math.abs(max[1] - (-40 + 26)) < 0.5, `vocal peak ${max[1]}`);
});

test('meterPeak passes only on ticks, after the meter has held in range for a second', () => {
    const { guide, set, run } = play(meterDef, ['speech']);
    run(3);
    assert.equal(guide.current().id, 'set', 'too quiet: waits');
    set('ch1.gain', 26); // peak about -12
    assert.equal(guide.current().id, 'set', 'a change alone never passes a meter step');
    run(HOLD_S / 2);
    assert.equal(guide.current().id, 'set', 'not held long enough yet');
    run(3);
    assert.equal(guide.current().id, 'end');
    assert.equal(guide.result().wrongAttempts, 0);
});

test('an overshoot into the red is flagged on ticks and resets the hold', () => {
    const { guide, set, run, errors } = play(meterDef, ['speech']);
    set('ch1.gain', 26);
    run(0.5);
    set('ch1.gain', 44); // +6 dBFS: clips
    run(1);
    assert.deepEqual(errors, [], 'not yet: it must stay hot longer than the peak hold');
    run(WRONG_HOLD_S);
    assert.deepEqual(errors, ['hot']);
    assert.equal(guide.current().id, 'set');
    set('ch1.gain', 26);
    run(1.5);
    assert.equal(guide.current().id, 'set', 'the peak hold still shows the clip');
    run(4);
    assert.equal(guide.current().id, 'end');
    assert.equal(guide.result().wrongAttempts, 1);
    assert.deepEqual(guide.replay(), [['ch1.gain', 10], ['ch1.gain', 26]], 'meterPeak settles through its settle map');
});

test('ticks while paused or on other steps do nothing; a quiet pause ends drag neutrality', () => {
    const d = {
        id: 'n',
        steps: [
            { id: 'a', expect: { type: 'param', path: 'ch1.eq.band1.gain', range: [-15, -3] } },
            { id: 'b', expect: { type: 'ack' }, wrong: [{ when: { type: 'paramChange', pathMatch: '^ch1\\.eq\\.band1\\.' }, say: 'leave-it' }] },
        ],
    };
    const { guide, set, run } = play(d, ['speech']);
    set('ch1.eq.band1.gain', -4);
    set('ch1.eq.band1.gain', -5); // same drag: neutral
    assert.equal(guide.result().wrongAttempts, 0);
    run(1); // controls rest
    set('ch1.eq.band1.gain', -6);
    assert.equal(guide.result().wrongAttempts, 1);
    guide.pause();
    run(2);
    assert.equal(guide.current().id, 'b');
});

test('a paused signal sends no ticks, so a meter step never passes on a frozen meter', () => {
    const { guide, set, run } = play(meterDef, ['speech']);
    set('ch1.gain', 26);
    run(3);
    assert.equal(guide.current().id, 'end', 'a running signal passes');

    const frozen = play(meterDef, ['speech']);
    frozen.set('ch1.gain', 26); // meter never ticked: nothing to judge
    assert.equal(frozen.guide.current().id, 'set');
});

test('a quick overshoot the member pulls back is not flagged as too hot', () => {
    const { guide, set, run, errors } = play(meterDef, ['speech']);
    set('ch1.gain', 26);
    run(0.3);
    set('ch1.gain', 34); // overshoot: peak about -4, hot
    run(0.3);
    set('ch1.gain', 26); // pulled back; the peak hold still shows hot for a while
    run(4);
    assert.deepEqual(errors, []);
    assert.equal(guide.current().id, 'end');
});

test('resume starts a meter hold again (changes while paused were not judged)', () => {
    const { guide, set, run } = play(meterDef, ['speech']);
    set('ch1.gain', 26);
    run(HOLD_S * 0.8);
    guide.pause();
    guide.resume();
    run(HOLD_S * 0.5);
    assert.equal(guide.current().id, 'set', 'the hold counted from zero again');
    run(HOLD_S);
    assert.equal(guide.current().id, 'end');
});

const restDef = {
    id: 'rest',
    steps: [
        { id: 'fader', rest: true, expect: { type: 'param', path: 'ch1.fader', range: [-2, 2] }, wrong: [{ when: { type: 'param', path: 'ch1.fader', range: [2.1, 10] }, say: 'too-high' }] },
        { id: 'end', expect: { type: 'ack' } },
    ],
};

test('a rest step does not pass on a drag that sweeps through the range and out again', () => {
    const { guide, set, run, errors } = play(restDef, ['speech']);
    for (const v of [-20, -10, -2, 0, 2, 4, 6]) set('ch1.fader', v);
    run(NEUTRAL_S * 2);
    assert.equal(guide.current().id, 'fader', 'let go above the range');
    assert.deepEqual(errors, ['too-high']);
    for (const v of [4, 1]) set('ch1.fader', v);
    run(NEUTRAL_S / 2);
    assert.equal(guide.current().id, 'fader', 'not rested long enough yet');
    run(NEUTRAL_S);
    assert.equal(guide.current().id, 'end', 'resting in range passes');
});

test('a rest step passes once the drag rests in range; an overshoot pulled back costs nothing', () => {
    const { guide, set, run, errors } = play(restDef, ['speech']);
    for (const v of [-30, -10, -3, -1, 0, 3, 5, 1]) set('ch1.fader', v);
    assert.equal(guide.current().id, 'fader', 'never on the change itself');
    run(NEUTRAL_S + 0.1);
    assert.equal(guide.current().id, 'end');
    assert.deepEqual(errors, []);
    assert.equal(guide.result().wrongAttempts, 0);
});

test('with the signal paused (no ticks) a rest event passes a rest step, never a meter step', () => {
    const r = play(restDef, ['speech']);
    r.set('ch1.fader', 0);
    r.guide.onEvent({ type: 'rest' });
    assert.equal(r.guide.current().id, 'end');

    const m = play(meterDef, ['speech']);
    m.set('ch1.gain', 26);
    m.guide.onEvent({ type: 'rest' });
    assert.equal(m.guide.current().id, 'set');
});

test('a snapshot saved when the guide had other steps is ignored', () => {
    const { guide } = setup();
    const snap = guide.snapshot();
    const changed = { ...def, steps: [...def.steps.slice(0, 2), { id: 'new', expect: { type: 'ack' } }, ...def.steps.slice(2)] };
    assert.equal(createGuide(changed, { read: mixerFor().getParam }).restore(snap), false);
    const { sig, ...old } = snap; // saved before the signature existed
    assert.ok(sig);
    assert.equal(createGuide(def, { read: mixerFor().getParam }).restore(old), false);
    assert.equal(createGuide(def, { read: mixerFor().getParam }).restore(snap), true);
});

test('ring and heard predicates follow the mixer state on change events', () => {
    const d = {
        id: 'rh',
        setup: { 'ch1.fader': 0, 'ch1.ring': 1250 },
        steps: [
            { id: 'stop', expect: { type: 'allOf', of: [{ type: 'param', path: 'ch1.eq.band3.gain', range: [-15, -6] }, { type: 'ring', channel: 1, on: false }] } },
            { id: 'only2', expect: { type: 'heard', channels: [2] } },
        ],
    };
    const { guide, set, mixer } = play(d, ['speech', 'speech', 'speech']);
    assert.ok(mixer.meters().ch[0].ring > 0, 'rings at the start');
    set('ch1.eq.band3.q', 8);
    set('ch1.eq.band3.gain', -8); // band 3 still at 2.5k: wrong pitch, still rings
    assert.equal(guide.current().id, 'stop');
    set('ch1.eq.band3.freq', 1250);
    set('ch1.eq.band3.gain', -8.5);
    assert.equal(guide.current().id, 'only2');
    set('ch1.mute', true);
    assert.equal(guide.current().id, 'only2', 'channel 3 is still heard');
    set('ch3.fader', -90);
    assert.equal(guide.state, 'done');
});

test('replay after a reload rebuilds what heard steps left: exactly those channels open', () => {
    const d = {
        id: 'moments',
        setup: { 'ch1.mute': true, 'ch2.mute': true, 'ch3.mute': true },
        steps: [
            { id: 'both', expect: { type: 'heard', channels: [1, 2] } },
            { id: 'three', expect: { type: 'heard', channels: [3] } },
            { id: 'end', expect: { type: 'ack' } },
        ],
    };
    const p = play(d, ['speech', 'speech', 'speech']);
    p.set('ch1.mute', false);
    p.set('ch2.mute', false);
    p.set('ch1.mute', true);
    p.set('ch2.mute', true);
    p.set('ch3.mute', false);
    assert.equal(p.guide.current().id, 'end');
    const snap = JSON.parse(JSON.stringify(p.guide.snapshot()));

    const fresh = createMixer(['speech', 'speech', 'speech'].map((source) => ({ source })));
    const again = createGuide(d, { read: fresh.getParam, meters: fresh.meters });
    assert.equal(again.restore(snap), true);
    again.replay().forEach(([path, v]) => fresh.setParam(path, v));
    assert.deepEqual(fresh.meters().ch.map((c) => c.heard), [false, false, true]);
});

test('heard with only: false needs those channels heard and ignores the others', () => {
    const d = { id: 'some', setup: { 'ch2.mute': true }, steps: [{ id: 'two', expect: { type: 'heard', channels: [2], only: false } }] };
    const p = play(d, ['speech', 'speech', 'speech']);
    p.set('ch3.mute', true);
    assert.equal(p.guide.state, 'running');
    p.set('ch2.mute', false);
    assert.equal(p.guide.state, 'done', 'channel 1 still heard does not block it');
    assert.deepEqual(p.guide.replay(), [['ch2.mute', true], ['ch2.mute', false]]);
});

/** Scripted member moves for each real guide; every step must pass and the score stays 100. */
const scripts = {
    'parametric-eq': ({ set, ack, ch }) => {
        set('sel', 4);
        set('screen', 'eq');
        set(`${ch}.eq.on`, true);
        set(`${ch}.eq.band1.gain`, -6);
        set(`${ch}.eq.band2.gain`, -3);
        set(`${ch}.eq.band4.gain`, 3);
        ack();
        set(`${ch}.eq.band2.freq`, 250);
        set(`${ch}.eq.band2.gain`, -6);
    },
    'mixer-basics': ({ set, ack, run, guide }) => {
        set('sel', 4);
        set('ch4.fader', 0);
        run(1); // rest steps pass once the fader is let go
        set('ch4.mute', true);
        set('ch4.mute', false);
        set('ch4.solo', true);
        set('ch4.solo', false);
        set('main.fader', -6);
        run(1);
        ack();
        assert.equal(guide.current().id, 'practice');
        set('ch1.solo', false); // Clear solo
        set('ch1.mute', true);
        assert.equal(guide.state, 'running', 'Choir is still open');
        set('ch5.mute', true);
        assert.equal(guide.state, 'running', 'the Pulpit is still muted');
        set('ch4.mute', false);
    },
    'gain-staging': ({ set, ack, run, guide, mixer }) => {
        set('sel', 4);
        set('screen', 'config');
        ack();
        set('ch4.gain', 26);
        run(3);
        assert.equal(guide.current().id, 'level');
        set('ch4.fader', 0);
        run(1);
        assert.equal(guide.current().id, 'hot');
        run(0.5);
        assert.ok(mixer.meters().ch[3].in.clip > 0, 'the hot step clips');
        set('ch4.gain', 26);
        run(4);
        ack();
        assert.equal(guide.current().id, 'practice');
        run(0.5);
        assert.ok(mixer.meters().ch[0].in.clip > 0, 'Vox 1 clips in the practical');
        set('sel', 1);
        set('ch1.gain', 28);
        run(5);
    },
    'feedback-killer': ({ set, ack, run, guide, mixer }) => {
        assert.ok(mixer.meters().ch[3].ring > 0, 'the Pulpit rings from the start');
        ack();
        set('sel', 4);
        set('screen', 'eq');
        set('ch4.eq.band3.q', 7);
        set('ch4.eq.band3.freq', 1250);
        run(1);
        set('ch4.eq.band3.gain', -7);
        run(1);
        assert.ok(!(mixer.meters().ch[3].ring > 0), 'the ring stopped');
        assert.equal(mixer.getParam('ch4.fader'), 0, 'with the fader still up');
        ack();
        assert.equal(guide.current().id, 'practice');
        assert.ok(mixer.meters().ch[0].ring > 0, 'Vox 1 rings in the practical');
        set('sel', 1);
        set('ch1.eq.band2.q', 6);
        set('ch1.eq.band2.freq', 630);
        set('ch1.eq.band2.gain', -8);
        run(1);
    },
    feedback: ({ set, ack, run, guide, mixer }) => {
        assert.ok(mixer.meters().ch[3].ring > 0, 'the Pulpit rings from the start');
        ack();
        set('ch4.fader', -8);
        run(1);
        assert.ok(!(mixer.meters().ch[3].ring > 0), 'a small pull on the fader stops the ring');
        ack();
        assert.equal(guide.current().id, 'unused');
        assert.ok(mixer.meters().ch[2].ring > 0, 'the unused Vox 3 rings');
        set('ch3.mute', true);
        assert.equal(guide.current().id, 'practice');
        assert.ok(mixer.meters().ch[0].ring > 0, 'Vox 1 rings in the practical');
        set('ch1.fader', -7);
        run(1);
    },
    gain: ({ set, ack, run, guide }) => {
        set('sel', 2);
        set('screen', 'config');
        set('ch2.gain', 28);
        run(3);
        assert.equal(guide.current().id, 'level');
        set('ch2.fader', 0);
        run(1);
        ack();
        assert.equal(guide.current().id, 'practice');
        set('sel', 5);
        set('ch5.gain', 32);
        run(5);
    },
    mic: ({ set, ack, run, guide }) => {
        set('sel', 3);
        set('screen', 'config');
        ack();
        set('ch3.lowcut.on', true);
        set('ch3.lowcut.freq', 120);
        run(1);
        ack();
        assert.equal(guide.current().id, 'practice');
        set('sel', 2);
        set('ch2.lowcut.on', true);
        set('ch2.lowcut.freq', 120);
        run(1);
    },
    mute: ({ set, ack, guide, mixer }) => {
        assert.ok(mixer.meters().ch.every((c) => !c.heard), 'every channel starts muted');
        set('ch1.mute', false);
        set('ch9.mute', false);
        set('ch1.mute', true);
        set('ch9.mute', true);
        set('ch15.mute', false);
        set('ch15.mute', true);
        set('ch4.mute', false);
        assert.equal(guide.current().id, 'prayer');
        set('ch9.mute', false);
        ack();
        assert.equal(guide.current().id, 'practice');
        for (const n of [1, 2, 4, 9]) set(`ch${n}.mute`, true);
        set('ch14.mute', false);
    },
    'signal-flow': ({ set, ack, run, guide }) => {
        set('ch7.mute', true); // an unrelated channel muted while exploring does not block the practical
        set('sel', 2);
        set('screen', 'config');
        set('ch2.mute', false);
        set('ch2.fader', 0);
        run(1);
        set('ch2.send1.level', -5);
        run(1);
        ack();
        assert.equal(guide.current().id, 'practice');
        set('main.mute', false);
        set('ch4.mute', false);
        run(1);
        assert.equal(guide.current().id, 'practice', 'the Pulpit fader is still down');
        set('ch4.fader', 0);
        run(1);
    },
    eq: ({ set, ack, run, guide }) => {
        set('sel', 3);
        set('screen', 'eq');
        set('ch3.eq.band2.freq', 300);
        run(1);
        set('ch3.eq.band2.gain', -4);
        run(1);
        set('ch3.eq.band3.freq', 3000);
        set('ch3.eq.band3.gain', -3);
        run(1);
        ack();
        assert.equal(guide.current().id, 'practice');
        set('sel', 5);
        set('ch5.eq.band2.freq', 300);
        set('ch5.eq.band2.gain', -4);
        run(1);
    },
};

const real = process.env.GUIDE_JSON && JSON.parse(readFileSync(process.env.GUIDE_JSON, 'utf8'));
const skip = !real && 'GUIDE_JSON not set (run through Pest)';

test('every real guide has a script here', { skip }, () => {
    assert.deepEqual(Object.keys(real.guides).sort(), Object.keys(scripts).sort());
});

for (const key of Object.keys(scripts)) {
    test(`the real ${key} guide can be completed with mixer moves only`, { skip }, () => {
        const d = real.guides[key];
        const p = play(d, real.sources);
        scripts[key]({ ...p, ch: `ch${d.channel}` });
        assert.equal(p.guide.state, 'done', `stopped at ${p.guide.current()?.id}`);
        assert.deepEqual(p.ids, d.steps.map((s) => s.id));
        assert.deepEqual(p.errors, []);
        assert.equal(p.guide.result().score, 100);
    });
}

test('real guides give the helpful message for the classic wrong moves', { skip }, () => {
    const eq = play(real.guides['parametric-eq'], real.sources);
    eq.set('sel', 5);
    assert.equal(eq.guide.result().wrongAttempts, 1, 'wrong channel');

    const fb = play(real.guides['feedback-killer'], real.sources);
    fb.ack();
    fb.set('sel', 4);
    fb.set('screen', 'eq');
    fb.set('ch4.eq.band3.q', 7);
    fb.run(1); // the Q knob is let go
    fb.set('ch4.eq.band3.gain', 3); // boosting while finding
    fb.set('ch4.eq.band3.freq', 1250);
    fb.run(1);
    fb.set('ch4.fader', -8); // pulling the fader down
    fb.set('ch4.eq.band3.gain', 5); // boosting on the cut step
    assert.equal(fb.errors.length, 3, fb.errors.join(' | '));
    assert.match(fb.errors[2], /louder/);

    const gs = play(real.guides['gain-staging'], real.sources);
    gs.set('sel', 4);
    gs.set('screen', 'config');
    gs.ack();
    gs.set('ch4.fader', -5); // the fader does not change the input meter
    assert.equal(gs.errors.length, 1);

    const sweep = play(real.guides['feedback-killer'], real.sources);
    sweep.ack();
    sweep.set('sel', 4);
    sweep.set('screen', 'eq');
    sweep.set('ch4.eq.band3.q', 7);
    sweep.run(1);
    for (const f of [1100, 1250, 1400]) sweep.set('ch4.eq.band3.freq', f);
    sweep.run(1);
    assert.equal(sweep.guide.current().id, 'find', 'a sweep past the ring does not pass');
    sweep.set('ch4.eq.band3.freq', 1250);
    sweep.run(1);
    assert.equal(sweep.guide.current().id, 'cut', 'letting go on the ring passes');

    const quick = play(real.guides.feedback, real.sources);
    quick.ack();
    quick.set('main.fader', -8); // the whole room down
    quick.set('ch4.mute', true); // the speaker gone
    assert.equal(quick.errors.length, 2, quick.errors.join(' | '));

    const moments = play(real.guides.mute, real.sources);
    moments.set('ch5.mute', false); // the Choir is not needed for worship here
    moments.set('ch1.solo', true); // solo is not for the room
    assert.equal(moments.errors.length, 2, moments.errors.join(' | '));
    assert.equal(moments.guide.current().id, 'worship', 'solo on Vox 1 alone does not pass the moment');
});
