/**
 * Guided lesson coach (resources/views/training/guide.blade.php). Plain DOM on top of the pure engine (engine.js):
 * mixer change events go to the engine; the engine's step/success/error/hint/done events paint the coach panel,
 * the highlight ring and the pointer. Wrong moves only show feedback; the mixer keeps working (free exploring).
 * Progress (step, mistakes, hints) is kept in localStorage per user, so a reload resumes where the member stopped.
 */
import { NEUTRAL_S, createGuide } from './engine.js';

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const fill = (s, vars) => Object.entries(vars).reduce((out, [k, v]) => out.replace(`:${k}`, v), s);

export function initGuide(panel, mixer) {
    const def = JSON.parse(panel.dataset.guideDef);
    const text = JSON.parse(panel.dataset.guideText);
    const pass = Number(panel.dataset.pass);
    const storeKey = `cog-guide:${panel.dataset.user}:${def.id}`;
    const guide = createGuide(def, { read: mixer.getParam, meters: mixer.meters });
    const $ = (sel) => panel.querySelector(sel);
    const el = {
        count: $('[data-guide-count]'),
        dots: [...panel.querySelectorAll('[data-guide-dot]')],
        say: $('[data-guide-say]'),
        why: $('[data-guide-why]'),
        feedback: $('[data-guide-feedback]'),
        hint: $('[data-guide-hint]'),
        note: $('[data-guide-note]'),
        live: $('[data-guide-live]'),
        start: $('[data-guide-start]'),
        ack: $('[data-guide-ack]'),
        hintBtn: $('[data-guide-hint-btn]'),
        pause: $('[data-guide-pause]'),
        restart: $('[data-guide-restart]'),
        layer: document.querySelector('[data-guide-layer]'),
        ring: document.querySelector('[data-guide-ring]'),
        hand: document.querySelector('[data-guide-hand]'),
    };
    const announce = (msg) => (el.live.textContent = msg);
    const flash = (cls) => {
        panel.classList.remove('is-ok', 'is-error');
        void panel.offsetWidth; // restart the animation
        panel.classList.add(cls);
    };

    // ---- persistence (resume after a reload) ----
    const save = () => {
        try {
            localStorage.setItem(storeKey, JSON.stringify(guide.snapshot()));
        } catch {
            // storage off (private mode): the lesson still works, it just will not resume
        }
    };
    const load = () => {
        try {
            return JSON.parse(localStorage.getItem(storeKey));
        } catch {
            return null;
        }
    };

    // ---- mixer state the finished steps left behind (after a reload, a restart or Reset mixer) ----
    let replaying = false;
    function rebuild() {
        replaying = true;
        try {
            mixer.reset();
            guide.replay().forEach(([path, value]) => mixer.setParam(path, value));
        } finally {
            replaying = false;
        }
    }

    // ---- highlight ring + pointer ----
    const ctl = (name) => document.querySelector(`[data-ctl="${CSS.escape(name)}"]`);
    /** The control to point at: the step's target; its channel's SEL if another channel is selected; its tab if on a hidden screen. */
    function targetEl() {
        const step = guide.current();
        if (!step || guide.state !== 'running') return null;
        let target = ctl(step.target) ?? ctl(`${/^ch\d+/.exec(step.target)?.[0] ?? `ch${def.channel}`}.select`);
        const page = target?.closest('[data-page]');
        if (page?.hidden) target = ctl(`screen.${page.dataset.page}`);
        return target;
    }
    let lastTarget = null;
    let queued = false;
    function place() {
        queued = false;
        const target = targetEl();
        const rect = target?.getBoundingClientRect();
        // A target inside the coach panel (Looks good) gets its own outline: the overlay sits under the sticky panel.
        panel.querySelectorAll('.gd-target').forEach((t) => t !== target && t.classList.remove('gd-target'));
        if (target && panel.contains(target)) target.classList.add('gd-target');
        if (!target || !rect.width || panel.contains(target)) {
            el.layer.hidden = true;
            lastTarget = target ?? null;
            return;
        }
        if (target !== lastTarget) {
            lastTarget = target;
            const beside = window.matchMedia('(min-width: 1280px)').matches; // xl: coach is a side column, covers nothing
            document.documentElement.style.setProperty('--gd-cover', `${beside ? 0 : panel.offsetHeight}px`);
            if (!panel.contains(target)) target.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: reducedMotion() ? 'auto' : 'smooth' });
        }
        el.layer.hidden = false;
        const pad = 4;
        Object.assign(el.ring.style, { left: `${rect.left - pad}px`, top: `${rect.top - pad}px`, width: `${rect.width + pad * 2}px`, height: `${rect.height + pad * 2}px` });
        el.hand.style.transform = `translate(${rect.left + rect.width * 0.6}px, ${rect.bottom - 2}px)`;
    }
    const queue = () => {
        if (!queued) {
            queued = true;
            requestAnimationFrame(place);
        }
    };
    window.addEventListener('scroll', queue, { capture: true, passive: true }); // capture: the channel bank scrolls too
    window.addEventListener('resize', queue);
    new ResizeObserver(queue).observe(panel); // "Why" opening, hints: the panel grows and moves the mixer

    // ---- coach panel ----
    function controls() {
        const s = guide.state;
        const step = guide.current();
        panel.dataset.state = s;
        el.start.hidden = s !== 'idle';
        el.ack.hidden = !(s === 'running' && step?.target === 'guide.ack');
        el.hintBtn.hidden = !(s === 'running' && step?.hint);
        el.pause.hidden = !(s === 'running' || s === 'paused');
        el.pause.textContent = s === 'paused' ? text.resume : text.pause;
        el.pause.setAttribute('aria-pressed', String(s === 'paused'));
        el.restart.hidden = s === 'idle';
        queue();
    }
    function showStep(index) {
        const step = def.steps[index];
        el.count.textContent = fill(text.step_of, { number: index + 1, total: def.steps.length });
        el.dots.forEach((d, i) => {
            d.classList.toggle('is-done', i < index || guide.state === 'done');
            d.classList.toggle('is-now', i === index && guide.state !== 'done');
        });
        el.say.textContent = step.say;
        el.why.textContent = step.why;
        el.feedback.hidden = true;
        el.hint.hidden = true;
        el.note.hidden = true;
    }
    function showDone(result) {
        el.dots.forEach((d) => d.classList.add('is-done'));
        el.dots.forEach((d) => d.classList.remove('is-now'));
        el.count.textContent = fill(text.step_of, { number: def.steps.length, total: def.steps.length });
        el.say.textContent = text.done_title;
        el.why.textContent = '';
        el.feedback.hidden = true;
        el.hint.hidden = true;
        el.note.hidden = false;
        el.note.textContent = result.score >= pass ? fill(text.done_note, { score: result.score }) : fill(text.retry_note, { score: result.score, mark: pass });
        announce(`${text.done_title}. ${el.note.textContent}`);
        window.dispatchEvent(new CustomEvent('guide-done', { detail: result }));
    }

    guide.on((e) => {
        if (e.type === 'step') {
            const setup = Object.entries(e.step.setup ?? {});
            if (setup.length && guide.state === 'running') {
                replaying = true;
                try {
                    setup.forEach(([path, value]) => mixer.setParam(path, value));
                } finally {
                    replaying = false;
                }
            }
            showStep(e.index);
            if (guide.state === 'running') announce(`${el.count.textContent}. ${e.step.say}`);
        } else if (e.type === 'success') {
            flash('is-ok');
            announce(text.success);
        } else if (e.type === 'error') {
            el.feedback.hidden = false;
            el.feedback.textContent = e.say;
            flash('is-error');
            announce(e.say);
        } else if (e.type === 'hint') {
            el.hint.hidden = false;
            el.hint.textContent = e.say;
            announce(e.say);
        } else if (e.type === 'done') {
            showDone(e.result);
        }
        controls();
        save();
    });

    let restTimer = 0;
    mixer.on((e) => {
        if (replaying) return;
        if (e.type === 'tick') return guide.onEvent(e); // meter steps are judged only while the signal runs
        if (e.type === 'reset') {
            if (guide.state !== 'idle') rebuild(); // Reset mixer: keep what the finished steps set up
        } else {
            guide.onEvent(e);
            // Rest steps also pass with the signal paused (no ticks): tell the engine once the controls are let go.
            clearTimeout(restTimer);
            restTimer = setTimeout(() => guide.onEvent({ type: 'rest' }), NEUTRAL_S * 1000);
        }
        queue();
    });

    el.start.addEventListener('click', () => {
        rebuild();
        guide.start();
    });
    el.ack.addEventListener('click', () => guide.onEvent({ type: 'ack' }));
    el.hintBtn.addEventListener('click', () => guide.hint());
    el.pause.addEventListener('click', () => {
        if (guide.state === 'paused') {
            el.note.hidden = true; // before resume: it can finish the guide and show the score note
            guide.resume();
            if (guide.state === 'running') announce(`${el.count.textContent}. ${guide.current().say}`); // resume can finish the last step
        } else {
            guide.pause();
            el.note.hidden = false;
            el.note.textContent = text.paused_note;
            announce(text.paused_note);
        }
    });
    el.restart.addEventListener('click', () => {
        // Clear the old run's mixer first: restart checks whether step 1 is already done.
        replaying = true;
        try {
            mixer.reset();
            Object.entries(def.setup ?? {}).forEach(([path, value]) => mixer.setParam(path, value));
        } finally {
            replaying = false;
        }
        guide.restart();
        rebuild();
        window.dispatchEvent(new CustomEvent('guide-restart'));
        queue();
    });
    $('[data-guide-reduced]').hidden = !reducedMotion();

    // Pick up where this member stopped (or show the finished state).
    if (guide.restore(load())) {
        rebuild();
        if (guide.state === 'done') showDone(guide.result());
        else {
            el.note.hidden = false;
            el.note.textContent = fill(text.resume_note, { number: guide.progress().index + 1 });
        }
    }
    controls();
    return guide;
}
