/**
 * Training simulators (resources/views/training/lessons/*). Loaded by app.js only on a lesson page with a sound simulator.
 * sweep: slide a notch or cut along the frequencies until the problem drops (feedback, EQ).
 * level: a gain knob or mic distance against a meter (gain staging, mic technique).
 * The meter and the messages work without sound too; sound only adds the ear. Mute and signal flow are plain Alpine.
 */
import { hasAudio, noise, startSound, stopSound, voice } from './audio';

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const hz = (f) => (f >= 1000 ? `${+(f / 1000).toFixed(f >= 10000 ? 0 : 1)}k Hz` : `${Math.round(f)} Hz`);
const setLive = (el, text) => el.textContent !== text && (el.textContent = text);

/** Start/stop button, notes and sound for one simulator. build(ctx, input) returns { sources, ...nodes }. */
function controls(root, build) {
    const toggle = root.querySelector('[data-sim-toggle]');
    const state = { nodes: null };

    root.querySelector('[data-sim-reduced]').hidden = !reducedMotion();
    if (!hasAudio()) {
        toggle.remove();
        root.querySelector('[data-sim-tap-note]').remove();
        root.querySelector('[data-sim-no-audio]').hidden = false;
        return state;
    }

    const show = (playing) => {
        toggle.textContent = playing ? toggle.dataset.stop : toggle.dataset.start;
        toggle.setAttribute('aria-pressed', String(playing));
    };
    toggle.addEventListener('click', () => {
        if (state.nodes) return stopSound();
        startSound(
            (ctx, input) => {
                state.nodes = build(ctx, input);
                state.ctx = ctx;
                return state.nodes.sources;
            },
            () => {
                state.nodes = null;
                show(false);
            },
        );
        show(true);
    });

    return state;
}

/** A smooth change of an AudioParam, so slider moves never click. */
const glide = (state, param, value) => state.nodes && param.setTargetAtTime(value, state.ctx.currentTime, 0.03);

function sweep(root) {
    const input = root.querySelector('[data-sim-input]');
    const readout = root.querySelector('[data-sim-readout]');
    const meter = root.querySelector('[data-sim-meter]');
    const status = root.querySelector('[data-sim-status]');
    const min = Number(root.dataset.min);
    const ring = root.dataset.kind === 'ring';
    const tolerance = ring ? 1 / 6 : 1 / 4; // octaves from the problem that count as found
    let targets = JSON.parse(root.dataset.targets);
    let target = targets[0];
    let touched = false;

    const freq = () => min * 2 ** (Number(input.value) / 100);
    const distance = () => Math.abs(Math.log2(freq() / target));
    const strength = () => Math.min(1, Math.max(0.08, distance() / 1.5));
    const pick = () => {
        const far = targets.filter((t) => t !== target && Math.abs(Math.log2(freq() / t)) > 1);
        const pool = far.length ? far : targets;
        target = pool[Math.floor(Math.random() * pool.length)];
    };

    const sound = controls(root, (ctx, out) => {
        const notch = ctx.createBiquadFilter();
        notch.connect(out);
        if (ring) {
            // Mic hiss plus a ringing tone: the notch sits on both, like an EQ on the mic channel.
            notch.type = 'notch';
            notch.Q.value = 12;
            const hiss = noise(ctx);
            const hissTone = ctx.createBiquadFilter();
            hissTone.type = 'lowpass';
            hissTone.frequency.value = 4000;
            const hissLevel = ctx.createGain();
            hissLevel.gain.value = 0.2;
            hiss.connect(hissTone).connect(hissLevel).connect(notch);
            const tone = ctx.createOscillator();
            tone.frequency.value = target;
            const toneLevel = ctx.createGain();
            toneLevel.gain.value = 0.6 * strength();
            tone.connect(toneLevel).connect(notch);
            notch.frequency.value = freq();
            return { sources: [hiss, tone], notch, tone, level: toneLevel };
        }
        // A voice with one boosted problem; the member's cut is a fixed -12 dB bell.
        notch.type = 'peaking';
        notch.gain.value = -12;
        notch.Q.value = 2;
        notch.frequency.value = freq();
        const { sources, output } = voice(ctx);
        const problem = ctx.createBiquadFilter();
        problem.type = 'peaking';
        problem.gain.value = 12;
        problem.Q.value = 2;
        problem.frequency.value = target;
        output.connect(problem).connect(notch);
        return { sources, notch, problem };
    });

    const update = () => {
        readout.textContent = hz(freq());
        meter.style.width = `${Math.round(strength() * 100)}%`;
        if (sound.nodes) {
            glide(sound, sound.nodes.notch.frequency, freq());
            if (sound.nodes.tone) {
                glide(sound, sound.nodes.tone.frequency, target);
                glide(sound, sound.nodes.level.gain, 0.6 * strength());
            }
            if (sound.nodes.problem) glide(sound, sound.nodes.problem.frequency, target);
        }
        if (!touched) return;
        const found = distance() <= tolerance;
        setLive(status, found ? root.dataset.found.replace(':hz', hz(target)) : root.dataset.searching);
    };

    input.addEventListener('input', () => {
        touched = true;
        update();
    });
    root.querySelector('[data-sim-reset]').addEventListener('click', () => {
        pick();
        touched = false;
        status.textContent = '';
        update();
    });
    root.querySelectorAll('[data-sim-target]').forEach((button) =>
        button.addEventListener('click', () => {
            root.querySelectorAll('[data-sim-target]').forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
            const key = button.dataset.simTarget;
            targets = JSON.parse(root.dataset[`targets${key[0].toUpperCase()}${key.slice(1)}`]);
            pick();
            touched = false;
            status.textContent = '';
            update();
        }),
    );

    pick();
    update();
}

function level(root) {
    const input = root.querySelector('[data-sim-input]');
    const readout = root.querySelector('[data-sim-readout]');
    const meter = root.querySelector('[data-sim-meter]');
    const status = root.querySelector('[data-sim-status]');
    const mic = root.dataset.kind === 'mic';
    let touched = false;

    // Level in dB on a -60..+6 meter. Gain: the source sits at -30 dB. Mic: -12 dB at 8 cm, 6 dB per halving of distance.
    const db = () => (mic ? -12 - 20 * Math.log10(Number(input.value) / 8) : -30 + Number(input.value));
    // Proximity effect: closer than 6 cm adds bass; farther than 15 cm loses it.
    const bass = () => {
        const cm = Number(input.value);
        return cm < 6 ? (6 - cm) * 2.5 : cm > 15 ? -6 : 0;
    };
    const amp = (d) => 0.5 * 10 ** (d / 20);

    const sound = controls(root, (ctx, out) => {
        const { sources, output } = voice(ctx);
        const shelf = ctx.createBiquadFilter();
        shelf.type = 'lowshelf';
        shelf.frequency.value = 250;
        shelf.gain.value = mic ? bass() : 0;
        const gain = ctx.createGain();
        gain.gain.value = amp(db());
        // Hard clip at 0 dB on the meter, so too much gain sounds broken, as on a real desk.
        const clip = ctx.createWaveShaper();
        const curve = new Float32Array(1025);
        for (let i = 0; i < curve.length; i++) curve[i] = Math.max(-0.5, Math.min(0.5, i / 512 - 1));
        clip.curve = curve;
        output.connect(shelf).connect(gain).connect(clip).connect(out);
        return { sources, shelf, gain };
    });

    const paint = (d) => {
        meter.style.width = `${Math.max(0, Math.min(100, ((d + 60) / 66) * 100))}%`;
        meter.dataset.state = d > 0 ? 'clip' : '';
    };

    const update = () => {
        const value = Number(input.value);
        readout.textContent = mic ? root.dataset.cm.replace(':cm', value) : `${value > 0 ? '+' : ''}${value} dB`;
        if (sound.nodes) {
            glide(sound, sound.nodes.gain.gain, amp(db()));
            if (mic) glide(sound, sound.nodes.shelf.gain, bass());
        }
        paint(db());
        if (!touched) return;
        const d = db();
        setLive(status, d < -18 ? root.dataset.low : d > -6 ? root.dataset.high : root.dataset.good);
    };

    input.addEventListener('input', () => {
        touched = true;
        update();
    });
    update();

    // While sound plays, the meter moves with the syllables (not with reduced motion). The loop runs only while playing.
    let running = false;
    const tick = (time) => {
        if (!sound.nodes || reducedMotion()) {
            running = false;
            return paint(db());
        }
        paint(db() + 3 * Math.sin((time / 1000) * Math.PI * 6) - 3);
        requestAnimationFrame(tick);
    };
    root.querySelector('[data-sim-toggle]')?.addEventListener('click', () => {
        if (running || !sound.nodes) return;
        running = true;
        requestAnimationFrame(tick);
    });
}

export function initTraining() {
    document.querySelectorAll('[data-training-sim="sweep"]').forEach(sweep);
    document.querySelectorAll('[data-training-sim="level"]').forEach(level);
}
