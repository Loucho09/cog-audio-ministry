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
    async function setSound(on) {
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

    // Hidden tab or hero scrolled away: the sound stops (the visitor taps HEAR IT again to resume).
    const onHidden = () => {
        if (document.hidden && model.soundOn) setSound(false);
    };
    document.addEventListener('visibilitychange', onHidden);
    const io = new IntersectionObserver(([entry]) => {
        if (!entry.isIntersecting && model.soundOn) setSound(false);
    });
    io.observe(root);

    // QA hook (spec §11.4): only with ?consoleDebug in the URL. Exposes state and analyser reads, nothing else.
    if (new URLSearchParams(window.location.search).has('consoleDebug')) {
        window.__console = { model, audio, ui, meters, setSound };
    }

    return () => {
        meters.stop();
        io.disconnect();
        document.removeEventListener('visibilitychange', onHidden);
        if (model.soundOn) setSound(false);
    };
}
