/**
 * Login page background (layouts/guest, immersive variant): drifting blue dust and a soft cross of light on a 2D canvas.
 * A light stand-in for the homepage three.js stage (docs/design/login-immersive/login.html), loaded by app.js only when
 * the page has [data-imm-dust], after first paint. The form never waits for it.
 * Reduced motion: one still frame (redrawn on resize and theme change). Hidden tab: the loop stops.
 * Colour comes from the --im-accent token (resources/css/immersive.css), so it follows the theme.
 */

const reduceQuery = () => window.matchMedia('(prefers-reduced-motion: reduce)');

/** "#0284c7" or "rgb(2, 132, 199)" -> "2,132,199". */
function toRgb(value) {
    const v = value.trim();
    const hex = v.match(/^#([0-9a-f]{6})$/i);
    if (hex) {
        const n = parseInt(hex[1], 16);
        return [(n >> 16) & 255, (n >> 8) & 255, n & 255].join(',');
    }
    const rgb = v.match(/(\d+)\D+(\d+)\D+(\d+)/);
    return rgb ? [rgb[1], rgb[2], rgb[3]].join(',') : '2,132,199';
}

export function initLoginDust(canvas) {
    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    const html = document.documentElement;
    const small = Math.min(window.innerWidth, window.innerHeight) < 700;

    let w = 0;
    let h = 0;
    let dpr = 1;
    let pts = [];
    let accent = '2,132,199';
    let dark = false;
    let raf = 0;
    let reduce = reduceQuery().matches;

    const readTheme = () => {
        dark = html.classList.contains('dark');
        accent = toRgb(getComputedStyle(html).getPropertyValue('--im-accent') || '');
    };

    const size = () => {
        dpr = Math.min(window.devicePixelRatio || 1, small ? 1.5 : 2);
        w = canvas.width = Math.round(window.innerWidth * dpr);
        h = canvas.height = Math.round(window.innerHeight * dpr);
        const count = Math.min(small ? 140 : 260, Math.round((window.innerWidth * window.innerHeight) / 5000));
        pts = Array.from({ length: count }, () => ({
            x: Math.random() * w,
            y: Math.random() * h,
            r: (Math.random() * 1.4 + 0.3) * dpr,
            s: Math.random() * 0.25 + 0.05,
            a: Math.random() * 0.6 + 0.2,
            p: Math.random() * Math.PI * 2,
        }));
    };

    const beam = (x0, y0, x1, y1, alpha) => {
        const g = ctx.createLinearGradient(x0, y0, x1, y1);
        g.addColorStop(0, `rgba(${accent},0)`);
        g.addColorStop(0.5, `rgba(${accent},${alpha})`);
        g.addColorStop(1, `rgba(${accent},0)`);
        ctx.strokeStyle = g;
        ctx.lineWidth = 2 * dpr;
        ctx.beginPath();
        ctx.moveTo(x0, y0);
        ctx.lineTo(x1, y1);
        ctx.stroke();
    };

    const draw = (t) => {
        ctx.clearRect(0, 0, w, h);

        // Cross of light: behind the wordmark on PC, above the panel on phones and tablets.
        const wide = window.innerWidth >= 1024;
        const cx = wide ? w * 0.3 : w * 0.5;
        const cy = wide ? h * 0.5 : h * 0.22;
        const L = Math.min(w, h);
        const pulse = reduce ? 1 : 0.85 + 0.15 * Math.sin(t / 1800);

        const glow = ctx.createRadialGradient(cx, cy, 0, cx, cy, L * 0.45);
        glow.addColorStop(0, `rgba(${accent},${(dark ? 0.22 : 0.14) * pulse})`);
        glow.addColorStop(1, `rgba(${accent},0)`);
        ctx.fillStyle = glow;
        ctx.fillRect(0, 0, w, h);

        const beamAlpha = (dark ? 0.35 : 0.22) * pulse;
        beam(cx, cy - L * 0.42, cx, cy + L * 0.55, beamAlpha);
        beam(cx - L * 0.26, cy - L * 0.12, cx + L * 0.26, cy - L * 0.12, beamAlpha);

        // Dust drifts up and sways.
        for (const p of pts) {
            if (!reduce) {
                p.y -= p.s * dpr;
                p.x += Math.sin(t / 3000 + p.p) * 0.15 * dpr;
                if (p.y < -5) p.y = h + 5;
            }
            const twinkle = reduce ? 0.8 : 0.6 + 0.4 * Math.sin(t / 900 + p.p);
            ctx.fillStyle = `rgba(${accent},${p.a * (dark ? 1 : 0.6) * twinkle})`;
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.fill();
        }
    };

    const loop = (t) => {
        raf = 0;
        if (document.hidden || reduce) return;
        draw(t);
        raf = requestAnimationFrame(loop);
    };

    const start = () => {
        if (reduce) {
            requestAnimationFrame(() => draw(0));
            return;
        }
        if (!raf && !document.hidden) raf = requestAnimationFrame(loop);
    };

    readTheme();
    size();
    start();

    // Phones fire resize when the address bar slides; only a width change re-seeds the dust (no jump while scrolling).
    let lastWidth = window.innerWidth;
    window.addEventListener('resize', () => {
        if (window.innerWidth === lastWidth && Math.abs(window.innerHeight * dpr - h) < 160 * dpr) return;
        lastWidth = window.innerWidth;
        size();
        if (reduce) start();
    });
    document.addEventListener('visibilitychange', start);
    reduceQuery().addEventListener?.('change', (e) => {
        reduce = e.matches;
        start();
    });
    // Theme switch (toggle, device setting): new accent colour, and a fresh still frame when motion is off.
    new MutationObserver(() => {
        const was = dark;
        readTheme();
        if (reduce && was !== dark) start();
    }).observe(html, { attributes: true, attributeFilter: ['class'] });
}
