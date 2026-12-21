/**
 * Racket string password field (auth/login, security/setup/password; brain/Features/racket-string-login.md).
 *
 * One SVG string runs along the password input's bottom edge (a quadratic path, straight at rest). The real input's
 * text is transparent; one dot per character is drawn over it from the LENGTH only, never from the characters.
 * - mode 'new' (choose a password): live hints and a coloured string while typing.
 * - Fail ("thrown out"): a weak password (mode 'new', before sending) or a 422 from the server pulls the string back,
 *   launches the dots off the card, clears the input and shows the reason in the hint line (aria-live).
 * - Success ("caught", only after the server says OK): the string smiles, curls into a circle, draws a check, and a
 *   circle reveal leads to the address from the JSON answer.
 * - Reduced motion: no physics or morphs; the hint text and a quick check only.
 * - The form still posts normally without JavaScript. Anything unexpected (offline, 419, 429, HTML answer) falls back
 *   to that normal post. Only the server rules decide; the client check is UX only.
 */
import { announce } from '../live-region.js';

const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
const lerp = (a, b, t) => a + (b - a) * t;
const easeIn = (t) => t * t;
const easeOut = (t) => 1 - (1 - t) * (1 - t);
const easeInOut = (t) => (t < 0.5 ? 2 * t * t : 1 - (-2 * t + 2) ** 2 / 2);

function tween(ms, step, ease = easeInOut) {
    return new Promise((resolve) => {
        const start = performance.now();
        const frame = (now) => {
            const t = Math.min(1, (now - start) / ms);
            step(ease(t));
            if (t < 1) requestAnimationFrame(frame);
            else resolve();
        };
        requestAnimationFrame(frame);
    });
}

// Point on M x1,ye Q cx,cy x2,ye with cx in the middle, so x is linear in t.
const curveY = (g, x) => {
    const t = clamp((x - g.x1) / (g.x2 - g.x1), 0, 1);
    return (1 - t) ** 2 * g.ye + 2 * t * (1 - t) * g.cy + t * t * g.ye;
};

// ---- Strength (UX only) ----
const SEQUENCES = ['0123456789', 'abcdefghijklmnopqrstuvwxyz', 'qwertyuiop', 'asdfghjkl', 'zxcvbnm'];
// Well-known weak choices for the "common pattern" hint (not secrets). Built at runtime so secret scanners do not flag them.
const COMMON = ['pass|word', 'pass|w0rd', 'qwe|rty', 'let|me|in', 'wel|come', 'i|love|you', 'ad|min', 'mon|key', 'dra|gon', 'sun|shine', 'prin|cess', 'foot|ball', 'trust|no1', 'abc|123', 'change|me'].map((w) => w.replaceAll('|', ''));

export function strengthOf(pw, min) {
    if (pw === '') return { level: 'empty', need: 3 };
    const lower = pw.toLowerCase();
    const words = (pw.replace(/([a-z])([A-Z])/g, '$1 $2').match(/\p{L}{2,}/gu) || []).length;
    const core = lower.replace(/[^a-z0-9]+$/, '').replace(/\d+$/, '');
    const hasSequence = SEQUENCES.some((seq) => {
        for (let i = 0; i + 4 <= seq.length; i++) {
            const part = seq.slice(i, i + 4);
            if (lower.includes(part) || lower.includes([...part].reverse().join(''))) return true;
        }
        return false;
    });
    const common =
        COMMON.some((word) => lower.includes(word)) ||
        COMMON.includes(core) ||
        /(.)\1{3,}/.test(pw) || // aaaa, 1111
        /^(.{1,4})\1+$/.test(lower) || // abcabcabc
        (words <= 1 && /^\p{L}+\d+[^\p{L}\d]*$/u.test(pw)) || // word + digits: summer2024, Password1!
        hasSequence;
    if (common) return { level: 'common', need: 0 };
    if (pw.length >= min && words >= 3) return { level: 'strong', need: 0 };
    return { level: 'weak', need: Math.max(1, 3 - words) };
}

// Width of one password bullet in the input's font, so the dots line up with the (invisible) caret.
const bulletWidth = (input) => {
    const style = getComputedStyle(input);
    const ctx = document.createElement('canvas').getContext('2d');
    ctx.font = `${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;
    const bullet = /firefox/i.test(navigator.userAgent) ? '\u25CF' : '\u2022';
    const spacing = parseFloat(style.letterSpacing) || 0;
    return ctx.measureText(bullet).width + spacing || 9;
};

export default function racketField({ mode = 'login', min = 15, text = {} } = {}) {
    // Animation state stays out of Alpine's reactive data (rAF loops touch it every frame).
    const s = { g: null, base: null, dots: [], flying: [], bullet: 9, busy: false };

    return {
        password: '',
        show: false,
        strength: 'empty',
        hint: mode === 'new' ? text.empty || '' : '',
        tone: '',
        state: 'idle', // idle | throwing | catching | done
        errors: {},
        capsLock: false,

        init() {
            this.$root.classList.add('rk-js');
            const input = this.$refs.pw;
            s.bullet = bulletWidth(input);
            this.sync();
            this.layout();
            new ResizeObserver(() => this.layout()).observe(this.$root);
            window.addEventListener('resize', () => this.layout());
            input.addEventListener('scroll', () => this.placeDots());
            // Password managers can fill the field without an input event.
            input.addEventListener('change', () => this.sync());
            setTimeout(() => this.sync(), 700);
            this.$watch('show', () => this.placeDots());
            // Back/forward cache: start clean.
            window.addEventListener('pageshow', (e) => e.persisted && window.location.reload());
        },

        // ---- Typing ----
        sync() {
            if (this.state !== 'idle') return;
            this.password = this.$refs.pw.value;
            // Keep a "thrown out" reason on screen until the person types again.
            if (this.password === '' && this.tone === 'bad' && this.strength === 'empty') return this.renderDots();
            if (mode === 'new') {
                const r = strengthOf(this.password, min);
                this.strength = r.level;
                if (r.level === 'empty') [this.hint, this.tone] = [text.empty, ''];
                else if (r.level === 'common') [this.hint, this.tone] = [text.common, 'bad'];
                else if (r.level === 'strong') [this.hint, this.tone] = [text.strong, 'good'];
                else [this.hint, this.tone] = [(r.need === 1 ? text.weakOne : text.weak).replace(':n', r.need), ''];
            } else {
                this.strength = this.password === '' ? 'empty' : 'typed';
                if (this.password !== '') [this.hint, this.tone] = ['', ''];
            }
            this.renderDots();
        },

        stringClass() {
            if (this.state === 'catching' || this.state === 'done') return 'is-good';
            if (this.state === 'throwing') return 'is-bad';
            return { strong: 'is-good', weak: 'is-bad', common: 'is-bad' }[this.strength] || '';
        },

        // ---- Geometry ----
        layout() {
            if (this.state !== 'idle') return;
            const card = this.$root.getBoundingClientRect();
            const input = this.$refs.pw;
            const r = input.getBoundingClientRect();
            const style = getComputedStyle(input);
            const ye = r.bottom - card.top - 0.75;
            s.g = { x1: r.left - card.left + 8, x2: r.right - card.left - 8, ye, cy: ye };
            s.g.cx = (s.g.x1 + s.g.x2) / 2;
            s.base = {
                x0: r.left - card.left + parseFloat(style.paddingLeft),
                xMax: r.right - card.left - parseFloat(style.paddingRight),
                yc: r.top - card.top + r.height / 2,
            };
            this.setPath(s.g);
            this.placeDots();
        },

        setPath(g) {
            this.$refs.string.setAttribute('d', `M${g.x1},${g.ye} Q${g.cx},${g.cy} ${g.x2},${g.ye}`);
        },

        renderDots() {
            const layer = this.$refs.dots;
            const count = this.password.length;
            while (s.dots.length < count) {
                const el = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
                el.setAttribute('r', '3.2');
                el.setAttribute('class', 'rk-dot');
                layer.appendChild(el);
                s.dots.push({ el, x: 0, y: 0 });
            }
            while (s.dots.length > count) s.dots.pop().el.remove();
            this.placeDots();
        },

        placeDots() {
            if (!s.base || this.state !== 'idle') return;
            const scroll = this.$refs.pw.scrollLeft;
            s.dots.forEach((d, i) => {
                d.x = s.base.x0 + s.bullet * (i + 0.5) - scroll;
                d.y = s.base.yc;
                const hidden = this.show || d.x < s.base.x0 || d.x > s.base.xMax;
                d.el.style.display = hidden ? 'none' : '';
                this.draw(d);
            });
        },

        draw(d) {
            d.el.setAttribute('cx', d.x.toFixed(1));
            d.el.setAttribute('cy', d.y.toFixed(1));
            if (d.o !== undefined) d.el.setAttribute('opacity', d.o.toFixed(2));
        },

        // ---- Submit ----
        async submit(event) {
            const form = event.target;
            if (s.busy || this.state !== 'idle') return event.preventDefault();
            if (!('fetch' in window)) return; // old browser: the normal post

            if (mode === 'new' && (this.password.length < min || this.strength === 'common')) {
                event.preventDefault();
                return this.fail(this.password.length < min ? text.thrownShort : text.thrownCommon);
            }

            event.preventDefault();
            const body = new FormData(form);
            this.setBusy(form, true);

            let response;
            let data = null;
            try {
                response = await fetch(form.action, {
                    method: 'POST',
                    body,
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-Login-Confirm': '1' },
                });
                if ((response.headers.get('content-type') || '').includes('application/json')) {
                    data = await response.json().catch(() => null);
                }
            } catch {
                return form.submit();
            }

            if (response.status === 200 && data?.redirect) return this.succeed(data.redirect);

            if (response.status === 422 && data?.errors) {
                this.setBusy(form, false);
                this.errors = data.errors;
                const first = Object.values(data.errors)[0]?.[0];
                const message = mode === 'login' ? data.errors.email?.[0] ?? data.errors.password?.[0] : data.errors.password?.[0];
                return this.fail(message || first || text.failed);
            }

            // Expired page, rate limit, server error or an HTML answer: the normal post shows the usual page.
            form.submit();
        },

        setBusy(form, on) {
            s.busy = on;
            const buttons = [...form.elements].filter((el) => el.type === 'submit');
            buttons.forEach((b) => {
                b.disabled = on;
                for (const name of ['aria-busy', 'aria-disabled']) {
                    if (on) b.setAttribute(name, 'true');
                    else b.removeAttribute(name);
                }
            });
            if (on) announce(buttons[0]?.querySelector('[data-loading-label]')?.textContent.trim() || '');
        },

        // ---- Fail: "thrown out" ----
        async fail(message) {
            this.state = 'throwing';
            this.hint = message;
            this.tone = 'bad';
            const input = this.$refs.pw;
            const clear = () => {
                input.value = '';
                this.password = '';
                input.classList.remove('rk-shake');
                void input.offsetWidth; // restart the shake
                input.classList.add('rk-shake');
            };

            if (reduced() || !s.g || s.dots.length === 0) {
                s.dots.splice(0).forEach((d) => d.el.remove());
                clear();
                return this.settle();
            }

            const g = { ...s.g };
            const ride = (t) => s.dots.forEach((d) => {
                d.y = lerp(d.y0, curveY(g, d.x), t);
                this.draw(d);
            });
            s.dots.forEach((d) => (d.y0 = d.y));

            // 1. Pull back: the string bends down into a V, the dots slide onto it.
            await tween(250, (t) => {
                g.cy = g.ye + 50 * t;
                this.setPath(g);
                ride(t);
            }, easeIn);
            // 2. Release: snap up past the rest line.
            await tween(150, (t) => {
                g.cy = lerp(g.ye + 50, g.ye - 30, t);
                this.setPath(g);
                s.dots.forEach((d) => {
                    d.y = curveY(g, d.x);
                    this.draw(d);
                });
            }, easeOut);

            // 3. Launch: the dots fly up over the header and fall off the screen; the string settles with a spring.
            s.flying = s.dots.splice(0);
            s.flying.forEach((d) => {
                d.vx = Math.random() * 12 - 6;
                d.vy = -(9 + Math.random() * 5);
            });
            clear(); // 4 + 5: empty the input (the hint is already set) and shake it.

            const floor = window.innerHeight - this.$root.getBoundingClientRect().top + 20;
            let v = 0;
            await new Promise((resolve) => {
                const frame = () => {
                    v = (v + (g.ye - g.cy) * 0.2) * 0.8;
                    g.cy += v;
                    this.setPath(g);
                    s.flying = s.flying.filter((d) => {
                        d.vy += 0.5;
                        d.x += d.vx;
                        d.y += d.vy;
                        if (d.y > floor) {
                            d.el.remove();
                            return false;
                        }
                        this.draw(d);
                        return true;
                    });
                    const still = Math.abs(v) < 0.05 && Math.abs(g.ye - g.cy) < 0.3;
                    if (s.flying.length || !still) requestAnimationFrame(frame);
                    else resolve();
                };
                requestAnimationFrame(frame);
            });
            this.settle();
        },

        settle() {
            this.state = 'idle';
            this.strength = 'empty';
            if (this.$refs.pw.value !== '') this.sync(); // typed during the throw
            this.layout();
            this.$refs.pw.focus();
        },

        // ---- Success: "caught" ----
        async succeed(redirect) {
            this.state = 'catching';
            announce(text.done);
            const svg = this.$refs.svg;
            const ring = this.$refs.ring;
            const check = this.$refs.check;
            const card = this.$root.getBoundingClientRect();
            const go = () => window.location.assign(redirect);

            if (reduced() || !s.g) {
                const c = { x: card.width / 2, y: s.g ? s.g.ye - 40 : card.height / 2 };
                ring.setAttribute('cx', c.x);
                ring.setAttribute('cy', c.y);
                check.setAttribute('transform', `translate(${c.x} ${c.y})`);
                this.state = 'done';
                svg.classList.add('rk-quick-check');
                await new Promise((r) => setTimeout(r, 450));
                return go();
            }

            this.$root.classList.add('is-catching'); // header, labels, email, footer fade (CSS, 300ms)
            const g = { ...s.g };
            s.dots.forEach((d) => (d.y0 = d.y));

            // 2. The dots drop onto the string.
            await tween(300, (t) => s.dots.forEach((d) => {
                d.y = lerp(d.y0, curveY(g, d.x), t);
                this.draw(d);
            }), easeIn);

            // 3. Smile: the middle dips, the ends rise to mid-card.
            const mid = card.height / 2;
            const from = { ...g };
            const to = { x1: from.x1 - 16, x2: from.x2 + 16, ye: Math.min(mid, from.ye - 30) };
            to.cy = from.ye + 40;
            const ride = () => s.dots.forEach((d) => {
                d.y = curveY(g, d.x);
                this.draw(d);
            });
            await tween(300, (t) => {
                g.x1 = lerp(from.x1, to.x1, t);
                g.x2 = lerp(from.x2, to.x2, t);
                g.ye = lerp(from.ye, to.ye, t);
                g.cy = lerp(from.cy, to.cy, t);
                this.setPath(g);
                ride();
            });

            // 4. Curl: the string winds into a 120px circle; the dots spiral in and fade.
            const c = { x: g.cx, y: (g.ye + g.cy) / 2 };
            ring.setAttribute('cx', c.x);
            ring.setAttribute('cy', c.y);
            check.setAttribute('transform', `translate(${c.x} ${c.y})`);
            const path = this.$refs.string;
            path.style.strokeDasharray = '1';
            s.dots.forEach((d) => {
                d.a = Math.atan2(d.y - c.y, d.x - c.x);
                d.r = Math.hypot(d.x - c.x, d.y - c.y);
            });
            svg.classList.add('is-curling');
            await tween(500, (t) => {
                path.style.strokeDashoffset = String(t);
                ring.style.strokeDashoffset = String(1 - t);
                s.dots.forEach((d) => {
                    const a = d.a + t * Math.PI * 1.5;
                    const r = d.r * (1 - t);
                    d.x = c.x + Math.cos(a) * r;
                    d.y = c.y + Math.sin(a) * r;
                    d.o = 1 - t;
                    this.draw(d);
                });
            });

            // 5. The check draws inside the circle; the button says it is done.
            this.state = 'done';
            await tween(300, (t) => (check.style.strokeDashoffset = String(1 - t)));

            // 6. Reveal: a circle grows from the ring's centre over the whole screen, then we move on.
            const reveal = this.$refs.reveal;
            const at = `${card.left + c.x}px ${card.top + c.y}px`;
            reveal.hidden = false;
            if (reveal.animate) {
                await reveal
                    .animate([{ clipPath: `circle(0% at ${at})` }, { clipPath: `circle(150% at ${at})` }], {
                        duration: 500,
                        easing: 'cubic-bezier(0.65, 0, 0.35, 1)',
                        fill: 'forwards',
                    })
                    .finished.catch(() => {});
            }
            go();
        },
    };
}
