// Marks the next (or live) service in the weekly timetable. Times are read from data-day (0 = Sunday)
// and data-time (24h HH:MM), always in Asia/Manila so the answer is the same for every visitor.
// data-live-minutes on #services sets how long a service counts as LIVE (default 90).
const ZONE = 'Asia/Manila';
const DEFAULT_LIVE_MINUTES = 90;
const REFRESH_MS = 60000;
const WEEK_MINUTES = 7 * 24 * 60;
const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

const formatter = new Intl.DateTimeFormat('en-US', {
    timeZone: ZONE,
    weekday: 'short',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
});

function manilaNow() {
    const parts = Object.fromEntries(formatter.formatToParts(new Date()).map((p) => [p.type, p.value]));

    const day = DAYS.indexOf(parts.weekday);
    // An unexpected weekday label (a locale quirk): no answer, so callers leave the page as the server rendered it.
    return day === -1 ? null : day * 1440 + Number(parts.hour) * 60 + Number(parts.minute);
}

function update(slots, liveMinutes, card) {
    const now = manilaNow();
    if (now === null) return;
    const today = Math.floor(now / 1440);
    let best = null;

    slots.forEach((slot) => {
        const [h, m] = slot.dataset.time.split(':').map(Number);
        const day = Number(slot.dataset.day);
        const start = day * 1440 + h * 60 + m;
        const sinceStart = (now - start + WEEK_MINUTES) % WEEK_MINUTES;
        const live = sinceStart < liveMinutes;
        const untilStart = (start - now + WEEK_MINUTES) % WEEK_MINUTES;
        const distance = live ? -1 : untilStart;
        // Earlier today and already over: marked past (dimmed) until the day ends.
        const past = !live && day === today && now >= start + liveMinutes;

        slot.removeAttribute('data-state');
        slot.dataset.past = past ? 'true' : 'false';
        if (best === null || distance < best.distance) {
            best = { slot, distance, live };
        }
    });

    if (!best) return;

    slots.forEach((slot) => {
        if (slot !== best.slot && slot.dataset.past === 'true') {
            slot.dataset.state = 'past';
            const label = slot.querySelector('.js-led-label');
            if (label) label.textContent = 'DONE';
        }
    });

    best.slot.dataset.state = best.live ? 'live' : 'next';
    const label = best.slot.querySelector('.js-led-label');
    if (label) label.textContent = best.live ? 'LIVE NOW' : 'NEXT';

    if (card) updateCard(card, best);
}

// Big LIVE NOW / NEXT card in the services section. WATCH LIVE only exists while live (and when a link is set).
function updateCard(card, best) {
    const { dataset } = best.slot;
    const set = (selector, text) => {
        const el = card.querySelector(selector);
        if (el && text) el.textContent = text;
    };

    card.dataset.state = best.live ? 'live' : 'next';
    set('[data-nc-badge]', best.live ? 'Live now' : 'Next service');
    set('[data-nc-time]', dataset.clock);
    set('[data-nc-day]', dataset.dayName);
    set('[data-nc-name]', dataset.name);

    const ics = card.querySelector('[data-nc-ics]');
    if (ics && dataset.ics) ics.setAttribute('href', dataset.ics);

    const watch = card.querySelector('[data-nc-watch]');
    if (watch) watch.hidden = !(best.live && card.dataset.watchUrl);
}

// Hero badge + console screen: same live/next rule, from the JSON slots the server rendered.
function updateHero(hero, liveMinutes) {
    let slots;
    try {
        slots = JSON.parse(hero.dataset.slots || '[]');
    } catch {
        return;
    }

    const now = manilaNow();
    if (now === null) return;
    let best = null;

    slots.forEach((slot) => {
        const [h, m] = slot.time.split(':').map(Number);
        const start = slot.day * 1440 + h * 60 + m;
        const live = (now - start + WEEK_MINUTES) % WEEK_MINUTES < liveMinutes;
        const distance = live ? -1 : (start - now + WEEK_MINUTES) % WEEK_MINUTES;
        if (best === null || distance < best.distance) best = { slot, distance, live };
    });

    if (!best) return;

    const url = hero.dataset.watchUrl;
    const state = best.live ? 'live' : 'next';
    hero.dataset.state = state;
    hero.querySelector('[data-hero-next-dot]')?.setAttribute('data-state', state);
    hero.querySelector('[data-hero-next-text]').textContent = best.live
        ? `LIVE NOW · ${best.slot.clock} SERVICE${url ? ' · WATCH →' : ''}`
        : `NEXT · ${best.slot.label}`;

    if (best.live && url) {
        hero.setAttribute('href', url);
        hero.setAttribute('target', '_blank');
        hero.setAttribute('rel', 'noopener noreferrer');
    } else {
        ['href', 'target', 'rel'].forEach((a) => hero.removeAttribute(a));
    }

    const screen = document.querySelector('[data-hero-screen]');
    if (screen) screen.textContent = `${best.slot.label} SERVICE`;
}

export function initNextService() {
    const root = document.getElementById('services');
    const hero = document.querySelector('[data-hero-next]');
    const slots = root ? [...root.querySelectorAll('[data-day][data-time]')] : [];
    if (slots.length === 0 && !hero) return;

    const liveMinutes = Number(root?.dataset.liveMinutes || hero?.dataset.liveMinutes) || DEFAULT_LIVE_MINUTES;
    const refresh = () => {
        if (slots.length) update(slots, liveMinutes, root?.querySelector('[data-next-card]'));
        if (hero) updateHero(hero, liveMinutes);
    };
    let timer = 0;

    // Refreshes once a minute, only while the tab is visible. Coming back refreshes at once.
    const start = () => {
        if (timer || document.hidden) return;
        refresh();
        timer = window.setInterval(refresh, REFRESH_MS);
    };
    const stop = () => {
        window.clearInterval(timer);
        timer = 0;
    };

    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
    // Back-forward cache: the page is frozen on pagehide, so the timer stops and restarts when it is restored.
    window.addEventListener('pagehide', stop);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) start();
    });

    start();
}
