// Marks the next (or live) service in the weekly timetable. Times are read from data-day (0 = Sunday)
// and data-time (24h HH:MM), always in Asia/Manila so the answer is the same for every visitor.
// data-live-minutes on #services sets how long a service counts as LIVE (default 90).
const ZONE = 'Asia/Manila';
const DEFAULT_LIVE_MINUTES = 90;
const REFRESH_MS = 60000;
const WEEK_MINUTES = 7 * 24 * 60;

const formatter = new Intl.DateTimeFormat('en-US', {
    timeZone: ZONE,
    year: 'numeric',
    month: 'numeric',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
});

// Manila wall-clock time in minutes since 1970-01-01, so a date like "2027-02-03" compares directly.
const minutesOf = (date) => Date.parse(date) / 60000;

export function manilaNow(at = new Date()) {
    const p = Object.fromEntries(formatter.formatToParts(at).map((part) => [part.type, Number(part.value)]));

    return Date.UTC(p.year, p.month - 1, p.day, p.hour, p.minute) / 60000;
}

const weekdayOf = (now) => new Date(now * 60000).getUTCDay();

// The live or next start of a weekly slot. A paused service (from) starts later; an ended one (until) gives null.
export function nextStart({ day, time, from, until }, now, liveMinutes) {
    const [h, m] = time.split(':').map(Number);
    const midnight = now - (now % 1440);
    let start = midnight + (Number(day) - weekdayOf(now) - 7) * 1440 + h * 60 + m;

    while (start + liveMinutes <= now || (from && start < minutesOf(from))) start += WEEK_MINUTES;

    return until && start >= minutesOf(until) + 1440 ? null : start;
}

// "Feb 3" when the start is a week or more away, so a paused service never looks like this week's.
export function farDate(start, now) {
    if (start - now < WEEK_MINUTES) return '';
    return new Date(start * 60000).toLocaleDateString('en-US', { timeZone: 'UTC', month: 'short', day: 'numeric' });
}

function update(slots, liveMinutes, card) {
    const now = manilaNow();
    let best = null;

    slots.forEach((slot) => {
        const { day, time, from } = slot.dataset;
        const start = nextStart(slot.dataset, now, liveMinutes);
        const live = start !== null && start <= now;
        // Earlier today and already over: marked past (dimmed) until the day ends. Paused services were not held.
        const [h, m] = time.split(':').map(Number);
        const over = now % 1440 >= h * 60 + m + liveMinutes;
        const past = Number(day) === weekdayOf(now) && over && !(from && now < minutesOf(from));

        slot.removeAttribute('data-state');
        slot.dataset.past = past ? 'true' : 'false';
        if (start !== null && (best === null || start < best.start)) {
            best = { slot, start, live, date: farDate(start, now) };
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
    set('[data-nc-day]', best.date ? `${dataset.dayName}, ${best.date}` : dataset.dayName);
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
    let best = null;

    slots.forEach((slot) => {
        const start = nextStart(slot, now, liveMinutes);
        if (start !== null && (best === null || start < best.start)) {
            best = { slot, start, live: start <= now, date: farDate(start, now) };
        }
    });

    if (!best) return;

    const url = hero.dataset.watchUrl;
    const state = best.live ? 'live' : 'next';
    hero.dataset.state = state;
    hero.querySelector('[data-hero-next-dot]')?.setAttribute('data-state', state);
    hero.querySelector('[data-hero-next-text]').textContent = best.live
        ? `LIVE NOW · ${best.slot.clock} SERVICE${url ? ' · WATCH →' : ''}`
        : `NEXT · ${best.slot.label}${best.date ? ` · ${best.date}` : ''}`;

    if (best.live && url) {
        hero.setAttribute('href', url);
        hero.setAttribute('target', '_blank');
        hero.setAttribute('rel', 'noopener noreferrer');
    } else {
        ['href', 'target', 'rel'].forEach((a) => hero.removeAttribute(a));
    }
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
