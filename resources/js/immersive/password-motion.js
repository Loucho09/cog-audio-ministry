/**
 * Login password motion (components/immersive/password-field, motion on). Styles: "Password motion" in immersive.css.
 * - Typing: the line under the field fills with the password length.
 * - Log in (sign in, and the page after a wrong email or password): see videoMotion below.
 * - Set password (typing, the ticks and the weak-save break): see typedMotion below; a strong save gets the dots
 *   gathering into a spinning ring here until the next page opens.
 * Only decoration: the real input, the form and the submit are untouched. Reduced motion: the line only.
 * Phones: the on-screen keyboard must not hide the line. The page scrolls just enough to show it, and the
 * wrong-password motion waits until the keyboard has settled and the field is in view.
 */
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const DOT_GAP = 11;
const FIRST_DOT = 22; // centre of the first dot: the input's 18px padding plus half a dot
const SVG = 'http://www.w3.org/2000/svg';
const DOT_R = 3.5;
const easeInOut = (p) => 0.5 - Math.cos(Math.PI * Math.min(Math.max(p, 0), 1)) / 2;
const easeOut = (p) => 1 - (1 - Math.min(Math.max(p, 0), 1)) ** 3;
const BELOW = 30; // the line and the falling dots sit up to this far below the field
const SETTLE = 400; // ms with no viewport change before the slide plays

// Bottom of what is actually on screen, above an open keyboard, in page-viewport coordinates.
const screenBottom = () => {
    const vv = window.visualViewport;

    return vv ? vv.offsetTop + vv.height : window.innerHeight;
};

export function initPasswordMotion(field) {
    const input = field.querySelector('input');
    const line = field.querySelector('.imm-pw-line');
    const box = field.querySelector('.imm-pw-dots');
    if (!input || !line || !box) {
        return;
    }

    // How far the line is below the visible area (0 when it shows), and the smallest scroll that shows it.
    const hiddenBy = () => Math.max(0, field.getBoundingClientRect().bottom + BELOW - screenBottom());
    const reveal = () => {
        const by = hiddenBy();
        if (by > 0) {
            window.scrollBy({ top: by + 8, behavior: reduced() ? 'auto' : 'smooth' });
        }
    };

    const fill = () => line.style.setProperty('--pw-fill', String(Math.min(input.value.length / 12, 1)));

    const dots = (count) => {
        const width = field.clientWidth;
        const max = Math.max(1, Math.floor((width - FIRST_DOT - 60) / DOT_GAP));

        return Array.from({ length: Math.min(count, max) }, (_, i) => {
            const dot = document.createElement('span');
            dot.className = 'imm-pw-dot';
            dot.style.left = `${FIRST_DOT + i * DOT_GAP}px`;
            dot.style.setProperty('--i', String(i));
            box.append(dot);

            return dot;
        });
    };

    const reset = () => {
        field.classList.remove('imm-pw-sending', 'imm-pw-failing');
        box.replaceChildren();
        fill();
    };

    input.addEventListener('input', () => {
        field.classList.remove('imm-pw-bad');
        fill();
    });
    fill();

    // Typing on a phone: once the keyboard is up, keep the line visible above it.
    const revealWhileTyping = () => document.activeElement === input && setTimeout(reveal, 300);
    input.addEventListener('focus', revealWhileTyping);
    window.visualViewport?.addEventListener('resize', revealWhileTyping);

    // Back/forward cache: the page comes back as it was left, so drop the ring.
    window.addEventListener('pageshow', (event) => event.persisted && reset());

    // Set password: drawn dots and the string line (typedMotion below).
    const typed = input.hasAttribute('data-level') && !reduced() ? typedMotion(field, input, box) : null;
    // Log in: the throw and the curl into a check (videoMotion below).
    const video = !input.hasAttribute('data-level') && !reduced() ? videoMotion(field, input) : null;

    // Set password: the page marks the strength on the input (data-level 0-3, Alpine). Below 3 the post would fail the
    // same rules on the server, so it stays here: the dots slide off the red line, the field empties, the tip stays.
    // Registered before the sending motion, which skips a prevented submit; submit-guard skips it too.
    if (input.hasAttribute('data-level')) {
        input.form?.addEventListener('submit', (event) => {
            if (input.dataset.level === '3') {
                return;
            }
            event.preventDefault();
            const count = input.value.length;
            const scroll = input.scrollLeft;
            input.dispatchEvent(new CustomEvent('pw-weak'));
            input.value = '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
            field.classList.add('imm-pw-bad');
            input.focus();
            if (!reduced()) {
                playWhenSeen(hiddenBy, reveal, () => typed.breakOff(count, scroll));
            }
        });
    }

    input.form?.addEventListener('submit', (event) => {
        // After the other submit handlers: a blocked (double) submit or an empty field gets no motion.
        setTimeout(() => {
            // login-confirm.js cancels the native post to send it itself; that one still gets the motion.
            const sentByScript = input.form.hasAttribute('data-login-sending');
            if ((event.defaultPrevented && !sentByScript) || reduced() || input.value === '') {
                return;
            }
            reset();
            if (video) {
                video.send();

                return;
            }
            const middle = field.clientWidth / 2;
            dots(input.value.length).forEach((dot) => {
                dot.style.setProperty('--tx', `${middle - parseFloat(dot.style.left)}px`);
            });
            const ring = document.createElement('span');
            ring.className = 'imm-pw-ring';
            box.append(ring);
            field.classList.add('imm-pw-sending');
        }, 0);
    });

    if (field.hasAttribute('data-pw-failed')) {
        field.classList.add('imm-pw-bad');
        if (reduced()) {
            return;
        }
        // Skipped if they already started typing the password again.
        playWhenSeen(hiddenBy, reveal, () => input.value === '' && (typed ? typed.breakOff(10, 0) : video.throwOff(10)));
    }
}

// Set password (data-level fields), after the reference video. The browser's own dots are hidden and drawn ones sit
// exactly where they were (the caret and selection stay right); a new dot pops in and the dots before it ripple.
// Under the field, 12 ticks light up one per character (red while weak, blue when strong). Weak save (breakOff): the
// ticks join into a red string held at its left end; its right end drops, the dots fall out of the field one by one,
// land on the string and slide down it under gravity, pressing small dips, then fall off the end and fade. The string
// never goes below its area, which ends 4px above the text under the field.
// Showing the password, or reduced motion, leaves the browser's own text and line.
function typedMotion(field, input, box) {
    field.classList.add('imm-pw-own');
    const layer = document.createElement('span');
    layer.className = 'imm-pw-typed';
    layer.setAttribute('aria-hidden', 'true');
    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('class', 'imm-pw-curve');
    svg.setAttribute('aria-hidden', 'true');
    const path = document.createElementNS(SVG, 'path');
    svg.append(path);
    // 12 ticks under the field, like a level meter: one lights per character.
    const meter = document.createElementNS(SVG, 'svg');
    meter.setAttribute('class', 'imm-pw-ticks');
    meter.setAttribute('aria-hidden', 'true');
    const ticks = Array.from({ length: 12 }, () => meter.appendChild(document.createElementNS(SVG, 'path')));
    field.append(meter, svg, layer);

    // Width of one browser password dot in this input (it differs between browsers and fonts).
    const probe = document.createElement('input');
    probe.type = 'password';
    probe.className = input.className;
    probe.tabIndex = -1;
    probe.setAttribute('aria-hidden', 'true');
    probe.style.cssText = 'position:absolute;visibility:hidden;width:0;min-height:0;padding:0;border:0;pointer-events:none';
    field.append(probe);
    probe.value = 'x'.repeat(20);
    const w20 = probe.scrollWidth;
    probe.value = 'x'.repeat(40);
    const gap = (probe.scrollWidth - w20) / 20 || 9;
    probe.remove();
    const PAD = 19; // the input's left padding plus its border
    const slotX = (i, scroll) => PAD + (i + 0.5) * gap - scroll;

    const place = () => {
        [...layer.children].forEach((slot, i) => {
            slot.style.left = `${(slotX(i, input.scrollLeft) - PAD).toFixed(1)}px`;
        });
    };

    // The string's area: from the field's bottom edge down to 4px above the first text under the field.
    const area = () => {
        let next = field.nextElementSibling;
        while (next && next.getBoundingClientRect().height === 0) {
            next = next.nextElementSibling;
        }
        const width = field.clientWidth;
        const height = field.clientHeight;
        const top = height + 5; // the ticks' line
        const textTop = next ? next.getBoundingClientRect().top - field.getBoundingClientRect().top : height + 24;

        return { width, height, top, floor: Math.max(top, textTop - 4), x0: 18, x1: width - 18 };
    };

    const COUNT = 36;
    const pts = Array.from({ length: COUNT }, () => ({ y: -1, v: 0 }));
    const xAt = (g, k) => g.x0 + ((g.x1 - g.x0) * k) / (COUNT - 1);
    const ropeY = (g, x) => {
        const k = Math.min(Math.max(((x - g.x0) / (g.x1 - g.x0)) * (COUNT - 1), 0), COUNT - 1.001);
        const i = Math.floor(k);

        return pts[i].y + (pts[i + 1].y - pts[i].y) * (k - i);
    };

    let brk = null; // the weak-save break while it plays
    let frame = 0;
    let last = 0;
    let shown = 0;

    const drawTicks = () => {
        const g = area();
        const step = (g.x1 - g.x0) / ticks.length;
        meter.setAttribute('width', String(g.width));
        meter.setAttribute('height', String(g.top + 2));
        ticks.forEach((tick, i) => {
            const x = g.x0 + step * (i + 0.5);
            tick.setAttribute('d', `M${(x - step * 0.32).toFixed(1)} ${g.top}H${(x + step * 0.32).toFixed(1)}`);
            tick.classList.toggle('imm-pw-lit', i < input.value.length);
        });
    };

    // One 8ms step of the string and the dots.
    const step = (g) => {
        const end = pts[COUNT - 1];
        pts[0].y = g.top;
        if (brk) {
            // The right end drops, swings a little, and comes back up once the dots have left.
            end.v = (end.v + ((brk.out ? g.top : g.floor) - end.y) * 0.012) * 0.93;
            end.y = Math.min(Math.max(end.y + end.v, g.top), g.floor);
        } else {
            end.y = g.top;
            end.v = 0;
        }
        const drop = end.y - g.top;
        let moving = Math.abs(end.v);
        for (let k = 1; k < COUNT - 1; k += 1) {
            const p = pts[k];
            const u = k / (COUNT - 1);
            const x = xAt(g, k);
            let goal = g.top + drop * u + drop * 0.12 * Math.sin(Math.PI * u); // a slight belly, still downhill all the way
            brk?.beads.forEach((b) => {
                if (b.phase === 'ride') {
                    goal += 1.4 * Math.exp(-(((b.x - x) / 8) ** 2)); // each dot presses a small dip
                }
            });
            const neighbours = (pts[k - 1].y + pts[k + 1].y) / 2;
            p.v = (p.v + (goal - p.y) * 0.035 + (neighbours - p.y) * 0.2) * 0.87;
            p.y = Math.min(Math.max(p.y + p.v, g.top - 3), g.floor);
            moving = Math.max(moving, Math.abs(p.v), Math.abs(goal - p.y));
        }
        if (!brk) {
            return moving;
        }

        brk.t += 8;
        let ahead = null;
        let alive = 0;
        brk.beads.forEach((b) => {
            // Front dot (rightmost) first; the ones behind can never pass it.
            if (b.phase === 'wait' && brk.t >= b.at) {
                b.phase = 'fall';
            }
            if (b.phase === 'fall') {
                b.vy += 0.055;
                b.x += 0.15;
                b.y += b.vy;
                const land = ropeY(g, b.x) - DOT_R - 1;
                if (b.y >= land) {
                    b.y = land;
                    b.phase = 'ride';
                    b.vx = 0.25;
                }
            } else if (b.phase === 'ride') {
                const slope = (ropeY(g, b.x + 3) - ropeY(g, b.x - 3)) / 6;
                b.vx = Math.min(Math.max(b.vx + 1.1 * slope - 0.003 * b.vx, 0.4), 2.1);
                b.x += b.vx;
                if (ahead && ahead.phase === 'ride' && b.x > ahead.x - 10) {
                    b.x = ahead.x - 10;
                    b.vx = Math.min(b.vx, ahead.vx);
                }
                b.y = ropeY(g, b.x) - DOT_R - 1;
                if (b.x >= g.x1 - 4) {
                    b.phase = 'off';
                    b.vy = 0;
                }
            } else if (b.phase === 'off') {
                b.vy += 0.04;
                b.x += b.vx;
                b.y = Math.min(b.y + b.vy, g.floor - DOT_R);
                b.op = Math.max(b.op - 0.011, 0);
            }
            if (b.op > 0) {
                alive += 1;
            }
            ahead = b;
        });
        if (!alive) {
            brk.out = true;
        }

        return 1;
    };

    const draw = (g) => {
        svg.setAttribute('width', String(g.width));
        svg.setAttribute('height', String(g.floor + 4));
        let d = `M${g.x0} ${pts[0].y.toFixed(2)}`;
        for (let k = 1; k < COUNT - 1; k += 1) {
            const xm = (xAt(g, k) + xAt(g, k + 1)) / 2;
            const ym = (pts[k].y + pts[k + 1].y) / 2;
            d += ` Q${xAt(g, k).toFixed(1)} ${pts[k].y.toFixed(2)} ${xm.toFixed(1)} ${ym.toFixed(2)}`;
        }
        path.setAttribute('d', `${d} L${g.x1} ${pts[COUNT - 1].y.toFixed(2)}`);
        brk?.beads.forEach((b) => {
            b.el.style.opacity = String(b.op);
            b.el.style.transform = `translate(${(b.x - DOT_R).toFixed(1)}px, ${(b.y - DOT_R).toFixed(1)}px)`;
        });
    };

    const stopBreak = () => {
        brk?.beads.forEach((b) => b.el.remove());
        brk = null;
        field.classList.remove('imm-pw-failing');
    };

    const tick = (now) => {
        const g = area();
        if (pts[0].y < 0) {
            pts.forEach((p) => (p.y = g.top));
        }
        let carry = Math.min(now - (last || now), 50);
        last = now;
        let moving = 1;
        for (; carry >= 8; carry -= 8) {
            moving = step(g); // fixed 8ms steps: the same motion at 60 or 120 Hz
        }
        if (brk && brk.out && Math.abs(pts[COUNT - 1].y - g.top) < 0.3 && Math.abs(pts[COUNT - 1].v) < 0.05) {
            stopBreak();
        }
        draw(g);
        if (!brk && moving < 0.01) {
            frame = 0;
            last = 0;

            return;
        }
        frame = requestAnimationFrame(tick);
    };
    const go = () => {
        frame ||= requestAnimationFrame(tick);
    };

    const render = () => {
        const n = input.value.length;
        const typedOne = n === shown + 1 && input.selectionStart === n;
        if (brk && n > 0) {
            stopBreak(); // typing again ends the break at once
        }
        while (layer.children.length > n) {
            layer.lastChild.remove();
        }
        while (layer.children.length < n) {
            const slot = document.createElement('span');
            slot.className = 'imm-pw-slot';
            layer.append(slot);
        }
        if (typedOne) {
            const slots = [...layer.children];
            slots.forEach((slot, i) => {
                slot.classList.remove('imm-pw-new', 'imm-pw-ripple');
                void slot.offsetWidth; // restart the animation
                slot.style.setProperty('--d', String(n - 1 - i));
                slot.classList.add(i === n - 1 ? 'imm-pw-new' : 'imm-pw-ripple');
            });
        }
        shown = n;
        place();
        drawTicks();
    };

    input.addEventListener('input', render);
    ['scroll', 'keyup', 'click', 'focus', 'select'].forEach((type) => input.addEventListener(type, place));
    window.addEventListener('resize', () => {
        place();
        drawTicks();
        go();
    });
    layer.addEventListener('animationend', (event) => event.target.classList.remove('imm-pw-new', 'imm-pw-ripple'));
    render();

    return {
        // count dots were typed, the input scrolled by scroll; the field is already empty.
        breakOff(count, scroll) {
            stopBreak();
            const g = area();
            const xs = Array.from({ length: count }, (_, i) => slotX(i, scroll)).filter((x) => x > PAD && x < g.width - 54);
            const beads = xs.reverse().map((x, order) => {
                const el = document.createElement('span');
                el.className = 'imm-pw-dot';
                box.append(el);

                return { el, x, y: g.height / 2, vx: 0, vy: 0, op: 1, phase: 'wait', at: 60 + order * 75 };
            });
            brk = { t: 0, out: false, beads };
            field.classList.add('imm-pw-failing');
            go();
        },
    };
}

// Login, after the second reference video. Wrong password (the page comes back with data-pw-failed): the line under
// the field sags into a V, the dots drop on and slide into the bottom, then it snaps back up and throws them off the
// page (throwOff). Sign in: the form fades and the dots land on a wide smile that curls into a circle and spin in it
// (send) until login-confirm.js reports the server accepted the password (a pw-saved event): then they become a check
// mark and the circle grows over the page before the next page opens.
function videoMotion(field, input) {
    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('class', 'imm-pw-curve');
    svg.setAttribute('aria-hidden', 'true');
    const path = document.createElementNS(SVG, 'path');
    svg.append(path);
    field.append(svg);

    // Width of one browser password dot in this input (it differs between browsers and fonts).
    const probe = document.createElement('input');
    probe.type = 'password';
    probe.className = input.className;
    probe.tabIndex = -1;
    probe.setAttribute('aria-hidden', 'true');
    probe.style.cssText = 'position:absolute;visibility:hidden;width:0;min-height:0;padding:0;border:0;pointer-events:none';
    field.append(probe);
    probe.value = 'x'.repeat(20);
    const w20 = probe.scrollWidth;
    probe.value = 'x'.repeat(40);
    const gap = (probe.scrollWidth - w20) / 20 || 9;
    probe.remove();
    const PAD = 19; // the input's left padding plus its border
    const slotX = (i, scroll) => PAD + (i + 0.5) * gap - scroll;

    // The string's area: from the field's bottom edge down to 4px above the first text under the field.
    const area = () => {
        let next = field.nextElementSibling;
        while (next && next.getBoundingClientRect().height === 0) {
            next = next.nextElementSibling;
        }
        const width = field.clientWidth;
        const height = field.clientHeight;
        const top = height - 1.5; // the line is the field's bottom edge (login card, immersive.css)
        const rect = field.getBoundingClientRect();
        const textTop = next ? next.getBoundingClientRect().top - rect.top : height + 24;

        return { width, height, top, floor: Math.max(top, textTop - 4), x0: 0, x1: width, screenLeft: rect.left, screenTop: rect.top };
    };

    const COUNT = 36;
    const pts = Array.from({ length: COUNT }, () => ({ y: -1, v: 0 }));
    const xAt = (g, k) => g.x0 + ((g.x1 - g.x0) * k) / (COUNT - 1);
    const ropeY = (g, x) => {
        const k = Math.min(Math.max(((x - g.x0) / (g.x1 - g.x0)) * (COUNT - 1), 0), COUNT - 1.001);
        const i = Math.floor(k);

        return pts[i].y + (pts[i + 1].y - pts[i].y) * (k - i);
    };

    let brk = null; // the wrong-password throw while it plays
    let frame = 0;
    let last = 0;

    // One 8ms step of the string and the dots. The throw, like a trampoline: both ends stay put, the
    // middle sags into a V, the dots drop on and slide into the bottom, then the string snaps back up and throws them
    // off the page. The V's bottom stops at floor, above the text under the field.
    const step = (g) => {
        const thrown = brk?.thrown;
        if (brk && !thrown) {
            brk.sag = Math.min(brk.sag + 0.012, 1);
        }
        const depth = (g.floor - g.top) * (brk && !thrown ? 1 - (1 - brk.sag) ** 3 : 0);
        pts[0].y = g.top;
        pts[COUNT - 1].y = g.top;
        let moving = 0;
        for (let k = 1; k < COUNT - 1; k += 1) {
            const p = pts[k];
            const x = xAt(g, k);
            let goal = g.top + depth * (1 - Math.abs((2 * k) / (COUNT - 1) - 1));
            brk?.beads.forEach((b) => {
                if (b.phase === 'ride') {
                    goal += 1.4 * Math.exp(-(((b.x - x) / 8) ** 2)); // each dot presses a small dip
                }
            });
            const neighbours = (pts[k - 1].y + pts[k + 1].y) / 2;
            // Thrown: a stiffer, looser spring for a moment, so the string shoots past its line and settles.
            const snap = thrown && brk.t - brk.thrownAt < 500;
            p.v = snap
                ? (p.v + (goal - p.y) * 0.06 + (neighbours - p.y) * 0.2) * 0.93
                : (p.v + (goal - p.y) * 0.035 + (neighbours - p.y) * 0.2) * 0.87;
            p.y = Math.min(Math.max(p.y + p.v, g.top - 12), g.floor);
            moving = Math.max(moving, Math.abs(p.v), Math.abs(goal - p.y));
        }
        if (!brk) {
            return moving;
        }

        brk.t += 8;
        const middle = (g.x0 + g.x1) / 2;
        let riding = 0;
        let alive = 0;
        brk.beads.forEach((b) => {
            if (b.phase === 'wait' && brk.t >= b.at) {
                b.phase = 'fall';
            }
            if (b.phase === 'fall') {
                b.vy += 0.06;
                b.y += b.vy;
                const land = ropeY(g, b.x) - DOT_R - 1;
                if (b.y >= land) {
                    b.y = land;
                    b.phase = 'ride';
                    brk.landed = brk.t;
                }
            } else if (b.phase === 'ride') {
                // Gravity along the slope, with friction, so they gather and rest in the bottom.
                const slope = (ropeY(g, b.x + 3) - ropeY(g, b.x - 3)) / 6;
                b.vx = (b.vx + 1.5 * slope) * 0.96;
                b.x += b.vx;
                riding += 1;
            } else if (b.phase === 'fly') {
                b.vy += 0.1;
                b.x += b.vx;
                b.y += b.vy;
                b.s = Math.min(b.s + 0.005, 1.6); // a little bigger as they come up, as if closer
                if (g.screenTop + b.y > window.innerHeight + 20 || brk.t - brk.thrownAt > 4000) {
                    b.phase = 'gone';
                }
            }
            if (b.phase !== 'gone') {
                alive += 1;
            }
        });

        // Riding dots never overlap: push close neighbours apart, then back onto the string.
        const row = brk.beads.filter((b) => b.phase === 'ride').sort((m, n) => m.x - n.x);
        for (let pass = 0; pass < 2; pass += 1) {
            for (let i = 0; i + 1 < row.length; i += 1) {
                const short = 8 - (row[i + 1].x - row[i].x);
                if (short > 0) {
                    row[i].x -= short / 2;
                    row[i + 1].x += short / 2;
                }
            }
        }
        row.forEach((b) => {
            b.x = Math.min(Math.max(b.x, g.x0 + 4), g.x1 - 4);
            b.y = ropeY(g, b.x) - DOT_R - 1;
        });

        // All on the string and resting a moment: throw them.
        const settled = riding && riding === brk.beads.length && brk.t - brk.landed > 450;
        if (!thrown && (settled || brk.t > 3000)) {
            brk.thrown = true;
            brk.thrownAt = brk.t;
            // A fountain: the middle dots go highest, the outer ones fan out wide.
            const last = Math.max(brk.beads.length - 1, 1);
            brk.beads.forEach((b, i) => {
                const side = (2 * i) / last - 1;
                b.phase = 'fly';
                b.vy = -(8.6 - 2.2 * side * side + Math.random() * 1.2);
                b.vx = side * 2.4 + (b.x - middle) * 0.01 + (Math.random() - 0.5) * 0.5;
            });
        }
        if (!alive) {
            brk.out = true;
        }

        return moving;
    };

    const draw = (g) => {
        svg.setAttribute('width', String(g.width));
        svg.setAttribute('height', String(g.floor + 4));
        let d = `M${g.x0} ${pts[0].y.toFixed(2)}`;
        for (let k = 1; k < COUNT - 1; k += 1) {
            const xm = (xAt(g, k) + xAt(g, k + 1)) / 2;
            const ym = (pts[k].y + pts[k + 1].y) / 2;
            d += ` Q${xAt(g, k).toFixed(1)} ${pts[k].y.toFixed(2)} ${xm.toFixed(1)} ${ym.toFixed(2)}`;
        }
        path.setAttribute('d', `${d} L${g.x1} ${pts[COUNT - 1].y.toFixed(2)}`);
        brk?.beads.forEach((b) => {
            b.el.style.opacity = b.phase === 'wait' || b.phase === 'gone' ? '0' : '1';
            b.el.style.transform = `translate(${(g.screenLeft + b.x).toFixed(1)}px, ${(g.screenTop + b.y).toFixed(1)}px) scale(${b.s})`;
        });
    };

    const stopBreak = () => {
        brk?.sky.remove();
        brk = null;
        field.classList.remove('imm-pw-failing');
    };

    const tick = (now) => {
        const g = area();
        if (pts[0].y < 0) {
            pts.forEach((p) => (p.y = g.top));
        }
        let carry = Math.min(now - (last || now), 50);
        last = now;
        let moving = 1;
        for (; carry >= 8; carry -= 8) {
            moving = step(g); // fixed 8ms steps: the same motion at 60 or 120 Hz
        }
        draw(g);
        if (brk && brk.out && moving < 0.02) {
            stopBreak();
        }
        if (!brk && moving < 0.01) {
            frame = 0;
            last = 0;

            return;
        }
        frame = requestAnimationFrame(tick);
    };
    const go = () => {
        frame ||= requestAnimationFrame(tick);
    };

    input.addEventListener('input', () => brk && input.value && stopBreak()); // typing again ends the throw
    window.addEventListener('resize', go);

    // Sign in, while the post is on its way: the form fades, the dots land on a wide smile that curls up into a
    // circle, and they spin inside it. A pw-saved event on the input (sent only once the server has accepted the
    // password) turns the dots into a check mark, then the circle grows over the page and detail.go() is called.
    let stage = null;
    const ease = (x) => (x <= 0 ? 0 : x >= 1 ? 1 : x < 0.5 ? 4 * x * x * x : 1 - (-2 * x + 2) ** 3 / 2);
    const endStage = () => {
        if (stage) {
            cancelAnimationFrame(stage.frame);
            stage.sky.remove();
            stage.panel.classList.remove('imm-pw-staged');
            stage = null;
        }
    };
    window.addEventListener('pageshow', (event) => event.persisted && endStage());

    const stageTick = (now) => {
        const st = stage;
        const t = now - st.t0;
        const dt = Math.min(now - (st.last || now), 50);
        st.last = now;
        const { L, R, cx, by } = st;
        const theta = 0.9 + (2 * Math.PI - 0.9) * ease((t - 550) / 900);
        const k = theta / L;
        const full = theta > 2 * Math.PI - 0.001;
        st.spin += full ? (dt * ease((t - 1450) / 500) * L) / 1300 : 0; // spin once the circle is closed
        const at = (s) => {
            const phi = k * s;
            const x = cx + Math.sin(phi) / k;
            const y = by - (1 - Math.cos(phi)) / k;
            const d = Math.hypot(cx - x, by - 1 / k - y) || 1;

            return { x, y, ix: x + ((cx - x) / d) * 7, iy: y + ((by - 1 / k - y) / d) * 7 };
        };
        let d = '';
        for (let i = 0; i <= 64; i += 1) {
            const p = at(-L / 2 + (L * i) / 64);
            d += `${i ? 'L' : 'M'}${p.x.toFixed(1)} ${p.y.toFixed(1)}`;
        }
        st.path.setAttribute('d', full ? `${d}Z` : d);
        st.path.style.opacity = String(ease(t / 300));

        const n = st.beads.length;
        const done = st.doneAt ? now - st.doneAt : -1;
        st.beads.forEach((b, j) => {
            let s = b.s + st.spin;
            s = ((((s + L / 2) % L) + L) % L) - L / 2;
            const p = at(s);
            let x = p.ix;
            let y = p.iy;
            const e = ease((t - j * 15) / 550);
            x = b.x0 + (x - b.x0) * e;
            y = b.y0 + (y - b.y0) * e;
            if (done >= 0) {
                // Along the check: short stroke down-right, long stroke up-right.
                const u = n > 1 ? j / (n - 1) : 0.5;
                const a = { x: cx - 0.42 * R, y: by - R };
                const m = { x: cx - 0.1 * R, y: by - 0.67 * R };
                const c = { x: cx + 0.45 * R, y: by - 1.3 * R };
                const q = u < 0.33 ? u / 0.33 : (u - 0.33) / 0.67;
                const from = u < 0.33 ? a : m;
                const to = u < 0.33 ? m : c;
                const f = ease(done / 500);
                b.cx ??= x;
                b.cy ??= y;
                x = b.cx + (from.x + (to.x - from.x) * q - b.cx) * f;
                y = b.cy + (from.y + (to.y - from.y) * q - b.cy) * f;
            }
            b.el.style.transform = `translate(${x.toFixed(1)}px, ${y.toFixed(1)}px)`;
            b.el.style.opacity = done > 1100 ? String(1 - ease((done - 1100) / 200)) : '1';
        });

        if (done > 1100) {
            // The circle grows over the whole page, filled with the page colour, then the next page opens.
            const g = ease((done - 1100) / 650);
            const far = Math.hypot(Math.max(cx, innerWidth - cx), Math.max(by, innerHeight - by)) + 20;
            st.path.style.opacity = '0';
            st.wipe.setAttribute('r', String(R + (far - R) * g));
            st.wipe.style.opacity = '1';
            if (g >= 1 && !st.went) {
                st.went = true;
                st.go?.();
            }
        }
        if (stage === st && !st.went) {
            st.frame = requestAnimationFrame(stageTick);
        }
    };

    input.addEventListener('pw-saved', (event) => {
        event.preventDefault(); // tells login-confirm.js the motion opens the next page
        if (!stage) {
            event.detail?.go?.();

            return;
        }
        stage.go = event.detail?.go;
        stage.doneAt = Math.max(performance.now(), stage.t0 + 1500); // the circle closes first, as in the video
    });

    return {
        send() {
            endStage();
            const panel = field.closest('.imm-login-panel') || field.parentElement;
            const pr = panel.getBoundingClientRect();
            const fr = field.getBoundingClientRect();
            const css = getComputedStyle(field);
            const R = Math.max(30, Math.min(56, (pr.width - 60) / (2 * Math.PI)));
            const L = 2 * Math.PI * R;
            const cx = pr.left + pr.width / 2;
            const by = Math.min(pr.top + pr.height / 2, innerHeight / 2) + R;
            const sky = document.createElement('div');
            sky.className = 'imm-pw-sky';
            sky.setAttribute('aria-hidden', 'true');
            sky.style.color = css.getPropertyValue('--im-ink');
            const ring = document.createElementNS(SVG, 'svg');
            ring.setAttribute('class', 'imm-pw-stage');
            const wipe = document.createElementNS(SVG, 'circle');
            wipe.setAttribute('cx', String(cx));
            wipe.setAttribute('cy', String(by - R));
            wipe.setAttribute('r', String(R));
            wipe.style.opacity = '0';
            const line = document.createElementNS(SVG, 'path');
            ring.append(wipe, line);
            sky.append(ring);
            const all = Array.from({ length: input.value.length }, (_, i) => slotX(i, input.scrollLeft));
            const xs = all.filter((x) => x > PAD && x < field.clientWidth - 54);
            const gap = Math.min(9, (L * 0.75) / Math.max(xs.length, 1));
            const beads = xs.map((x, j) => {
                const el = document.createElement('span');
                el.className = 'imm-pw-flyer';
                sky.append(el);

                return { el, x0: fr.left + x, y0: fr.top + fr.height / 2, s: (j - (xs.length - 1) / 2) * gap };
            });
            document.body.append(sky);
            panel.classList.add('imm-pw-staged');
            stage = { sky, panel, path: line, wipe, beads, L, R, cx, by, spin: 0, t0: performance.now(), last: 0 };
            stage.frame = requestAnimationFrame(stageTick);
        },

        // The page came back after a wrong password: throw count dots (the field is empty by then).
        throwOff(count) {
            stopBreak();
            const g = area();
            // The thrown dots fly over the whole page, so they live in a fixed layer on the body (clipped to the
            // window: no scrollbars) and take the field's ink colour with them.
            const sky = document.createElement('div');
            sky.className = 'imm-pw-sky';
            sky.setAttribute('aria-hidden', 'true');
            sky.style.color = getComputedStyle(field).getPropertyValue('--im-ink');
            document.body.append(sky);
            const xs = Array.from({ length: count }, (_, i) => slotX(i, 0)).filter((x) => x > PAD && x < g.width - 54);
            const beads = xs.map((x, order) => {
                const el = document.createElement('span');
                el.className = 'imm-pw-flyer';
                sky.append(el);

                return { el, x, y: g.height / 2, vx: 0, vy: 0, s: 1, phase: 'wait', at: 40 + order * 30 };
            });
            brk = { t: 0, sag: 0, landed: 0, thrown: false, thrownAt: 0, out: false, beads, sky };
            field.classList.add('imm-pw-failing');
            go();
        },
    };
}

// Run play once the page stops moving (an autofocused field opens the phone keyboard just after load)
// and the field is on screen. Scrolls to it at most twice, then plays anyway.
function playWhenSeen(hiddenBy, reveal, play) {
    const vv = window.visualViewport;
    const typing = document.activeElement?.matches?.('input, textarea') && window.matchMedia('(pointer: coarse)').matches;
    let timer;
    let tries = 0;

    const stop = () => {
        clearTimeout(timer);
        vv?.removeEventListener('resize', settle);
        vv?.removeEventListener('scroll', settle);
        window.removeEventListener('scroll', settle);
    };
    const check = () => {
        if (hiddenBy() > 0 && tries < 2) {
            tries += 1;
            reveal();
            timer = setTimeout(check, SETTLE + 300);

            return;
        }
        stop();
        play();
    };
    function settle() {
        clearTimeout(timer);
        timer = setTimeout(check, SETTLE);
    }

    vv?.addEventListener('resize', settle);
    vv?.addEventListener('scroll', settle);
    window.addEventListener('scroll', settle, { passive: true });
    timer = setTimeout(check, typing ? SETTLE + 300 : 0);
}
