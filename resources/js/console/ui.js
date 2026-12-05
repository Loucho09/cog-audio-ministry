/**
 * Hero console controls: strips (rendered from config), faders, knobs, MUTE/SOLO, layers, scenes, the EQ card, the
 * speaker pill and the aria-live status line. Markup shell: resources/views/components/hero/console.blade.php.
 */
import { CHANNELS, RED_SEGMENTS, SCENES, SEGMENTS, STREAM, clamp01, dbOf } from './config';

const GAIN_PX = 90;
const EQ_PX = 80;
const BANDS = ['LOW', 'MID', 'HIGH'];
const pad = (i) => String(i + 1).padStart(2, '0');
// Gives the browser a turn, so the first fit runs as a few short tasks instead of one long one.
const yieldToMain = () => (globalThis.scheduler?.yield ? globalThis.scheduler.yield() : new Promise((resolve) => setTimeout(resolve, 0)));
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);

export function vibrate() {
    try {
        navigator.vibrate?.(10);
    } catch {
        // not supported
    }
}

const meterHtml = (attrs) =>
    `<div class="cx-met" ${attrs}>${Array.from({ length: SEGMENTS }, (_, k) => `<i class="${k >= SEGMENTS - RED_SEGMENTS ? 'cx-red' : ''}"></i>`).join('')}</div>`;

function knobHtml(i, kind, label) {
    return `<div class="cx-knob" data-i="${i}" data-k="${kind}" data-role="${kind === 'g' ? 'gain' : 'pan'}" role="slider" tabindex="0" aria-label="${esc(label)}" aria-valuemin="0" aria-valuemax="100"><i></i></div>`;
}

function stripHtml(i, model) {
    const [name] = CHANNELS[i];
    const c = model.ch[i];
    return `<div class="cx-ch" data-ch="${i}">
<div class="cx-num">${pad(i)}<span class="cx-clip" data-i="${i}"></span></div>
<button type="button" class="cx-lcd${name.length > 5 ? ' is-long' : ''}${i === model.sel ? ' is-sel' : ''}" data-i="${i}" data-role="lcd" aria-label="CH ${pad(i)} ${esc(name)}: open EQ" aria-controls="cx-card">${esc(name)}</button>
${knobHtml(i, 'g', `${name} gain`)}${knobHtml(i, 'p', `${name} pan`)}
<div class="cx-keys"><button type="button" class="cx-key cx-mute${c.mute ? ' is-on' : ''}" data-i="${i}" data-role="mute" aria-pressed="${c.mute}" aria-label="${esc(name)} mute">MUTE</button><button type="button" class="cx-key cx-solo${c.solo ? ' is-on' : ''}" data-i="${i}" data-role="solo" aria-pressed="${c.solo}" aria-label="${esc(name)} solo">SOLO</button></div>
<div class="cx-rail">${meterHtml(`data-i="${i}"`)}<div class="cx-slot"><div class="cx-cap" data-i="${i}" data-role="fader" role="slider" tabindex="0" aria-label="${esc(name)} fader" aria-orientation="vertical" aria-valuemin="0" aria-valuemax="100"><span class="cx-dbt"></span></div></div></div>
</div>`;
}

const MASTER_HTML = `<div class="cx-ch cx-mst">
<div class="cx-num">MST</div>
<div class="cx-lcd cx-lcd-main">MAIN</div>
<div class="cx-knob-gap"></div>
<button type="button" class="cx-key cx-mute cx-mmute" data-role="main-mute" aria-pressed="false" aria-label="Main mute">MUTE</button>
<div class="cx-rail">${meterHtml('data-m="0"')}${meterHtml('data-m="1"')}<div class="cx-slot"><div class="cx-cap cx-capm" data-role="main-fader" role="slider" tabindex="0" aria-label="Main fader" aria-orientation="vertical" aria-valuemin="0" aria-valuemax="100"><span class="cx-dbt"></span></div></div></div>
</div>`;

export function createUI(root, model, audio, { reduced }) {
    const $ = (sel) => root.querySelector(sel);
    const bank = $('[data-cx-bank]');
    const plane = $('[data-cx-plane]');
    const card = $('[data-cx-card]');
    const status = $('[data-cx-status]');
    const wide = window.matchMedia('(min-width: 1024px)');
    let layer = 0;
    let range = 198;
    let statusTimer = 0;

    let holdUntil = 0;
    /** Status line. Drags are coalesced (the settled value, not every pixel); urgent lines (feedback, challenge)
     *  are written at once and kept for 2s so a still-moving fader does not overwrite them. */
    const say = (text, urgent = false) => {
        clearTimeout(statusTimer);
        if (urgent) {
            holdUntil = Date.now() + 2000;
            status.textContent = text;
            return;
        }
        statusTimer = setTimeout(() => {
            if (Date.now() >= holdUntil) status.textContent = text;
        }, 120);
    };
    const q = (sel, i) => bank.querySelector(`${sel}[data-i="${i}"]`);
    const visible = () => (wide.matches ? [...Array(16).keys()] : [...Array(8).keys()].map((k) => k + layer * 8));

    function markEdited() {
        if (model.edited) return;
        model.edited = true;
        root.querySelector('.cx-scn.is-on')?.classList.add('is-edited');
    }

    function setSlider(el, v, text) {
        el.setAttribute('aria-valuenow', String(Math.round(v * 100)));
        el.setAttribute('aria-valuetext', text);
    }

    function placeCap(i) {
        const c = model.ch[i];
        c.f = clamp01(c.f);
        const cap = q('.cx-cap', i);
        if (cap) {
            cap.style.transform = `translateY(${((1 - c.f) * range).toFixed(1)}px)`;
            const db = `${dbOf(c.f)} dB`;
            cap.firstElementChild.textContent = db;
            setSlider(cap, c.f, db);
        }
        audio.applyGain(i);
    }

    function placeKnob(k, v) {
        const a = clamp01(v) * 270;
        k.style.setProperty('--a', `${a}deg`);
        k.firstElementChild.style.transform = `rotate(${a - 135}deg)`;
    }

    const capm = () => root.querySelector('.cx-capm');
    function placeMaster() {
        model.master.f = clamp01(model.master.f);
        const cap = capm();
        if (cap) {
            cap.style.transform = `translateY(${((1 - model.master.f) * range).toFixed(1)}px)`;
            const db = `${dbOf(model.master.f)} dB`;
            cap.firstElementChild.textContent = db;
            setSlider(cap, model.master.f, db);
        }
        audio.applyMaster();
    }

    /** Slider keys (WAI-ARIA): arrows ±0.02, PageUp/PageDown ±0.1, Home 0, End 1. Null for any other key. */
    function keyValue(e, v, up, down) {
        if (up.includes(e.key)) return clamp01(v + 0.02);
        if (down.includes(e.key)) return clamp01(v - 0.02);
        if (e.key === 'PageUp') return clamp01(v + 0.1);
        if (e.key === 'PageDown') return clamp01(v - 0.1);
        if (e.key === 'Home') return 0;
        if (e.key === 'End') return 1;
        return null;
    }

    /** Vertical pointer drag with capture. fn(null) starts and returns the context, fn(dy, ctx) moves, fn('end') ends. */
    function drag(el, fn) {
        el.addEventListener('pointerdown', (e) => {
            if (e.button !== 0) return;
            e.stopPropagation();
            e.preventDefault();
            el.focus({ preventScroll: true }); // preventDefault() would otherwise keep focus off the control
            el.setPointerCapture(e.pointerId);
            const y0 = e.clientY;
            const ctx = fn(null);
            const move = (ev) => fn(ev.clientY - y0, ctx);
            const up = () => {
                el.removeEventListener('pointermove', move);
                el.removeEventListener('pointerup', up);
                el.removeEventListener('pointercancel', up);
                fn('end', ctx);
            };
            el.addEventListener('pointermove', move);
            el.addEventListener('pointerup', up);
            el.addEventListener('pointercancel', up);
        });
    }

    /** Vertical scale of the tilted plane (projected height / layout height). TILT = 1 / (scale * 0.9). */
    function planeScale() {
        const h = plane.offsetHeight;
        const s = h ? plane.getBoundingClientRect().height / h : 0;
        return Number.isFinite(s) && s > 0.3 ? s : Math.cos((24 * Math.PI) / 180);
    }

    function capControl(cap, get, set) {
        const tip = cap.firstElementChild;
        let hide = 0;
        // The tilt is measured when a drag starts (below), not here: reading layout per cap during render forced a
        // layout after every style write (about 20 forced layouts on first paint).
        let tilt = 1 / (Math.cos((24 * Math.PI) / 180) * 0.9);
        drag(cap, (dy, ctx) => {
            if (dy === null) {
                clearTimeout(hide);
                cap.classList.add('is-touch');
                tip.classList.add('is-show');
                tilt = 1 / (planeScale() * 0.9);
                return get();
            }
            if (dy === 'end') {
                cap.classList.remove('is-touch');
                hide = setTimeout(() => tip.classList.remove('is-show'), 900);
                return undefined;
            }
            set(clamp01(ctx - (dy * tilt) / range));
            return undefined;
        });
        cap.addEventListener('keydown', (e) => {
            const v = keyValue(e, get(), ['ArrowUp'], ['ArrowDown']);
            if (v === null) return;
            e.preventDefault();
            set(v);
        });
    }

    function knobControl(k, px, get, set) {
        drag(k, (dy, ctx) => {
            if (dy === null) return get();
            if (dy === 'end') return undefined;
            set(clamp01(ctx - dy / px));
            return undefined;
        });
        k.addEventListener('keydown', (e) => {
            const v = keyValue(e, get(), ['ArrowUp', 'ArrowRight'], ['ArrowDown', 'ArrowLeft']);
            if (v === null) return;
            e.preventDefault();
            set(v);
        });
    }

    const note = (i) => (i === STREAM ? ' (stream only, not heard in the room)' : '');
    const panText = (v) => (v < 0.47 ? `L${Math.round((0.5 - v) * 200)}` : v > 0.53 ? `R${Math.round((v - 0.5) * 200)}` : 'center');

    function applyAll() {
        model.ch.forEach((_, j) => audio.applyGain(j));
    }

    let onRender = () => {};
    function render() {
        bank.innerHTML = visible()
            .map((i) => stripHtml(i, model))
            .join('');
        bank.querySelectorAll('.cx-cap').forEach((cap) => {
            const i = Number(cap.dataset.i);
            placeCap(i);
            capControl(
                cap,
                () => model.ch[i].f,
                (v) => {
                    model.ch[i].f = v;
                    placeCap(i);
                    markEdited();
                    say(`${CHANNELS[i][0]} fader ${dbOf(v)} dB${note(i)}`);
                },
            );
        });
        bank.querySelectorAll('.cx-knob').forEach((k) => {
            const i = Number(k.dataset.i);
            const key = k.dataset.k;
            const show = () => {
                const v = model.ch[i][key];
                placeKnob(k, v);
                setSlider(k, v, key === 'p' ? panText(v) : `${Math.round(v * 100)}%`);
            };
            show();
            knobControl(
                k,
                GAIN_PX,
                () => model.ch[i][key],
                (v) => {
                    model.ch[i][key] = v;
                    show();
                    audio.applyGain(i);
                    markEdited();
                    say(key === 'p' ? `${CHANNELS[i][0]} pan ${panText(v)}${note(i)}` : `${CHANNELS[i][0]} gain ${Math.round(v * 100)}%${note(i)}`);
                },
            );
        });
        bank.querySelectorAll('.cx-key').forEach((b) =>
            b.addEventListener('click', (e) => {
                e.stopPropagation();
                vibrate();
                const i = Number(b.dataset.i);
                const isMute = b.classList.contains('cx-mute');
                const c = model.ch[i];
                if (isMute) c.mute = !c.mute;
                else c.solo = !c.solo;
                const on = isMute ? c.mute : c.solo;
                b.classList.toggle('is-on', on);
                b.setAttribute('aria-pressed', String(on));
                applyAll();
                markEdited();
                say(`${CHANNELS[i][0]} ${isMute ? (c.mute ? 'muted' : 'unmuted') : c.solo ? 'soloed: only soloed channels play' : 'solo off'}${note(i)}`);
            }),
        );
        bank.querySelectorAll('.cx-lcd').forEach((l) =>
            l.addEventListener('click', (e) => {
                e.stopPropagation();
                vibrate();
                select(Number(l.dataset.i));
                openCard();
            }),
        );
        onRender();
    }

    function select(i) {
        model.sel = i;
        bank.querySelectorAll('.cx-lcd').forEach((x) => x.classList.toggle('is-sel', Number(x.dataset.i) === i));
    }

    /* Master */
    root.querySelector('[data-cx-master]').innerHTML = MASTER_HTML;
    capControl(
        capm(),
        () => model.master.f,
        (v) => {
            model.master.f = v;
            placeMaster();
            say(`MAIN ${dbOf(v)} dB`);
        },
    );
    const mmute = root.querySelector('.cx-mmute');
    mmute.addEventListener('click', (e) => {
        e.stopPropagation();
        vibrate();
        model.master.mute = !model.master.mute;
        mmute.classList.toggle('is-on', model.master.mute);
        mmute.setAttribute('aria-pressed', String(model.master.mute));
        placeMaster();
        say(model.master.mute ? 'MAIN muted: everything is silent' : 'MAIN unmuted');
    });

    /* Layers: the pill and a horizontal swipe on the plane. */
    const layerButtons = [...root.querySelectorAll('[data-cx-layer]')];
    function setLayer(l) {
        if (l === layer || wide.matches) return;
        const dir = l > layer ? 1 : -1;
        layer = l;
        layerButtons.forEach((b) => {
            const on = Number(b.dataset.cxLayer) === l;
            b.classList.toggle('is-on', on);
            b.setAttribute('aria-pressed', String(on));
        });
        say(`Layer ${l ? '9–16' : '1–8'}`);
        if (reduced) {
            render();
            return;
        }
        bank.style.transform = `translateX(${dir * -40}px)`;
        bank.style.opacity = '0';
        setTimeout(() => {
            render();
            bank.style.transition = 'none';
            bank.style.transform = `translateX(${dir * 40}px)`;
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    bank.style.transition = '';
                    bank.style.transform = '';
                    bank.style.opacity = '';
                });
            });
        }, 160);
    }
    layerButtons.forEach((b) =>
        b.addEventListener('click', () => {
            vibrate();
            setLayer(Number(b.dataset.cxLayer));
        }),
    );
    let sx = null;
    plane.addEventListener('pointerdown', (e) => {
        sx = e.clientX;
    });
    const resetSwipe = () => {
        sx = null;
    };
    plane.addEventListener('pointercancel', resetSwipe);
    plane.addEventListener('pointerleave', resetSwipe);
    plane.addEventListener('pointerup', (e) => {
        if (sx === null) return;
        const dx = e.clientX - sx;
        sx = null;
        if (Math.abs(dx) > 40) {
            vibrate();
            setLayer(dx < 0 ? 1 : 0);
        }
    });

    /* Scenes */
    const sceneButtons = [...root.querySelectorAll('[data-cx-scene]')];
    const readout = $('[data-cx-readout]');
    let sceneFrame = 0;
    function applyScene(name) {
        const sc = SCENES[name];
        if (!sc) return;
        model.scene = name;
        model.edited = false;
        vibrate();
        sceneButtons.forEach((b) => {
            const on = b.dataset.cxScene === name;
            b.classList.toggle('is-on', on);
            b.classList.remove('is-edited');
            b.setAttribute('aria-pressed', String(on));
        });
        readout.textContent = `SCENE ${pad(Object.keys(SCENES).indexOf(name))} · ${name}`;
        say(`Scene recalled: ${name}`);
        model.ch.forEach((c, i) => {
            c.mute = sc.m.includes(i);
            c.solo = false;
        });
        bank.querySelectorAll('.cx-mute').forEach((b) => {
            const on = model.ch[Number(b.dataset.i)].mute;
            b.classList.toggle('is-on', on);
            b.setAttribute('aria-pressed', String(on));
        });
        bank.querySelectorAll('.cx-solo').forEach((b) => {
            b.classList.remove('is-on');
            b.setAttribute('aria-pressed', 'false');
        });
        cancelAnimationFrame(sceneFrame);
        const from = model.ch.map((c) => c.f);
        if (reduced) {
            model.ch.forEach((c, i) => {
                c.f = sc.f[i];
                placeCap(i);
            });
            return;
        }
        const t0 = performance.now();
        const step = (now) => {
            // The rAF timestamp can come before t0: clamp, or the fader would jump far out of range.
            const k = Math.min(1, Math.max(0, (now - t0) / 800));
            const e = k < 0.5 ? 2 * k * k : 1 - (-2 * k + 2) ** 2 / 2;
            model.ch.forEach((c, i) => {
                c.f = from[i] + (sc.f[i] - from[i]) * e;
                placeCap(i);
            });
            if (k < 1) sceneFrame = requestAnimationFrame(step);
            else model.easing = false;
        };
        model.easing = true;
        sceneFrame = requestAnimationFrame(step);
    }
    sceneButtons.forEach((b) =>
        b.addEventListener('click', (e) => {
            e.stopPropagation();
            applyScene(b.dataset.cxScene);
        }),
    );

    /* EQ card */
    const eqKnobs = [...card.querySelectorAll('[data-cx-band]')];
    const curve = card.querySelector('[data-cx-eq-line]');
    const area = card.querySelector('[data-cx-eq-area]');
    const link = card.querySelector('[data-cx-learn]');
    function drawEQ() {
        const e = model.ch[model.sel].eq.map((v) => (v - 0.5) * 2);
        let d = '';
        for (let x = 0; x <= 120; x += 2) {
            const u = x / 120;
            const lo = 1 / (1 + Math.exp((u - 0.28) * 18));
            const hi = 1 / (1 + Math.exp(-(u - 0.72) * 18));
            const mid = Math.exp(-(((u - 0.5) / 0.14) ** 2));
            const y = 25 - (e[0] * lo + e[1] * mid + e[2] * hi) * 18;
            d += `${x ? 'L' : 'M'}${x},${y.toFixed(1)} `;
        }
        curve.setAttribute('d', d);
        area.setAttribute('d', `${d}L120,25 L0,25 Z`);
    }
    const bandText = (b) => {
        const db = (model.ch[model.sel].eq[b] - 0.5) * 30;
        return `${db > 0 ? '+' : ''}${db.toFixed(1)} dB`;
    };
    function showBands() {
        eqKnobs.forEach((k) => {
            const b = Number(k.dataset.cxBand);
            placeKnob(k, model.ch[model.sel].eq[b]);
            setSlider(k, model.ch[model.sel].eq[b], bandText(b));
        });
    }
    function openCard() {
        const i = model.sel;
        const [name, title, desc, role] = CHANNELS[i];
        $('[data-cx-card-ch]').textContent = `CH ${pad(i)} · ${name}`;
        $('[data-cx-card-title]').textContent = title;
        $('[data-cx-card-desc]').textContent = desc;
        link.dataset.role = role;
        const eqOk = i !== STREAM;
        card.querySelector('[data-cx-eq]').hidden = !eqOk;
        showBands();
        drawEQ();
        card.hidden = false;
        card.querySelector('[data-cx-card-close]').focus({ preventScroll: true });
        requestAnimationFrame(() => card.classList.add('is-show'));
        say(`${name}: ${title}. ${desc}`);
    }
    function closeCard() {
        card.classList.remove('is-show');
        card.hidden = true;
    }
    $('[data-cx-card-close]').addEventListener('click', (e) => {
        e.stopPropagation();
        closeCard();
        q('.cx-lcd', model.sel)?.focus();
    });
    card.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeCard();
            q('.cx-lcd', model.sel)?.focus();
        }
    });
    eqKnobs.forEach((k) => {
        const b = Number(k.dataset.cxBand);
        knobControl(
            k,
            EQ_PX,
            () => model.ch[model.sel].eq[b],
            (v) => {
                model.ch[model.sel].eq[b] = v;
                placeKnob(k, v);
                setSlider(k, v, bandText(b));
                drawEQ();
                audio.applyEQ(model.sel);
                markEdited();
                say(`${CHANNELS[model.sel][0]} ${BANDS[b]} ${bandText(b)}`);
            },
        );
    });
    // LEARN THIS ROLE: the join section opens its form on this role (join:open, listened to by the join scope).
    link.addEventListener('click', () => {
        window.dispatchEvent(new CustomEvent('join:open', { detail: { role: link.dataset.role || 'sound' } }));
    });

    /* Fit to height: tall phones get longer faders, short phones still show every control. */
    const stage = root;
    const setSlot = (slotH) => {
        root.style.setProperty('--slotH', `${slotH}px`);
        root.style.setProperty('--planeH', `${86 + 150 + slotH + 30}px`);
        range = slotH - 32;
    };
    /* Fit: start from the height formula, then shrink in 6px steps until every fader slot ends 40px above the stage
       bottom (the fade) and the MAIN slot's right edge + 12px is inside the stage. The tilt projects differently per
       width, so the measurement is the only reliable check. Desktop allows taller faders (480px).
       A generator: it pauses after each layout read, so the first fit can spread its probes over several tasks. */
    function* fitSteps() {
        const sh = stage.clientHeight;
        if (!sh) return;
        const min = wide.matches ? 96 : 64;
        const max = wide.matches ? 480 : 250;
        let slotH = Math.round(Math.min(max, Math.max(min, (sh - 24) / 0.9 - 236)));
        setSlot(slotH);
        const sr = stage.getBoundingClientRect();
        yield;
        const slots = [...root.querySelectorAll('.cx-slot')];
        const main = root.querySelector('.cx-capm')?.closest('.cx-slot');
        const fits = () => {
            const bottomOk = slots.every((s) => s.getBoundingClientRect().bottom <= sr.bottom - 40);
            // MAIN-inside-stage rule is for phones and tablets (§9a); from lg the console is full-bleed and fades off
            // the right edge, and a shorter slot cannot pull MAIN in anyway, so it would only shrink every fader.
            const mainOk = wide.matches || !main || main.getBoundingClientRect().right + 12 <= sr.right;
            return bottomOk && mainOk;
        };
        // Steps of 6px down from the estimate to min. Each probe writes a size and reads layout, so the steps are
        // bisected (the fit is monotone: a shorter slot never pushes a fader lower) instead of walked one by one.
        const base = slotH;
        const steps = Math.max(0, Math.ceil((base - min) / 6));
        const at = (k) => (k >= steps ? min : Math.max(min, base - 6 * k));
        let lo = 0;
        let hi = steps;
        while (lo < hi) {
            const mid = (lo + hi) >> 1;
            setSlot(at(mid));
            if (fits()) hi = mid;
            else lo = mid + 1;
            yield;
        }
        slotH = at(lo);
        setSlot(slotH);
        model.ch.forEach((_, i) => placeCap(i));
        placeMaster();
    }

    // Each fit gets a number, so a newer fit (resize, breakpoint) stops an older stepped one that is still running.
    let fitRun = 0;
    function fit() {
        fitRun++;
        bank.style.visibility = '';
        for (const step of fitSteps()) void step;
    }

    /** The first fit: the same probes, one per task, with the strips hidden until their final size is set.
     *  A newer fit takes over from it; if it has not finished in FIT_STEPS_MAX_MS, one plain fit finishes the job. */
    const FIT_STEPS_MAX_MS = 600;
    async function fitInSteps() {
        const run = ++fitRun;
        bank.style.visibility = 'hidden';
        const guard = setTimeout(() => {
            if (run === fitRun) fit();
        }, FIT_STEPS_MAX_MS);
        try {
            await yieldToMain();
            if (run !== fitRun) return;
            for (const step of fitSteps()) {
                void step;
                await yieldToMain();
                if (run !== fitRun) return;
            }
        } finally {
            clearTimeout(guard);
            // Never leave the strips hidden, also when a probe throws.
            if (run === fitRun) bank.style.visibility = '';
        }
    }

    wide.addEventListener('change', () => {
        layer = 0;
        render();
        fit();
    });

    render();
    fitInSteps().catch((error) => {
        console.error(error);
        fit();
    });
    // The observer's first callback reports the size fit() just used: skip it, and only refit on a real size change.
    let fitKey = `${stage.clientWidth}x${stage.clientHeight}`;
    const ro = new ResizeObserver(() => {
        const key = `${stage.clientWidth}x${stage.clientHeight}`;
        if (key === fitKey) return;
        fitKey = key;
        fit();
    });
    ro.observe(stage);

    return {
        say,
        applyScene,
        placeCap,
        placeMaster,
        render,
        fit,
        wide,
        closeCard,
        /** Called after every bank render (layer switch, breakpoint): meters.js rebuilds its node cache. */
        onRender(fn) {
            onRender = fn;
            fn();
        },
    };
}
