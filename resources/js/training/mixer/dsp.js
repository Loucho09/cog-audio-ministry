/**
 * Mixer simulator math (pure, no DOM, Node-importable): fader law, biquad EQ response, gate and compressor curves,
 * meter ballistics and the simulated sources. Used by model.js (signal) and ui.js (graphs, sound).
 */
export const FS = 48000;
export const OFF_DB = -90; // fader and send bottom = -inf

export const dbToGain = (db) => (db <= OFF_DB ? 0 : 10 ** (db / 20));
export const clamp = (v, lo, hi) => Math.min(hi, Math.max(lo, v));

/** Power sum of levels in dB (-Infinity for silence). */
export function sumDb(levels) {
    const p = levels.reduce((acc, db) => acc + (db === -Infinity ? 0 : 10 ** (db / 10)), 0);
    return p > 0 ? 10 * Math.log10(p) : -Infinity;
}

/** X32 fader law (OSC float 0..1): 0.75 = 0 dB, 1 = +10 dB, 0 = -inf. Four straight segments. */
export function faderToDb(pos) {
    const f = clamp(pos, 0, 1);
    if (f >= 0.5) return f * 40 - 30;
    if (f >= 0.25) return f * 80 - 50;
    if (f >= 0.0625) return f * 160 - 70;
    return f * 480 - 90;
}

export function dbToFader(db) {
    const d = clamp(db, OFF_DB, 10);
    if (d >= -10) return (d + 30) / 40;
    if (d >= -30) return (d + 50) / 80;
    if (d >= -60) return (d + 70) / 160;
    return (d + 90) / 480;
}

/**
 * RBJ cookbook biquad coefficients, the same formulas Web Audio's BiquadFilterNode uses.
 * Shelves use slope S = 1 (Web Audio ignores Q on shelves); highpass is Butterworth (Q 0.7071).
 */
export function biquad(type, freq, gainDb = 0, q = 0.7071, fs = FS) {
    const A = 10 ** (gainDb / 40);
    const w0 = (2 * Math.PI * clamp(freq, 1, fs / 2 - 1)) / fs;
    const cos = Math.cos(w0);
    const sin = Math.sin(w0);
    const shelfAlpha = (sin / 2) * Math.SQRT2;
    const alpha = sin / (2 * q);
    const sq = 2 * Math.sqrt(A) * shelfAlpha;
    switch (type) {
        case 'peaking':
            return [1 + alpha * A, -2 * cos, 1 - alpha * A, 1 + alpha / A, -2 * cos, 1 - alpha / A];
        case 'lowshelf':
            return [
                A * (A + 1 - (A - 1) * cos + sq),
                2 * A * (A - 1 - (A + 1) * cos),
                A * (A + 1 - (A - 1) * cos - sq),
                A + 1 + (A - 1) * cos + sq,
                -2 * (A - 1 + (A + 1) * cos),
                A + 1 + (A - 1) * cos - sq,
            ];
        case 'highshelf':
            return [
                A * (A + 1 + (A - 1) * cos + sq),
                -2 * A * (A - 1 + (A + 1) * cos),
                A * (A + 1 + (A - 1) * cos - sq),
                A + 1 - (A - 1) * cos + sq,
                2 * (A - 1 - (A + 1) * cos),
                A + 1 - (A - 1) * cos - sq,
            ];
        case 'highpass':
            return [(1 + cos) / 2, -(1 + cos), (1 + cos) / 2, 1 + alpha, -2 * cos, 1 - alpha];
        default:
            throw new Error(`Unknown filter type: ${type}`);
    }
}

/** |H(e^jw)| of one biquad at freq, in dB. */
export function magnitudeDb([b0, b1, b2, a0, a1, a2], freq, fs = FS) {
    const w = (2 * Math.PI * freq) / fs;
    const c1 = Math.cos(w);
    const s1 = Math.sin(w);
    const c2 = Math.cos(2 * w);
    const s2 = Math.sin(2 * w);
    const nr = b0 + b1 * c1 + b2 * c2;
    const ni = -(b1 * s1 + b2 * s2);
    const dr = a0 + a1 * c1 + a2 * c2;
    const di = -(a1 * s1 + a2 * s2);
    return 10 * Math.log10((nr * nr + ni * ni) / (dr * dr + di * di));
}

/** Web Audio filter type for EQ band n (1..4) of a channel's eq state. */
export function bandType(n, band) {
    if (n === 1 && band.type === 'shelf') return 'lowshelf';
    if (n === 4 && band.type === 'shelf') return 'highshelf';
    return 'peaking';
}

/** The filters a channel applies: { lowcut: coeffs|null, eq: coeffs[] } (EQ off = no bands). */
export function channelFilters(ch) {
    const lowcut = ch.lowcut.on ? biquad('highpass', ch.lowcut.freq) : null;
    const eq = ch.eq.on ? [1, 2, 3, 4].map((n) => { const b = ch.eq[`band${n}`]; return biquad(bandType(n, b), b.freq, b.gain, b.q); }) : [];
    return { lowcut, eq };
}

/** Response in dB at freq of a list of coefficient sets. */
export const responseDb = (filters, freq) => filters.reduce((acc, c) => acc + magnitudeDb(c, freq), 0);

/** Level change (dB) a filter set makes on a source, weighting its partials by power. */
export function spectralDeltaDb(partials, filters) {
    if (!filters.length) return 0;
    let dry = 0;
    let wet = 0;
    for (const [f, db] of partials) {
        const p = 10 ** (db / 10);
        dry += p;
        wet += p * 10 ** (responseDb(filters, f) / 10);
    }
    return 10 * Math.log10(wet / dry);
}

/** Static gate curve: below the threshold the signal drops by `range` dB. */
export const gateCurve = (inDb, thr, range) => (inDb >= thr ? inDb : inDb - range);

/** Static compressor gain reduction (hard knee), in dB (>= 0). */
export const compReduction = (inDb, thr, ratio) => (inDb > thr ? (inDb - thr) * (1 - 1 / ratio) : 0);

/** One-pole move of cur toward target with time constant tau seconds (tau 0 = jump). */
export const approach = (cur, target, dt, tau) => (tau <= 0 ? target : target + (cur - target) * Math.exp(-dt / tau));

/** Gate envelope step. g = { gain (dB, <= 0), hold (s left), open }. Times in ms, like the desk. */
export function gateStep(g, keyDb, p, dt) {
    if (keyDb >= p.thr) {
        g.open = true;
        g.hold = p.hold / 1000;
    } else if (g.hold > 0) {
        g.hold -= dt;
    } else {
        g.open = false;
    }
    // Opens in gain and closes in dB, as gates do: opening in dB would leave the first note nearly silent for several attack times.
    g.gain = g.open ? 20 * Math.log10(approach(10 ** (g.gain / 20), 1, dt, p.attack / 1000)) : approach(g.gain, -p.range, dt, p.release / 1000);
    return g.gain;
}

/** Compressor envelope step. c = { gr } in dB. Attack when reduction grows, release when it falls. */
export function compStep(c, inDb, p, dt) {
    const target = compReduction(inDb, p.thr, p.ratio);
    c.gr = approach(c.gr, target, dt, (target > c.gr ? p.attack : p.release) / 1000);
    return c.gr;
}

/** Meter ballistics: instant rise, 24 dB/s fall, 1.5 s peak hold, clip latched 1 s. m = { now (this instant), lvl, peak, age, clip }. */
export function meterStep(m, db, dt) {
    m.now = db;
    m.lvl = db >= m.lvl ? db : Math.max(db, m.lvl - 24 * dt);
    if (db >= m.peak) {
        m.peak = db;
        m.age = 0;
    } else if ((m.age += dt) > 1.5) {
        m.peak = Math.max(m.lvl, m.peak - 24 * dt);
    }
    m.clip = db >= 0 ? 1 : Math.max(0, m.clip - dt);
    return m;
}

/**
 * Simulated feedback (guided lessons only). A channel with a ring frequency (ch<N>.ring, Hz; 0 = none) feeds back when
 * its loop gain there is above 0 dB: (gain - 30) + channel fader + main fader + EQ response at the ring + RING_MARGIN.
 * So at gain 30 dB, both faders at 0 dB and a flat EQ it rings, and a cut of RING_MARGIN dB right on the ring stops it.
 */
export const RING_MARGIN = 6;
// Rounded to 0.01 dB so an exact 6 dB cut is not left ringing by float noise.
export const ringLoopDb = (c, filters, mainDb) => Math.round((c.gain - 30 + c.fader + mainDb + responseDb(filters, c.ring) + RING_MARGIN) * 100) / 100;
/** Level of the ring tone before the fader: grows with the loop gain, up to full scale. */
export const ringToneDb = (loop) => (loop > 0 ? Math.min(0, -18 + 3 * loop) : -Infinity);

/** Meter scale -60..0 dBFS to 0..1. */
export const meterPos = (db) => clamp((db + 60) / 60, 0, 1);

const cycle = (t, period) => ((t % period) + period) % period;
const hit = (t, period, decay) => -cycle(t, period) * decay;

/**
 * Simulated sources (no real mixer): level = loudest point before gain (dBFS), partials = [Hz, dB] spectrum,
 * floor = bleed between notes (dB under the peak), env(t) = dB under the peak, noise = sound uses filtered noise.
 */
export const SOURCES = {
    vocal: {
        level: -40,
        floor: -38,
        partials: [[150, 0], [300, -2], [700, -1], [1200, -4], [2500, -8], [5000, -14], [9000, -22]],
        env: (t) => (cycle(t, 5.5) > 4 ? -Infinity : -7 * (0.5 - 0.5 * Math.cos(2 * Math.PI * 3.2 * t))),
    },
    speech: {
        level: -38,
        floor: -40,
        partials: [[120, 0], [250, -2], [600, -3], [1500, -6], [3000, -10], [6000, -18]],
        env: (t) => (cycle(t, 3.7) > 2.9 ? -Infinity : -10 * (0.5 - 0.5 * Math.cos(2 * Math.PI * 4.1 * t))),
    },
    choir: {
        level: -44,
        floor: -32,
        partials: [[220, 0], [440, -2], [880, -4], [1760, -8], [3500, -12], [7000, -20]],
        env: (t) => (cycle(t, 8) > 6.5 ? -Infinity : -3 + 2 * Math.sin(2 * Math.PI * 0.4 * t)),
    },
    guitar: {
        level: -36,
        floor: -45,
        partials: [[100, -6], [200, 0], [400, -2], [1000, -6], [3000, -10], [8000, -18]],
        env: (t) => hit(t, 0.5, 30),
    },
    egtr: {
        level: -34,
        floor: -45,
        partials: [[110, -6], [250, 0], [800, 0], [1600, -4], [3200, -10]],
        env: (t) => hit(t, 1, 10),
    },
    bass: {
        level: -32,
        floor: -45,
        partials: [[41, 0], [82, 0], [164, -6], [700, -16], [2000, -24]],
        env: (t) => hit(t, 0.5, 8),
    },
    keys: {
        level: -38,
        floor: -45,
        partials: [[130, -4], [260, 0], [520, -2], [1050, -6], [2100, -12], [4200, -18]],
        env: (t) => -3 + 2 * Math.sin(2 * Math.PI * 0.2 * t),
    },
    kick: {
        level: -30,
        floor: -36,
        partials: [[50, 0], [80, 0], [150, -8], [3000, -14]],
        env: (t) => hit(t, 0.5, 120),
    },
    snare: {
        level: -32,
        floor: -34,
        noise: true,
        partials: [[180, 0], [400, -6], [1000, -6], [4000, -4], [8000, -8]],
        env: (t) => hit(t + 0.5, 1, 80),
    },
    hat: {
        level: -40,
        floor: -30,
        noise: true,
        partials: [[3000, -6], [6000, 0], [10000, 0], [14000, -6]],
        env: (t) => hit(t, 0.25, 90),
    },
    overhead: {
        level: -42,
        floor: -24,
        noise: true,
        partials: [[100, -10], [400, -6], [3000, -4], [8000, 0], [12000, -2]],
        env: (t) => hit(t, 0.25, 40),
    },
    playback: {
        level: -38,
        floor: -20,
        partials: [[60, 0], [250, -2], [1000, -4], [4000, -8], [10000, -14]],
        env: (t) => -2 + 1.5 * Math.sin(2 * Math.PI * 0.3 * t),
    },
    room: {
        level: -52,
        floor: -10,
        noise: true,
        partials: [[80, -4], [300, 0], [2000, -8], [8000, -16]],
        env: (t) => -4 + 3 * Math.sin(2 * Math.PI * 0.15 * t),
    },
};

/** A source's level before gain at time t, in dBFS. */
export function sourceDb(name, t) {
    const s = SOURCES[name];
    return s.level + Math.max(s.env(t), s.floor);
}
