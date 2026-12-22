/**
 * Gate and compressor on the real samples of a song channel, on the browser's audio thread. They use the same steps as the model
 * (dsp.js), but the attack, hold and release times are exact and the level is the one really in the strip (after low cut, after EQ).
 * In: { on, ...the desk's gate or dyn settings } or null (remove the node). Out, about 60 times a second: { key, gain, open }.
 */
import { approach, compStep, dbToGain, gateStep } from './dsp.js';

const STEP = 8; // samples per gain step (the gain is ramped between steps)
const RMS_S = 0.003; // level detector: short enough for a drum hit, long enough not to follow every wave
const SMOOTH_S = 0.005; // switching on or off, and the makeup knob: no click

class Dynamics extends AudioWorkletProcessor {
    constructor({ processorOptions: { kind } }) {
        super();
        this.kind = kind;
        this.p = { on: false };
        this.power = 0;
        this.db = 0; // gain applied now, in dB
        this.makeup = 0;
        this.gate = { gain: 0, hold: 0, open: true };
        this.comp = { gr: 0 };
        this.sent = 0;
        this.port.onmessage = ({ data }) => (this.p = data);
    }

    step(key, dt) {
        const { p } = this;
        if (this.kind === 'gate') {
            if (p.on) return gateStep(this.gate, key, p, dt);
            this.gate.open = true;
            return (this.gate.gain = approach(this.gate.gain, 0, dt, SMOOTH_S));
        }
        this.makeup = approach(this.makeup, p.on ? p.makeup : 0, dt, SMOOTH_S);
        if (p.on) compStep(this.comp, key, p, dt);
        else this.comp.gr = approach(this.comp.gr, 0, dt, SMOOTH_S);
        return this.makeup - this.comp.gr;
    }

    process([input], [output]) {
        if (!this.p) return false;
        const frames = output[0].length;
        const dt = STEP / sampleRate;
        const keep = Math.exp(-1 / (RMS_S * sampleRate));
        let key = -Infinity;
        for (let s = 0; s < frames; s += STEP) {
            for (let i = s; i < s + STEP; i++) {
                let sum = 0;
                for (const ch of input) sum += ch[i] * ch[i];
                this.power = this.power * keep + (input.length ? sum / input.length : 0) * (1 - keep);
            }
            key = this.power > 1e-12 ? 10 * Math.log10(this.power) : -Infinity;
            const from = dbToGain(this.db);
            this.db = this.step(key, dt);
            const slope = (dbToGain(this.db) - from) / STEP;
            input.forEach((ch, c) => {
                for (let i = 0; i < STEP; i++) output[c][s + i] = ch[s + i] * (from + slope * (i + 1));
            });
        }
        if ((this.sent += frames) >= sampleRate / 60) {
            this.sent = 0;
            this.port.postMessage({ key, gain: this.kind === 'gate' ? this.gate.gain : -this.comp.gr, open: this.gate.open });
        }
        return true;
    }
}

registerProcessor('mx-dynamics', Dynamics);
