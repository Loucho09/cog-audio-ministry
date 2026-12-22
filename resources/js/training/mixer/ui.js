/**
 * Mixer simulator UI (resources/views/training/simulator.blade.php). Plain DOM binding to the pure model (model.js):
 * every [data-kind] control calls mixer.setParam(); every change event repaints. The meter loop ticks the simulated
 * signal; sound (Web Audio, opt-in) follows the same model through real gain, filter and biquad nodes.
 * Returns the mixer so the guided mode (slice 4) can listen to its events.
 */
import { LINE_REF_GAIN, createMixer, sectionSwitch } from './model.js';
import { OFF_DB, SOURCES, bandType, clamp, compReduction, dbToFader, dbToGain, faderToDb, meterPos, responseDb, ringToneDb } from './dsp.js';
import { deviceRate, hasAudio, noise, startSound, stopSound } from '../audio';
import dynamicsUrl from './dynamics.worklet.js?worker&url';
import { MAX_MB, MAX_MINUTES, musicAnswer, sharedFlag, songFileProblem, songLengthProblem, takeSharedSong } from './song.js';
import { churchSongList, decodeRate, decodedSizeProblem, loadingMessage, mixToMono, songLabel } from './church-songs.js';

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const pad = (n) => String(n).padStart(2, '0');
const signed = (v, d = 1) => `${v > 0 ? '+' : v < 0 ? '−' : ''}${Math.abs(v).toFixed(d)}`;

/** Knob/fader position 0..1 for a value, and back (rounded to the step). */
function toNorm(s, v) {
    if (s.scale === 'fader') return dbToFader(v);
    if (s.scale === 'log') return Math.log(v / s.min) / Math.log(s.max / s.min);
    return (v - s.min) / (s.max - s.min);
}
function fromNorm(s, n) {
    n = clamp(n, 0, 1);
    let v = s.scale === 'fader' ? faderToDb(n) : s.scale === 'log' ? s.min * (s.max / s.min) ** n : s.min + n * (s.max - s.min);
    if (s.step) v = Math.round(v / s.step) * s.step;
    return clamp(+v.toFixed(3), s.min, s.max);
}

function format(s, v, path) {
    if (typeof v === 'boolean') return path?.endsWith('.pre') ? null : v ? 'ON' : 'OFF';
    if (s.unit === 'dB') return v <= OFF_DB ? '−∞' : `${signed(v)} dB`;
    if (s.unit === 'Hz') return v >= 1000 ? `${(v / 1000).toFixed(v >= 10000 ? 1 : 2)}k` : `${Math.round(v)}`;
    if (s.unit === 'ms') return `${v < 10 ? v.toFixed(1) : Math.round(v)} ms`;
    if (s.unit === ':1') return `${v.toFixed(1)}:1`;
    return v.toFixed(1);
}
const dbText = (db) => (db === -Infinity || db < -90 ? '−∞' : `${signed(db)} dB`);

// EQ graph: 20 Hz..20 kHz across 600, ±18 dB over 220. Transfer graphs: -80..0 dB on both axes over 200.
const ex = (f) => (600 * Math.log(f / 20)) / Math.log(1000);
const exInv = (x) => 20 * 1000 ** (x / 600);
const ey = (db) => 110 - (db * 110) / 18;
const t = (db) => (clamp(db, -80, 0) + 80) * 2.5;

export function initMixer(root) {
    const defs = JSON.parse(root.dataset.channels);
    const mixer = createMixer(defs.map(({ source }) => ({ source })));
    const $ = (sel) => root.querySelector(sel);
    const $$ = (sel) => [...root.querySelectorAll(sel)];
    const status = $('[data-mx-status]');
    const say = (text) => (status.textContent = text);
    const sel = () => mixer.getParam('sel');
    const pathOf = (el) => (el.dataset.leaf ? `ch${sel()}.${el.dataset.leaf}` : el.dataset.ctl);
    const qShelf = (path) => {
        const m = /^(ch\d+\.eq\.band([14]))\.q$/.exec(path);
        return m && mixer.getParam(`${m[1]}.type`) === 'shelf';
    };

    // ---- grids (static) ----
    const svgLines = (lines) => lines.map(([x1, y1, x2, y2, cls = '']) => `<line class="${cls}" x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}"/>`).join('');
    $$('[data-grid="eq"]').forEach((g) => {
        const fs = [50, 100, 200, 500, 1000, 2000, 5000, 10000];
        g.innerHTML =
            svgLines([...fs.map((f) => [ex(f), 0, ex(f), 220]), ...[-12, -6, 0, 6, 12].map((d) => [0, ey(d), 600, ey(d), d === 0 ? 'is-zero' : ''])]) +
            fs.map((f) => `<text x="${ex(f) + 3}" y="214">${f >= 1000 ? `${f / 1000}k` : f}</text>`).join('') +
            [-12, -6, 6, 12].map((d) => `<text x="4" y="${ey(d) - 3}">${d > 0 ? '+' : ''}${d}</text>`).join('');
    });
    $$('[data-grid="transfer"]').forEach((g) => {
        g.innerHTML =
            svgLines([-60, -40, -20].flatMap((d) => [[t(d), 0, t(d), 200], [0, 200 - t(d), 200, 200 - t(d)]])) +
            svgLines([[0, 200, 200, 0, 'is-zero']]) +
            [-60, -40, -20].map((d) => `<text x="${t(d) + 2}" y="196">${d}</text>`).join('');
    });

    // ---- paint (on every change) ----
    function paintGraphs() {
        const c = mixer.getState()[`ch${sel()}`];
        const { lowcut, eq } = mixer.filters(sel() - 1);
        const all = lowcut ? [lowcut, ...eq] : eq;
        const eqSvg = $('[data-graph="eq"]');
        let d = '';
        for (let x = 0; x <= 600; x += 4) d += `${x ? 'L' : 'M'}${x},${clamp(ey(responseDb(all, exInv(x))), 0, 220).toFixed(1)}`;
        eqSvg.querySelector('[data-curve]').setAttribute('d', d);
        eqSvg.classList.toggle('is-off', !c.eq.on);
        eqSvg.querySelectorAll('[data-handle]').forEach((h) => {
            const b = c.eq[`band${h.dataset.band}`];
            h.setAttribute('transform', `translate(${ex(b.freq).toFixed(1)},${ey(b.gain).toFixed(1)})`);
        });

        const gate = $('[data-graph="gate"]');
        const { thr, range } = c.gate;
        gate.querySelector('[data-curve]').setAttribute('points', [[-80, -80 - range], [thr, thr - range], [thr, thr], [0, 0]].map(([i, o]) => `${t(i)},${200 - t(o)}`).join(' '));
        gate.querySelector('[data-thr]').setAttribute('transform', `translate(${t(thr)},0)`);
        gate.classList.toggle('is-off', !c.gate.on);

        const dyn = $('[data-graph="dyn"]');
        const k = c.dyn;
        dyn.querySelector('[data-curve]').setAttribute('points', [[-80, -80], [k.thr, k.thr], [0, k.thr + -k.thr / k.ratio]].map(([i, o]) => `${t(i)},${200 - t(o + k.makeup)}`).join(' '));
        dyn.querySelector('[data-thr]').setAttribute('transform', `translate(${t(k.thr)},0)`);
        dyn.classList.toggle('is-off', !k.on);
    }

    function paint() {
        const n = sel();
        const state = mixer.getState();
        $$('[data-leaf]').forEach((el) => (el.dataset.ctl = `ch${n}.${el.dataset.leaf}`));
        $$('[data-kind="knob"], [data-kind="fader"]').forEach((el) => {
            const path = pathOf(el);
            const s = mixer.spec(path);
            const v = mixer.getParam(path);
            const norm = toNorm(s, v);
            el.style.setProperty('--n', norm.toFixed(4));
            el.setAttribute('aria-valuemin', s.min);
            el.setAttribute('aria-valuemax', s.max);
            el.setAttribute('aria-valuenow', v);
            el.setAttribute('aria-valuetext', format(s, v));
            const off = qShelf(path);
            el.classList.toggle('is-off', Boolean(off));
            el.toggleAttribute('aria-disabled', Boolean(off));
            const val = el.querySelector('[data-val]');
            if (val) val.textContent = off ? '—' : format(s, v);
        });
        $$('[data-kind="toggle"]').forEach((el) => el.setAttribute('aria-pressed', String(mixer.getParam(pathOf(el)))));
        $$('[data-kind="enum"]').forEach((el) => {
            const v = mixer.getParam(pathOf(el));
            el.textContent = el.dataset[`label${v[0].toUpperCase()}${v.slice(1)}`];
            el.setAttribute('aria-pressed', String(v === 'peq'));
        });
        $$('[data-kind="select"]').forEach((el) => {
            const on = +el.dataset.ch === n;
            if (el.hasAttribute('aria-pressed')) el.setAttribute('aria-pressed', String(on));
            el.classList.toggle('is-sel', on);
        });
        $$('[data-strip]').forEach((el) => el.classList.toggle('is-sel', +el.dataset.strip === n));
        $$('[data-kind="screen"]').forEach((el) => el.setAttribute('aria-selected', String(el.dataset.value === state.screen)));
        $$('[data-page]').forEach((el) => (el.hidden = el.dataset.page !== state.screen));
        $$('[data-text], [data-text-leaf]').forEach((el) => {
            const path = el.dataset.text ?? `ch${n}.${el.dataset.textLeaf}`;
            const v = mixer.getParam(path);
            el.textContent = path.endsWith('.pre') ? (v ? root.dataset.labelPre : root.dataset.labelPost) : path.endsWith('lowcut.freq') && !state[`ch${n}`].lowcut.on ? 'OFF' : format(mixer.spec(path), v, path);
        });
        const name = $('[data-mx-selname]');
        name.textContent = `CH ${pad(n)} · ${defs[n - 1].name}`;
        name.dataset.color = defs[n - 1].color;
        paintSongTarget();
        const solo = mixer.anySolo();
        $('[data-mx-solo-flag]').hidden = !solo;
        $('[data-mx-solo-led]').classList.toggle('is-on', solo);
        paintGraphs();
    }

    // ---- input ----
    function set(path, value) {
        try {
            mixer.setParam(path, value);
        } catch (error) {
            console.error(error);
        }
    }
    /**
     * A knob or fader moved by hand. Free play: a gate, dynamics or low-cut knob also switches its section on, so every knob is heard
     * (owner, 2026-12-22). In the lessons the member does that step, as on a real desk.
     */
    function turn(path, value) {
        const before = mixer.getParam(path);
        set(path, value);
        const on = song.root && sectionSwitch(path);
        if (on && mixer.getParam(path) !== before) set(on, true); // a press that moves nothing leaves the switch alone
    }
    const nudge = (el, dir, big) => {
        const path = pathOf(el);
        if (qShelf(path)) return;
        const s = mixer.spec(path);
        const v = mixer.getParam(path);
        if (s.scale === 'lin' && s.step) return turn(path, v + dir * s.step * (big ? 10 : 1));
        turn(path, fromNorm(s, toNorm(s, v) + dir * (big ? 0.1 : 0.01)));
    };

    root.addEventListener('click', (e) => {
        const el = e.target.closest('[data-kind]');
        if (!el || !root.contains(el)) return;
        const kind = el.dataset.kind;
        if (kind === 'toggle') set(pathOf(el), !mixer.getParam(pathOf(el)));
        else if (kind === 'enum') {
            const { values } = mixer.spec(pathOf(el));
            set(pathOf(el), values[(values.indexOf(mixer.getParam(pathOf(el))) + 1) % values.length]);
        } else if (kind === 'select') set('sel', +el.dataset.ch);
        else if (kind === 'screen') set('screen', el.dataset.value);
        else if (kind === 'clear-solo') defs.forEach((_, i) => set(`ch${i + 1}.solo`, false));
    });

    const SLIDER = '[data-kind="knob"], [data-kind="fader"]';
    root.addEventListener('keydown', (e) => {
        const el = e.target.closest(SLIDER);
        if (!el || e.altKey || e.ctrlKey || e.metaKey) return; // Alt+Left is the browser's Back
        const path = pathOf(el);
        const s = mixer.spec(path);
        const keys = { ArrowUp: 1, ArrowRight: 1, ArrowDown: -1, ArrowLeft: -1, PageUp: 1, PageDown: -1 };
        if (e.key in keys) nudge(el, keys[e.key], e.key.startsWith('Page') || e.shiftKey);
        else if (e.key === 'Home') turn(path, s.min);
        else if (e.key === 'End') turn(path, s.max);
        else return;
        e.preventDefault();
    });
    root.addEventListener('dblclick', (e) => {
        const el = e.target.closest(SLIDER);
        if (el) set(pathOf(el), mixer.spec(pathOf(el)).def);
    });
    root.addEventListener(
        'wheel',
        (e) => {
            const el = e.target.closest('[data-kind="knob"]');
            // Only a focused knob (or Ctrl + wheel) turns: a plain wheel over the desk keeps scrolling the page.
            if (!el || (document.activeElement !== el && !e.ctrlKey)) return;
            e.preventDefault();
            nudge(el, e.deltaY < 0 ? 1 : -1, false);
        },
        { passive: false },
    );

    // Vertical drag, relative to where it started (a touch never jumps the fader). Knobs: 160 px = full turn.
    // Touch safety for live use (owner, 2026-12-22): a latched control ignores other fingers, waits for a clear
    // up/down move past a small dead zone (sideways lets go), and caps each step so a glitchy jump can't spike the level.
    const DEAD_ZONE = 6; // px a latched finger may wobble without changing anything
    const MAX_STEP = 24; // px of travel counted per touch move
    const drag = (el, pointerId, y0, x0, touch) => {
        const path = pathOf(el);
        const s = mixer.spec(path);
        const span = el.dataset.kind === 'fader' ? el.querySelector('[data-track]').clientHeight : 160;
        let n = toNorm(s, mixer.getParam(path));
        let lastY = y0;
        let locked = !touch; // mouse and pen move at once
        el.focus({ preventScroll: true });
        try {
            el.setPointerCapture(pointerId);
        } catch {
            return; // the finger already lifted
        }
        el.classList.add('is-drag');
        if (touch) navigator.vibrate?.(12); // latched: a short buzz says the control is held
        const move = (ev) => {
            if (ev.pointerId !== pointerId) return; // a second finger never moves this control
            if (!locked) {
                const dx = ev.clientX - x0;
                const dy = ev.clientY - y0;
                if (Math.hypot(dx, dy) < DEAD_ZONE) return;
                if (Math.abs(dx) > Math.abs(dy)) return up(); // sideways: not meant for this control
                locked = true;
                lastY = ev.clientY;
                return;
            }
            const d = touch ? clamp(lastY - ev.clientY, -MAX_STEP, MAX_STEP) : lastY - ev.clientY;
            lastY = ev.clientY;
            n = clamp(n + d / span, 0, 1);
            turn(path, fromNorm(s, n));
        };
        const noScroll = (ev) => ev.preventDefault(); // a grabbed control keeps the page still
        const up = () => {
            el.classList.remove('is-drag');
            el.removeEventListener('pointermove', move);
            el.removeEventListener('pointerup', up);
            el.removeEventListener('pointercancel', up);
            el.removeEventListener('touchmove', noScroll);
        };
        el.addEventListener('pointermove', move);
        el.addEventListener('pointerup', up);
        el.addEventListener('pointercancel', up);
        el.addEventListener('touchmove', noScroll, { passive: false });
    };
    root.addEventListener('pointerdown', (e) => {
        const el = e.target.closest(SLIDER);
        if (!el || e.button > 0 || qShelf(pathOf(el))) return;
        if (e.pointerType !== 'touch') {
            if (e.pointerType === 'mouse') e.preventDefault();
            return drag(el, e.pointerId, e.clientY, e.clientX, false);
        }
        // Touch: hold still ~250 ms to grab; a finger that moves first is scrolling the page (owner, 2026-12-22).
        const x0 = e.clientX;
        let x = x0;
        let y = e.clientY;
        const watch = (ev) => {
            if (ev.pointerId !== e.pointerId) return;
            x = ev.clientX;
            y = ev.clientY;
            if (Math.hypot(ev.clientX - x0, ev.clientY - e.clientY) > 8) stop();
        };
        const stop = () => {
            clearTimeout(timer);
            el.removeEventListener('pointermove', watch);
            el.removeEventListener('pointerup', stop);
            el.removeEventListener('pointercancel', stop);
        };
        const timer = setTimeout(() => {
            stop();
            drag(el, e.pointerId, y, x, true);
        }, 250);
        el.addEventListener('pointermove', watch);
        el.addEventListener('pointerup', stop);
        el.addEventListener('pointercancel', stop);
    });
    // A long press on a knob or fader must not open the phone's menu.
    root.addEventListener('contextmenu', (e) => {
        if (e.target.closest(SLIDER)) e.preventDefault();
    });

    // EQ handles: drag sets the band's frequency and gain together.
    const eqSvg = $('[data-graph="eq"]');
    eqSvg.addEventListener('pointerdown', (e) => {
        const h = e.target.closest('[data-handle]');
        if (!h) return;
        e.preventDefault();
        eqSvg.setPointerCapture(e.pointerId);
        const band = `ch${sel()}.eq.band${h.dataset.band}`;
        h.classList.add('is-drag');
        const move = (ev) => {
            const r = eqSvg.getBoundingClientRect();
            const x = ((ev.clientX - r.left) / r.width) * 600;
            const y = ((ev.clientY - r.top) / r.height) * 220;
            set(`${band}.freq`, Math.round(exInv(clamp(x, 0, 600))));
            set(`${band}.gain`, Math.round(((110 - y) * 18) / 110 / 0.5) * 0.5);
        };
        const up = () => {
            h.classList.remove('is-drag');
            eqSvg.removeEventListener('pointermove', move);
            eqSvg.removeEventListener('pointerup', up);
            eqSvg.removeEventListener('pointercancel', up);
        };
        eqSvg.addEventListener('pointermove', move);
        eqSvg.addEventListener('pointerup', up);
        eqSvg.addEventListener('pointercancel', up);
    });

    // ---- sound (opt-in, simulated) ----
    const sound = { nodes: null, ctx: null };
    function build(ctx, out) {
        const sources = [];
        const main = ctx.createGain();
        main.connect(out);
        const chans = defs.map(({ source }) => {
            const src = SOURCES[source];
            const gen = ctx.createGain();
            const total = src.partials.reduce((a, [, db]) => a + 10 ** (db / 20), 0);
            if (src.noise) {
                const n = noise(ctx);
                sources.push(n);
                src.partials.forEach(([f, db]) => {
                    const bp = ctx.createBiquadFilter();
                    bp.type = 'bandpass';
                    bp.frequency.value = f;
                    bp.Q.value = 1.2;
                    const g = ctx.createGain();
                    g.gain.value = (2 * 10 ** (db / 20)) / total;
                    n.connect(bp).connect(g).connect(gen);
                });
            } else {
                src.partials.forEach(([f, db]) => {
                    const o = ctx.createOscillator();
                    o.frequency.value = f;
                    const g = ctx.createGain();
                    g.gain.value = 10 ** (db / 20) / total;
                    o.connect(g).connect(gen);
                    sources.push(o);
                });
            }
            const level = ctx.createGain(); // source envelope x preamp gain, from the model's input meter
            level.gain.value = 0;
            const hpf = ctx.createBiquadFilter();
            hpf.type = 'highpass';
            hpf.Q.value = -3.01; // Web Audio highpass Q is in dB: -3 dB = Butterworth, as in dsp.js
            const gate = ctx.createGain();
            const eq = [1, 2, 3, 4].map(() => ctx.createBiquadFilter());
            const dyn = ctx.createGain();
            const fader = ctx.createGain();
            fader.gain.value = 0;
            gen.connect(level);
            let node = level.connect(hpf).connect(gate);
            eq.forEach((b) => (node = node.connect(b)));
            node.connect(dyn).connect(fader).connect(main);
            // Simulated feedback: a sine at the channel's ring frequency, silent until the model says it rings.
            const ring = ctx.createOscillator();
            const ringLevel = ctx.createGain();
            ringLevel.gain.value = 0;
            ring.connect(ringLevel).connect(fader);
            sources.push(ring);
            return { gen, level, hpf, gate, eq, dyn, fader, ring, ringLevel, real: null };
        });
        sound.nodes = { main, chans };
        sound.ctx = ctx;
        if (song.active) attachSong();
        applyFilters();
        // Only for songs, and only once it has loaded; without it (an old browser) the gate and compressor follow the model's meters.
        ctx.audioWorklet?.addModule(dynamicsUrl).then(
            () => {
                if (sound.ctx !== ctx || !sound.nodes) return;
                sound.dynamics = true;
                defs.forEach((_, i) => songOn(i) && realStrip(i));
            },
            () => {},
        );
        return sources;
    }
    /** A song channel gets what a real channel has: a preamp that clips at 0 dBFS, and a gate and compressor that hear the song itself. */
    function realStrip(i) {
        const { ctx, nodes } = sound;
        const n = nodes.chans[i];
        if (!sound.dynamics || n.real) return;
        const clip = ctx.createWaveShaper();
        clip.curve = new Float32Array([-1, 0, 1]); // straight up to full scale, flat above it
        const real = { clip };
        for (const kind of ['gate', 'comp']) {
            const fx = new AudioWorkletNode(ctx, 'mx-dynamics', { processorOptions: { kind } });
            fx.port.onmessage = ({ data }) => (real[kind].last = data);
            real[kind] = { fx, last: { key: -Infinity, gain: 0, open: true } };
        }
        n.level.disconnect();
        n.level.connect(clip).connect(n.hpf);
        n.hpf.disconnect();
        n.hpf.connect(real.gate.fx).connect(n.gate);
        n.eq[3].disconnect();
        n.eq[3].connect(real.comp.fx).connect(n.dyn);
        n.real = real;
        applyDynamics();
    }
    /** Back to the plain strip of a practice sound. */
    function plainStrip(i) {
        const n = sound.nodes?.chans[i];
        if (!n?.real) return;
        const { clip, gate, comp } = n.real;
        for (const [from, fx, to] of [[n.level, clip, n.hpf], [n.hpf, gate.fx, n.gate], [n.eq[3], comp.fx, n.dyn]]) {
            from.disconnect();
            fx.disconnect();
            from.connect(to);
            fx.port?.postMessage(null);
        }
        n.real = null;
    }
    function applyDynamics() {
        sound.nodes?.chans.forEach(({ real }, i) => {
            if (!real) return;
            const { gate, dyn } = mixer.getState()[`ch${i + 1}`];
            real.gate.fx.port.postMessage(gate);
            real.comp.fx.port.postMessage(dyn);
        });
    }
    /** The song's level on channel i for the model, with what its real gate and compressor are doing. */
    function feedSong(i, db) {
        const real = sound.nodes?.chans[i].real;
        mixer.setExternalInput(i, db, real ? { gate: real.gate.last, comp: real.comp.last } : null);
    }
    /** Filters follow the state (on change); levels follow the meters (every frame). */
    function applyFilters() {
        if (!sound.nodes) return;
        const state = mixer.getState();
        sound.nodes.chans.forEach((n, i) => {
            const c = state[`ch${i + 1}`];
            n.hpf.frequency.value = c.lowcut.on ? c.lowcut.freq : 5;
            n.ring.frequency.value = c.ring || 1000;
            n.eq.forEach((b, j) => {
                const band = c.eq[`band${j + 1}`];
                b.type = bandType(j + 1, band);
                b.frequency.value = band.freq;
                b.Q.value = band.q;
                b.gain.value = c.eq.on ? band.gain : 0;
            });
        });
    }
    function applyLevels(m) {
        const { ctx, nodes } = sound;
        const now = ctx.currentTime;
        const get = mixer.getParam; // not getState(): that deep-copies the whole desk every frame
        const go = (param, v) => param.setTargetAtTime(v, now, 0.008);
        nodes.chans.forEach((n, i) => {
            const c = `ch${i + 1}`;
            const r = m.ch[i];
            // A song's samples already carry their level: only the gain relative to the line reference applies (not r.in.now, which would count it twice).
            go(n.level.gain, songOn(i) ? dbToGain(get(`${c}.gain`) - LINE_REF_GAIN) : dbToGain(Math.min(r.in.now, 0)));
            go(n.gate.gain, n.real ? 1 : dbToGain(r.gateGain));
            go(n.dyn.gain, !n.real && get(`${c}.dyn.on`) ? dbToGain(get(`${c}.dyn.makeup`) - r.gr) : 1);
            go(n.fader.gain, mixer.audible(i) ? dbToGain(get(`${c}.fader`)) : 0);
            go(n.ringLevel.gain, r.ring > 0 ? 0.15 * dbToGain(ringToneDb(r.ring)) : 0);
        });
        go(nodes.main.gain, get('main.mute') ? 0 : dbToGain(get('main.fader')));
    }
    const soundBtn = $('[data-mx-sound]');
    const showSound = (on) => {
        soundBtn.textContent = on ? soundBtn.dataset.stop : soundBtn.dataset.start;
        soundBtn.setAttribute('aria-pressed', String(on));
    };
    if (!hasAudio()) {
        soundBtn.remove();
        $('[data-mx-sound-note]').remove();
        $('[data-mx-no-audio]').hidden = false;
    } else {
        soundBtn.addEventListener('click', () => {
            if (sound.nodes) return stopSound();
            startSound(build, () => {
                sound.nodes = null;
                sound.dynamics = false;
                if (song.el) {
                    detachSong();
                    songSay('stopped_sound');
                }
                if (multi.live.length) {
                    pauseMulti();
                    detachMulti();
                    songSay('stopped_sound');
                }
                showSound(false);
                say(root.dataset.msgSoundOff);
            });
            showSound(true);
            say(root.dataset.msgSoundOn);
            if (!running) setRunning(true);
        });
    }

    // ---- your song (free play only): a file from the member's device played through one channel. Never uploaded:
    // it stays a local blob URL on an <audio> element that is routed into the safe master (audio.js) before it plays.
    const song = { root: $('[data-mx-song]'), url: null, pick: 0, ch: 0, at: 0, active: false, loop: true, el: null, src: null, an: null, buf: null };
    const songSay = (key, extra = {}) => {
        let text = song.root.dataset[`msg${key.replace(/(^|_)(\w)/g, (_, __, ch) => ch.toUpperCase())}`];
        const vars = { number: song.ch + 1, name: defs[song.ch].name, mb: MAX_MB, minutes: MAX_MINUTES, ...extra };
        for (const [k, v] of Object.entries(vars)) text = text.replaceAll(`:${k}`, () => v); // a function: "$&" in a file name stays literal
        song.root.querySelector('[data-mx-song-status]').textContent = text;
    };
    /** Routes the song into the desk. Any failure (no Web Audio node, bad URL) leaves the practice sound in place. */
    function attachSong() {
        try {
            attachSongNodes();
        } catch {
            detachSong();
            songSay('bad_file');
        }
    }
    function attachSongNodes() {
        const { ctx, nodes } = sound;
        const el = new Audio(song.url);
        el.loop = song.loop;
        el.addEventListener('loadedmetadata', () => (el.currentTime = song.at), { once: true });
        // Checked on every length change: some phones only learn the real length while playing.
        el.addEventListener('durationchange', () => {
            if (song.el === el && songLengthProblem(el.duration) === 'too_long') {
                detachSong();
                songSay('too_long');
            }
        });
        el.addEventListener('error', () => {
            if (song.el !== el) return; // detachSong() clearing the src is not a file error
            detachSong();
            songSay('bad_file');
        });
        el.addEventListener('play', () => showSong(true));
        el.addEventListener('pause', () => showSong(false));
        el.addEventListener('ended', () => songSay('ended'));
        const src = ctx.createMediaElementSource(el); // from here the element is only heard through this desk and the limiter
        const an = ctx.createAnalyser();
        an.fftSize = 2048;
        // Set before rewiring so detachSong() can undo a half-done route.
        Object.assign(song, { el, src, an, buf: new Float32Array(an.fftSize) });
        nodes.chans[song.ch].gen.disconnect();
        src.connect(an).connect(nodes.chans[song.ch].level);
        realStrip(song.ch);
    }
    /** Back to the practice sound on the song channel; keeps the playback position for the next Play. */
    function detachSong() {
        song.active = false;
        if (!song.el) return;
        song.at = song.el.ended ? 0 : song.el.currentTime;
        song.el.pause();
        song.src.disconnect();
        song.an.disconnect();
        plainStrip(song.ch);
        if (sound.nodes) sound.nodes.chans[song.ch].gen.connect(sound.nodes.chans[song.ch].level);
        song.el.removeAttribute('src');
        song.el.load();
        song.el = song.src = song.an = null;
        mixer.setExternalInput(song.ch, null);
        showSong(false);
    }
    /** Level of the song right now (RMS over ~43 ms, dBFS): a mastered song sits near -14, so the default gain does not clip. */
    function songDb() {
        return song.el.paused ? -Infinity : rmsDb(song.an, song.buf);
    }
    function rmsDb(an, buf) {
        an.getFloatTimeDomainData(buf);
        let sum = 0;
        for (const s of buf) sum += s * s;
        return sum > 0 ? 10 * Math.log10(sum / buf.length) : -Infinity;
    }
    const showSong = (playing) => {
        const btn = song.root.querySelector('[data-mx-song-play]');
        btn.textContent = playing ? btn.dataset.pause : btn.dataset.play; // the label says the state: no aria-pressed too
        btn.toggleAttribute('data-playing', playing); // swaps the play/pause icon (mixer.css)
        if (playing) songSay(multi.tracks ? 'church_playing' : 'playing', { title: multi.title, count: multi.tracks?.length });
        queuePaint(); // the line that says which channel the knobs change
    };

    // ---- church songs with one file per channel (brain/Features/practice-songs.md). Decoded tracks start at one AudioContext time so
    // they stay in step; each replaces its channel's practice sound, like the song above. A one-file church song uses the song above.
    const multi = { title: '', tracks: null, live: [], at: 0, startAt: 0, duration: 0, playing: false, run: 0 };
    const songOn = (i) => (song.el && i === song.ch) || multi.live.some((t) => t.ch === i);
    /** The knobs act on the selected channel, and a song is silent everywhere but on its own channels: so the desk goes to one of them. */
    function selectSongChannel() {
        const chans = multi.tracks ? multi.tracks.map((t) => t.ch + 1) : [song.ch + 1];
        if (!chans.includes(sel())) set('sel', chans[0]);
        queuePaint();
    }
    /** While a song is on the desk: which channel the knobs change, or where to go when the song is not on it. */
    function paintSongTarget() {
        const el = $('[data-mx-song-target]');
        if (!el) return;
        const label = (i) => `${pad(i + 1)} ${defs[i].name}`;
        const on = defs.map((_, i) => i).filter(songOn);
        el.hidden = on.length === 0;
        const text = on.length === 0 ? '' : el.dataset[on.includes(sel() - 1) ? 'on' : 'off'].replaceAll(':channels', on.map(label).join(', ')).replaceAll(':channel', label(sel() - 1));
        if (el.textContent !== text) el.textContent = text; // a live region: only a change is read out
    }
    function attachMulti() {
        const { ctx, nodes } = sound;
        for (const { ch } of multi.tracks) {
            const an = ctx.createAnalyser();
            an.fftSize = 2048;
            multi.live.push({ ch, an, src: null, buf: new Float32Array(an.fftSize) }); // before rewiring, so detachMulti() can undo
            nodes.chans[ch].gen.disconnect();
            an.connect(nodes.chans[ch].level);
            realStrip(ch);
        }
    }
    function playMulti() {
        const { ctx } = sound;
        const run = ++multi.run;
        const offset = multi.at % multi.duration;
        const when = ctx.currentTime + 0.05;
        multi.live.forEach((t, i) => {
            t.src = ctx.createBufferSource();
            t.src.buffer = multi.tracks[i].buf;
            t.src.loop = song.loop;
            t.src.connect(t.an);
            if (t.src.buffer.duration === multi.duration) {
                t.src.onended = () => {
                    if (run !== multi.run) return; // stopped by pause or stop, not the end of the song
                    stopMultiSources();
                    Object.assign(multi, { playing: false, at: 0 });
                    showSong(false);
                    songSay('ended');
                };
            }
        });
        multi.live.forEach((t) => t.src.start(when, Math.min(offset, t.src.buffer.duration)));
        Object.assign(multi, { playing: true, startAt: when - offset });
        showSong(true);
    }
    function stopMultiSources() {
        multi.run++;
        for (const t of multi.live) {
            try {
                t.src?.stop();
            } catch {
                // already stopped, or the sound was switched off
            }
            t.src?.disconnect();
            t.src = null;
        }
    }
    /** Stops the tracks and keeps the place for the next Play; the channels stay on the song. */
    function pauseMulti() {
        if (!multi.playing) return;
        const played = sound.ctx.currentTime - multi.startAt;
        multi.at = song.loop ? played % multi.duration : Math.min(played, multi.duration);
        stopMultiSources();
        multi.playing = false;
        showSong(false);
    }
    /** Every song channel back to its practice sound. */
    function detachMulti() {
        stopMultiSources();
        multi.playing = false;
        for (const t of multi.live) {
            t.an.disconnect();
            plainStrip(t.ch);
            if (sound.nodes) sound.nodes.chans[t.ch].gen.connect(sound.nodes.chans[t.ch].level);
            mixer.setExternalInput(t.ch, null);
        }
        multi.live = [];
        showSong(false);
    }
    /** Decoded at the given rate and mixed to mono, like a channel on a real desk. */
    async function decodeTrack(data, rate) {
        const Offline = window.OfflineAudioContext || window.webkitOfflineAudioContext;
        const ctx = new Offline(1, 1, rate);
        const decoded = await new Promise((resolve, reject) => ctx.decodeAudioData(data, resolve, reject)?.catch?.(reject));
        if (decoded.numberOfChannels === 1) return decoded;
        const mono = ctx.createBuffer(1, decoded.length, decoded.sampleRate);
        mono.copyToChannel(mixToMono(Array.from({ length: decoded.numberOfChannels }, (_, c) => decoded.getChannelData(c))), 0);
        return mono;
    }
    async function fetchTrack(url, as) {
        const response = await fetch(url, { credentials: 'same-origin' });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response[as]();
    }
    if (song.root && !hasAudio()) song.root.remove();
    else if (song.root) {
        const q = (s) => song.root.querySelector(s);
        const file = q('[data-mx-song-file]');
        q('[data-mx-song-pick]').addEventListener('click', () => file.click());
        file.addEventListener('change', () => {
            const f = file.files[0];
            file.value = ''; // the same file can be picked again
            if (f) loadSong(f);
        });
        /** Every way in (picked, shared to the app, iPhone music) goes through the same checks and messages. */
        function loadSong(f) {
            const problem = songFileProblem(f);
            if (problem) return songSay(problem);
            songSay('checking');
            const url = URL.createObjectURL(f);
            const probe = new Audio(); // never played or connected: only reads the length
            probe.preload = 'metadata';
            let done = false;
            const pick = ++song.pick;
            const finish = (error) => {
                if (done) return;
                done = true;
                probe.removeAttribute('src');
                probe.load();
                if (pick !== song.pick) return URL.revokeObjectURL(url); // a newer file was chosen meanwhile
                if (error) {
                    URL.revokeObjectURL(url);
                    return songSay(error);
                }
                detachSong();
                clearMulti();
                if (song.url) URL.revokeObjectURL(song.url);
                Object.assign(song, { url, at: 0 });
                q('[data-mx-song-name]').textContent = f.name;
                song.root.querySelectorAll('[data-mx-song-need]').forEach((b) => (b.disabled = false));
                selectSongChannel();
                songSay('ready', { file: f.name });
            };
            probe.addEventListener('loadedmetadata', () => finish(songLengthProblem(probe.duration)), { once: true });
            probe.addEventListener('error', () => finish('bad_file'), { once: true });
            probe.src = url;
            probe.load();
            // Some phones load no metadata before a tap on play: let the file through, attachSong() checks the length again.
            setTimeout(() => finish(null), 8000);
        }

        // Other ways in (brain/Features/mixer-song-sources.md). The song stays on the device either way.
        // Android "Share to COG Audio": public/sw.js keeps the song and opens this page with ?shared=1. The service worker must be
        // running to catch a share, so this page registers it too. Registering asks for nothing and turns on no phone messages.
        if ('serviceWorker' in navigator && window.isSecureContext) navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
        const { flag, address } = sharedFlag(location.href);
        if (flag !== null) history.replaceState(history.state, '', address);
        if (flag === '1') takeSharedSong().then((f) => f && loadSong(f), () => songSay('bad_file'));

        // iPhone app: "From my Music" (ios/COGAudio/Music). The app answers by calling window.cogMusicPicked.
        const iphoneMusic = window.webkit?.messageHandlers?.cogMusic;
        if (iphoneMusic) {
            const music = q('[data-mx-song-music]');
            music.hidden = false;
            music.addEventListener('click', () => iphoneMusic.postMessage('pick'));
            window.cogMusicPicked = async (answer) => {
                const next = musicAnswer(answer);
                if (!next) return;
                if (next.problem) return songSay(next.problem);
                songSay('checking');
                try {
                    const response = await fetch(next.url);
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    const blob = await response.blob();
                    loadSong(new File([blob], next.name, { type: blob.type || 'audio/mp4' }));
                } catch {
                    songSay('bad_file');
                }
            };
        }
        q('[data-mx-song-play]').addEventListener('click', () => {
            if (multi.tracks) return playOrPauseMulti();
            if (!song.url) return;
            if (song.el && !song.el.paused) return song.el.pause(), songSay('paused');
            song.active = true;
            if (!sound.nodes) soundBtn.click(); // this tap is the user gesture the browser needs; build() attaches the song
            else if (!song.el) attachSong();
            song.el?.play().catch((error) => {
                if (error.name === 'AbortError') return; // stopped before it started
                detachSong();
                songSay('bad_file');
            });
        });
        q('[data-mx-song-stop]').addEventListener('click', () => {
            detachMulti();
            multi.at = 0;
            detachSong();
            song.at = 0;
            songSay('stopped');
        });
        q('[data-mx-song-loop]').addEventListener('click', (e) => {
            song.loop = !song.loop;
            e.currentTarget.setAttribute('aria-pressed', String(song.loop));
            if (song.el) song.el.loop = song.loop;
            for (const t of multi.live) if (t.src) t.src.loop = song.loop;
        });
        const chSelect = q('[data-mx-song-ch]');
        song.ch = +chSelect.value - 1;
        chSelect.addEventListener('change', () => {
            const next = +chSelect.value - 1;
            if (song.el) {
                const { chans } = sound.nodes;
                song.an.disconnect();
                plainStrip(song.ch);
                chans[song.ch].gen.connect(chans[song.ch].level);
                mixer.setExternalInput(song.ch, null);
                chans[next].gen.disconnect();
                song.an.connect(chans[next].level);
                realStrip(next);
            }
            song.ch = next;
            selectSongChannel();
            if (song.el && !song.el.paused) songSay('playing');
        });

        // Church songs (brain/Features/practice-songs.md): the list comes from the server; the row stays hidden while it is empty.
        function clearMulti() {
            detachMulti();
            Object.assign(multi, { title: '', tracks: null, at: 0 });
            chSelect.disabled = false;
        }
        function playOrPauseMulti() {
            if (multi.playing) return pauseMulti(), songSay('paused');
            if (!sound.nodes) soundBtn.click(); // this tap is the user gesture the browser needs
            try {
                if (!multi.live.length) attachMulti();
                playMulti();
            } catch {
                detachMulti();
                songSay('bad_file');
            }
        }
        async function loadChurchSong(chosen) {
            const pick = ++song.pick; // a file picked meanwhile wins, and this load wins over an earlier one
            const { key, ...vars } = loadingMessage(chosen.tracks);
            songSay(key, vars);
            try {
                if (chosen.tracks.length === 1) {
                    // One file: exactly the "Your song" path, on the file's channel.
                    const [{ ch, url }] = chosen.tracks;
                    const blob = await fetchTrack(url, 'blob');
                    if (pick !== song.pick) return;
                    detachSong();
                    chSelect.value = String(ch + 1);
                    song.ch = ch;
                    return loadSong(new File([blob], chosen.title, { type: blob.type }));
                }
                // The song before this one goes first: two decoded songs at once can be too much for a phone.
                detachSong();
                clearMulti();
                if (song.url) URL.revokeObjectURL(song.url);
                song.url = null;
                song.root.querySelectorAll('[data-mx-song-need]').forEach((b) => (b.disabled = true));
                const tracks = [];
                let seconds = 0;
                let rate = deviceRate();
                for (const { ch, url } of chosen.tracks) {
                    // One at a time: only one undecoded file is ever held.
                    const data = await fetchTrack(url, 'arrayBuffer');
                    let buf = await decodeTrack(tracks.length ? data : data.slice(0), rate); // decoding empties data
                    // The first part tells how long the song is, so how much memory all parts will take.
                    const fits = tracks.length ? rate : decodeRate(buf.duration * chosen.tracks.length, rate);
                    if (fits !== rate) buf = await decodeTrack(data, (rate = fits));
                    if (pick !== song.pick) return;
                    seconds += buf.duration;
                    const problem = songLengthProblem(buf.duration) || decodedSizeProblem(seconds, rate);
                    if (problem) return songSay(problem);
                    tracks.push({ ch, buf });
                }
                Object.assign(multi, { title: chosen.title, tracks, duration: Math.max(...tracks.map((t) => t.buf.duration)) });
                chSelect.disabled = true; // each track has its own channel
                q('[data-mx-song-name]').textContent = songLabel(chosen);
                song.root.querySelectorAll('[data-mx-song-need]').forEach((b) => (b.disabled = false));
                selectSongChannel();
                songSay('church_ready', { title: chosen.title, count: tracks.length });
            } catch {
                if (pick === song.pick) songSay('church_failed');
            }
        }
        const church = q('[data-mx-church]');
        if (church) {
            const list = church.querySelector('[data-mx-church-select]');
            let songs = [];
            fetch(church.dataset.url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                .then((response) => (response.ok ? response.json() : []))
                .then((json) => {
                    songs = churchSongList(json, JSON.parse(church.dataset.keys));
                    for (const item of songs) list.add(new Option(songLabel(item), String(item.id)));
                    church.hidden = songs.length === 0;
                })
                .catch(() => {}); // no list: the row stays hidden
            church.querySelector('[data-mx-church-load]').addEventListener('click', () => {
                const chosen = songs.find((item) => String(item.id) === list.value);
                if (chosen) loadChurchSong(chosen);
            });
        }
    }

    // ---- meters loop ----
    const meterEls = $$('[data-meter]').map((el) => ({ el, key: el.dataset.meter }));
    const clipEls = $$('[data-clip]').map((el) => ({ el, key: el.dataset.clip }));
    const ringEls = $$('[data-ring]').map((el) => ({ el, i: +el.dataset.ring - 1 }));
    const ringLine = { el: $('[data-graph="eq"] [data-ring-line]') };
    const readEls = $$('[data-readout]').map((el) => ({ el, key: el.dataset.readout }));
    const gateLed = $('[data-mx-gate-led]');
    const gateState = $('[data-mx-gate-state]');
    const gateDot = $('[data-graph="gate"] [data-dot]');
    const dynDot = $('[data-graph="dyn"] [data-dot]');
    const reading = (m, key) => {
        const i = sel() - 1;
        if (key === 'main') return m.main;
        if (key === 'sel.in') return m.ch[i].in;
        if (key.startsWith('bus')) return m.bus[+key.slice(3) - 1];
        const [ch, which] = key.split('.');
        return m.ch[+ch.slice(2) - 1][which];
    };
    let frame = 0;
    /** Sets a CSS variable only when its text changed: most meters sit still most frames. */
    const setVar = (item, name, value) => {
        if (item[name] === value) return;
        item[name] = value;
        item.el.style.setProperty(name, value);
    };
    function paintMeters() {
        const m = mixer.meters();
        const c = m.ch[sel() - 1];
        for (const item of meterEls) {
            if (item.key === 'sel.gr') {
                setVar(item, '--lvl', clamp(c.gr / 24, 0, 1).toFixed(3));
                continue;
            }
            const r = reading(m, item.key);
            setVar(item, '--lvl', meterPos(r.lvl).toFixed(3));
            setVar(item, '--pk', meterPos(r.peak).toFixed(3));
        }
        for (const { el, key } of clipEls) el.classList.toggle('is-on', reading(m, key).clip > 0);
        for (const item of ringEls) {
            const on = m.ch[item.i].ring > 0;
            if (on !== item.on) {
                item.el.classList.toggle('is-on', on);
                item.on = on;
                item.since = performance.now();
                item.said ??= on; // first paint: nothing to say
            }
            // The light is aria-hidden: say a change once it has held half a second, so a sweep near the pitch is not chatty.
            if (item.said !== on && (!running || performance.now() - item.since > 500)) {
                item.said = on;
                say(root.dataset[on ? 'msgRingOn' : 'msgRingOff'].replace(':number', item.i + 1).replace(':name', defs[item.i].name));
            }
        }
        // Spectrum peak on the EQ graph at the selected channel's ring: taller as the feedback grows.
        const ringHz = c.ring > 0 ? mixer.getParam(`ch${sel()}.ring`) : 0;
        const ringKey = ringHz ? [ex(ringHz).toFixed(1), ey(clamp(4 + c.ring, 4, 18)).toFixed(1)] : null;
        if (String(ringKey) !== ringLine.key) {
            ringLine.key = String(ringKey);
            ringLine.el.classList.toggle('is-on', Boolean(ringKey));
            if (ringKey) {
                const [x, y] = ringKey;
                ringLine.el.setAttribute('x1', x);
                ringLine.el.setAttribute('x2', x);
                ringLine.el.setAttribute('y2', y);
            }
        }
        const n = sel();
        const gateOn = mixer.getParam(`ch${n}.gate.on`); // getParam, not getState(): no deep copy per frame
        const open = !gateOn || c.gateOpen;
        gateLed.classList.toggle('is-on', gateOn && c.gateOpen);
        gateDot.setAttribute('cx', t(c.key));
        gateDot.setAttribute('cy', 200 - t(c.key + c.gateGain));
        gateDot.classList.toggle('is-hidden', c.key < -80);
        const into = c.pre + c.gr - (mixer.getParam(`ch${n}.dyn.on`) ? mixer.getParam(`ch${n}.dyn.makeup`) : 0);
        dynDot.setAttribute('cx', t(into));
        dynDot.setAttribute('cy', 200 - t(c.pre));
        dynDot.classList.toggle('is-hidden', into < -80);
        if (frame++ % 6 === 0) {
            gateState.textContent = gateOn ? (open ? root.dataset.labelOpen : root.dataset.labelClosed) : 'OFF';
            for (const { el, key } of readEls) el.textContent = key === 'sel.gr' ? `${c.gr > 0.05 ? '−' : ''}${c.gr.toFixed(1)} dB` : key === 'sel.peak' ? dbText(c.in.peak) : dbText(reading(m, key).now);
        }
        if (sound.nodes) applyLevels(m);
    }

    let running = false;
    let last = 0;
    let hushed = false;
    /** While a song is on the desk (also when paused), only the song is heard: every other channel is silent, and so are its meters. */
    function hushPractice() {
        const on = Boolean(song.el || multi.live.length);
        if (on || hushed) defs.forEach((_, i) => songOn(i) || mixer.setExternalInput(i, on ? -Infinity : null));
        hushed = on;
    }
    const loop = (now) => {
        if (!running) return;
        const dt = last ? Math.min(0.1, (now - last) / 1000) : 1 / 60;
        last = now;
        hushPractice();
        if (song.el) feedSong(song.ch, songDb()); // the real song level drives the meters (and, without the worklet, the gate and compressor)
        for (const t of multi.live) feedSong(t.ch, multi.playing ? rmsDb(t.an, t.buf) : -Infinity);
        mixer.tick(dt);
        paintMeters();
        requestAnimationFrame(loop);
    };
    const pauseBtn = $('[data-mx-pause]');
    function setRunning(on) {
        running = on;
        pauseBtn.textContent = on ? pauseBtn.dataset.pause : pauseBtn.dataset.run;
        pauseBtn.setAttribute('aria-pressed', String(!on));
        if (on) {
            last = 0;
            requestAnimationFrame(loop);
        } else stopSound();
    }
    pauseBtn.addEventListener('click', () => {
        setRunning(!running);
        say(running ? root.dataset.msgRunning : root.dataset.msgPaused);
    });
    $('[data-mx-reset]').addEventListener('click', () => {
        mixer.reset();
        if (song.url || multi.tracks) selectSongChannel(); // a reset goes back to channel 1
        say(root.dataset.msgReset);
    });
    $('[data-mx-reduced]').hidden = !reducedMotion();

    // One paint per frame at most: a drag fires many changes between frames.
    let paintQueued = false;
    const queuePaint = () => {
        if (paintQueued) return;
        paintQueued = true;
        requestAnimationFrame(() => {
            paintQueued = false;
            paint();
        });
    };
    mixer.on((e) => {
        if (e.type === 'tick') return; // the meter loop paints those
        queuePaint();
        if (e.type === 'reset' || /\.(eq|lowcut)\.|\.ring$/.test(e.path ?? '')) applyFilters();
        if (e.type === 'reset' || /\.(gate|dyn)\./.test(e.path ?? '')) applyDynamics();
        if (e.path === 'sel') say(root.dataset.msgSelected.replace(':number', e.value).replace(':name', defs[e.value - 1].name));
        if (!running) paintMeters();
    });

    paint();
    mixer.tick(1 / 60);
    paintMeters();
    setRunning(true);
    return mixer;
}
