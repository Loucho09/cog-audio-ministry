/**
 * Login password motion (components/immersive/password-field, motion on). Styles: "Password motion" in immersive.css.
 * - Typing: the line under the field fills with the password length.
 * - Log in: the dots gather to the middle and become a spinning ring until the next page opens.
 * - After a wrong email or password: dots drop onto the line, it tilts red and they slide off. The field stays empty.
 * Only decoration: the real input, its dots, the form and the submit are untouched. Reduced motion: the line only.
 * Phones: the on-screen keyboard must not hide the line. The page scrolls just enough to show it, and the
 * wrong-password slide waits until the keyboard has settled and the field is in view.
 */
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const DOT_GAP = 11;
const FIRST_DOT = 22; // centre of the first dot: the input's 18px padding plus half a dot
const TILT = Math.tan((7 * Math.PI) / 180);
const RUN_OFF = 40; // px the wrong-password dots roll past the end of the line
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

    let slideTimer;
    function slideOff() {
        // A second weak submit restarts the slide.
        clearTimeout(slideTimer);
        field.classList.remove('imm-pw-failing');
        box.replaceChildren();
        void field.offsetWidth;
        const height = field.clientHeight;
        const end = field.clientWidth - 18;
        const lineTop = height + 6;
        dots(10).forEach((dot) => {
            const x = parseFloat(dot.style.left);
            const drop = lineTop - height / 2 + (x - 18) * TILT - 4;
            const dx = end - x + RUN_OFF; // roll past the end of the line, fading out there
            dot.style.setProperty('--drop', `${drop}px`);
            dot.style.setProperty('--dx', `${dx}px`);
            dot.style.setProperty('--dy', `${dx * TILT}px`); // added to the drop, so this is the slope only
        });
        field.classList.add('imm-pw-failing');
        slideTimer = setTimeout(() => {
            field.classList.remove('imm-pw-failing');
            box.replaceChildren();
        }, 2000);
    }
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
