/**
 * Homepage churches: real map (OpenStreetMap tiles on a canvas, exact Web Mercator positions, auto-fit), round logo pins,
 * dashed lines of light from the main church, and a live Google map preview of the selected church.
 * Reference: docs/design/homepage-immersive/3d.html (last script). Branch data comes only from the chips' data-* attributes
 * (escaped by Blade); the preview is built with DOM APIs (textContent / setAttribute), never innerHTML.
 *
 * Rendering: two offscreen layers (tiles + lines, then pins + labels) are rebuilt only on resize, theme change,
 * tile/logo load or selection. Each frame blits them and draws only the pulse glows and moving dots, capped at ~30fps,
 * and only while the map is on screen. Reduced motion: no pulse, no dots, no loop.
 */

const DARK_TILES = 'invert(.92) hue-rotate(180deg) saturate(.6) brightness(.9)';
const LIGHT_TILES = 'saturate(.85)';
const FRAME_MS = 1000 / 30;

const el = (tag, attrs = {}, text = null) => {
    const node = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, v));
    if (text !== null) node.textContent = text;
    return node;
};

const wx = (lng, z) => ((lng + 180) / 360) * 256 * 2 ** z;
const wy = (lat, z) => {
    const s = Math.sin((lat * Math.PI) / 180);
    return (0.5 - Math.log((1 + s) / (1 - s)) / (4 * Math.PI)) * 256 * 2 ** z;
};

const embedUrl = (c) => `https://maps.google.com/maps?q=${c.lat},${c.lng}&z=16&t=m&output=embed`;

export function initChurches(root) {
    const wrap = root.querySelector('[data-churches]');
    if (!wrap) return;
    const chipsEl = wrap.querySelector('[data-churches-chips]');
    const pv = wrap.querySelector('[data-churches-preview]');
    const status = wrap.querySelector('[data-churches-status]');
    const cv = wrap.querySelector('[data-churches-map]');
    const html = document.documentElement;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const C = [...chipsEl.querySelectorAll('[data-church]')].map((b) => {
        const lat = parseFloat(b.dataset.lat);
        const lng = parseFloat(b.dataset.lng);
        const crop = (b.dataset.crop || '').split(',').map(Number);
        return {
            b,
            name: b.dataset.name || '',
            tag: b.dataset.tag || '',
            addr: b.dataset.addr || '',
            url: b.dataset.url || '',
            img: b.dataset.img || '',
            crop: crop.length === 3 && crop.every(Number.isFinite) ? crop : null,
            main: b.hasAttribute('data-main'),
            lat,
            lng,
            onMap: Number.isFinite(lat) && Number.isFinite(lng) && Math.abs(lat) <= 85 && Math.abs(lng) <= 180,
            logo: null,
        };
    });
    if (!C.length) return;
    const P = C.filter((c) => c.onMap); // churches with a pin

    let di = 0;

    // ---- preview ----
    function preview(c) {
        // Keep the iframe element and only change its address, so the frame is not rebuilt each time.
        let gmap = pv.querySelector('.imm-gmap');
        if (!gmap) gmap = el('div', { class: 'imm-gmap' });
        const frame = gmap.querySelector('iframe');
        if (c.onMap && frame) {
            frame.setAttribute('title', `Google map of ${c.name}`);
            if (frame.getAttribute('src') !== embedUrl(c)) frame.setAttribute('src', embedUrl(c));
        } else if (c.onMap) {
            gmap.replaceChildren(el('iframe', {
                title: `Google map of ${c.name}`,
                loading: 'lazy',
                referrerpolicy: 'no-referrer-when-downgrade',
                src: embedUrl(c),
            }));
        } else {
            gmap.replaceChildren(el('p', { class: 'imm-todo' }, 'Map location to be added.'));
        }

        const box = el('div', { class: c.main ? 'imm-cbox imm-cbox-main' : 'imm-cbox' });
        const head = el('div', { class: 'imm-pvh' });
        const text = el('div');
        text.append(
            el('span', { class: 'imm-mono' }, c.tag),
            el('b', {}, c.name),
            c.addr ? el('p', {}, c.addr) : el('p', { class: 'imm-todo' }, 'Address to be added.'),
        );
        head.append(el('img', { src: c.img, alt: `${c.name} logo`, width: '96', height: '96', decoding: 'async' }), text);
        box.append(head);
        if (/^https:\/\//i.test(c.url)) {
            box.append(el('a', {
                class: 'imm-dir',
                href: c.url,
                target: '_blank',
                rel: 'noopener',
                'aria-label': `Get directions to ${c.name} (opens in a new tab)`,
            }, 'Get directions →'));
        }

        const oldBox = pv.querySelector('.imm-cbox');
        if (gmap.parentNode !== pv) pv.prepend(gmap);
        if (oldBox) oldBox.replaceWith(box);
        else pv.append(box);
    }

    function select(i) {
        if (i < 0 || i === di) return;
        di = i;
        C.forEach((c, k) => c.b.setAttribute('aria-pressed', String(k === i)));
        preview(C[i]);
        if (status) status.textContent = `Showing ${C[i].name}`;
        invalidate();
    }

    chipsEl.addEventListener('click', (e) => {
        const b = e.target.closest('[data-church]');
        if (b) select(C.findIndex((c) => c.b === b));
    });

    // ---- map ----
    if (!cv || !P.length) return;

    const base = document.createElement('canvas'); // tiles + lines of light
    const top = document.createElement('canvas'); // pins + name pills
    let L = null; // layout from the last rebuild
    let dirty = true;
    let seen = false;
    let visible = false;
    let loopRaf = 0;
    let oneRaf = 0;
    let last = 0;

    const tiles = new Map();
    function tile(z, x, y) {
        const k = `${z}/${x}/${y}`;
        let t = tiles.get(k);
        if (!t) {
            t = new Image();
            t.onload = invalidate;
            t.src = `https://tile.openstreetmap.org/${z}/${x}/${y}.png`;
            tiles.set(k, t);
        }
        return t;
    }

    function loadLogos() {
        P.forEach((c) => {
            c.logo = new Image();
            c.logo.onload = invalidate;
            c.logo.src = c.img;
        });
    }

    function pill(x, lx, ly, lw) {
        x.beginPath();
        if (x.roundRect) x.roundRect(lx, ly, lw, 20, 10);
        else x.rect(lx, ly, lw, 20);
    }

    function size(canvas, w, h, dpr) {
        if (canvas.width !== Math.round(w * dpr) || canvas.height !== Math.round(h * dpr)) {
            canvas.width = Math.round(w * dpr);
            canvas.height = Math.round(h * dpr);
        }
        const x = canvas.getContext('2d');
        x.setTransform(dpr, 0, 0, dpr, 0, 0);
        x.clearRect(0, 0, w, h);
        return x;
    }

    /** Redraw both static layers. Returns false when the canvas has no size yet. */
    function rebuild() {
        const w = cv.clientWidth;
        const h = cv.clientHeight;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        if (!w || !h) return false;
        size(cv, w, h, dpr);

        const dark = html.classList.contains('dark');
        const accent = dark ? '56,189,248' : '2,132,199';
        const xs = P.map((c) => wx(c.lng, 0));
        const ys = P.map((c) => wy(c.lat, 0));
        const pad = w < 500 ? 48 : 80;
        const spanX = Math.max(...xs) - Math.min(...xs);
        const spanY = Math.max(...ys) - Math.min(...ys);
        const zf = Math.max(0, Math.min(
            spanX > 0 ? Math.log2((w - pad * 2) / spanX) : 16,
            spanY > 0 ? Math.log2((h - pad * 2) / spanY) : 16,
            16,
        ));
        const S = 2 ** zf;
        const ox = ((Math.max(...xs) + Math.min(...xs)) / 2) * S - w / 2;
        const oy = ((Math.max(...ys) + Math.min(...ys)) / 2) * S - h / 2;
        const z = Math.min(19, Math.ceil(zf) + (dpr > 1 ? 1 : 0));
        const ts = 256 * 2 ** (zf - z);
        const n = 2 ** z;

        // Layer 1: tiles + dashed lines of light from the main church.
        const b = size(base, w, h, dpr);
        b.filter = dark ? DARK_TILES : LIGHT_TILES;
        for (let ty = Math.floor(oy / ts); ty * ts < oy + h; ty++) {
            if (ty < 0 || ty >= n) continue;
            for (let tx = Math.floor(ox / ts); tx * ts < ox + w; tx++) {
                const im = tile(z, ((tx % n) + n) % n, ty);
                if (im.complete && im.naturalWidth) b.drawImage(im, tx * ts - ox, ty * ts - oy, ts + 0.5, ts + 0.5);
            }
        }
        b.filter = 'none';

        const pins = P.map((c) => ({ x: wx(c.lng, zf) - ox, y: wy(c.lat, zf) - oy }));
        const mi = P.findIndex((c) => c.main);
        const m = pins[mi >= 0 ? mi : 0];
        b.strokeStyle = `rgba(${accent},.55)`;
        b.lineWidth = 1.5;
        b.setLineDash([5, 6]);
        pins.forEach((p) => {
            if (p === m) return;
            b.beginPath();
            b.moveTo(m.x, m.y);
            b.lineTo(p.x, p.y);
            b.stroke();
        });
        b.setLineDash([]);

        // Layer 2: round logo pins, rings and name pills.
        const t = size(top, w, h, dpr);
        // Theme variables, not computed colours: the body colour is mid-transition right after a theme switch,
        // and this layer is cached until the next rebuild.
        const vars = getComputedStyle(html);
        const ink = vars.getPropertyValue('--im-ink').trim() || getComputedStyle(document.body).color;
        const bg = vars.getPropertyValue('--im-bg').trim() || getComputedStyle(document.body).backgroundColor;
        pins.forEach((p, i) => {
            const c = P[i];
            const on = C[di] === c;
            const r = on ? 26 : 19;
            t.save();
            t.beginPath();
            t.arc(p.x, p.y, r, 0, 7);
            t.fillStyle = '#1E2A8A';
            t.fill();
            t.clip();
            if (c.logo && c.logo.complete && c.logo.naturalWidth) {
                const iw = c.logo.naturalWidth;
                const ih = c.logo.naturalHeight;
                const sq = Math.min(iw, ih);
                const [sx, sy, ss] = c.crop || [(iw - sq) / 2, (ih - sq) / 2, sq];
                t.drawImage(c.logo, sx, sy, ss, ss, p.x - r, p.y - r, r * 2, r * 2);
            }
            t.restore();
            t.lineWidth = on ? 3 : 2;
            t.strokeStyle = on || c.main ? `rgb(${accent})` : 'rgba(255,255,255,.95)';
            t.beginPath();
            t.arc(p.x, p.y, r, 0, 7);
            t.stroke();

            t.font = '700 12px system-ui,sans-serif';
            const lw = t.measureText(c.name).width + 14;
            const lx = p.x - lw / 2;
            const ly = p.y + r + 6;
            t.fillStyle = bg;
            t.globalAlpha = 0.9;
            pill(t, lx, ly, lw);
            t.fill();
            t.globalAlpha = 1;
            if (on) {
                t.strokeStyle = `rgb(${accent})`;
                t.lineWidth = 1;
                t.stroke();
            }
            t.fillStyle = ink;
            t.textAlign = 'center';
            t.fillText(c.name, p.x, ly + 14);
        });

        L = { w, h, accent, pins, m };
        dirty = false;
        return true;
    }

    /** One frame: blit the tiles layer, draw the pulse glows and moving dots, then blit the pins on top. */
    function frame(time) {
        if (dirty && !rebuild()) return;
        if (!L) return;
        const { w, h, accent, pins, m } = L;
        const x = cv.getContext('2d');
        x.clearRect(0, 0, w, h);
        x.drawImage(base, 0, 0, w, h);

        pins.forEach((p, i) => {
            const on = C[di] === P[i];
            const r = on ? 26 : 19;
            const G = r * 2.1 * (reduce ? 1 : 1 + 0.12 * Math.sin(time / 450 + i));
            const g = x.createRadialGradient(p.x, p.y, r * 0.6, p.x, p.y, G);
            g.addColorStop(0, `rgba(${accent},${on ? 0.55 : 0.3})`);
            g.addColorStop(1, `rgba(${accent},0)`);
            x.fillStyle = g;
            x.beginPath();
            x.arc(p.x, p.y, G, 0, 7);
            x.fill();

            if (reduce || p === m) return;
            const k = (time / 1800 + i * 0.33) % 1;
            const qx = m.x + (p.x - m.x) * k;
            const qy = m.y + (p.y - m.y) * k;
            const d = x.createRadialGradient(qx, qy, 0, qx, qy, 9);
            d.addColorStop(0, `rgba(${accent},.95)`);
            d.addColorStop(1, `rgba(${accent},0)`);
            x.fillStyle = d;
            x.beginPath();
            x.arc(qx, qy, 9, 0, 7);
            x.fill();
        });

        x.drawImage(top, 0, 0, w, h);
    }

    const animating = () => visible && !reduce && !document.hidden;

    function loop(time) {
        loopRaf = 0;
        if (!animating()) return;
        if (dirty || time - last >= FRAME_MS) {
            last = time;
            frame(time);
        }
        loopRaf = requestAnimationFrame(loop);
    }

    /** Something changed (tile/logo loaded, resize, theme, selection): rebuild the layers once, on the next frame. */
    function invalidate() {
        dirty = true;
        if (!visible || loopRaf || oneRaf) return; // the running loop (or the next time it is on screen) picks it up
        oneRaf = requestAnimationFrame((time) => {
            oneRaf = 0;
            frame(time);
        });
    }

    function start() {
        if (!seen) {
            seen = true;
            loadLogos();
        }
        if (animating()) {
            if (!loopRaf) loopRaf = requestAnimationFrame(loop);
        } else {
            invalidate();
        }
    }

    cv.addEventListener('click', (e) => {
        if (!L) return;
        const r = cv.getBoundingClientRect();
        const px = e.clientX - r.left;
        const py = e.clientY - r.top;
        let best = -1;
        let bd = 40;
        L.pins.forEach((p, i) => {
            const d = Math.hypot(p.x - px, p.y - py);
            if (d < bd) {
                bd = d;
                best = i;
            }
        });
        if (best >= 0) select(C.indexOf(P[best]));
    });

    if ('IntersectionObserver' in window) {
        new IntersectionObserver((entries) => {
            visible = entries[0].isIntersecting;
            if (visible) start();
        }, { rootMargin: '200px' }).observe(cv);
    } else {
        visible = true;
        start();
    }
    document.addEventListener('visibilitychange', () => {
        if (visible && !document.hidden) start();
    });
    window.addEventListener('resize', invalidate);
    new MutationObserver(invalidate).observe(html, { attributes: true, attributeFilter: ['class'] });
}
