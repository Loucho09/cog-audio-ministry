/**
 * Mixer simulator model (pure, no DOM, Node-importable). One state tree, changed only through setParam(path, value),
 * which emits { type: 'change', path, value, prev } to listeners; tick(dt) emits { type: 'tick', dt }. The guided mode (slice 4) listens to these events.
 *
 * Paths: sel, screen, main.fader, main.mute, ch<N>.gain, ch<N>.lowcut.on|freq, ch<N>.gate.on|thr|range|attack|hold|release,
 * ch<N>.dyn.on|thr|ratio|attack|release|makeup, ch<N>.eq.on, ch<N>.eq.band<1-4>.gain|freq|q, ch<N>.eq.band1|4.type,
 * ch<N>.send<1-4>.level|pre, ch<N>.fader, ch<N>.mute, ch<N>.solo, ch<N>.ring (simulated feedback Hz, 0 = none). Faders and sends are in dB (-90 = off), times in ms.
 * Simulated signal only: tick(dt) runs the sources through gain, low cut, gate, EQ, compressor, fader, mute and solo.
 */
import {
    OFF_DB,
    SOURCES,
    channelFilters,
    clamp,
    compStep,
    gateStep,
    meterStep,
    ringLoopDb,
    ringToneDb,
    sourceDb,
    spectralDeltaDb,
    sumDb,
} from './dsp.js';

export const SCREENS = ['home', 'config', 'gate', 'dyn', 'eq', 'sends', 'main'];
export const BUSES = 4;

const BOOL = { kind: 'bool' };
const num = (min, max, def, unit, scale = 'lin', step = 0) => ({ kind: 'num', min, max, def, unit, scale, step });
const BAND_FREQ = { 1: [20, 1000, 100], 2: [40, 4000, 400], 3: [200, 10000, 2500], 4: [1000, 20000, 8000] };

/** Range, default, unit and knob scale for a path (null = unknown). Channel defaults: see defaults(). */
export function spec(path, channels = 16) {
    if (path === 'sel') return { kind: 'int', min: 1, max: channels, def: 1, step: 1 };
    if (path === 'screen') return { kind: 'enum', values: SCREENS, def: 'home' };
    if (path === 'main.fader') return num(OFF_DB, 10, 0, 'dB', 'fader', 0.1);
    if (path === 'main.mute') return { ...BOOL, def: false };
    const m = /^ch(\d+)\.(.+)$/.exec(path);
    if (!m || +m[1] < 1 || +m[1] > channels) return null;
    const leaf = m[2];
    const band = /^eq\.band([1-4])\.(gain|freq|q|type)$/.exec(leaf);
    if (band) {
        const [, n, key] = band;
        if (key === 'gain') return num(-15, 15, 0, 'dB', 'lin', 0.5);
        if (key === 'q') return num(0.3, 10, 2, '', 'log', 0.1);
        if (key === 'freq') return num(BAND_FREQ[n][0], BAND_FREQ[n][1], BAND_FREQ[n][2], 'Hz', 'log', 1);
        return n === '1' || n === '4' ? { kind: 'enum', values: ['shelf', 'peq'], def: 'shelf' } : null;
    }
    if (/^send[1-4]\.level$/.test(leaf)) return num(OFF_DB, 10, OFF_DB, 'dB', 'fader', 0.1);
    if (/^send[1-4]\.pre$/.test(leaf)) return { ...BOOL, def: false };
    return (
        {
            gain: num(-12, 60, 30, 'dB', 'lin', 0.5),
            fader: num(OFF_DB, 10, -10, 'dB', 'fader', 0.1),
            mute: { ...BOOL, def: false },
            solo: { ...BOOL, def: false },
            'lowcut.on': { ...BOOL, def: false },
            'lowcut.freq': num(20, 400, 80, 'Hz', 'log', 1),
            'gate.on': { ...BOOL, def: false },
            'gate.thr': num(-80, 0, -50, 'dB', 'lin', 0.5),
            'gate.range': num(3, 60, 40, 'dB', 'lin', 1),
            'gate.attack': num(0, 120, 1, 'ms', 'lin', 1),
            'gate.hold': num(1, 2000, 50, 'ms', 'log', 1),
            'gate.release': num(5, 4000, 200, 'ms', 'log', 1),
            'dyn.on': { ...BOOL, def: false },
            'dyn.thr': num(-60, 0, -20, 'dB', 'lin', 0.5),
            'dyn.ratio': num(1.1, 20, 3, ':1', 'log', 0.1),
            'dyn.attack': num(0, 120, 10, 'ms', 'lin', 1),
            'dyn.release': num(5, 4000, 150, 'ms', 'log', 1),
            'dyn.makeup': num(0, 24, 0, 'dB', 'lin', 0.5),
            'eq.on': { ...BOOL, def: true },
            ring: num(0, 20000, 0, 'Hz', 'lin', 1), // simulated feedback frequency, 0 = none; set by guides only (dsp ringLoopDb)
        }[leaf] ?? null
    );
}

/** Fresh state tree for channel defs [{ source, gain?, fader? }]. */
function defaults(defs) {
    const n = defs.length;
    const d = (path) => spec(path, n).def;
    const state = { sel: 1, screen: 'home', main: { fader: 0, mute: false } };
    defs.forEach((def, i) => {
        const p = `ch${i + 1}`;
        const band = (b) => ({ gain: 0, freq: d(`${p}.eq.band${b}.freq`), q: d(`${p}.eq.band${b}.q`), ...(b === 1 || b === 4 ? { type: 'shelf' } : {}) });
        state[p] = {
            gain: def.gain ?? d(`${p}.gain`),
            lowcut: { on: false, freq: d(`${p}.lowcut.freq`) },
            gate: { on: false, thr: d(`${p}.gate.thr`), range: d(`${p}.gate.range`), attack: d(`${p}.gate.attack`), hold: d(`${p}.gate.hold`), release: d(`${p}.gate.release`) },
            dyn: { on: false, thr: d(`${p}.dyn.thr`), ratio: d(`${p}.dyn.ratio`), attack: d(`${p}.dyn.attack`), release: d(`${p}.dyn.release`), makeup: 0 },
            eq: { on: true, band1: band(1), band2: band(2), band3: band(3), band4: band(4) },
            ...Object.fromEntries(Array.from({ length: BUSES }, (_, b) => [`send${b + 1}`, { level: OFF_DB, pre: false }])),
            fader: def.fader ?? d(`${p}.fader`),
            mute: false,
            solo: false,
            ring: 0,
        };
    });
    return state;
}

const meter = () => ({ now: -Infinity, lvl: -Infinity, peak: -Infinity, age: 0, clip: 0 });

/**
 * An external input (the member's own song) is line level: its samples already carry their level, so it is heard as-is
 * at this gain, and each dB of gain above or below moves it one dB. The sound graph (ui.js) uses the same rule.
 */
export const LINE_REF_GAIN = 30;

/** The ON switch of the section a gate, dynamics or low-cut knob belongs to; null for every other control. These sections start off. */
export const sectionSwitch = (path) => (/^ch\d+\.(gate|dyn|lowcut)\.(?!on$)/.test(path) ? path.replace(/[^.]+$/, 'on') : null);

/**
 * createMixer(defs): defs = [{ source: 'vocal' | 'guitar' | ..., gain?, fader? }] (one per channel, see dsp SOURCES).
 * Returns { channels, setExternalInput, getState, getParam, setParam, on, reset, tick, meters, audible, anySolo, filters }.
 */
export function createMixer(defs) {
    defs.forEach((d) => {
        if (!SOURCES[d.source]) throw new Error(`Unknown source: ${d.source}`);
    });
    const n = defs.length;
    const listeners = new Set();
    let state;
    let runtime;
    let filterCache;
    let time = 0;

    const fresh = () => {
        state = defaults(defs);
        filterCache = new Map();
        runtime = defs.map(() => ({ gate: { gain: 0, hold: 0, open: true }, comp: { gr: 0 }, in: meter(), out: meter(), key: -Infinity, pre: -Infinity, post: -Infinity }));
        runtime.main = meter();
        runtime.bus = Array.from({ length: BUSES }, meter);
        external = defs.map(() => null);
        measured = defs.map(() => null);
    };
    let external; // per channel: level at the input jack in dBFS (-Infinity = silent), or null = the simulated source
    let measured; // per channel: what the real gate and compressor did (dynamics.worklet.js), or null = worked out here
    fresh();

    const emit = (event) => listeners.forEach((fn) => fn(event));

    /** [parent object, key] for a path, or null when the path is not in the tree. */
    const locate = (path) => {
        const keys = path.split('.');
        let node = state;
        for (const k of keys.slice(0, -1)) {
            node = node?.[k];
            if (typeof node !== 'object' || node === null) return null;
        }
        const last = keys.at(-1);
        return node && Object.hasOwn(node, last) ? [node, last] : null;
    };

    const getParam = (path) => {
        const at = locate(path);
        if (!at) throw new Error(`Unknown control: ${path}`);
        return at[0][at[1]];
    };

    function setParam(path, value) {
        const s = spec(path, n);
        const at = s && locate(path);
        if (!at) throw new Error(`Unknown control: ${path}`);
        let v;
        if (s.kind === 'bool') v = Boolean(value);
        else if (s.kind === 'enum') {
            if (!s.values.includes(value)) throw new Error(`Bad value for ${path}: ${value}`);
            v = value;
        } else {
            v = Number(value);
            if (!Number.isFinite(v)) throw new Error(`Bad value for ${path}: ${value}`);
            v = clamp(v, s.min, s.max);
            if (s.kind === 'int') v = Math.round(v);
        }
        const [obj, key] = at;
        const prev = obj[key];
        if (prev === v) return v;
        obj[key] = v;
        if (/\.(eq|lowcut)\./.test(path)) filterCache.delete(path.split('.')[0]);
        emit({ type: 'change', path, value: v, prev });
        return v;
    }

    /** Biquad coefficients for channel i (0-based), cached until its EQ or low cut changes. */
    const filters = (i) => {
        const key = `ch${i + 1}`;
        if (!filterCache.has(key)) filterCache.set(key, channelFilters(state[key]));
        return filterCache.get(key);
    };

    const anySolo = () => defs.some((_, i) => state[`ch${i + 1}`].solo);
    /** Heard in main: not muted and, while anything is soloed, soloed itself (solo in place). */
    const audible = (i) => {
        const c = state[`ch${i + 1}`];
        return !c.mute && (!anySolo() || c.solo);
    };
    const mainOn = () => !state.main.mute && state.main.fader > OFF_DB;
    /** In the room: audible, fader up and the main mix on. */
    const heard = (i) => audible(i) && state[`ch${i + 1}`].fader > OFF_DB && mainOn();
    /** Feedback loop gain at the channel's ring frequency (dB, > 0 = ringing); -Infinity without a ring or when not heard. */
    const ringLoop = (i) => {
        const c = state[`ch${i + 1}`];
        if (!c.ring || !heard(i)) return -Infinity;
        const { lowcut, eq } = filters(i);
        return ringLoopDb(c, lowcut ? [lowcut, ...eq] : eq, state.main.fader);
    };

    /** Advance the simulated signal by dt seconds and update every meter. */
    function tick(dt) {
        time += dt;
        const solo = anySolo();
        const toMain = [];
        const toBus = Array.from({ length: BUSES }, () => []);
        defs.forEach((def, i) => {
            const c = state[`ch${i + 1}`];
            const r = runtime[i];
            const src = SOURCES[def.source];
            const { lowcut, eq } = filters(i);
            // An external song keeps the channel's source partials for the EQ meter math (an approximation); the speakers use real filters.
            const input = external[i] !== null ? external[i] + c.gain - LINE_REF_GAIN : sourceDb(def.source, time + i * 0.37) + c.gain;
            meterStep(r.in, input, dt);
            // Order as on the desk: preamp (clips at 0 dBFS) > low cut > gate > EQ > compressor > fader.
            const cut = lowcut ? spectralDeltaDb(src.partials, [lowcut]) : 0;
            let x = Math.min(input, 0) + cut;
            r.key = x;
            if (measured[i]) {
                const { gate, comp } = measured[i];
                r.key = gate.key;
                Object.assign(r.gate, { gain: gate.gain, open: gate.open });
                r.comp.gr = -comp.gain;
                x = comp.key + comp.gain + (c.dyn.on ? c.dyn.makeup : 0);
            } else {
                x += c.gate.on ? gateStep(r.gate, x, c.gate, dt) : ((r.gate.gain = 0), (r.gate.open = true), 0);
                x += spectralDeltaDb(src.partials, lowcut ? [lowcut, ...eq] : eq) - cut;
                x += c.dyn.on ? c.dyn.makeup - compStep(r.comp, x, c.dyn, dt) : ((r.comp.gr = 0), 0);
            }
            r.pre = x;
            r.post = c.mute || (solo && !c.solo) || c.fader <= OFF_DB ? -Infinity : x + c.fader;
            const ring = ringLoop(i);
            if (ring > 0) r.post = sumDb([r.post, ringToneDb(ring) + c.fader]);
            meterStep(r.out, r.post, dt);
            toMain.push(r.post);
            for (let b = 0; b < BUSES; b++) {
                const send = c[`send${b + 1}`];
                // Mute cuts the sends too; solo only changes what main (the room) hears.
                if (c.mute || send.level <= OFF_DB) continue;
                const base = send.pre ? x : c.fader <= OFF_DB ? -Infinity : x + c.fader;
                toBus[b].push(base + send.level);
            }
        });
        const main = state.main.mute || state.main.fader <= OFF_DB ? -Infinity : sumDb(toMain) + state.main.fader;
        meterStep(runtime.main, main, dt);
        runtime.bus.forEach((m, b) => meterStep(m, sumDb(toBus[b]), dt));
        emit({ type: 'tick', dt }); // the guided coach judges meter steps on these (a paused signal sends none)
    }

    /**
     * Live meter readings: ch[i] = { in, out, gateOpen, gateGain, gr, key, pre, ring, heard }, main, bus[]. Levels in dB.
     * ring (feedback loop gain, > 0 = ringing) and heard (in the room) follow the current state, not the last tick.
     */
    const meters = () => ({
        ch: runtime.map((r, i) => ({ in: r.in, out: r.out, gateOpen: r.gate.open, gateGain: r.gate.gain, gr: r.comp.gr, key: r.key, pre: r.pre, ring: ringLoop(i), heard: heard(i) })),
        main: runtime.main,
        bus: runtime.bus,
    });

    /**
     * Feed channel i (0-based) from a real signal: db = its level now in dBFS before the preamp (-Infinity = silent),
     * null = back to the simulated source. Called every frame, so it emits nothing; the next tick() uses it. Reset clears it.
     * strip = { gate, comp }: the last reports of the real gate and compressor ({ key, gain, open }), so the meters show what is heard.
     */
    function setExternalInput(i, db, strip = null) {
        if (!Number.isInteger(i) || i < 0 || i >= n) throw new Error(`Unknown channel: ${i}`);
        measured[i] = db === null ? null : strip;
        if (db === null) return void (external[i] = null);
        const v = Number(db);
        if (Number.isNaN(v) || v === Infinity) throw new Error(`Bad level: ${db}`);
        external[i] = v;
    }

    return {
        channels: defs.map((d) => ({ ...d })),
        setExternalInput,
        spec: (path) => spec(path, n),
        getState: () => structuredClone(state),
        getParam,
        setParam,
        on(fn) {
            listeners.add(fn);
            return () => listeners.delete(fn);
        },
        reset() {
            fresh();
            emit({ type: 'reset' });
        },
        tick,
        meters,
        audible,
        anySolo,
        filters,
    };
}
