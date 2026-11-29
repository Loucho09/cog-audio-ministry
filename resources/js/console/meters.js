/**
 * Meter loop (every 70ms on rAF): channel and MAIN meters, CLIP dots, the feedback warning and the challenge.
 * Sound on: real RMS from the analysers. Sound off: a gentle idle animation from the controls (static with reduced
 * motion). Pauses when the hero is off-screen or the tab is hidden.
 */
import { FX, IDLE, PASTOR, SEGMENTS, STREAM } from './config';

const TICK_MS = 70;
const CLIP_MS = 1500;
const BAND = [0, 1, 2, 3, 4, 6, 7, 8, 9, 10, 11]; // KICK–PAD without PASTOR
const dbm = (r) => (r <= 1e-5 ? 0 : Math.max(0, Math.min(1.05, (20 * Math.log10(r) + 54) / 54)));

function light(meter, level) {
    if (!meter) return;
    const lit = Math.round(Math.min(1, level) * SEGMENTS);
    const cells = meter.children;
    for (let k = 0; k < cells.length; k++) {
        const on = k < lit;
        if (cells[k].classList.contains('is-on') !== on) cells[k].classList.toggle('is-on', on);
    }
}

export function createMeters(root, model, audio, ui, { reduced }) {
    const bank = root.querySelector('[data-cx-bank]');
    const warn = root.querySelector('[data-cx-warn]');
    // The challenge pill sits in the hero's CTA row (outside the console plane), so it is looked up on the page.
    const chal = document.querySelector('[data-cx-challenge]');
    const toast = root.querySelector('[data-cx-toast]');
    let t = 0;
    let last = 0;
    let frame = 0;
    let visible = true;
    let warned = false;
    // Node cache: meters and clip dots per channel (rebuilt after every bank render) and the two MAIN meters.
    let mets = [];
    let clips = [];
    const mainMets = [root.querySelector('.cx-met[data-m="0"]'), root.querySelector('.cx-met[data-m="1"]')];
    ui.onRender(() => {
        mets = [];
        clips = [];
        bank.querySelectorAll('.cx-met[data-i]').forEach((m) => {
            mets[Number(m.dataset.i)] = m;
        });
        bank.querySelectorAll('.cx-clip[data-i]').forEach((c) => {
            clips[Number(c.dataset.i)] = c;
        });
    });

    function tick() {
        t += 0.13;
        const sound = model.soundOn && audio.ready;
        const wob = (i, k) => (reduced ? 1 : 0.55 + 0.45 * Math.abs(Math.sin(t * 2.2 + i * k)));
        const ml = sound ? audio.masterLevels() : null;
        const mainL = ml ? dbm(ml[0]) : 0;
        let sum = 0;
        const now = Date.now();

        model.ch.forEach((c, i) => {
            let v;
            if (i === STREAM) {
                // No audio node: the stream send follows the MAIN level, scaled by its own fader.
                v = sound ? (model.aud(STREAM) ? mainL * c.f ** 1.5 * 1.4 : 0) : model.chG(i) * IDLE[i] * 3.4 * wob(i, 1);
            } else if (sound) {
                v = dbm((audio.level(i) ?? 0) * (i === FX ? 1.6 : 1));
            } else {
                v = model.chG(i) * IDLE[i] * 3.4 * wob(i, 1.7);
            }
            if (!Number.isFinite(v)) v = 0;
            c.lvl = c.lvl * 0.5 + v * 0.5;
            if (i !== STREAM) sum += c.lvl;
            if (c.lvl > 0.92 || (c.f > 0.9 && c.g > 0.6 && model.aud(i))) c.clip = now;
            light(mets[i], c.lvl);
            clips[i]?.classList.toggle('is-on', now - c.clip < CLIP_MS);
        });

        const mm = model.master.mute ? 0 : model.master.f ** 1.6;
        let L;
        let R;
        if (sound) {
            L = mainL;
            R = dbm(ml[1]);
        } else {
            L = Math.min(1, (sum / 5) * mm);
            R = L * (reduced ? 0.96 : 0.92 + Math.random() * 0.08);
        }
        model.master.lvl = [model.master.lvl[0] * 0.5 + L * 0.5, model.master.lvl[1] * 0.5 + R * 0.5];
        light(mainMets[0], model.master.lvl[0]);
        light(mainMets[1], model.master.lvl[1]);

        const pastor = model.ch[PASTOR];
        const feedback = pastor.f > 0.9 && model.aud(PASTOR);
        warn.classList.toggle('is-show', feedback);
        // The visual warning is aria-hidden: announce it once per rising edge.
        if (feedback && !warned) ui.say('Feedback! Bring the PASTOR fader down.', true);
        warned = feedback;

        if (!model.done && !model.easing && chal) {
            const bandOk = BAND.filter((i) => model.aud(i)).every((i) => model.ch[i].f < 0.5 || model.ch[i].f < pastor.f - 0.25);
            if (model.aud(PASTOR) && pastor.f > 0.62 && pastor.f <= 0.9 && bandOk && (model.scene !== 'MESSAGE' || model.edited)) {
                model.done = true;
                chal.classList.add('is-done');
                chal.textContent = 'CHALLENGE COMPLETE';
                ui.say('Challenge complete: the message is clear. That is what we do every Sunday.', true);
                toast.hidden = false;
                requestAnimationFrame(() => toast.classList.add('is-show'));
                setTimeout(() => {
                    toast.classList.remove('is-show');
                    setTimeout(() => {
                        toast.hidden = true;
                    }, 400);
                }, 4500);
            }
        }
    }

    function loop(ts) {
        frame = 0;
        if (!visible || document.hidden) return;
        if (ts - last > TICK_MS) {
            last = ts;
            tick();
        }
        frame = requestAnimationFrame(loop);
    }
    const run = () => {
        if (!frame && visible && !document.hidden) frame = requestAnimationFrame(loop);
    };

    const io = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        run();
    });
    io.observe(root);
    document.addEventListener('visibilitychange', run);
    run();

    return {
        tick,
        stop() {
            cancelAnimationFrame(frame);
            io.disconnect();
            document.removeEventListener('visibilitychange', run);
        },
    };
}
