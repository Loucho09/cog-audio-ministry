/**
 * Phone messages (brain/Features/phone-push.md): the dashboard card and the "This phone" card in settings
 * (components/phone-push.blade.php). Plain JavaScript, because it runs on the site (app.js) and in the admin panel (admin-motion.js).
 *
 * The page starts with every state hidden and this file shows the right one: each [data-when] lists the states it belongs to.
 *   on           this phone is saved on the server for this user, and the browser agrees
 *   off          it can be turned on
 *   blocked      the person said no in the browser
 *   install      iPhone or iPad that is not opened from the home screen yet
 *   unsupported  this browser cannot do it
 */
const LATER_KEY = 'phone-push-later';
const LATER_MS = 30 * 24 * 60 * 60 * 1000;

/** @returns {'on'|'off'|'blocked'|'install'|'unsupported'} */
export function phoneState({ ios, standalone, supported, permission, saved }) {
    if (ios && !standalone) return 'install';
    if (!supported) return 'unsupported';
    if (permission === 'denied') return 'blocked';

    return saved && permission === 'granted' ? 'on' : 'off';
}

/** iPads say they are a Mac, but no Mac has a touch screen. */
export const isIos = ({ userAgent = '', platform = '', maxTouchPoints = 0 }) => /iPhone|iPad|iPod/.test(userAgent) || (platform === 'MacIntel' && maxTouchPoints > 1);

const toBytes = (text) => Uint8Array.from(atob(text.replace(/-/g, '+').replace(/_/g, '/')), (char) => char.charCodeAt(0));
const sameBytes = (a, b) => a.length === b.length && a.every((byte, i) => byte === b[i]);

async function fingerprint(text) {
    const hash = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(text));

    return [...new Uint8Array(hash)].map((byte) => byte.toString(16).padStart(2, '0')).join('');
}

const supported = () => window.isSecureContext && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

/** What the browser has now, or null. Never registers anything. */
async function currentPhone() {
    const worker = await navigator.serviceWorker.getRegistration('/');

    return (await worker?.pushManager?.getSubscription()) ?? null;
}

/**
 * True when the server knows this phone for this user. A phone the server turned off (signed out, new password, someone else's, other push
 * keys) is dropped here and stays off until the person taps "Turn on" again.
 */
async function isSaved(root) {
    const phone = await currentPhone();
    if (!phone) return false;

    const key = phone.options?.applicationServerKey;
    const ours = !key || sameBytes(new Uint8Array(key), toBytes(root.dataset.key));
    if (ours && root.dataset.saved !== '' && (await fingerprint(phone.endpoint)) === root.dataset.saved) return true;

    await phone.unsubscribe();

    return false;
}

async function send(root, method, url, body) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content || root.dataset.token;
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify(body),
    });
    if (!response.ok) throw Object.assign(new Error(`HTTP ${response.status}`), { status: response.status });

    return response.json();
}

async function turnOn(root) {
    // First thing in the tap: iPhones only ask right after a tap.
    if ((await Notification.requestPermission()) !== 'granted') return Notification.permission === 'denied' ? 'blocked' : 'notAllowed';

    await navigator.serviceWorker.register('/sw.js', { scope: '/' });
    const worker = await navigator.serviceWorker.ready;
    await (await worker.pushManager.getSubscription())?.unsubscribe();
    const phone = await worker.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: toBytes(root.dataset.key) });

    try {
        const encodings = PushManager.supportedContentEncodings ?? ['aes128gcm'];
        const { endpoint, keys } = phone.toJSON();
        await send(root, 'POST', root.dataset.url, { endpoint, keys, encoding: encodings.includes('aes128gcm') ? 'aes128gcm' : 'aesgcm' });
        root.dataset.saved = await fingerprint(endpoint);
    } catch (error) {
        await phone.unsubscribe().catch(() => {});
        throw error;
    }

    return 'nowOn';
}

async function turnOff(root) {
    const phone = await currentPhone();
    if (phone) {
        await send(root, 'DELETE', root.dataset.url, { endpoint: phone.endpoint });
        await phone.unsubscribe().catch(() => {});
    }
    root.dataset.saved = '';

    return 'nowOff';
}

async function test(root) {
    const phone = await currentPhone();
    const answer = phone ? await send(root, 'POST', root.dataset.testUrl, { endpoint: phone.endpoint }) : { sent: false, on: false };
    if (!answer.on) root.dataset.saved = '';

    return answer.sent ? 'testSent' : answer.on ? 'testNotSent' : 'testGone';
}

const actions = { on: turnOn, off: turnOff, test };

const hiddenForNow = () => {
    try {
        return Date.now() - Number(localStorage.getItem(LATER_KEY) || 0) < LATER_MS;
    } catch {
        return false;
    }
};

async function findState(root) {
    const ios = isIos(navigator);
    const standalone = navigator.standalone === true || window.matchMedia('(display-mode: standalone)').matches;
    const can = supported();

    return phoneState({
        ios,
        standalone,
        supported: can,
        permission: can ? Notification.permission : 'default',
        saved: can && !(ios && !standalone) && (await isSaved(root)),
    });
}

function show(root, state) {
    root.dataset.state = state;
    root.querySelectorAll('[data-when]').forEach((part) => {
        part.hidden = !part.dataset.when.split(' ').includes(state);
    });
}

function say(root, message) {
    const line = root.querySelector('[data-say]');
    line.textContent = message ? root.querySelector(`template[data-message="${message}"]`).content.textContent.trim() : '';
    line.hidden = !message;
}

async function run(root, button) {
    if (root.dataset.busy) return;
    root.dataset.busy = '1';
    button.setAttribute('aria-busy', 'true');
    say(root, null);

    let message;
    try {
        message = await actions[button.dataset.push](root);
    } catch (error) {
        console.error(error);
        message = error.status === 429 ? 'tooMany' : 'failed';
    }

    const state = await findState(root).catch(() => 'off');
    button.removeAttribute('aria-busy');
    delete root.dataset.busy;
    show(root, state);
    say(root, state === 'blocked' ? null : message);
    // The tapped button may be gone now: keep the keyboard and the screen reader in this card.
    if (button.offsetParent === null) root.focus({ preventScroll: true });
}

async function start(root) {
    const card = root.dataset.phonePush === 'card';
    const state = await findState(root).catch(() => 'unsupported');

    show(root, state);
    // The card is an offer: only while this phone is off (or an iPhone still has to be prepared) and "Not now" is over.
    if (card && (!['off', 'install'].includes(state) || hiddenForNow())) return;
    root.hidden = false;

    root.addEventListener('click', (event) => {
        const button = event.target.closest('[data-push]');
        if (!button) return;
        if (button.dataset.push !== 'later') {
            run(root, button);
            return;
        }
        try {
            localStorage.setItem(LATER_KEY, String(Date.now()));
        } catch {
            // Private window: hidden until the next page.
        }
        root.hidden = true;
    });
}

export function initPhonePush() {
    document.querySelectorAll('[data-phone-push]').forEach(start);

    // Signing out: the server forgets this phone by itself (App\Support\ThisPhone); this also clears the browser's side when there is time.
    document.addEventListener('submit', (event) => {
        if (!/\/logout$/.test(event.target.getAttribute('action') ?? '') || !supported()) return;
        currentPhone()
            .then((phone) => phone?.unsubscribe())
            .catch(() => {});
    });
}
