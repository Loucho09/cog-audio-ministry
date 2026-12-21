/**
 * Guided teaching engine (pure, no DOM, Node-importable). Walks a guide definition step by step, judging mixer
 * events (model.js: { type: 'change', path, value, prev } and { type: 'reset' }) plus { type: 'ack' } from the
 * coach panel's "Looks good" button.
 *
 * Guide: { id, setup?, steps: [{ id, say, why?, target, expect, setup?, wrong?: [{ when, say }], hint?: key | key[] }], wrong?: [...] }
 * (guide-level wrong rules apply after the step's own; setup = { path: value } the UI sets when the guide or step starts).
 * Text fields are opaque: the engine passes them through.
 *
 * Predicate specs (`expect`, `when`):
 *   { type: 'select', channel? }            a change of 'sel' (to that channel when given)
 *   { type: 'screen', tab? }                a change of 'screen'
 *   { type: 'param', path, equals | range } the CURRENT state (read(path)) matches; as an `expect`, only when a path it
 *                                           names just changed (as a `when`, on any change event)
 *   { type: 'paramChange', pathMatch, direction?: 'cut' | 'boost' }  the event's path matches the regex; value down/up
 *   { type: 'ack' }                         the coach panel acknowledge button
 *   { type: 'meterPeak', channel, range, settle? }  the channel's input meter peak (dBFS) is in range. Judged only on
 *                                           { type: 'tick', dt } events (sent by the coach while the signal runs) and
 *                                           must hold for HOLD_S seconds, so an overshoot into the red does not pass.
 *                                           As a `when`, also only on ticks. settle = { path: value } for replay.
 *                                           Never mix it with param/paramChange in one allOf: no event satisfies both.
 *   { type: 'ring', channel, on? }          the channel is (on: true, default) or is not feeding back (mixer meters().ring)
 *   { type: 'heard', channels: [n], only? } exactly these channels are heard in the room (meters().heard); with
 *                                           only: false, at least these (other channels may be heard too)
 *   A select/screen with a target, or a param `equals`, that already holds when its step starts (or on resume)
 *   passes at once: the model sends no event for an unchanged value.
 *   { type: 'allOf' | 'anyOf', of: [specs] }, { type: 'not', of: spec }
 *
 * Ticks ({ type: 'tick', dt }) judge only meterPeak specs and also end drag neutrality once the controls rest NEUTRAL_S.
 * A ticked wrong rule (meterPeak `when`) fires only after it has held WRONG_HOLD_S with no control moving, so a quick
 * overshoot the member is already pulling back (the meter's peak hold still shows it) is not a mistake.
 * Step option rest: true = the expect passes only once the controls rest NEUTRAL_S with it still true (a tick, or a
 * { type: 'rest' } event from the UI when the signal is paused), so a drag that sweeps through the range and out again
 * does not pass. Its `param` wrong rules are judged at rest too, so an overshoot pulled back costs nothing.
 *
 * Score = clamp(100 - 5 x wrongAttempts - 10 x hintsUsed, 0, 100). Each distinct wrong rule counts once per step
 * (a drag fires dozens of events); each hint counts once per step.
 */
export const WRONG_COST = 5;
export const HINT_COST = 10;
export const HOLD_S = 1;
export const NEUTRAL_S = 0.5;
export const WRONG_HOLD_S = HOLD_S + 1.5; // + the input meter's 1.5 s peak hold (dsp.js meterStep)

export function score(wrongAttempts, hintsUsed) {
    return Math.max(0, Math.min(100, 100 - WRONG_COST * wrongAttempts - HINT_COST * hintsUsed));
}

const inRange = (v, [lo, hi]) => typeof v === 'number' && v >= lo && v <= hi;

/** Does a spec read the meters over time (judged on ticks)? */
const ticked = (spec) => spec.type === 'meterPeak' || [].concat(spec.of ?? []).some(ticked);

/** Does `spec` hold for event `e`, reading the current state through read(path) and the live meters through meters()? */
export function matches(spec, e, read, meters) {
    const change = e.type === 'change';
    switch (spec.type) {
        case 'meterPeak':
            return e.type === 'tick' && inRange(meters().ch[spec.channel - 1].in.peak, spec.range);
        case 'ring':
            return meters().ch[spec.channel - 1].ring > 0 === (spec.on ?? true);
        case 'heard': {
            const ch = meters().ch;
            if (spec.only === false) return spec.channels.every((n) => ch[n - 1]?.heard === true);
            return ch.every((c, i) => c.heard === spec.channels.includes(i + 1));
        }
        case 'select':
            return change && e.path === 'sel' && (spec.channel === undefined || e.value === spec.channel);
        case 'screen':
            return change && e.path === 'screen' && (spec.tab === undefined || e.value === spec.tab);
        case 'param': {
            if (!change) return false;
            const v = read(spec.path);
            return 'equals' in spec ? v === spec.equals : inRange(v, spec.range);
        }
        case 'paramChange': {
            if (!change || !new RegExp(spec.pathMatch).test(e.path)) return false;
            if (spec.direction === 'cut') return e.value < e.prev;
            if (spec.direction === 'boost') return e.value > e.prev;
            return true;
        }
        case 'ack':
            return e.type === 'ack';
        case 'allOf':
            return spec.of.every((s) => matches(s, e, read, meters));
        case 'anyOf':
            return spec.of.some((s) => matches(s, e, read, meters));
        case 'not':
            return !matches(spec.of, e, read, meters);
        default:
            throw new Error(`Unknown guide predicate: ${spec.type}`);
    }
}

/** The state paths a spec reads: a `param` step only passes when one of these is what just moved. */
function paramPaths(spec) {
    if (spec.type === 'param') return [spec.path];
    if (spec.type === 'allOf' || spec.type === 'anyOf') return spec.of.flatMap(paramPaths);
    return [];
}

/**
 * Does a step's expect already hold when the step starts (a channel, tab or switch set early)? The model sends no
 * event when a value does not change, so such a step could never pass. Ranges still wait for a move (see onEvent).
 */
function alreadyTrue(spec, read) {
    if (spec.type === 'select') return spec.channel !== undefined && read('sel') === spec.channel;
    if (spec.type === 'screen') return spec.tab !== undefined && read('screen') === spec.tab;
    if (spec.type === 'param') return 'equals' in spec && read(spec.path) === spec.equals;
    return false;
}

/** [path, value] pairs that recreate what a step's expect leaves behind (used to rebuild the mixer on resume). */
function settle(spec, count) {
    if (spec.type === 'select') return spec.channel ? [['sel', spec.channel]] : [];
    if (spec.type === 'screen') return spec.tab ? [['screen', spec.tab]] : [];
    // shortcut: a range settles on its middle (rounded to 0.5), not the member's exact value; fine for replay.
    if (spec.type === 'param') return [[spec.path, 'equals' in spec ? spec.equals : Math.round(((spec.range[0] + spec.range[1]) / 2) * 2) / 2]];
    if (spec.type === 'meterPeak') return Object.entries(spec.settle ?? {});
    // Exactly these heard: open them and mute every other channel (only: false opens them and leaves the rest).
    if (spec.type === 'heard') {
        if (spec.only === false || !count) return spec.channels.map((n) => [`ch${n}.mute`, false]);
        return Array.from({ length: count }, (_, i) => [`ch${i + 1}.mute`, !spec.channels.includes(i + 1)]);
    }
    if (spec.type === 'allOf') return spec.of.flatMap((s) => settle(s, count));
    return [];
}

/**
 * createGuide(def, { read, meters? }): read(path) returns the mixer's current value (mixer.getParam);
 * meters() its live readings (mixer.meters), needed by meterPeak, ring and heard.
 * Returns { start, pause, resume, restart, onEvent, hint, current, progress, result, replay, snapshot, restore, on, state }.
 */
export function createGuide(def, { read, meters = () => ({ ch: [] }) }) {
    if (!def?.steps?.length) throw new Error('A guide needs at least one step.');
    const listeners = new Set();
    const emit = (event) => listeners.forEach((fn) => fn(event));
    let state = 'idle';
    let index = 0;
    let wrongAttempts = 0;
    let hintsUsed = 0;
    let stepWrong = new Set(); // wrong rules already counted this step
    let stepHints = 0; // hints shown this step
    let lastError = null;
    let neutral = null; // path (prefix) of the control that just finished a step: the rest of that drag is ignored
    let held = 0; // seconds a meterPeak expect has held without a break
    let quiet = 0; // seconds since the last mixer change (ticks only)
    let resting = false; // a rest step's expect matched on its own control: passes once the controls rest
    let pendingWrong = null; // a rest step's param wrong rule, judged once the controls rest (an overshoot pulled back is fine)
    let wrongHeld = 0; // seconds a ticked wrong rule has held with no control moving
    const sig = def.steps.map((s) => s.id).join(','); // a saved snapshot from another version of the guide is ignored

    const result = () => ({ stepsDone: state === 'done' ? def.steps.length : index, wrongAttempts, hintsUsed, score: score(wrongAttempts, hintsUsed) });
    const setState = (s) => {
        state = s;
        emit({ type: 'state', state });
    };
    const enter = (i) => {
        index = i;
        stepWrong = new Set();
        stepHints = 0;
        lastError = null;
        held = 0;
        resting = false;
        pendingWrong = null;
        wrongHeld = 0;
        emit({ type: 'step', index, step: def.steps[index] }); // listeners apply the step setup first
        skipIfDone();
    };
    const advance = () => {
        emit({ type: 'success', index, step: def.steps[index] });
        if (index + 1 >= def.steps.length) {
            setState('done');
            emit({ type: 'done', result: result() });
        } else enter(index + 1);
    };
    const skipIfDone = () => {
        if (state === 'running' && alreadyTrue(def.steps[index].expect, read)) advance();
    };
    const reset = () => {
        wrongAttempts = 0;
        hintsUsed = 0;
        neutral = null;
    };

    const flag = (rule, step) => {
        if (!stepWrong.has(rule)) {
            stepWrong.add(rule);
            wrongAttempts++;
        }
        if (lastError !== rule.say) {
            lastError = rule.say;
            emit({ type: 'error', index, step, say: rule.say });
        }
    };

    function onEvent(e) {
        if (state !== 'running') return;
        const step = def.steps[index];
        const rules = [...(step.wrong ?? []), ...(def.wrong ?? [])];
        // The controls were let go: a rest step passes if still true, or its held-back wrong rule counts if still true.
        const rested = () => {
            neutral = null;
            if (resting) {
                advance();
                return true;
            }
            if (pendingWrong && matches(pendingWrong.when, { type: 'change' }, read, meters)) flag(pendingWrong, step);
            pendingWrong = null;
            return false;
        };
        // { type: 'rest' } = the UI saw no control move for NEUTRAL_S; works with the signal paused (no ticks).
        if (e.type === 'rest') {
            rested();
            return;
        }
        // Ticks judge only meter specs, and never touch `neutral` (a drag is still going on between them).
        if (e.type === 'tick') {
            // A drag that finished a step stays neutral until the controls rest for NEUTRAL_S (then the next move counts).
            if ((quiet += e.dt) >= NEUTRAL_S && rested()) return;
            if (ticked(step.expect)) {
                held = matches(step.expect, e, read, meters) ? held + e.dt : 0;
                if (held >= HOLD_S) return advance();
            }
            const rule = rules.find((r) => ticked(r.when) && matches(r.when, e, read, meters));
            wrongHeld = rule ? wrongHeld + e.dt : 0;
            if (rule && wrongHeld >= WRONG_HOLD_S) flag(rule, step);
            return;
        }
        quiet = 0;
        wrongHeld = 0;
        const own = paramPaths(step.expect);
        const ok = matches(step.expect, e, read, meters);
        // Only the expected action advances: a value already in range from free exploring waits for that control to move.
        if (ok && (!own.length || own.includes(e.path))) {
            if (step.rest) {
                resting = true; // passes on the tick once the controls rest (see above)
                return;
            }
            // An EQ handle drag moves freq and gain together, so the whole band stays neutral; otherwise just this control.
            neutral = e.path ? (/\.band\d\./.exec(e.path) ? e.path.replace(/[^.]+$/, '') : e.path) : null;
            advance();
            return;
        }
        if (!ok) resting = false; // swept out of range again
        if (neutral && e.path?.startsWith(neutral)) return;
        neutral = null;
        const rule = rules.find((r) => !ticked(r.when) && matches(r.when, e, read, meters));
        if (rule && step.rest && rule.when.type === 'param') pendingWrong = rule; // judged when the drag is let go
        else if (rule) flag(rule, step); // no rule: free exploring, no feedback, no penalty
    }

    const api = {
        get state() {
            return state;
        },
        on(fn) {
            listeners.add(fn);
            return () => listeners.delete(fn);
        },
        start() {
            if (state !== 'idle') return;
            reset();
            setState('running');
            enter(0);
        },
        pause() {
            if (state === 'running') setState('paused');
        },
        resume() {
            if (state !== 'paused') return;
            held = 0; // changes made while paused were not judged: meter holds and rests start again
            wrongHeld = 0;
            resting = false;
            pendingWrong = null;
            setState('running');
            skipIfDone(); // after a restore or changes made while paused
        },
        restart() {
            reset();
            setState('running');
            enter(0);
        },
        onEvent,
        /** Next hint for the current step (repeats the last one when they run out); null when the step has none. */
        hint() {
            if (state !== 'running' && state !== 'paused') return null;
            const hints = [].concat(def.steps[index].hint ?? []);
            if (!hints.length) return null;
            if (stepHints < hints.length) {
                stepHints++;
                hintsUsed++;
            }
            const say = hints[stepHints - 1];
            emit({ type: 'hint', index, say });
            return say;
        },
        current: () => (state === 'done' ? null : def.steps[index]),
        progress: () => ({ index, total: def.steps.length, done: state === 'done' ? def.steps.length : index }),
        result,
        /**
         * Mixer values to rebuild after a reload, restart or Reset mixer: the guide setup, then for each step up to the
         * current one its own setup (applied by the UI when the step starts) and, once finished, what its expect left.
         */
        replay: () => {
            const done = state === 'done' ? def.steps.length : index;
            return [
                ...Object.entries(def.setup ?? {}),
                ...def.steps.slice(0, Math.min(done + 1, def.steps.length)).flatMap((s, i) => [...Object.entries(s.setup ?? {}), ...(i < done ? settle(s.expect, meters().ch.length) : [])]),
            ];
        },
        snapshot: () => ({ id: def.id, sig, state: state === 'running' ? 'paused' : state, index, wrongAttempts, hintsUsed }),
        /** Picks up a saved snapshot: it comes back paused (or done); resume() continues. Ignores other guides' data and
         * snapshots saved when the guide had other steps (sig). */
        restore(snap) {
            if (!snap || snap.id !== def.id || snap.sig !== sig || !Number.isInteger(snap.index) || snap.index < 0 || snap.index >= def.steps.length) return false;
            wrongAttempts = Math.max(0, snap.wrongAttempts | 0);
            hintsUsed = Math.max(0, snap.hintsUsed | 0);
            neutral = null;
            enter(snap.index);
            setState(snap.state === 'done' ? 'done' : 'paused');
            return true;
        },
    };
    return api;
}
