/**
 * Hero CSS console driver (spec: brain/Features/hero-css-console.md, markup: home/partials/hero-console.blade.php).
 *
 * The console is complete without this file (static meter levels and fader positions come from the server). Here:
 * - Meters (transforms on the bar layers and the lit glow) update about 12 times a second. Attack is instant, release falls a little each update.
 * - Faders (a transform on the cap) are written about 20 times a second: the PASTOR fader rides up and down, the others
 *   drift gently. Only channels that are visible at the current breakpoint are animated (hidden ones measure 0).
 *   The PLAYBK channel is muted, so its meter stays at 0.
 * - Everything pauses when the hero is off-screen, the tab is hidden, or the live 3D desk covers the console (.is-3d).
 *   The CSS camera drift pauses too (data-paused).
 * - Story (desktop scroll story, hero.js): when story.on, the scene values drive the console. power dims the whole
 *   console (--cp, 0 dark to 1 lit), pastor lifts the PASTOR fader from the bottom to its working position, mix raises
 *   the other meters from silence, room (--cr) brightens the scene screen. The values are written every frame while
 *   the story is on (a CSS variable write, cheap).
 * - Reduced motion: nothing runs. The preference is watched: switching it on stops the loop at once, switching it off
 *   starts it again.
 * - Channel cards (initChannelCards): each strip is a button. Hover or focus shows the card; a tap or click pins it
 *   (a second tap closes it). Esc, an outside tap or a scroll away closes it. The card is a popover (top layer), so it
 *   sits above the hero copy. LEARN THIS ROLE dispatches join:open with the role.
 */
const METER_MS = 80; // about 12 updates a second
const FADER_MS = 50; // about 20 writes a second
const CAP_PX = 34; // fader cap height (app.css .hc-cap)
const CARD_TOP = 76; // the card's top edge, px below the console's top edge (under the scene screen)

export function initHeroConsole(hero, story = null) {
    const root = hero.querySelector('[data-hero-console]');
    if (!root) return () => {};
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

    const channels = Array.from(root.querySelectorAll('[data-ch]')).map((el, i) => {
        const cap = el.querySelector('[data-cap]');
        return {
            el,
            i,
            pastor: el.hasAttribute('data-pastor'),
            muted: el.hasAttribute('data-muted'),
            lvl: el.querySelector('.hc-lvl'),
            grad: el.querySelector('.hc-grad'),
            glow: el.querySelector('.hc-glow'),
            shown: -1,
            cap,
            slot: cap?.parentElement ?? null,
            base: 0.4 + (((i + 2) * 53) % 150) / 150 * 0.45, // the cap's resting position (0 top, 1 bottom)
            level: 0,
            track: 0,
        };
    });
    // The script positions the caps with a transform from the top of the slot (the server used top: calc(--f)).
    // Slot height minus the cap, per channel. Hidden channels (other breakpoints) measure 0 and are skipped. A paused
    // console keeps its caps where they were, scaled to the new height.
    const place = (c, pos) => c.cap && (c.cap.style.transform = `translateY(${(pos * c.track).toFixed(1)}px)`);
    let active = []; // the channels that are visible at this breakpoint
    const measure = () => {
        channels.forEach((c) => {
            c.track = Math.max(0, (c.slot?.clientHeight ?? 0) - CAP_PX);
        });
        active = channels.filter((c) => c.track > 0);
        active.forEach((c) => place(c, c.pos));
    };
    // Caps are positioned here, before the first frame, from the same resting values the server used (no jump).
    channels.forEach((c) => {
        c.pos = c.pastor ? 0.22 : c.base;
        if (c.cap) c.cap.style.top = '0';
    });
    const resize = new ResizeObserver(measure);
    resize.observe(root);
    measure();

    let t = 0;
    let lastMeter = 0;
    let lastFader = 0;
    let frame = 0;
    let onScreen = true;
    let started = false; // the loop (and the CSS camera drift) wait for load and an idle moment, so the first paint is not shared with it

    const run = () => started && onScreen && !document.hidden && !reduced.matches && !hero.classList.contains('is-3d');

    // Story values -> CSS variables, only when they change (scene 1 dims and lights the console, scene 4 brightens the screen).
    let lastCp = '';
    let lastCr = '';
    const applyStory = () => {
        const on = Boolean(story?.on);
        const cp = on ? story.power.toFixed(3) : '1';
        const cr = on ? story.room.toFixed(3) : '0';
        if (cp !== lastCp) root.style.setProperty('--cp', (lastCp = cp));
        if (cr !== lastCr) root.style.setProperty('--cr', (lastCr = cr));
    };

    const step = (now) => {
        frame = 0;
        if (!run()) return;
        applyStory();
        t += 0.03;
        const faders = now - lastFader > FADER_MS;
        const meters = now - lastMeter > METER_MS;
        if (!faders && !meters) {
            frame = requestAnimationFrame(step);
            return;
        }
        if (faders) lastFader = now;
        if (meters) lastMeter = now;

        const on = Boolean(story?.on);
        for (const c of active) {
            // In the story PASTOR's fader starts low (scene 1) and rises to its working position (scene 2); its wobble grows with it.
            const lift = on ? 0.8 + 0.2 * story.pastor : 1; // at rest PASTOR is already mostly up (desktop looks lit on load)
            const pos = (c.pos = c.pastor ? 0.78 - (0.78 - 0.22) * lift + Math.sin(t * 0.7) * 0.17 * lift : c.base + Math.sin(t * 0.25 + c.i) * 0.02);
            if (faders) place(c, pos);
            if (!meters) continue;
            // Louder when the fader is up (small pos), PASTOR the loudest. Muted channels stay at 0.
            let target = c.muted ? 0 : (c.pastor ? 0.4 : 0.24) + (1 - pos) * 0.15 + Math.abs(Math.sin(t * 3 + c.i * 1.7)) * (c.pastor ? 0.3 : 0.2) + Math.random() * 0.05;
            // Story: the console is dark and quiet in scene 1, PASTOR speaks in scene 2, the others join in scene 3, full level in scene 4.
            if (on) target *= c.pastor ? 0.8 + 0.2 * story.pastor : (0.75 + 0.25 * story.mix) * (0.85 + 0.15 * story.room);
            c.level = Math.max(Math.min(target, 1), c.level - 0.07);
            // Direct transforms on the bar layers and the lit glow (what --lv resolves to in app.css). Quantised, so a bar
            // that has not moved a visible step is not written again.
            const lv = Math.round(c.level * 40) / 40;
            if (lv !== c.shown) {
                c.shown = lv;
                const down = `translateY(${((1 - lv) * 100).toFixed(1)}%)`;
                c.lvl.style.transform = down;
                c.glow.style.transform = down;
                c.grad.style.transform = `translateY(${((lv - 1) * 100).toFixed(1)}%)`;
            }
        }
        frame = requestAnimationFrame(step);
    };

    const update = () => {
        applyStory();
        root.toggleAttribute('data-paused', !run());
        if (run() && !frame) frame = requestAnimationFrame(step);
    };

    const intersection = new IntersectionObserver(([entry]) => {
        onScreen = entry.isIntersecting;
        update();
    });
    intersection.observe(hero);
    // The live desk covers the console: stop while .is-3d is on, start again if the desk goes away.
    const classWatch = new MutationObserver(update);
    classWatch.observe(hero, { attributes: true, attributeFilter: ['class'] });
    document.addEventListener('visibilitychange', update);
    // Reduced motion switched on or off while the page is open: stop or start the loop (caps keep their last position).
    reduced.addEventListener('change', update);
    update(); // not started yet: marks the console paused
    let idle = 0;
    let loadHook = null;
    const begin = () => {
        started = true;
        update();
    };
    const whenIdle = () => {
        if ('requestIdleCallback' in window) idle = requestIdleCallback(begin, { timeout: 2500 });
        else idle = setTimeout(begin, 600);
    };
    if (document.readyState === 'complete') whenIdle();
    else window.addEventListener('load', (loadHook = whenIdle), { once: true });

    const stopCards = initChannelCards(root);

    return () => {
        cancelAnimationFrame(frame);
        frame = 0;
        if (idle) ('cancelIdleCallback' in window ? cancelIdleCallback(idle) : clearTimeout(idle));
        if (loadHook) window.removeEventListener('load', loadHook);
        intersection.disconnect();
        classWatch.disconnect();
        resize.disconnect();
        document.removeEventListener('visibilitychange', update);
        reduced.removeEventListener('change', update);
        stopCards();
        root.setAttribute('data-paused', '');
    };
}

/**
 * Channel cards. Markup: [data-hc-btn] buttons (one per strip, with data-ch-num, data-ch-name, data-ch-line, data-ch-note,
 * data-role) and one [data-hc-card] popover with [data-card-ch], [data-card-line], [data-card-note], [data-card-link].
 * Returns the cleanup function.
 */
function initChannelCards(root) {
    const card = root.querySelector('[data-hc-card]');
    const buttons = Array.from(root.querySelectorAll('[data-hc-btn]'));
    if (!card || buttons.length === 0) return () => {};

    const popover = typeof card.showPopover === 'function';
    if (popover) card.removeAttribute('hidden'); // the popover attribute hides it until showPopover(); no popover support -> the hidden attribute does
    const link = card.querySelector('[data-card-link]');
    let current = null; // the open channel button
    let pinned = false; // opened by a tap or click: stays until Esc, an outside tap, a second tap or a scroll away

    const isShown = () => (popover ? card.matches(':popover-open') : !card.hidden);
    const text = (selector, value) => {
        const el = card.querySelector(selector);
        if (el) el.textContent = value ?? '';
    };
    const fill = (btn) => {
        text('[data-card-ch]', `CH ${btn.dataset.chNum} · ${btn.dataset.chName}`);
        text('[data-card-line]', btn.dataset.chLine);
        text('[data-card-note]', btn.dataset.chNote);
        if (link) link.dataset.role = btn.dataset.role || 'not_sure';
    };
    // Measured after the card is shown, so its width is known. Left: centred on the strip, kept inside the viewport.
    // Top: under the scene screen. The arrow keeps pointing at the strip.
    const place = (btn) => {
        const hero = root.getBoundingClientRect();
        const b = btn.getBoundingClientRect();
        const w = card.offsetWidth;
        const h = card.offsetHeight;
        const cx = b.left + b.width / 2;
        const left = Math.max(8, Math.min(cx - w / 2, window.innerWidth - w - 8));
        const top = Math.max(8, Math.min(hero.top + CARD_TOP, window.innerHeight - h - 8));
        card.style.left = `${Math.round(left)}px`;
        card.style.top = `${Math.round(top)}px`;
        card.style.setProperty('--hc-arrow', `${Math.round(cx - left)}px`);
    };
    const mark = (btn, open) => {
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        btn.parentElement?.classList.toggle('is-open', open);
    };
    const hide = () => {
        if (!current) return;
        mark(current, false);
        current = null;
        pinned = false;
        card.removeAttribute('data-pinned');
        if (popover) {
            if (isShown()) card.hidePopover();
        } else {
            card.hidden = true;
        }
    };
    const show = (btn, pin) => {
        if (current !== btn) {
            if (current) mark(current, false);
            fill(btn);
        }
        current = btn;
        pinned = pin;
        card.toggleAttribute('data-pinned', pin); // pinned: the card takes the pointer (links work); hover preview: it does not
        mark(btn, true);
        if (popover) {
            if (!isShown()) card.showPopover();
        } else {
            card.hidden = false;
        }
        place(btn);
    };

    const bound = buttons.flatMap((btn) => {
        const onEnter = (e) => {
            if (e.pointerType === 'mouse' && !pinned) show(btn, false);
        };
        const onLeave = (e) => {
            if (e.pointerType === 'mouse' && !pinned && current === btn) hide();
        };
        const onFocus = () => {
            if (current !== btn) show(btn, false);
        };
        const onBlur = (e) => {
            if (current === btn && !pinned && !card.contains(e.relatedTarget)) hide();
        };
        const onClick = () => {
            if (current === btn && pinned) hide();
            else show(btn, true);
        };
        const pairs = [
            ['pointerenter', onEnter],
            ['pointerleave', onLeave],
            ['focus', onFocus],
            ['blur', onBlur],
            ['click', onClick],
        ];
        pairs.forEach(([type, fn]) => btn.addEventListener(type, fn));
        return pairs.map(([type, fn]) => [btn, type, fn]);
    });

    // LEARN THIS ROLE: tell the join form which role, then let the link jump to #join (its default action).
    const onLink = () => {
        window.dispatchEvent(new CustomEvent('join:open', { detail: { role: link.dataset.role || 'not_sure' } }));
        hide();
    };
    const onDown = (e) => {
        if (current && !card.contains(e.target) && !e.target.closest?.('[data-hc-btn]')) hide();
    };
    const onKey = (e) => {
        if (e.key !== 'Escape' || !current) return;
        const btn = current;
        const inside = card.contains(document.activeElement);
        hide();
        if (inside) btn.focus();
    };
    const onCardFocusOut = (e) => {
        if (current && !pinned && !card.contains(e.relatedTarget) && !e.relatedTarget?.closest?.('[data-hc-btn]')) hide();
    };
    const onMove = () => {
        if (!current) return;
        const r = current.getBoundingClientRect();
        if (r.bottom < 0 || r.top > window.innerHeight) hide();
        else place(current);
    };

    if (link) link.addEventListener('click', onLink);
    card.addEventListener('focusout', onCardFocusOut);
    document.addEventListener('pointerdown', onDown);
    document.addEventListener('keydown', onKey);
    window.addEventListener('resize', onMove);
    window.addEventListener('scroll', onMove, { passive: true });

    return () => {
        hide();
        bound.forEach(([btn, type, fn]) => btn.removeEventListener(type, fn));
        if (link) link.removeEventListener('click', onLink);
        card.removeEventListener('focusout', onCardFocusOut);
        document.removeEventListener('pointerdown', onDown);
        document.removeEventListener('keydown', onKey);
        window.removeEventListener('resize', onMove);
        window.removeEventListener('scroll', onMove);
    };
}
