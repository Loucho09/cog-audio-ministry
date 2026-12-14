/**
 * Login password motion (components/immersive/password-field, motion on). Styles: "Password motion" in immersive.css.
 * - Typing: the line under the field fills with the password length.
 * - Log in: the dots gather to the middle and become a spinning ring until the next page opens.
 * - After a wrong email or password: dots drop onto the line, it tilts red and they slide off. The field stays empty.
 * Only decoration: the real input, its dots, the form and the submit are untouched. Reduced motion: the line only.
 */
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const DOT_GAP = 11;
const FIRST_DOT = 22; // centre of the first dot: the input's 18px padding plus half a dot
const TILT = Math.tan((7 * Math.PI) / 180);

export function initPasswordMotion(field) {
    const input = field.querySelector('input');
    const line = field.querySelector('.imm-pw-line');
    const box = field.querySelector('.imm-pw-dots');
    if (!input || !line || !box) {
        return;
    }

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

    // Back/forward cache: the page comes back as it was left, so drop the ring.
    window.addEventListener('pageshow', (event) => event.persisted && reset());

    input.form?.addEventListener('submit', (event) => {
        // After the other submit handlers: a blocked (double) submit or an empty field gets no motion.
        setTimeout(() => {
            if (event.defaultPrevented || reduced() || input.value === '') {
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
        const height = field.clientHeight;
        const end = field.clientWidth - 18;
        const lineTop = height + 6;
        dots(10).forEach((dot) => {
            const x = parseFloat(dot.style.left);
            const drop = lineTop - height / 2 + (x - 18) * TILT - 4;
            const dx = end - x;
            dot.style.setProperty('--drop', `${drop}px`);
            dot.style.setProperty('--dx', `${dx}px`);
            dot.style.setProperty('--dy', `${drop + dx * TILT}px`);
        });
        field.classList.add('imm-pw-failing');
        setTimeout(() => {
            field.classList.remove('imm-pw-failing');
            box.replaceChildren();
        }, 2000);
    }
}
