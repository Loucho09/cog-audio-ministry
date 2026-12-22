/**
 * Safe sound for the training simulators. One AudioContext per page, made only on a Start tap (autoplay rules).
 * Every simulator plays into `input`: master gain (soft, ramped in and out) -> limiter -> hard ceiling -> speakers.
 * The sound stops when the page is hidden or left, and when another simulator starts.
 */
const MASTER = 0.12; // soft by default; the limiter catches any peak
const CEILING = 0.4; // about -8 dBFS: nothing louder ever reaches the speakers, whatever the faders say
const KNEE = 0.3; // clean up to here

let current = null;

export const hasAudio = () => typeof window !== 'undefined' && Boolean(window.AudioContext || window.webkitAudioContext);

/** The sample rate this device plays at. A song decoded at another rate is resampled on the fly, which dulls the treble. */
export function deviceRate() {
    const ctx = new (window.AudioContext || window.webkitAudioContext)();
    const { sampleRate } = ctx;
    ctx.close().catch(() => {});
    return sampleRate;
}

/** Starts a sound. build(ctx, input) wires its sources into input and returns the nodes to stop. */
export function startSound(build, onStop) {
    stopSound();
    const Ctx = window.AudioContext || window.webkitAudioContext;
    const ctx = new Ctx();
    const master = ctx.createGain();
    master.gain.value = 0;
    const limiter = ctx.createDynamicsCompressor();
    limiter.threshold.value = -12;
    limiter.knee.value = 0;
    limiter.ratio.value = 20;
    limiter.attack.value = 0.002;
    limiter.release.value = 0.1;
    // The compressor lets fast peaks through and cannot stop a desk pushed to the top, so a soft clip (tanh) caps
    // the output at CEILING. Up to KNEE it changes nothing, so normal levels stay clean; anything over 1 is held at the curve's end.
    const ceiling = ctx.createWaveShaper();
    const curve = new Float32Array(1025);
    for (let i = 0; i < curve.length; i++) {
        const x = i / 512 - 1;
        const over = Math.abs(x) - KNEE;
        curve[i] = over <= 0 ? x : Math.sign(x) * (KNEE + (CEILING - KNEE) * Math.tanh(over / (CEILING - KNEE)));
    }
    ceiling.curve = curve;
    master.connect(limiter).connect(ceiling).connect(ctx.destination);

    const sources = build(ctx, master);
    sources.forEach((node) => node.start?.());
    ctx.resume?.();
    master.gain.setTargetAtTime(MASTER, ctx.currentTime, 0.15);

    current = { ctx, master, sources, onStop };
    return ctx;
}

export function stopSound() {
    if (!current) return;
    const { ctx, master, onStop } = current;
    current = null;
    master.gain.setTargetAtTime(0, ctx.currentTime, 0.05);
    setTimeout(() => ctx.close().catch(() => {}), 300);
    onStop?.();
}

/** Looped white noise, the base of the "mic hiss" and "voice" sounds. */
export function noise(ctx) {
    const buffer = ctx.createBuffer(1, ctx.sampleRate * 2, ctx.sampleRate);
    const data = buffer.getChannelData(0);
    for (let i = 0; i < data.length; i++) data[i] = Math.random() * 2 - 1;
    const source = ctx.createBufferSource();
    source.buffer = buffer;
    source.loop = true;
    return source;
}

/**
 * A talking-like sound: a buzzy tone through two vowel-ish band filters, pulsing about 3 times a second.
 * Returns { sources, output } so the caller can connect output on.
 */
export function voice(ctx) {
    const tone = ctx.createOscillator();
    tone.type = 'sawtooth';
    tone.frequency.value = 150;
    const vibrato = ctx.createOscillator();
    vibrato.frequency.value = 5;
    const vibratoDepth = ctx.createGain();
    vibratoDepth.gain.value = 3;
    vibrato.connect(vibratoDepth).connect(tone.frequency);

    const output = ctx.createGain();
    [700, 1200].forEach((freq) => {
        const band = ctx.createBiquadFilter();
        band.type = 'bandpass';
        band.frequency.value = freq;
        band.Q.value = 1.5;
        tone.connect(band).connect(output);
    });
    const body = ctx.createBiquadFilter();
    body.type = 'lowpass';
    body.frequency.value = 3500;
    tone.connect(body).connect(output);

    // Syllables: the level pulses between 30% and 100%.
    const syllables = ctx.createOscillator();
    syllables.frequency.value = 3;
    const depth = ctx.createGain();
    depth.gain.value = 0.35;
    output.gain.value = 0.65;
    syllables.connect(depth).connect(output.gain);

    return { sources: [tone, vibrato, syllables], output };
}

const stopOnLeave = () => stopSound();
window.addEventListener('pagehide', stopOnLeave);
document.addEventListener('visibilitychange', () => document.hidden && stopOnLeave());
