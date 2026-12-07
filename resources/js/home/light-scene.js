/**
 * Homepage "cloud of light" (spec: brain/Features/homepage-immersive.md, design: docs/design/homepage-immersive/3d.html).
 * One fixed canvas behind the page. Every [data-chapter] names a shape (data-shape, 0-12) and where its text sits
 * (data-side: hero, left, right, center); scrolling morphs the particles from one chapter's shape to the next and
 * flies the camera between their keys. Loaded by app.js only on the homepage, never with reduced motion.
 * No WebGL: the canvas is removed and the page stays as the server rendered it.
 */
import {
    AdditiveBlending,
    BufferAttribute,
    BufferGeometry,
    Clock,
    FogExp2,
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

const SHAPES = 13;

// Camera key per shape: position p, look-at l.
const KEYS = [
    { p: [0.6, 2.6, 7.4], l: [0, 0.9, -2.6] }, // 0 Mixer (desk of light, cross above)
    { p: [0, 0.6, 9.5], l: [0, 0.5, 0] }, // 1 Church of God logo
    { p: [0, 0.9, 5.2], l: [0, 0.6, 0] }, // 2 About: the Word
    { p: [-2.5, 1.6, 6.5], l: [1, 0.3, 0] }, // 3 Hearing: strands of sound
    { p: [0, 3.4, 7], l: [0, 0.3, 0] }, // 4 What we do: five rings
    { p: [-1.5, 2.2, 8.5], l: [0, 0.8, 0] }, // 5 Services: seven days
    { p: [0, 0.8, 8], l: [0, 0.4, -1] }, // 6 Notices: three cards
    { p: [0, 6.5, 9.5], l: [0, -1, 0] }, // 7 Churches: four beacons
    { p: [0, 0, 5], l: [0, 0, -10] }, // 8 Gallery: frame tunnel
    { p: [0, 3.2, 7.5], l: [0, 0, -1] }, // 9 Team: circle of people
    { p: [0, 0.9, 10.5], l: [0, 0.9, 0] }, // 10 His praise: cross
    { p: [0, 0.5, 2], l: [0, 0.5, -6] }, // 11 Join: open sky
    { p: [0, 1.4, 8], l: [0, -1, -2] }, // 12 Contact: horizon
];

const SIDE = { hero: -1.1, left: -1, right: 1, center: 0 };

/** Coloured pixels of the Church of God logo as [x, y, r, g, b] (0-1). Empty if the image fails. */
function sampleLogo(url) {
    return new Promise((resolve) => {
        if (!url) return resolve([]);
        const img = new Image();
        img.onload = () => {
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
        };
        img.onerror = () => resolve([]);
        img.src = url;
    });
}

/** Particle positions for every shape (L[0..12]) plus colour (logo) and seed (col.w). */
function buildShapes(N, logoPts) {
    const R = Math.random;
    const gauss = () => (R() + R() + R() - 1.5) / 1.5;
    const fr = (x) => x - Math.floor(x);
    const L = [...Array(SHAPES)].map(() => new Float32Array(N * 3));
    const col = new Float32Array(N * 4);
    const CH = [[-4.2, 0, -1.6], [-1.4, 0, 1.6], [1.6, 0, -1.2], [4.4, 0, 1.4]];
    const DAYS = [0.5, 4.2, 4.2, 0.5, 0.5, 4.2, 5.2];

    for (let i = 0; i < N; i++) {
        const s = R();
        col[i * 4 + 3] = s; // seed rides in col.w (keeps us under the GPU attribute limit)
        const i3 = i * 3;

        // 0 Hero: a 16-channel desk of light. Tags in y the shader reads: caps -.85, meters -.95, slots -.9.
        {
            const c = Math.floor(R() * 17), master = c === 16, cx = (c - 8) * 0.56 + (master ? 0.35 : 0), part = R();
            let x, y = -0.9, z;
            if (part < 0.3) { x = cx + gauss() * 0.015; z = -1.4 + R() * 2.8; }
            else if (part < 0.44) { x = cx + (R() - 0.5) * 0.32; y = -0.85; z = (R() - 0.5) * 0.14; }
            else if (part < 0.62) { x = cx + 0.17 + gauss() * 0.012; y = -0.95; z = 1.4 - R() * 2.8; }
            else if (part < 0.84) { const k = Math.floor(R() * 4), a = R() * 6.283, rr = 0.15 + gauss() * 0.01; x = cx + Math.cos(a) * rr; z = -3.5 + k * 0.5 + Math.sin(a) * rr; }
            else if (part < 0.95) { const v = R() < 0.62, ly = v ? R() * 4 : 2.9 + gauss() * 0.05; x = v ? gauss() * 0.06 : (R() - 0.5) * 2.4; y = 0.4 + ly; z = -6.5 + gauss() * 0.03; } // the cross, high above the far side; the desk faces it
            else { const e = R(); if (e < 0.5) { x = (R() - 0.5) * 10.2; z = e < 0.25 ? -4.1 : 1.8; } else { x = e < 0.75 ? -5.1 : 5.1; z = -4.1 + R() * 5.9; } }
            L[0].set([x, y, z], i3);
        }
        // 1 Church of God logo, in its own colours
        if (logoPts.length) {
            const q = logoPts[Math.floor(R() * logoPts.length)];
            L[1].set([(q[0] - 0.5) * 6.4 + gauss() * 0.01, (0.5 - q[1]) * 6.4 + 0.5, gauss() * 0.08], i3);
            col.set([q[2], q[3], q[4]], i * 4);
        } else L[1].set([gauss(), gauss() + 0.5, 0], i3);
        // 2 The Word: a seed of light
        {
            const r = Math.pow(R(), 3) * (R() < 0.85 ? 0.5 : 3.2), t = R() * 6.283, p = Math.acos(2 * R() - 1);
            L[2].set([r * Math.sin(p) * Math.cos(t), r * Math.cos(p) + 0.6, r * Math.sin(p) * Math.sin(t)], i3);
        }
        // 3 Hearing: strands of sound (strand index from the seed, so the shader finds it too)
        {
            const st = Math.floor(fr(s * 97) * 9), x = (R() - 0.5) * 26, env = Math.exp(-Math.pow(x / 7, 2));
            L[3].set([x, Math.sin(x * (0.9 + st * 0.08) + st) * 1.6 * env + (st - 4) * 0.16 + gauss() * 0.04 + 0.4, (st - 4) * 0.45 + gauss() * 0.05], i3);
        }
        // 4 What we do: five rings around one core
        if (R() < 0.12) {
            const r = Math.pow(R(), 2) * 0.45, t = R() * 6.283, p = Math.acos(2 * R() - 1);
            L[4].set([r * Math.sin(p) * Math.cos(t), r * Math.cos(p) + 0.4, r * Math.sin(p) * Math.sin(t)], i3);
        } else {
            const k = Math.floor(R() * 5), r = 1 + k * 0.55 + gauss() * 0.02, a = R() * 6.283, tilt = (k - 2) * 0.32;
            const x = Math.cos(a) * r, z = Math.sin(a) * r;
            L[4].set([x, 0.4 + z * Math.sin(tilt), z * Math.cos(tilt)], i3);
        }
        // 5 Services: seven days as columns, the service nights tall
        if (R() < 0.85) { const d = Math.floor(R() * 7); L[5].set([(d - 3) * 1.15 + gauss() * 0.14, -1.4 + Math.pow(R(), 0.8) * DAYS[d], gauss() * 0.14], i3); }
        else L[5].set([(R() - 0.5) * 9, -1.4, (R() - 0.5) * 1.6], i3);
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
            } else { const row = Math.floor(R() * 8); x = -w / 2 + 0.3 + R() * (row === 0 ? w * 0.4 : w - 0.6); y = h / 2 - 0.5 - row * 0.36; }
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
        if (R() < 0.72) { const v = R() < 0.62; L[10].set([v ? gauss() * 0.2 : (R() - 0.5) * 3.6, (v ? (R() - 0.5) * 6.4 : 1.2 + gauss() * 0.2) + 0.6, gauss() * 0.15], i3); }
        else { const r = 3.2 + R() * 5, a = R() * 6.283; L[10].set([Math.cos(a) * r, Math.sin(a) * r * 0.8 + 0.6, -2 - R() * 4], i3); }
        // 11 Join: everything opens around the viewer
        {
            const r = 6 + R() * 18, t = R() * 6.283, p = Math.acos(2 * R() - 1);
            L[11].set([r * Math.sin(p) * Math.cos(t), r * Math.cos(p) * 0.6, r * Math.sin(p) * Math.sin(t) - 4], i3);
        }
        // 12 Contact: a calm horizon
        {
            const row = Math.floor(R() * 26), x = (R() - 0.5) * 30;
            L[12].set([x, -1.6 + Math.sin(x * 0.4 + row) * 0.12, 2 - row * 0.5], i3);
        }
    }
    return { L, col };
}

// Weights: shape A fades out and shape B in, each particle a little later than the last (seed), so the cloud ripples.
const attrs = [...Array(SHAPES - 1)].map((_, i) => `attribute vec3 p${i + 1};`).join(' ');
const weights = [...Array(SHAPES)].map((_, i) => `float w${i} = (1. - f) * step(abs(uA - ${i}.), .5) + f * step(abs(uB - ${i}.), .5);`).join('\n');
const sum = ['position * w0', ...[...Array(SHAPES - 1)].map((_, i) => `p${i + 1} * w${i + 1}`)].join(' + ');

const VERTEX = `
    ${attrs} attribute vec4 col;
    uniform float uT, uA, uB, uF, uPx, uLight; uniform vec2 uMouse;
    varying vec3 vC; varying float vA;
    void main(){
        float seed = col.w;
        float f = clamp((uF - seed * .3) / .7, 0., 1.);
        ${weights}
        vec3 pos = ${sum};
        float t = uT;
        // the desk: faders ride the mix, meters bounce, peaks and the master are red
        float isCap = 1. - step(.002, abs(position.y + .85));
        float isMeter = 1. - step(.002, abs(position.y + .95));
        float ch = floor((position.x + 4.76) / .56);
        float lvl = clamp(.42 + .28 * sin(t * 2.6 + ch * 1.3) + .18 * sin(t * 6.1 + ch * 2.7), .05, .98);
        pos.z += (.35 * sin(t * .7 + ch * 1.7) + .15 * sin(t * 1.9 + ch)) * isCap * w0;
        float mz = (1.4 - position.z) / 2.8;
        float lit = step(mz, lvl);
        float peak = step(.86, mz) * lit;
        float isCross = step(-.8, position.y) * w0; // only the cross rises above the desk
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
        vec2 sp = gl_Position.xy / gl_Position.w;
        float md = smoothstep(.35, 0., distance(sp, uMouse));
        gl_Position.xy += normalize(sp - uMouse + .0001) * md * .05 * gl_Position.w;
        gl_PointSize = (1.4 + seed * 2.2) * (1. + md * 1.5 + isCap * w0 * .6 + isCross * .7) * uPx * (8. / -mv.z) * (1. + uLight * .25);
        // dark: gold, blue and white light. light: ink navy, deep blue and amber.
        vec3 gold = mix(vec3(1., .82, .52), vec3(.63, .38, .03), uLight);
        vec3 blue = mix(vec3(.36, .78, 1.), vec3(.01, .41, .63), uLight);
        vec3 white = mix(vec3(1., .97, .9), vec3(.06, .09, .16), uLight);
        vec3 red = mix(vec3(1., .3, .3), vec3(.73, .11, .11), uLight);
        vec3 c = mix(gold, blue, w0 * .75 + w3 * .85 + w4 * .6 + w5 * .55 + w6 * .5 + w7 * .45 + w8 * .4 + w12 * .6);
        c = mix(c, white, w10 * .6 + w2 * .35 + w9 * .3 + isCap * w0 * .9);
        c = mix(c, red, w0 * (peak * isMeter + isCap * step(4.6, position.x)));
        c = mix(c, mix(gold, white, .3 * (1. - uLight)), isCross);
        c = mix(c, col.rgb * mix(1.15, .85, uLight), w1);
        vC = c;
        float a = (.35 + seed * .65) * (.55 + w0 * .55 + w2 * .35 + w10 * .35 + w1 * .45 + isCap * w0 * .5) * mix(1., 1.8, uLight);
        a *= mix(1., mix(.07, 1.2, lit), isMeter * w0);
        a *= 1. + isCross * (.9 + .35 * sin(t * 1.4));
        vA = a;
    }`;

const FRAGMENT = `
    varying vec3 vC; varying float vA;
    void main(){ float d = length(gl_PointCoord - .5); float a = smoothstep(.5, 0., d); gl_FragColor = vec4(vC, a * a * vA); }`;

export async function initLightScene(root) {
    const canvas = root.querySelector('[data-imm-canvas]');
    const chapters = [...root.querySelectorAll('[data-chapter]')];
    if (!canvas || chapters.length < 2) return;

    const html = document.documentElement;
    const small = Math.min(innerWidth, innerHeight) < 700;

    let renderer;
    try {
        renderer = new WebGLRenderer({ canvas, antialias: false, powerPreference: 'high-performance' });
    } catch {
        canvas.remove();
        return;
    }

    // Chapter rail (desktop): one link per chapter, the current one lit.
    const rail = root.querySelector('[data-imm-rail]');
    const railLinks = chapters.map((c) => {
        const a = document.createElement('a');
        a.href = '#' + (c.id || c.querySelector('[id]')?.id || '');
        a.innerHTML = '<span class="t-label"></span><i></i>';
        a.firstChild.textContent = c.dataset.chapter;
        rail?.appendChild(a);
        return a;
    });

    // Panels rise in as their chapter arrives (CSS hides them only while .imm-live is on).
    html.classList.add('imm-live');
    const io = new IntersectionObserver((entries) => entries.forEach((e) => e.isIntersecting && e.target.classList.add('in')), { threshold: 0.15 });
    chapters.forEach((c) => io.observe(c));

    const DPR = Math.min(devicePixelRatio, small ? 1.5 : 2);
    renderer.setPixelRatio(DPR);
    const scene = new Scene();
    scene.fog = new FogExp2(0x04060c, 0.04);
    const camera = new PerspectiveCamera(55, 1, 0.1, 200);

    const N = small ? 16000 : 34000;
    const { L, col } = buildShapes(N, await sampleLogo(canvas.dataset.logo));
    const geo = new BufferGeometry();
    L.forEach((a, i) => geo.setAttribute(i ? 'p' + i : 'position', new BufferAttribute(a, 3)));
    geo.setAttribute('col', new BufferAttribute(col, 4));

    const uni = {
        uT: { value: 0 }, uA: { value: 0 }, uB: { value: 0 }, uF: { value: 0 },
        uPx: { value: DPR }, uLight: { value: 0 }, uMouse: { value: new Vector2(9, 9) },
    };
    const mat = new ShaderMaterial({ uniforms: uni, transparent: true, depthWrite: false, blending: AdditiveBlending, vertexShader: VERTEX, fragmentShader: FRAGMENT });
    const cloud = new Points(geo, mat);
    cloud.frustumCulled = false; // positions move in the shader, the bounding sphere only knows shape 0
    scene.add(cloud);

    // Stars (dark) / dust (light)
    const SN = small ? 1200 : 2600, sp = new Float32Array(SN * 3);
    for (let i = 0; i < SN; i++) {
        const r = 40 + Math.random() * 60, t = Math.random() * 6.283, p = Math.acos(2 * Math.random() - 1);
        sp.set([r * Math.sin(p) * Math.cos(t), r * Math.cos(p), r * Math.sin(p) * Math.sin(t)], i * 3);
    }
    const sg = new BufferGeometry();
    sg.setAttribute('position', new BufferAttribute(sp, 3));
    const starMat = new PointsMaterial({ color: 0x9fb4d8, size: 1.2 * DPR, sizeAttenuation: false, transparent: true, opacity: 0.55, depthWrite: false, fog: false });
    const stars = new Points(sg, starMat);
    scene.add(stars);

    // Light beam behind the cross (His praise)
    const beamU = { uO: { value: 0 }, uLight: { value: 0 } };
    const beam = new Mesh(new PlaneGeometry(1.4, 26), new ShaderMaterial({
        transparent: true, depthWrite: false, blending: AdditiveBlending, uniforms: beamU,
        vertexShader: 'varying vec2 vU; void main(){ vU = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position,1.); }',
        fragmentShader: 'uniform float uO, uLight; varying vec2 vU; void main(){ float x = 1. - abs(vU.x - .5) * 2.; float y = smoothstep(0., .5, vU.y) * smoothstep(1., .55, vU.y); vec3 c = mix(vec3(1., .86, .6), vec3(.75, .5, .1), uLight); gl_FragColor = vec4(c, pow(x, 3.) * y * .45 * uO); }',
    }));
    beam.position.set(0, 0.6, -3);
    scene.add(beam);

    // Theme: follows the html.dark class the site toggle sets.
    function applyTheme() {
        const dark = html.classList.contains('dark');
        const bg = dark ? 0x04060c : 0xf4f1ea;
        renderer.setClearColor(bg, 1);
        scene.fog.color.setHex(bg);
        uni.uLight.value = beamU.uLight.value = dark ? 0 : 1;
        mat.blending = beam.material.blending = dark ? AdditiveBlending : NormalBlending;
        mat.needsUpdate = beam.material.needsUpdate = true;
        starMat.color.setHex(dark ? 0x9fb4d8 : 0x64748b);
        starMat.opacity = dark ? 0.55 : 0.35;
    }
    applyTheme();
    new MutationObserver(applyTheme).observe(html, { attributes: true, attributeFilter: ['class'] });

    const shapes = chapters.map((c) => Math.max(0, Math.min(SHAPES - 1, Number(c.dataset.shape) || 0)));
    const sides = chapters.map((c) => SIDE[c.dataset.side] ?? 0);
    const keys = chapters.map((_, i) => {
        const k = KEYS[shapes[i]];
        return { p: new Vector3(...k.p), l: new Vector3(...k.l), pb: new Vector3(...k.p), lb: new Vector3(...k.l) };
    });
    const look = new Vector3();

    let target = 0, cur = 0;
    function measure() {
        const y = scrollY + innerHeight * 0.5;
        let idx = 0;
        chapters.forEach((c, i) => {
            const r = c.getBoundingClientRect(), top = r.top + scrollY;
            if (y >= top) idx = i + Math.min(1, (y - top) / r.height);
        });
        target = Math.max(0, Math.min(chapters.length - 1, idx - 0.5));
        const n = Math.round(target);
        railLinks.forEach((a, i) => a.classList.toggle('on', i === n));
    }
    addEventListener('scroll', measure, { passive: true });

    const mouse = new Vector2(9, 9), par = new Vector2();
    addEventListener('pointermove', (e) => {
        mouse.set((e.clientX / innerWidth) * 2 - 1, -((e.clientY / innerHeight) * 2 - 1));
        par.copy(mouse);
    }, { passive: true });

    function size() {
        renderer.setSize(innerWidth, innerHeight, false);
        camera.aspect = innerWidth / innerHeight;
        camera.fov = camera.aspect < 0.8 ? 70 : 55;
        camera.updateProjectionMatrix();
        const wide = camera.aspect > 1.1;
        // Push the shape away from the text: text left -> shape right. Phones: shape above the text.
        keys.forEach((k, i) => {
            k.l.copy(k.lb);
            k.p.copy(k.pb);
            if (wide) k.l.x += sides[i] * 2.4;
            else if (shapes[i]) k.l.y -= 0.6;
            else { k.p.z += 2.6; k.p.y += 0.4; k.l.y += 1.5; }
        });
        measure();
    }
    addEventListener('resize', size);
    size();
    canvas.classList.add('is-on');

    const clock = new Clock();
    let visible = !document.hidden;
    document.addEventListener('visibilitychange', () => {
        visible = !document.hidden;
        clock.getDelta(); // no jump after the tab comes back
    });

    (function frame() {
        requestAnimationFrame(frame);
        if (!visible) return;
        const dt = Math.min(clock.getDelta(), 0.05);
        cur += (target - cur) * Math.min(1, dt * 3);
        const i = Math.min(keys.length - 2, Math.floor(cur)), f = cur - i, e = f * f * (3 - 2 * f);
        camera.position.lerpVectors(keys[i].p, keys[i + 1].p, e);
        look.lerpVectors(keys[i].l, keys[i + 1].l, e);
        camera.position.x += par.x * 0.35;
        camera.position.y += par.y * 0.2;
        camera.lookAt(look);
        uni.uA.value = shapes[i];
        uni.uB.value = shapes[i + 1];
        uni.uF.value = e;
        uni.uT.value += dt;
        uni.uMouse.value.lerp(mouse, 0.1);
        beamU.uO.value = (shapes[i] === 10 ? 1 - e : 0) + (shapes[i + 1] === 10 ? e : 0);
        stars.rotation.y += dt * 0.01;
        renderer.render(scene, camera);
    })();
}
