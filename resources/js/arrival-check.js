/**
 * Church arrival welcome on the website (brain/Features/arrival-alerts.md, components/arrival-check.blade.php).
 * For the iPhone home-screen app and phone browsers. While a page is open and location is already allowed, the phone compares where it is with
 * the church areas by itself; only "arrived at church X" goes to the site, which decides whether to welcome (the same cooldown as the apps).
 * Safari stops while the site is closed or the phone is locked, so this only works with the site open.
 * Never asks for location by itself: only the "Allow location" button in Settings does. Never runs inside the Android or iPhone app.
 */
const ASKED_KEY = 'cog-arrival:';
const ASK_AGAIN_MS = 60 * 60 * 1000;
const MOST_INACCURATE = 500;

/** Meters between two points on the earth. */
export function distanceMeters(a, b) {
    const rad = (deg) => (deg * Math.PI) / 180;
    const dLat = rad(b.latitude - a.latitude);
    const dLon = rad(b.longitude - a.longitude);
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.latitude)) * Math.cos(rad(b.latitude)) * Math.sin(dLon / 2) ** 2;

    return 2 * 6371000 * Math.asin(Math.min(1, Math.sqrt(h)));
}

/** The nearest church area the phone is in, or null. A rough fix may count up to 50 m extra; a very rough one counts for nothing. */
export function areaAt(areas, coords) {
    const accuracy = Number(coords?.accuracy ?? 0);
    if (!Number.isFinite(accuracy) || accuracy > MOST_INACCURATE) return null;

    let best = null;
    let bestDistance = Infinity;
    for (const area of areas) {
        const distance = distanceMeters(coords, area);
        if (distance <= area.radius + Math.min(accuracy, 50) && distance < bestDistance) {
            best = area;
            bestDistance = distance;
        }
    }

    return best;
}

/** Inside our Android app (its referrer) or our iPhone app (its user agent): they watch for arrivals themselves. */
export const isNativeApp = ({ userAgent = '', referrer = '', androidApp = '' }) =>
    userAgent.includes('COGAudioApp-iOS/') || (androidApp !== '' && (referrer === androidApp || referrer.startsWith(androidApp + '/')));

/** A link the pop-up may open: this site or https only. */
export const safeLink = (link, origin) => typeof link === 'string' && (link.startsWith(origin + '/') || /^https:\/\//i.test(link)) ? link : null;

function askedRecently(id, now) {
    try {
        return now - Number(localStorage.getItem(ASKED_KEY + id) || 0) < ASK_AGAIN_MS;
    } catch {
        return false;
    }
}

function rememberAsked(id, now) {
    try {
        localStorage.setItem(ASKED_KEY + id, String(now));
    } catch {
        // Private mode: the site's own cooldown still stops a second welcome.
    }
}

const permissionState = () =>
    navigator.permissions?.query ? navigator.permissions.query({ name: 'geolocation' }).then((status) => status.state, () => 'unknown') : Promise.resolve('unknown');

function popUp(root) {
    const pop = root.querySelector('[data-arrival-pop]');
    const link = pop.querySelector('[data-arrival-link]');
    pop.querySelector('[data-arrival-close]').addEventListener('click', () => (pop.hidden = true));

    return (welcome) => {
        pop.querySelector('[data-arrival-title]').textContent = welcome.title ?? '';
        pop.querySelector('[data-arrival-message]').textContent = welcome.message ?? '';
        const to = safeLink(welcome.link, location.origin);
        link.hidden = to === null;
        link.href = to ?? '#';
        pop.hidden = false;
    };
}

/** @returns {(position: GeolocationPosition) => Promise<'shown'|'here'|'not_near'|'failed'>} */
function checker(root, areas, show) {
    let busy = false;

    return async (position) => {
        const area = areaAt(areas, position.coords);
        if (!area) return 'not_near';
        if (askedRecently(area.id, Date.now())) return 'here';
        if (busy) return 'here';
        busy = true;
        try {
            const response = await fetch(root.dataset.url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
                body: JSON.stringify({ church: area.id }),
            });
            if (!response.ok) return 'failed';
            const answer = await response.json();
            rememberAsked(area.id, Date.now());
            if (answer.show) {
                show(answer);
                return 'shown';
            }

            return 'here';
        } catch {
            return 'failed';
        } finally {
            busy = false;
        }
    };
}

/** Follows the phone while the page is open and on screen; stops after the first church it finds. */
function watch(check) {
    let id = null;
    let done = false;
    const options = { enableHighAccuracy: true, maximumAge: 60000, timeout: 30000 };
    const stop = () => {
        if (id !== null) navigator.geolocation.clearWatch(id);
        id = null;
    };
    const start = () => {
        if (done || id !== null || document.visibilityState !== 'visible') return;
        id = navigator.geolocation.watchPosition(
            async (position) => {
                const result = await check(position);
                if (result === 'shown' || result === 'here') {
                    done = true;
                    stop();
                }
            },
            () => stop(),
            options,
        );
    };
    document.addEventListener('visibilitychange', () => (document.visibilityState === 'visible' ? start() : stop()));
    start();
}

/** Settings > Church arrival alerts: "Allow location" (the only place that asks) and "Check now". */
function locateCard(card, check) {
    const note = card.querySelector('[data-arrival-locate-note]');
    const button = card.querySelector('[data-arrival-locate-button]');
    const say = (key) => (note.textContent = note.dataset[key] ?? '');
    card.hidden = false;

    permissionState().then((state) => {
        if (state === 'denied') {
            say('blocked');
            button.hidden = true;
        } else if (state === 'granted') {
            say('allowed');
            button.textContent = button.dataset.check;
        } else {
            say('ask');
        }
    });

    button.addEventListener('click', () => {
        say('checking');
        button.disabled = true;
        navigator.geolocation.getCurrentPosition(
            async (position) => {
                const result = await check(position);
                say({ shown: 'allowed', here: 'here', not_near: 'notNear' }[result] ?? 'failed');
                button.textContent = button.dataset.check;
                button.disabled = false;
            },
            (error) => {
                say(error.code === 1 ? 'blocked' : 'failed');
                button.hidden = error.code === 1;
                button.disabled = false;
            },
            { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 },
        );
    });
}

export function initArrivalCheck() {
    const root = document.querySelector('[data-arrival-check]');
    if (!root || !window.isSecureContext || !('geolocation' in navigator)) return;
    // The Android app's referrer is only there on its first page, so this tab remembers it (sessionStorage is per tab).
    let native = isNativeApp({ userAgent: navigator.userAgent, referrer: document.referrer, androidApp: root.dataset.app ?? '' });
    try {
        if (native) sessionStorage.setItem('cog-native-app', '1');
        else native = sessionStorage.getItem('cog-native-app') === '1';
    } catch {
        // Nothing kept: the site's cooldown still stops a second welcome.
    }
    if (native) return;

    let areas;
    try {
        areas = JSON.parse(root.dataset.areas || '[]');
    } catch {
        return;
    }
    if (!Array.isArray(areas) || areas.length === 0) return;

    const check = checker(root, areas, popUp(root));
    const card = document.querySelector('[data-arrival-locate]');
    if (card) locateCard(card, check);

    permissionState().then((state) => {
        if (state === 'granted') watch(check);
    });
}
