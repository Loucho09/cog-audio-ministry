/**
 * Web Audio for the hero console: one graph per channel, a reverb send/return, a master with L/R analysers, and a
 * scheduler that plays "Amazing Grace" with oscillators and filtered noise (no audio files). Created only on the
 * first tap of the speaker pill (browsers block audio before a user gesture).
 */
import { BPM, CHORDS, FX, G_MAJOR, MELODY, PROGRESSION, ROOTS, STREAM } from './config';

const BEAT = 60 / BPM;
const VERSE_BEATS = 48; // 16 bars of 3/4
const REVERB_SENDS = new Set([3, 4, 5, 6, 7, 8, 9, 10, 13]); // AG, KEYS, PASTOR, WL 1/2, CHOIR L/R, EG, HOST
const midi = (m) => 440 * 2 ** ((m - 69) / 12);
const thirdBelow = (m) => {
    const i = G_MAJOR.indexOf(m);
    return i >= 2 ? G_MAJOR[i - 2] : m - 4;
};

export function createAudio(model) {
    let ac = null;
    let master = null;
    let fxReturn = null;
    let anL = null;
    let anR = null;
    let noise = null;
    let nextT = 0;
    let timer = 0;
    const inputs = [];
    const faders = [];
    const eqs = [];
    const analysers = [];

    const finite = (v) => (Number.isFinite(v) ? v : 0);
    const set = (param, value) => param.setTargetAtTime(finite(value), ac.currentTime, 0.03);

    function applyGain(i) {
        if (!ac || i === STREAM) return;
        if (i === FX) {
            set(fxReturn.gain, model.chG(FX) * 2.2);
            return;
        }
        set(faders[i].gain, model.chG(i));
        set(faders[i].pan.pan, (model.ch[i].p - 0.5) * 2);
    }

    function applyEQ(i) {
        if (!ac || !eqs[i]) return;
        eqs[i].forEach((filter, band) => set(filter.gain, (model.ch[i].eq[band] - 0.5) * 30));
    }

    function applyMaster() {
        if (!ac) return;
        set(master.gain, model.master.mute ? 0 : model.master.f ** 2 * 1.4);
    }

    function env(g, t, a, d, p) {
        g.gain.setValueAtTime(0, t);
        g.gain.linearRampToValueAtTime(p, t + a);
        g.gain.exponentialRampToValueAtTime(0.0001, t + a + d);
    }

    function osc(type, f, t, a, d, p, dest, lp) {
        const o = ac.createOscillator();
        const g = ac.createGain();
        o.type = type;
        o.frequency.value = f;
        let out = o;
        if (lp) {
            const fl = ac.createBiquadFilter();
            fl.frequency.value = lp;
            o.connect(fl);
            out = fl;
        }
        out.connect(g);
        g.connect(dest);
        env(g, t, a, d, p);
        o.start(t);
        o.stop(t + a + d + 0.1);
    }

    function vox(f, t, dur, p, dest, formants = [[730, 9, 1], [1090, 10, 0.5], [2440, 12, 0.2]]) {
        const o = ac.createOscillator();
        const lfo = ac.createOscillator();
        const lg = ac.createGain();
        const g = ac.createGain();
        o.type = 'sawtooth';
        o.frequency.value = f;
        lfo.frequency.value = 5.2;
        lg.gain.value = f * 0.012;
        lfo.connect(lg);
        lg.connect(o.frequency);
        formants.forEach(([fq, q, amp]) => {
            const bp = ac.createBiquadFilter();
            const ga = ac.createGain();
            bp.type = 'bandpass';
            bp.frequency.value = fq;
            bp.Q.value = q;
            ga.gain.value = amp;
            o.connect(bp);
            bp.connect(ga);
            ga.connect(g);
        });
        g.connect(dest);
        g.gain.setValueAtTime(0, t);
        g.gain.linearRampToValueAtTime(p, t + 0.08);
        g.gain.setValueAtTime(p, t + dur * 0.8);
        g.gain.linearRampToValueAtTime(0, t + dur + 0.05);
        o.start(t);
        lfo.start(t);
        o.stop(t + dur + 0.1);
        lfo.stop(t + dur + 0.1);
    }

    function brush(t, dest) {
        if (!noise) {
            noise = ac.createBuffer(1, ac.sampleRate * 0.5, ac.sampleRate);
            const x = noise.getChannelData(0);
            for (let i = 0; i < x.length; i++) x[i] = Math.random() * 2 - 1;
        }
        const s = ac.createBufferSource();
        const g = ac.createGain();
        const fl = ac.createBiquadFilter();
        fl.type = 'bandpass';
        fl.frequency.value = 3000;
        s.buffer = noise;
        s.connect(fl);
        fl.connect(g);
        g.connect(dest);
        env(g, t, 0.01, 0.25, 0.12);
        s.start(t);
        s.stop(t + 0.3);
    }

    // Random formant syllables: reads as speech from across the room.
    function speech(bt, dest, base) {
        for (let s = 0; s < 3; s++) {
            // The first group of every speech bar always sounds (HOST and PASTOR never go silent for a whole bar).
            if (s > 0 && Math.random() >= 0.8) continue;
            const sy = bt + s * BEAT + Math.random() * 0.15;
            const n = 2 + Math.floor(Math.random() * 3);
            for (let y = 0; y < n; y++) {
                vox(base + Math.random() * base * 0.35, sy + y * 0.17, 0.14, 0.35, dest, [
                    [500 + Math.random() * 400, 6, 1],
                    [1200 + Math.random() * 700, 7, 0.5],
                ]);
            }
        }
    }

    /** Queues one verse (16 bars) from t0 and returns its end time. */
    function schedule(t0) {
        let t = t0 + BEAT;
        MELODY.forEach(([m, b]) => {
            vox(midi(m), t, b * BEAT * 0.95, 0.5, inputs[6]);
            vox(midi(thirdBelow(m)), t, b * BEAT * 0.95, 0.28, inputs[7], [[400, 8, 1], [800, 9, 0.4], [2600, 12, 0.15]]);
            t += b * BEAT;
        });
        for (let bar = 0; bar < 16; bar++) {
            const bt = t0 + BEAT + bar * 3 * BEAT;
            const c = PROGRESSION[bar];
            const ch = CHORDS[c];
            // KICK: a sine drop on beat 1.
            const k = ac.createOscillator();
            const kg = ac.createGain();
            k.frequency.setValueAtTime(110, bt);
            k.frequency.exponentialRampToValueAtTime(40, bt + 0.2);
            k.connect(kg);
            kg.connect(inputs[0]);
            env(kg, bt, 0.005, 0.4, 0.7);
            k.start(bt);
            k.stop(bt + 0.5);
            // SNARE: brushes on 2 and 3.
            brush(bt + BEAT, inputs[1]);
            brush(bt + 2 * BEAT, inputs[1]);
            // BASS
            osc('sine', midi(ROOTS[c]), bt, 0.02, 3 * BEAT * 0.95, 0.5, inputs[2], 300);
            osc('triangle', midi(ROOTS[c]), bt, 0.02, 3 * BEAT * 0.9, 0.15, inputs[2], 500);
            // AG: fingerpicked eighths.
            [ch[0] + 12, ch[1] + 12, ch[2] + 12, ch[1] + 24, ch[2] + 12, ch[1] + 12].forEach((m, j) => {
                const t = bt + (j * BEAT) / 2;
                osc('triangle', midi(m), t, 0.003, BEAT * 1.2, 0.1, inputs[3], 3200);
                // Short saw pluck on top, so the HIGH band has real energy above 2.5 kHz.
                osc('sawtooth', midi(m), t, 0.002, BEAT * 0.25, 0.05, inputs[3], 7000);
            });
            // KEYS
            ch.forEach((m) => {
                osc('triangle', midi(m + 12), bt, 0.005, 3 * BEAT * 0.9, 0.12, inputs[4]);
                osc('sine', midi(m + 24), bt, 0.005, 1.2, 0.05, inputs[4]);
            });
            // PLAYBK: music box.
            [ch[0] + 24, ch[2] + 24, ch[1] + 24].forEach((m, j) => osc('sine', midi(m), bt + j * BEAT, 0.002, BEAT * 0.9, 0.1, inputs[12]));
            if (bar % 2 === 0) {
                ch.forEach((m) => {
                    // CHOIR L and R share register and level; R is detuned ×1.004, 30ms later, with a different vowel.
                    vox(midi(m + 12), bt, 6 * BEAT * 0.95, 0.12, inputs[8], [[300, 8, 1], [870, 9, 0.3]]);
                    vox(midi(m + 12) * 1.004, bt + 0.03, 6 * BEAT * 0.95, 0.12, inputs[9], [[360, 8, 1], [940, 9, 0.3]]);
                    osc('sawtooth', midi(m), bt, 1.5, 6 * BEAT, 0.03, inputs[11], 700);
                    osc('sine', midi(m + 12), bt, 1.5, 6 * BEAT, 0.04, inputs[11]);
                });
                // EG: a sine swell with a triangle fifth above it.
                osc('sine', midi(ch[0] + 12), bt, 1.2, 6 * BEAT, 0.1, inputs[10], 2000);
                osc('triangle', midi(ch[0] + 19), bt, 1.2, 6 * BEAT, 0.05, inputs[10]);
            }
            speech(bt, inputs[5], 110);
            if (bar % 4 === 2) speech(bt, inputs[13], 180);
        }
        return t0 + BEAT + VERSE_BEATS * BEAT;
    }

    function build() {
        const AC = window.AudioContext || window.webkitAudioContext;
        ac = new AC();
        master = ac.createGain();
        const comp = ac.createDynamicsCompressor();
        comp.threshold.value = -18;
        master.connect(comp);
        comp.connect(ac.destination);

        const split = ac.createChannelSplitter(2);
        master.connect(split);
        anL = ac.createAnalyser();
        anR = ac.createAnalyser();
        anL.fftSize = anR.fftSize = 256;
        split.connect(anL, 0);
        split.connect(anR, 1);

        // Reverb: a generated 2.6s stereo decaying-noise impulse.
        const rev = ac.createConvolver();
        const len = Math.floor(ac.sampleRate * 2.6);
        const ir = ac.createBuffer(2, len, ac.sampleRate);
        for (let c = 0; c < 2; c++) {
            const d = ir.getChannelData(c);
            for (let i = 0; i < len; i++) d[i] = (Math.random() * 2 - 1) * (1 - i / len) ** 3;
        }
        rev.buffer = ir;
        const send = ac.createGain();
        send.gain.value = 0.5;
        send.connect(rev);
        fxReturn = ac.createGain();
        rev.connect(fxReturn);
        fxReturn.connect(master);
        analysers[FX] = ac.createAnalyser();
        analysers[FX].fftSize = 256;
        fxReturn.connect(analysers[FX]);

        for (let i = 0; i < 14; i++) {
            const input = ac.createGain();
            const lo = ac.createBiquadFilter();
            const mid = ac.createBiquadFilter();
            const hi = ac.createBiquadFilter();
            const g = ac.createGain();
            const pan = ac.createStereoPanner();
            const an = ac.createAnalyser();
            an.fftSize = 256;
            lo.type = 'lowshelf';
            lo.frequency.value = 250;
            mid.type = 'peaking';
            mid.frequency.value = 1000;
            mid.Q.value = 0.8;
            hi.type = 'highshelf';
            hi.frequency.value = 2500;
            input.connect(lo);
            lo.connect(mid);
            mid.connect(hi);
            hi.connect(g);
            g.connect(pan);
            pan.connect(master);
            g.connect(an);
            if (REVERB_SENDS.has(i)) g.connect(send);
            g.pan = pan;
            inputs[i] = input;
            faders[i] = g;
            eqs[i] = [lo, mid, hi];
            analysers[i] = an;
        }
        model.ch.forEach((_, i) => {
            applyGain(i);
            applyEQ(i);
        });
        applyMaster();
        nextT = schedule(ac.currentTime + 0.1);
    }

    // Queue the next verse 4s before the current one ends, only while the sound is on.
    const pump = () => {
        if (model.soundOn && !model.held && ac && ac.state === 'running' && ac.currentTime > nextT - 4) {
            nextT = schedule(Math.max(nextT, ac.currentTime + 0.05));
        }
    };

    const buf = new Float32Array(256);
    const rms = (an) => {
        an.getFloatTimeDomainData(buf);
        let s = 0;
        for (let i = 0; i < buf.length; i++) s += buf[i] * buf[i];
        return Math.sqrt(s / buf.length);
    };

    return {
        get ready() {
            return Boolean(ac);
        },
        get context() {
            return ac;
        },
        async start() {
            if (!ac) build();
            await ac.resume();
            // Turned off (tap, hidden tab, hero out of view) while resume() was pending: stay silent.
            if (!model.soundOn || model.held) {
                if (ac.state !== 'suspended') await ac.suspend();
                return;
            }
            if (ac.currentTime > nextT - 4) nextT = schedule(ac.currentTime + 0.1);
            if (!timer) timer = setInterval(pump, 500);
        },
        async stop() {
            clearInterval(timer);
            timer = 0;
            // Any state but suspended (running, iOS 'interrupted') is suspended.
            if (ac && ac.state !== 'suspended' && ac.state !== 'closed') await ac.suspend();
        },
        applyGain,
        applyEQ,
        applyMaster,
        /** RMS of a channel's post-fader signal (FX: the return), or null without audio. */
        level(i) {
            return ac && analysers[i] ? rms(analysers[i]) : null;
        },
        masterLevels() {
            return ac ? [rms(anL), rms(anR)] : null;
        },
        /** Read-only handles for QA (window.__console): the context and the AnalyserNodes, or null before the first tap. */
        nodes() {
            if (!ac) return null;
            return { context: ac, channels: analysers.slice(0, 14), fx: analysers[FX], masterL: anL, masterR: anR };
        },
    };
}
