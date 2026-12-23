/**
 * The immersive homepage's 3D stage (port of docs/design/homepage-immersive/3d.html).
 * One cloud of light (THREE.Points) morphs into one shape per chapter as the visitor scrolls:
 *  0 mixing desk + cross   1 Church of God logo   2 the Word      3 strands of sound   4 five rings
 *  5 seven days            6 three notice cards   7 four beacons  8 frame tunnel      9 circle of people
 * 10 cross of light       11 open sphere         12 horizon
 * Chapters say which shape they show (data-shape), so hidden chapters (Notices, Team) never break the order.
 *
 * Returns false when WebGL is not available (the caller then shows the static page), otherwise { crossScreen }.
 */
import {
    AdditiveBlending,
    BufferAttribute,
    BufferGeometry,
    Mesh,
    NormalBlending,
    PerspectiveCamera,
    PlaneGeometry,
    Points,
    PointsMaterial,
    Scene,
    ShaderMaterial,
    Vector2,
    Vector3,
    WebGLRenderer,
} from 'three';
import { seedPlacement } from './seed-placement';

const SHAPES = 13;
const CROSS_Y = 3.3, CROSS_S = 0.85; // crossbar height and cross size (owner-tuned)
/* Cross size per device (owner-tuned 2026-12-08: phone 85%, tablet 105%, desktop 170% of the base sizes) */
const CS_DEF = { phone: 2.1 * 0.85, tablet: 1.6 * 1.05, desktop: 1.7 };
const devClass = () => (window.innerWidth < 768 ? 'phone' : window.innerWidth < 1180 ? 'tablet' : 'desktop');

/* Camera: one key per shape. p: position, l: look-at. */
const KEYS = [
    { p: [0.6, 2.6, 7.4], l: [0, 0.9, -2.6] }, // 0 Mixer (desk of light)
    { p: [0, 0.6, 9.5], l: [0, 0.5, 0] }, // 1 Church of God logo
    { p: [0, 0.9, 5.2], l: [0, 0.6, 0] }, // 2 About
    { p: [-2.5, 1.6, 6.5], l: [1, 0.3, 0] }, // 3 Hearing
    { p: [0, 3.4, 7], l: [0, 0.3, 0] }, // 4 What we do
    { p: [-1.5, 2.2, 8.5], l: [0, 0.8, 0] }, // 5 Services
    { p: [0, 0.8, 8], l: [0, 0.4, -1] }, // 6 Notices
    { p: [0, 6.5, 9.5], l: [0, -1, 0] }, // 7 Churches
    { p: [0, 0, 5], l: [0, 0, -10] }, // 8 Gallery
    { p: [0, 3.2, 7.5], l: [0, 0, -1] }, // 9 Team
    { p: [0, 0.9, 10.5], l: [0, 0.9, 0] }, // 10 His praise
    { p: [0, 0.5, 2], l: [0, 0.5, -6] }, // 11 Join
    { p: [0, 1.4, 8], l: [0, -1, -2] }, // 12 Contact
];

/** Samples the logo's coloured pixels (cross, ring, flame, banner) as [x, y, r, g, b] in 0..1. Empty on failure. */
function sampleLogo(src) {
    return new Promise((resolve) => {
        if (!src) return resolve([]);
        const img = new Image();
        img.decoding = 'async';
        img.onload = () => {
            try {
                const S = 256;
                const cv = document.createElement('canvas');
                cv.width = cv.height = S;
                const cx = cv.getContext('2d', { willReadFrequently: true });
                cx.drawImage(img, 0, 0, S, S);
                const d = cx.getImageData(0, 0, S, S).data;
                const out = [];
                for (let y = 0; y < S; y++) {
                    for (let x = 0; x < S; x++) {
                        const k = (y * S + x) * 4;
                        const r = d[k], g = d[k + 1], b = d[k + 2];
                        const mx = Math.max(r, g, b), mn = Math.min(r, g, b), sat = mx ? (mx - mn) / mx : 0;
                        if ((sat > 0.45 && mx > 90) || mn > 205) out.push([x / S, y / S, r / 255, g / 255, b / 255]);
                    }
                }
                resolve(out);
            } catch {
                resolve([]);
            }
        };
        img.onerror = () => resolve([]);
        img.src = src;
    });
}

/** Builds the 13 target positions for every particle, plus colour (logo) and seed. */
function buildShapes(N, logoPts) {
    const R = Math.random;
    const gauss = () => (R() + R() + R() - 1.5) / 1.5;
    const fr = (x) => x - Math.floor(x);
    const L = [...Array(SHAPES)].map(() => new Float32Array(N * 3));
    const seed = new Float32Array(N);
    const col = new Float32Array(N * 4);
    const CH = [[-4.2, 0, -1.6], [-1.4, 0, 1.6], [1.6, 0, -1.2], [4.4, 0, 1.4]];
    const DAYS = [0.5, 4.2, 4.2, 0.5, 0.5, 4.2, 5.2];

    for (let i = 0; i < N; i++) {
        const s = R();
        seed[i] = s;
        const i3 = i * 3;
        // 0 HERO: a 16-channel desk of light. Tags in y: slots -.9, caps -.85, meters -.95 (the shader reads them).
        {
            const c = Math.floor(R() * 17), master = c === 16, cx = (c - 8) * 0.56 + (master ? 0.35 : 0), part = R();
            let x, y = -0.9, z;
            if (part < 0.3) { x = cx + gauss() * 0.015; z = -1.4 + R() * 2.8; }
            else if (part < 0.44) { x = cx + (R() - 0.5) * 0.32; y = -0.85; z = (R() - 0.5) * 0.14; }
            else if (part < 0.62) { x = cx + 0.17 + gauss() * 0.012; y = -0.95; z = 1.4 - R() * 2.8; }
            else if (part < 0.84) { const k = Math.floor(R() * 4), a = R() * 6.283, rr = 0.15 + gauss() * 0.01; x = cx + Math.cos(a) * rr; z = -3.5 + k * 0.5 + Math.sin(a) * rr; }
            // The cross: a dense cloud of light high above the far side of the desk; the desk faces it.
            else if (part < 0.95) { const q = R(); let u, v; if (q < 0.08) { u = gauss() * 0.22; v = gauss() * 0.16; } else if (q < 0.66) { u = gauss() * 0.085; v = R() * 4 - 2.9; } else { u = (R() - 0.5) * 2.4; v = gauss() * 0.075; } x = u * CROSS_S; y = CROSS_Y + v * CROSS_S; z = -6.5 + gauss() * 0.03; }
            else { const e = R(); if (e < 0.5) { x = (R() - 0.5) * 10.2; z = e < 0.25 ? -4.1 : 1.8; } else { x = e < 0.75 ? -5.1 : 5.1; z = -4.1 + R() * 5.9; } }
            L[0].set([x, y, z], i3);
        }
        // 1 Church of God logo
        if (logoPts.length) {
            const q = logoPts[Math.floor(R() * logoPts.length)];
            L[1].set([(q[0] - 0.5) * 6.4 + gauss() * 0.01, (0.5 - q[1]) * 6.4 + 0.5, gauss() * 0.08], i3);
            col.set([q[2], q[3], q[4]], i * 4);
        } else {
            L[1].set([gauss(), gauss() + 0.5, 0], i3);
            col.set([1, 0.82, 0.52], i * 4);
        }
        // 2 The Word: a seed of light
        {
            const r = Math.pow(R(), 3) * (R() < 0.85 ? 0.5 : 3.2), t = R() * 6.283, p = Math.acos(2 * R() - 1);
            L[2].set([r * Math.sin(p) * Math.cos(t), r * Math.cos(p) + 0.6, r * Math.sin(p) * Math.sin(t)], i3);
        }
        // 3 Hearing: strands of sound (strand index comes from the seed, so the shader can find it too)
        {
            const st = Math.floor(fr(s * 97) * 9), x = (R() - 0.5) * 26, env = Math.exp(-Math.pow(x / 7, 2));
            L[3].set([x, Math.sin(x * (0.9 + st * 0.08) + st) * 1.6 * env + (st - 4) * 0.16 + gauss() * 0.04 + 0.4, (st - 4) * 0.45 + gauss() * 0.05], i3);
        }
        // 4 What we do: five rings around one core (five roles, one sound)
        if (R() < 0.12) {
            const r = Math.pow(R(), 2) * 0.45, t = R() * 6.283, p = Math.acos(2 * R() - 1);
            L[4].set([r * Math.sin(p) * Math.cos(t), r * Math.cos(p) + 0.4, r * Math.sin(p) * Math.sin(t)], i3);
        } else {
            const k = Math.floor(R() * 5), r = 1 + k * 0.55 + gauss() * 0.02, a = R() * 6.283, tilt = (k - 2) * 0.32;
            const x = Math.cos(a) * r, z = Math.sin(a) * r;
            L[4].set([x, 0.4 + z * Math.sin(tilt), z * Math.cos(tilt)], i3);
        }
        // 5 Services: seven days as columns, the service nights tall
        if (R() < 0.85) {
            const d = Math.floor(R() * 7), h = DAYS[d];
            L[5].set([(d - 3) * 1.15 + gauss() * 0.14, -1.4 + Math.pow(R(), 0.8) * h, gauss() * 0.14], i3);
        } else {
            L[5].set([(R() - 0.5) * 9, -1.4, (R() - 0.5) * 1.6], i3);
        }
        // 6 Notices: three cards of light
        {
            const k = Math.floor(R() * 3), cx = (k - 1) * 3.3, cy = 0.4, cz = -k * 0.6 - 1, w = 2.8, h = 3.4;
            let x, y;
            if (R() < 0.55) {
                const e = R() * 2 * (w + h);
                if (e < w) { x = e - w / 2; y = h / 2; }
                else if (e < w + h) { x = w / 2; y = h / 2 - (e - w); }
                else if (e < 2 * w + h) { x = w / 2 - (e - w - h); y = -h / 2; }
                else { x = -w / 2; y = -h / 2 + (e - 2 * w - h); }
            } else {
                const row = Math.floor(R() * 8);
                x = -w / 2 + 0.3 + R() * (row === 0 ? w * 0.4 : w - 0.6);
                y = h / 2 - 0.5 - row * 0.36;
            }
            L[6].set([cx + x, cy + y, cz + gauss() * 0.03], i3);
        }
        // 7 Churches: four beacons with rings of sound
        {
            const c = CH[Math.floor(R() * 4)], part = R();
            if (part < 0.62) { const r = 0.3 + Math.floor(R() * 6) * 0.42 + gauss() * 0.02, a = R() * 6.283; L[7].set([c[0] + Math.cos(a) * r, -1.2, c[2] + Math.sin(a) * r], i3); }
            else if (part < 0.85) L[7].set([c[0] + gauss() * 0.04, -1.2 + Math.pow(R(), 0.6) * 5.5, c[2] + gauss() * 0.04], i3);
            else L[7].set([(R() - 0.5) * 16, -1.2, (R() - 0.5) * 10], i3);
        }
        // 8 Gallery: a tunnel of frames
        {
            const z = 4 - R() * 26, fz = Math.round(z / 2.2) * 2.2, a = R() * 6.283, r = 3.4 + gauss() * 0.05;
            L[8].set([Math.cos(a) * r, Math.sin(a) * r * 0.75, R() < 0.6 ? fz : z], i3);
        }
        // 9 Team: a circle of people
        {
            const k = Math.floor(R() * 12), a = (k / 12) * 6.283, cx = Math.cos(a) * 3.2, cz = Math.sin(a) * 3.2 - 1;
            let x, y, z;
            if (R() < 0.3) { const t = R() * 6.283, p = Math.acos(2 * R() - 1); x = 0.2 * Math.sin(p) * Math.cos(t); y = 0.9 + 0.2 * Math.cos(p); z = 0.2 * Math.sin(p) * Math.sin(t); }
            else { const t = R() * 6.283, h = R(); x = Math.cos(t) * (0.12 + h * 0.28); y = 0.6 - h * 1.7; z = Math.sin(t) * (0.12 + h * 0.2); }
            L[9].set([cx + x, y - 0.4, cz + z], i3);
        }
        // 10 His praise: a cross of light
        if (R() < 0.72) {
            const v = R() < 0.62;
            L[10].set([v ? gauss() * 0.2 : (R() - 0.5) * 3.6, (v ? (R() - 0.5) * 6.4 : 1.2 + gauss() * 0.2) + 0.6, gauss() * 0.15], i3);
        } else {
            const r = 3.2 + R() * 5, a = R() * 6.283;
            L[10].set([Math.cos(a) * r, Math.sin(a) * r * 0.8 + 0.6, -2 - R() * 4], i3);
        }
        // 11 Join: everything opens around the viewer
        {
            const r = 6 + R() * 18, t = R() * 6.283, p = Math.acos(2 * R() - 1);
            L[11].set([r * Math.sin(p) * Math.cos(t), r * Math.cos(p) * 0.6, r * Math.sin(p) * Math.sin(t) - 4], i3);
        }
        // 12 Contact: a calm horizon
        {
            const row = Math.floor(R() * 26), z = 2 - row * 0.5, x = (R() - 0.5) * 30;
            L[12].set([x, -1.6 + Math.sin(x * 0.4 + row) * 0.12, z], i3);
        }
        col[i * 4 + 3] = s; // the seed rides in col.w (keeps us under the GPU attribute limit)
    }

    return { L, col };
}

function particleMaterial(uniforms) {
    const attrs = [...Array(SHAPES - 1)].map((_, i) => `attribute vec3 p${i + 1};`).join(' ');
    const sum = ['position * w0', ...[...Array(SHAPES - 1)].map((_, i) => `p${i + 1} * w${i + 1}`)].join(' + ');
    // Each particle blends from shape uA to shape uB, a little staggered by its seed.
    const ws = [...Array(SHAPES)]
        .map((_, i) => `float w${i} = (1. - m) * (1. - step(.5, abs(uA - ${i}.))) + m * (1. - step(.5, abs(uB - ${i}.)));`)
        .join('\n');

    return new ShaderMaterial({
        uniforms,
        transparent: true,
        depthWrite: false,
        blending: AdditiveBlending,
        vertexShader: `
            ${attrs} attribute vec4 col;
            uniform float uT, uA, uB, uMix, uPx, uLight, uCS, uSeedOn; uniform vec2 uMouse; uniform vec3 uSeed;
            varying vec3 vC; varying float vA;
            void main(){
                float seed = col.w;
                float m = clamp((uMix - seed * .3) / .7, 0., 1.);
                ${ws}
                vec3 pos = ${sum};
                float t = uT;
                // the desk: faders ride the mix, meters bounce, the master is red
                float isCap = 1. - step(.002, abs(position.y + .85));
                float isMeter = 1. - step(.002, abs(position.y + .95));
                float ch = floor((position.x + 4.76) / .56);
                float lvl = clamp(.42 + .28 * sin(t * 2.6 + ch * 1.3) + .18 * sin(t * 6.1 + ch * 2.7), .05, .98);
                float fpos = .35 * sin(t * .7 + ch * 1.7) + .15 * sin(t * 1.9 + ch);
                pos.z += fpos * isCap * w0;
                float mz = (1.4 - position.z) / 2.8;
                float lit = step(mz, lvl);
                float peak = step(.86, mz) * lit;
                float isCross = step(-.8, position.y) * w0; // only the cross rises above the desk
                pos.xy = mix(pos.xy, vec2(0., ${CROSS_Y.toFixed(2)}) + (pos.xy - vec2(0., ${CROSS_Y.toFixed(2)})) * uCS, isCross); // cross size per device
                pos.y += sin(t * .9) * .06 * isCross;
                // the other shapes move in their own way
                pos += normalize(p2 + .001) * sin(t * 1.6 + seed * 6.) * .06 * w2;
                float strand = floor(fract(seed * 97.) * 9.);
                pos.y += sin(pos.x * 1.3 - t * 2.4 + strand) * .35 * w3;
                float ra = t * .18 * w4; pos.xz = mat2(cos(ra), -sin(ra), sin(ra), cos(ra)) * pos.xz;
                pos.y += (sin(t * 1.5 + floor(pos.x / 1.15 + 3.5) * 1.3) * .5 + .5) * .25 * w5 * step(-1.3, pos.y);
                pos.y += sin(t * .8 + pos.x * .4) * .12 * w6;
                pos.y += sin(length(pos.xz) * 3. - t * 3.) * .05 * w7;
                float ga = t * .12 * w8; pos.xy = mat2(cos(ga), -sin(ga), sin(ga), cos(ga)) * pos.xy;
                pos.z += mod(t * 1.2, 2.2) * w8;
                float ta = t * .08 * w9; pos.xz = mat2(cos(ta), -sin(ta), sin(ta), cos(ta)) * pos.xz;
                pos.y += fract(seed * 7. + t * .05) * .6 * w10 * step(3., length(pos.xy));
                pos += vec3(sin(t * .2 + seed * 20.), cos(t * .17 + seed * 13.), sin(t * .13 + seed * 9.)) * .35 * w11;
                pos.y += sin(pos.x * .6 + t * .8) * .1 * w12;
                pos.z += sin(t * .9 + pos.x * .5) * .05 * w1;
                vec4 mv = modelViewMatrix * vec4(pos, 1.);
                gl_Position = projectionMatrix * mv;
                // wide screens: the About seed (shape 2) shrinks into the margin beside the panel (uSeed: x, scale, alpha)
                float seedW = w2 * uSeedOn;
                vec4 sc = projectionMatrix * viewMatrix * vec4(0., .6, 0., 1.);
                vec2 scn = sc.xy / sc.w;
                vec2 moved = vec2(uSeed.x, scn.y) + (gl_Position.xy / gl_Position.w - scn) * uSeed.y;
                gl_Position.xy = mix(gl_Position.xy, moved * gl_Position.w, seedW);
                vec2 sp = gl_Position.xy / gl_Position.w;
                float md = 0.; // no cursor push (owner: removed the 'black hole' around the cursor)
                gl_PointSize = (1.4 + seed * 2.2) * (1. + md * 1.5 + isCap * w0 * .6 + isCross * .7) * uPx * (8. / -mv.z) * (1. + uLight * .25);
                // colours. dark: sky blue, light blue and cool white light. light: ink navy and deep blues.
                vec3 accent = mix(vec3(.22, .74, .97), vec3(.01, .52, .78), uLight);
                vec3 blue = mix(vec3(.49, .83, .99), vec3(.05, .65, .91), uLight);
                vec3 white = mix(vec3(.94, .97, 1.), vec3(.06, .09, .16), uLight);
                vec3 red = mix(vec3(1., .3, .3), vec3(.73, .11, .11), uLight);
                vec3 c = mix(accent, blue, w0 * .75 + w3 * .85 + w4 * .6 + w5 * .55 + w6 * .5 + w7 * .45 + w8 * .4 + w12 * .6);
                c = mix(c, white, w10 * .6 + w2 * .35 + w9 * .3 + isCap * w0 * .9);
                c = mix(c, red, w0 * (peak * isMeter + isCap * step(4.6, position.x)));
                c = mix(c, mix(accent, white, .3 * (1. - uLight)), isCross);
                c = mix(c, col.rgb * mix(1.15, .85, uLight), w1);
                vC = c;
                float a = (.35 + seed * .65) * (.55 + w0 * .55 + w2 * .35 + w10 * .35 + w1 * .45 + isCap * w0 * .5) * mix(1., 1.8, uLight);
                a *= mix(1., mix(.07, 1.2, lit), isMeter * w0);
                a *= 1. + isCross * (.9 + .35 * sin(t * 1.4));
                vA = a * mix(1., uSeed.z, seedW);
            }`,
        fragmentShader: `
            varying vec3 vC; varying float vA;
            void main(){ float d = length(gl_PointCoord - .5); float a = smoothstep(.5, 0., d); gl_FragColor = vec4(vC, a * a * vA); }`,
    });
}

/**
 * @param {HTMLCanvasElement} canvas
 * @param {{ chapters: HTMLElement[], getProgress: () => number, reduce: boolean }} options
 *        getProgress: the scroll position in chapter units (0 = hero, 1 = next chapter, ...).
 * @returns {Promise<false|{crossScreen: () => ({x: number, y: number}|null)}>} false when WebGL is not available.
 */
export async function startScene(canvas, { chapters, getProgress, reduce }) {
    const root = document.documentElement;
    let renderer;
    try {
        renderer = new WebGLRenderer({ canvas, antialias: false, powerPreference: 'high-performance' });
    } catch {
        return false;
    }

    const small = Math.min(window.innerWidth, window.innerHeight) < 700 || (navigator.deviceMemory && navigator.deviceMemory <= 4);
    const DPR = Math.min(window.devicePixelRatio || 1, small ? 1.5 : 2);
    renderer.setPixelRatio(DPR);
    const scene = new Scene();
    const camera = new PerspectiveCamera(55, 1, 0.1, 200);

    const N = small ? 16000 : 34000;
    const logoPts = await sampleLogo(canvas.dataset.logo);
    const { L, col } = buildShapes(N, logoPts);

    const geo = new BufferGeometry();
    L.forEach((a, i) => geo.setAttribute(i ? 'p' + i : 'position', new BufferAttribute(a, 3)));
    geo.setAttribute('col', new BufferAttribute(col, 4));

    const uni = {
        uT: { value: 0 },
        uA: { value: 0 },
        uB: { value: 1 },
        uMix: { value: 0 },
        uPx: { value: DPR },
        uLight: { value: 0 },
        uCS: { value: 1 },
        uMouse: { value: new Vector2(9, 9) },
        uSeed: { value: new Vector3() },
        uSeedOn: { value: 0 },
    };
    const mat = particleMaterial(uni);
    const points = new Points(geo, mat);
    points.frustumCulled = false; // positions are moved in the shader
    scene.add(points);

    /* Stars (dark) / dust (light) */
    const SN = small ? 1200 : 2600;
    const sp = new Float32Array(SN * 3);
    for (let i = 0; i < SN; i++) {
        const r = 40 + Math.random() * 60, t = Math.random() * 6.283, p = Math.acos(2 * Math.random() - 1);
        sp.set([r * Math.sin(p) * Math.cos(t), r * Math.cos(p), r * Math.sin(p) * Math.sin(t)], i * 3);
    }
    const sg = new BufferGeometry();
    sg.setAttribute('position', new BufferAttribute(sp, 3));
    const starMat = new PointsMaterial({ color: 0x9fb4d8, size: 1.2 * DPR, sizeAttenuation: false, transparent: true, opacity: 0.55, depthWrite: false });
    const stars = new Points(sg, starMat);
    scene.add(stars);

    /* Light beam behind the cross (His praise) */
    const beamU = { uO: { value: 0 }, uLight: { value: 0 } };
    const beam = new Mesh(
        new PlaneGeometry(1.4, 26),
        new ShaderMaterial({
            transparent: true,
            depthWrite: false,
            blending: AdditiveBlending,
            uniforms: beamU,
            vertexShader: 'varying vec2 vU; void main(){ vU = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position,1.); }',
            fragmentShader:
                'uniform float uO, uLight; varying vec2 vU; void main(){ float x = 1. - abs(vU.x - .5) * 2.; float y = smoothstep(0., .5, vU.y) * smoothstep(1., .55, vU.y); vec3 c = mix(vec3(.6, .85, 1.), vec3(.05, .52, .78), uLight); gl_FragColor = vec4(c, pow(x, 3.) * y * .45 * uO); }',
        }),
    );
    beam.position.set(0, 0.6, -3);
    scene.add(beam);

    /* Hero: a soft vertical beam behind the cross */
    const hbU = { uO: { value: 0 }, uLight: { value: 0 } };
    const hbeam = new Mesh(
        new PlaneGeometry(0.9, 16),
        new ShaderMaterial({ transparent: true, depthWrite: false, blending: AdditiveBlending, uniforms: hbU, vertexShader: beam.material.vertexShader, fragmentShader: beam.material.fragmentShader }),
    );
    hbeam.position.set(0, CROSS_Y, -6.7);
    scene.add(hbeam);

    /* Hero: an audio spectrum of light through the crossbar (EQ bars) */
    const eqU = { uO: { value: 0 }, uLight: { value: 0 } };
    const eqMat = new ShaderMaterial({
        transparent: true,
        depthWrite: false,
        blending: AdditiveBlending,
        uniforms: eqU,
        vertexShader: 'varying vec2 vU; void main(){ vU = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position,1.); }',
        fragmentShader:
            'uniform float uO, uLight; varying vec2 vU; void main(){ float y = 1. - abs(vU.y - .5) * 2.; vec3 c = mix(vec3(.73, .9, .99), vec3(.05, .55, .8), uLight); gl_FragColor = vec4(c, y * .9 * uO); }',
    });
    const EQN = 64;
    const eqBars = [];
    const eqLv = new Float32Array(EQN);
    const eqTg = new Float32Array(EQN);
    const eqGeo = new PlaneGeometry(1, 1);
    for (let i = 0; i < EQN; i++) {
        const m = new Mesh(eqGeo, eqMat);
        m.position.set(-7 + (i * 14) / (EQN - 1), CROSS_Y, -6.55);
        m.scale.set(0.08, 0.001, 1);
        scene.add(m);
        eqBars.push(m);
    }
    let eqT = 0;
    function eqStep(dt) {
        eqT += dt;
        if (eqT > 0.04 || reduce) {
            eqT = 0;
            for (let i = 0; i < EQN; i++) {
                const d = Math.abs(i - (EQN - 1) / 2) / (EQN / 2);
                eqTg[i] = (reduce ? 0.6 : 0.25 + Math.random() * 0.75) * Math.pow(1 - d * 0.85, 1.6);
            }
        }
        const k = reduce ? 1 : 1 - Math.pow(0.74, dt * 60);
        for (let i = 0; i < EQN; i++) {
            eqLv[i] += (eqTg[i] - eqLv[i]) * k;
            eqBars[i].scale.y = 0.001 + eqLv[i] * 1.45 * CROSS_S * uni.uCS.value;
        }
    }

    function applyCross() {
        uni.uCS.value = CS_DEF[devClass()];
        hbeam.scale.x = uni.uCS.value;
    }

    /* Theme -> scene */
    function applyTheme(dark) {
        renderer.setClearColor(dark ? 0x0b1120 : 0xe4e8ed, 1);
        uni.uLight.value = dark ? 0 : 1;
        beamU.uLight.value = hbU.uLight.value = eqU.uLight.value = dark ? 0 : 1;
        const blend = dark ? AdditiveBlending : NormalBlending;
        mat.blending = blend;
        beam.material.blending = blend;
        mat.needsUpdate = beam.material.needsUpdate = true;
        hbeam.material.blending = eqMat.blending = blend;
        hbeam.material.needsUpdate = eqMat.needsUpdate = true;
        starMat.color.setHex(dark ? 0x9fb4d8 : 0x64748b);
        starMat.opacity = dark ? 0.55 : 0.35;
        isDark = dark;
        // Hero beam and EQ opacity depend on the theme too; set them before the instant frame below.
        hbU.uO.value = heroOn * (dark ? 0.65 : 0.5);
        eqU.uO.value = heroOn * (dark ? 0.3 : 0.24);
        // Draw the new colours now, so the reveal never shows an old-theme 3D frame (no tween: the theme snaps).
        if (!lost) renderer.render(scene, camera);
        requestRender();
    }
    let isDark = root.classList.contains('dark');
    let heroOn = 1; // how much of the hero (beam, EQ) is on screen; set every frame in draw()

    /* Camera keys follow the chapters on the page. side: where the text sits (-1 left, 1 right, 0 centre). */
    const shapes = chapters.map((c) => Math.max(0, Math.min(SHAPES - 1, Number(c.dataset.shape) || 0)));
    const sides = chapters.map((c) => (Number(c.dataset.shape) === 0 ? -1.1 : c.classList.contains('imm-right') ? 1 : c.classList.contains('imm-center') ? 0 : -1));
    const keys = shapes.map((s) => ({ p: new Vector3(...KEYS[s].p), l: new Vector3(...KEYS[s].l), pb: new Vector3(...KEYS[s].p), lb: new Vector3(...KEYS[s].l) }));
    const look = new Vector3();

    function size() {
        renderer.setSize(window.innerWidth, window.innerHeight, false);
        camera.aspect = window.innerWidth / window.innerHeight;
        camera.fov = camera.aspect < 0.8 ? 70 : 55;
        camera.updateProjectionMatrix();
        applyCross();
        const wide = camera.aspect > 1.1;
        const card = chapters.find((c) => c.dataset.shape === '2')?.querySelector('.imm-card');
        uni.uSeedOn.value = wide && card ? 1 : 0;
        if (card) {
            // offset*, not getBoundingClientRect: the reveal transform must not count.
            const seed = seedPlacement(window.innerWidth, window.innerHeight, card.offsetLeft + card.offsetWidth);
            uni.uSeed.value.set(seed.x, seed.scale, seed.alpha);
        }
        // Push the scene away from the text: left text -> scene right, and so on. Phones: scene above the text.
        keys.forEach((k, i) => {
            k.l.copy(k.lb);
            k.p.copy(k.pb);
            if (wide) k.l.x += sides[i] * 2.4;
            else if (shapes[i] !== 0) k.l.y -= 0.6;
            else { k.p.z += 2.6; k.p.y += 0.4; k.l.y += 1.5; }
        });
        requestRender();
    }

    const mouse = new Vector2(9, 9);
    const par = new Vector2();
    window.addEventListener('pointermove', (e) => {
        if (e.pointerType !== 'mouse') return;
        mouse.set((e.clientX / window.innerWidth) * 2 - 1, -((e.clientY / window.innerHeight) * 2 - 1));
        par.copy(mouse);
    }, { passive: true });

    let cur = getProgress();
    let last = performance.now();
    let rafId = 0;
    let lost = false;

    function draw(dt) {
        const target = getProgress();
        cur += (target - cur) * (reduce ? 1 : Math.min(1, dt * 3));
        const last2 = Math.max(0, keys.length - 2);
        const i = Math.min(last2, Math.max(0, Math.floor(cur)));
        const j = Math.min(keys.length - 1, i + 1);
        const f = Math.min(1, Math.max(0, cur - i));
        const e = f * f * (3 - 2 * f);
        camera.position.lerpVectors(keys[i].p, keys[j].p, e);
        look.lerpVectors(keys[i].l, keys[j].l, e);
        if (!reduce) {
            camera.position.x += par.x * 0.35;
            camera.position.y += par.y * 0.2;
        }
        camera.lookAt(look);
        uni.uA.value = shapes[i];
        uni.uB.value = shapes[j];
        uni.uMix.value = e;
        if (!reduce) uni.uT.value += dt;
        uni.uMouse.value.lerp(mouse, 0.1);
        const beamDistance = shapes[i] === 10 ? e : shapes[j] === 10 ? 1 - e : 1;
        beamU.uO.value = Math.max(0, 1 - beamDistance * 1.4);
        const uS = shapes[i] + (shapes[j] - shapes[i]) * e;
        heroOn = Math.max(0, 1 - uS * 1.6);
        hbU.uO.value = heroOn * (isDark ? 0.65 : 0.5);
        eqU.uO.value = heroOn * (isDark ? 0.3 : 0.24);
        if (heroOn > 0) eqStep(dt);
        if (!reduce) stars.rotation.y += dt * 0.01;
        renderer.render(scene, camera);
    }

    // Normal: one frame per display refresh while the tab is visible. Reduced motion: a still frame on scroll/resize only.
    function loop(now) {
        rafId = 0;
        if (lost || document.hidden) return;
        const dt = Math.min((now - last) / 1000, 0.05);
        last = now;
        draw(dt);
        if (!reduce) rafId = requestAnimationFrame(loop);
    }

    function requestRender() {
        if (!rafId && !lost && !document.hidden) rafId = requestAnimationFrame(loop);
    }

    canvas.addEventListener('webglcontextlost', (e) => {
        e.preventDefault();
        lost = true;
        root.classList.add('imm-no3d');
    });

    document.addEventListener('visibilitychange', () => {
        last = performance.now();
        requestRender();
    });
    window.addEventListener('resize', size);
    if (reduce) window.addEventListener('scroll', requestRender, { passive: true });
    window.addEventListener('theme-change', (e) => applyTheme(Boolean(e.detail?.dark)));

    size();
    applyTheme(root.classList.contains('dark'));
    requestRender();

    /* Where the cross is on screen (the theme switch grows from it); null when it is out of view. */
    const crossW = new Vector3();
    const crossScreen = () => {
        crossW.set(0, CROSS_Y, -6.5).project(camera);
        if (crossW.z > 1 || Math.abs(crossW.x) > 1 || Math.abs(crossW.y) > 1) return null;
        return { x: ((crossW.x + 1) / 2) * window.innerWidth, y: ((1 - crossW.y) / 2) * window.innerHeight };
    };

    return { crossScreen };
}
