/**
 * Login password motion (components/immersive/password-field, motion on). Styles: "Password motion" in immersive.css.
 * - Typing: the line under the field fills with the password length.
 * - Log in: the dots gather to the middle and become a spinning ring until the next page opens.
 * - After a wrong email or password (or a weak new password): the dots drop onto the red line, which then acts like a
 *   loose string: its left end lifts and the string drapes in a curve, the dots slowly slide down it (pressing small
 *   dips as they pass) and fade at the right end. The string never goes below its resting line, so it never touches
 *   the text under the field. The field stays empty.
 * - Set password typing: see typedMotion below.
 * Only decoration: the real input, the form and the submit are untouched. Reduced motion: the line only.
 * Phones: the on-screen keyboard must not hide the line. The page scrolls just enough to show it, and the
 * wrong-password slide waits until the keyboard has settled and the field is in view.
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

    // Lowest a drawn line may go: the resting line, and always 3px above the first text under the field.
    const floorY = () => {
        let next = field.nextElementSibling;
        while (next && next.getBoundingClientRect().height === 0) {
            next = next.nextElementSibling;
        }
        const textTop = next ? next.getBoundingClientRect().top - field.getBoundingClientRect().top : Infinity;

        return Math.min(field.clientHeight + 6, textTop - 3);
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
        stopSlide();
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

    // Set password: the page marks the strength on the input (data-level 0-3, Alpine). Below 3 the post would fail the
    // same rules on the server, so it stays here: the dots slide off the red line, the field empties, the tip stays.
    // Registered before the sending motion, which skips a prevented submit; submit-guard skips it too.
    if (input.hasAttribute('data-level')) {
        input.form?.addEventListener('submit', (event) => {
            if (input.dataset.level === '3') {
                return;
            }
            event.preventDefault();
            input.dispatchEvent(new CustomEvent('pw-weak'));
            input.value = '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
            field.classList.add('imm-pw-bad');
            input.focus();
            if (!reduced()) {
                playWhenSeen(hiddenBy, reveal, slideOff);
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
        playWhenSeen(hiddenBy, reveal, () => input.value === '' && slideOff());
    }

    if (input.hasAttribute('data-level') && !reduced()) {
        typedMotion(field, input, floorY);
    }

    let frame = 0;
    function stopSlide() {
        cancelAnimationFrame(frame);
        frame = 0;
        field.classList.remove('imm-pw-failing');
        box.replaceChildren();
    }

    // The string: a row of points, each on a damped spring toward the string's shape at that moment (its left end
    // lifted, a soft belly, a small dip under each dot) and tied to its neighbours, so it bends and catches up with a
    // little delay, like a loose string. The dots ride on it on a timeline, so their pace stays slow and even.
    function slideOff() {
        stopSlide(); // a second weak submit restarts the slide
        const width = field.clientWidth;
        const height = field.clientHeight;
        const floor = floorY();
        const x0 = 18;
        const x1 = width - 18;
        const lift = Math.min(22, height * 0.44); // the left end rises into the (empty) field, never below the line
        const BELLY = 3; // px the string hangs below the straight line between its ends
        const DIP = 3.5; // px a dot presses the string down

        const COUNT = 32;
        const rest = (x1 - x0) / (COUNT - 1);
        const pts = Array.from({ length: COUNT }, (_, k) => ({ x: x0 + k * rest, y: floor, v: 0 }));

        const svg = document.createElementNS(SVG, 'svg');
        svg.setAttribute('class', 'imm-pw-string');
        svg.setAttribute('width', String(width));
        svg.setAttribute('height', String(floor + 4));
        const path = document.createElementNS(SVG, 'path');
        svg.append(path);
        box.append(svg);

        const beads = dots(10).map((el, i) => {
            const start = parseFloat(el.style.left);
            el.style.left = '0px'; // placed by transform from here on

            return { el, i, x: start, start };
        });
        const goal = x1 + 22; // fade out just past the end of the string

        // Timeline (ms): drop 0-700, left end lifts 450-1500, slide from 1000 (front dot first), all gone by ~4700,
        // then the string eases back flat and hands over to the normal line.
        const SLIDE = 2700;
        const slideStart = (i) => 1000 + (9 - i) * 110;
        const lastOff = slideStart(0) + SLIDE;
        const DONE = lastOff + 900;

        const ropeY = (x) => {
            const k = Math.min(Math.max((x - x0) / rest, 0), COUNT - 1.001);
            const i = Math.floor(k);

            return pts[i].y + (pts[i + 1].y - pts[i].y) * (k - i);
        };

        const step = (t) => {
            // Left end: up, then back down once the dots have left.
            const up = easeInOut((t - 450) / 1050) * (1 - easeInOut((t - lastOff + 200) / 800));
            pts[0].y = floor - lift * up;
            pts[COUNT - 1].y = floor;
            for (let k = 1; k < COUNT - 1; k += 1) {
                const p = pts[k];
                const u = k / (COUNT - 1);
                let goalY = floor - lift * up * (1 - u) + BELLY * up * Math.sin(Math.PI * u);
                beads.forEach((bead) => {
                    if (bead.on) {
                        goalY += DIP * bead.on * Math.exp(-(((bead.x - p.x) / 11) ** 2));
                    }
                });
                const neighbours = (pts[k - 1].y + pts[k + 1].y) / 2;
                p.v = (p.v + (Math.min(goalY, floor) - p.y) * 0.05 + (neighbours - p.y) * 0.18) * 0.84; // damped: no lasting wobble
                p.y = Math.min(p.y + p.v, floor); // never down onto the text
            }
        };

        const draw = (t) => {
            let d = `M${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)}`;
            for (let k = 1; k < COUNT - 1; k += 1) {
                const mx = (pts[k].x + pts[k + 1].x) / 2;
                const my = (pts[k].y + pts[k + 1].y) / 2;
                d += ` Q${pts[k].x.toFixed(1)} ${pts[k].y.toFixed(1)} ${mx.toFixed(1)} ${my.toFixed(1)}`;
            }
            path.setAttribute('d', `${d} L${pts[COUNT - 1].x.toFixed(1)} ${pts[COUNT - 1].y.toFixed(1)}`);

            beads.forEach((bead) => {
                const drop = easeOut((t - (9 - bead.i) * 35) / 650);
                bead.on = drop > 0.9 ? Math.min(bead.x < goal - 30 ? 1 : (goal - bead.x) / 30, 1) : 0; // weight, eased off at the end
                bead.x = bead.start + (goal - bead.start) * easeInOut((t - slideStart(bead.i)) / SLIDE);
                const y = height / 2 + (ropeY(bead.x) - DOT_R - 1 - height / 2) * drop;
                const fade = Math.min(1, Math.max(0, (goal - bead.x) / 46));
                bead.el.style.opacity = String(Math.min(drop * 4, 1) * fade);
                bead.el.style.transform = `translate(${(bead.x - DOT_R).toFixed(1)}px, ${(y - DOT_R).toFixed(1)}px)`;
            });
        };

        field.classList.add('imm-pw-failing');
        let begun = 0;
        let last = 0;
        let carry = 0;
        const tick = (now) => {
            begun ||= now;
            const t = now - begun;
            carry += Math.min(now - (last || now), 50);
            last = now;
            for (; carry >= 8; carry -= 8) {
                step(t); // fixed 8ms steps: the same motion at 60 or 120 Hz
            }
            draw(t);
            frame = t < DONE ? requestAnimationFrame(tick) : (stopSlide(), 0);
        };
        frame = requestAnimationFrame(tick);
    }
}

// Set password typing (data-level fields): the browser's own dots are hidden and drawn ones sit exactly where they
// were, so the caret and selection stay right. A new character shows for a moment, shrinks to a small dot, then grows
// into a full one. While typing, the line under the field is a soft curve: its ends rise to the field's bottom edge while a
// rule is missing, it pulls straight once all pass, and each key plucks it a little. It never goes below the resting
// line. Showing the password, or reduced motion, leaves the browser's own text.
function typedMotion(field, input, floorY) {
    field.classList.add('imm-pw-own');
    const layer = document.createElement('span');
    layer.className = 'imm-pw-typed';
    layer.setAttribute('aria-hidden', 'true');
    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('class', 'imm-pw-curve');
    svg.setAttribute('aria-hidden', 'true');
    const path = document.createElementNS(SVG, 'path');
    svg.append(path);
    field.append(svg, layer);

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

    const place = () => {
        [...layer.children].forEach((slot, i) => {
            slot.style.left = `${((i + 0.5) * gap - input.scrollLeft).toFixed(1)}px`;
        });
    };

    let shown = 0;
    const render = () => {
        const n = input.value.length;
        const typedOne = n === shown + 1 && input.selectionStart === n;
        while (layer.children.length > n) {
            layer.lastChild.remove();
        }
        while (layer.children.length < n) {
            const slot = document.createElement('span');
            slot.className = 'imm-pw-slot';
            layer.append(slot);
        }
        if (typedOne) {
            const slot = layer.lastChild;
            slot.dataset.ch = input.value[n - 1];
            slot.classList.add('imm-pw-new');
            // The plain character only lives in the page while it shows.
            slot.addEventListener('animationend', () => {
                slot.classList.remove('imm-pw-new');
                delete slot.dataset.ch;
            }, { once: true });
        }
        shown = n;
        place();
        field.classList.toggle('imm-pw-curving', n > 0);
        if (typedOne) {
            speed += 0.06; // pluck
        }
        bendTo();
    };

    // The curve: bend 0 = straight on the resting line, 1 = ends lifted to the field's bottom edge.
    let bend = 0;
    let speed = 0;
    let frame = 0;
    let last = 0;
    const draw = () => {
        const width = field.clientWidth;
        const rest = floorY();
        const lift = Math.max(rest - field.clientHeight, 0) * bend; // the ends reach up to the field's bottom edge
        svg.setAttribute('width', String(width));
        svg.setAttribute('height', String(rest + 4));
        // Quadratic with its middle on the resting line: (end + 2 * control + end) / 4 = rest.
        path.setAttribute('d', `M18 ${(rest - lift).toFixed(2)} Q${width / 2} ${(rest + lift).toFixed(2)} ${width - 18} ${(rest - lift).toFixed(2)}`);
    };
    const target = () => (input.value !== '' && input.dataset.level !== '3' ? 1 : 0);
    const tick = (now) => {
        let carry = Math.min(now - (last || now), 50);
        last = now;
        for (; carry >= 8; carry -= 8) {
            speed = (speed + (target() - bend) * 0.03) * 0.88; // fixed 8ms steps; damped, a small overshoot
            bend += speed;
        }
        bend = Math.max(bend, 0); // never below the resting line
        draw();
        const still = Math.abs(target() - bend) < 0.002 && Math.abs(speed) < 0.002;
        frame = still ? 0 : requestAnimationFrame(tick);
        if (still) {
            bend = target();
            last = 0;
            draw();
        }
    };
    function bendTo() {
        frame ||= requestAnimationFrame(tick);
    }

    input.addEventListener('input', render);
    ['scroll', 'keyup', 'click', 'focus', 'select'].forEach((type) => input.addEventListener(type, place));
    window.addEventListener('resize', () => {
        place();
        draw();
    });
    // Alpine sets the level just after the input event.
    new MutationObserver(bendTo).observe(input, { attributes: true, attributeFilter: ['data-level'] });
    render();
    draw();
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
