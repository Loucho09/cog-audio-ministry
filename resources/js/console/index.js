/**
 * The controllable hero console (spec: brain/Features/hero-controllable-console.md). Loaded by app.js with a dynamic
 * import after the hero paints, on every device and with reduced motion too (the controls still work; only the easing,
 * pulse and idle meter motion stop). Markup shell: resources/views/components/hero/console.blade.php.
 */
import { createAudio } from './audio';
import { createMeters } from './meters';
import { createModel } from './model';
import { createUI, vibrate } from './ui';

export function initConsole(root) {
    if (!root || root.dataset.cxReady) return () => {};
    root.dataset.cxReady = '1';
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const model = createModel();
    const audio = createAudio(model);
    const ui = createUI(root, model, audio, { reduced });
    const meters = createMeters(root, model, audio, ui, { reduced });
    root.classList.add('is-ready');

    /* Speaker pill: the first tap creates the AudioContext; later taps resume or suspend it. */
    const spk = root.querySelector('[data-cx-speaker]');
    const label = spk.querySelector('[data-cx-speaker-label]');
    const setSpk = () => {
        spk.classList.toggle('is-on', model.soundOn);
        spk.setAttribute('aria-pressed', String(model.soundOn));
        label.textContent = model.soundOn ? 'ON' : 'HEAR IT';
    };
    let inView = true;
    async function setSound(on) {
        // A tap while the tab is hidden or the hero is off-screen stays held until the page is back.
        model.held = document.hidden || !inView;
        model.soundOn = on;
        setSpk();
        try {
            if (on) await audio.start();
            else await audio.stop();
        } catch (error) {
            model.soundOn = false;
            setSpk();
            console.error(error);
            return;
        }
        if (model.soundOn !== on) return; // toggled again while this one was pending
        ui.say(on ? 'Playing “Amazing Grace”. Every control now changes the sound.' : 'Sound off');
    }
    spk.addEventListener('click', () => {
        vibrate();
        setSound(!model.soundOn);
    });

    /* Held: the page pauses the sound (tab hidden, hero scrolled away) and resumes it when the page is back. The ON
       label stays on; only a tap on the pill turns the sound off. */
    async function setHeld(held) {
        if (model.held === held) return;
        model.held = held;
        if (!model.soundOn) return;
        try {
            if (held) await audio.stop();
            else await audio.start();
        } catch (error) {
            console.error(error);
        }
    }
    const syncHeld = () => setHeld(document.hidden || !inView);
    document.addEventListener('visibilitychange', syncHeld);
    const io = new IntersectionObserver(([entry]) => {
        inView = entry.isIntersecting;
        syncHeld();
    });
    io.observe(root);

    // QA hook (spec §11): only with ?consoleDebug in the URL. Read-only: analyser handles and a copy of the state.
    if (new URLSearchParams(window.location.search).has('consoleDebug')) {
        window.__console = {
            get context() {
                return audio.nodes()?.context ?? null;
            },
            /** AnalyserNodes: channels[0..13] (post-fader per channel), fx (reverb return), masterL, masterR. */
            nodes: () => audio.nodes(),
            state: () => ({
                soundOn: model.soundOn,
                held: model.held,
                scene: model.scene,
                edited: model.edited,
                challengeDone: model.done,
                selected: model.sel,
                masterFader: model.master.f,
                masterMute: model.master.mute,
                faders: model.ch.map((c) => c.f),
                gains: model.ch.map((c) => c.g),
                pans: model.ch.map((c) => c.p),
                eq: model.ch.map((c) => [...c.eq]),
                mutes: model.ch.map((c) => c.mute),
                solos: model.ch.map((c) => c.solo),
            }),
        };
    }

    return () => {
        meters.stop();
        io.disconnect();
        document.removeEventListener('visibilitychange', syncHeld);
        if (model.soundOn) setSound(false);
    };
}
