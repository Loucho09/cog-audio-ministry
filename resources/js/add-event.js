/**
 * Alpine data for the "Add event" sheet on the week board (resources/views/roster/board.blade.php).
 * Keeps the four answers (kind, what, when, who) and fills hidden inputs; the form posts normally to roster.events.store.
 * The − / + steppers and "Add role" are shared with the Spots sheet (role-steppers.js).
 * All rules are checked again by App\Services\RosterEvents on the server.
 *
 * config: { services, roles, hosts, slotPresets, monday, today, defaultDate, rolesUrl, csrf, board: {week, branch}, old, t }
 */
import roleSteppers from './role-steppers';

const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

function parseDay(value) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
    return m ? new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3])) : null;
}

function ymd(date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

function addDays(date, days) {
    const copy = new Date(date);
    copy.setDate(copy.getDate() + days);
    return copy;
}

function toMinutes(time) {
    const m = /^(\d{2}):(\d{2})$/.exec(time || '');
    return m ? Number(m[1]) * 60 + Number(m[2]) : null;
}

/** 18:00 → { text: '6', ap: 'PM' }, 18:30 → { text: '6:30', ap: 'PM' } */
function clock(total) {
    const mins = ((total % 1440) + 1440) % 1440;
    const h = Math.floor(mins / 60);
    const m = mins % 60;
    return { text: `${h % 12 || 12}${m ? `:${String(m).padStart(2, '0')}` : ''}`, ap: h >= 12 ? 'PM' : 'AM' };
}

export default function addEvent(config) {
    const old = config.old;
    const firstRole = config.roles[0];
    const presets = config.slotPresets ?? [];
    const oldSlot = (old?.slot_label ?? '').trim();

    return {
        ...roleSteppers(config),
        services: config.services,
        hosts: config.hosts,
        t: config.t,
        kind: old?.kind ?? 'special',
        serviceId: old?.service_id ? Number(old.service_id) : null,
        name: old?.name ?? '',
        host: old?.host_ministry ?? null,
        date: old?.date ?? config.defaultDate,
        time: old?.start_time ?? '18:00',
        minutes: old?.minutes ? Number(old.minutes) : 120,
        slots: old ? Object.fromEntries(Object.entries(old.slots ?? {}).map(([id, qty]) => [id, Number(qty)])) : (firstRole ? { [firstRole.id]: 1 } : {}),
        // Slot: '' = none, a preset ("PM"), or 'other' with slotCustom typed in.
        slotChoice: oldSlot === '' ? '' : (presets.includes(oldSlot) ? oldSlot : 'other'),
        slotCustom: oldSlot !== '' && !presets.includes(oldSlot) ? oldSlot : '',
        notesOpen: Boolean(old?.notes),
        notes: old?.notes ?? '',

        setKind(kind) {
            this.kind = kind;
            if (kind !== 'regular') this.serviceId = null;
            if (kind !== 'ministry') this.host = null;
        },

        pickService(service) {
            this.serviceId = service.id;
            this.time = service.time;
            this.minutes = 120;
            this.slots = { ...service.slots };
            this.date = this.dateFor(service.day);
        },

        /** The service's weekday inside the viewed week (not in the past), else its next date from today. */
        dateFor(weekday) {
            const today = parseDay(config.today);
            const monday = parseDay(config.monday);
            for (let i = 0; i < 7; i++) {
                const day = addDays(monday, i);
                if (day.getDay() === weekday && day >= today) return ymd(day);
            }
            for (let i = 0; i < 7; i++) {
                const day = addDays(today, i);
                if (day.getDay() === weekday) return ymd(day);
            }
            return this.date;
        },

        pickSlot(choice) {
            this.slotChoice = choice;
            if (choice === 'other') this.$nextTick(() => this.$refs.slotCustom?.focus());
        },

        /** The slot label sent to the server ('' = none). */
        get slotLabel() {
            return (this.slotChoice === 'other' ? this.slotCustom : this.slotChoice).trim().slice(0, 30);
        },

        get filledSlots() {
            return Object.entries(this.slots).filter(([, qty]) => qty > 0);
        },

        get people() {
            return this.filledSlots.reduce((sum, [, qty]) => sum + qty, 0);
        },

        get missing() {
            if (this.kind === 'regular' && !this.serviceId) return this.t.need_service;
            if (this.kind !== 'regular' && !this.name.trim()) return this.t.need_name;
            if (this.kind === 'ministry' && !this.host) return this.t.need_host;
            if (this.people === 0) return this.t.need_people;
            return '';
        },

        get valid() {
            return this.missing === '' && parseDay(this.date) !== null && toMinutes(this.time) !== null;
        },

        /** "Fri Dec 18 · 6–8 PM · 2 people", plus " · PM" when a slot is set. */
        get summary() {
            const day = parseDay(this.date);
            const start = toMinutes(this.time);
            if (!day || start === null) return '';
            const from = clock(start);
            const to = clock(start + this.minutes);
            const range = from.ap === to.ap ? `${from.text}–${to.text} ${to.ap}` : `${from.text} ${from.ap}–${to.text} ${to.ap}`;
            const word = this.people === 1 ? this.t.person : this.t.people;
            const slot = this.slotLabel ? ` · ${this.slotLabel}` : '';
            return `${DAYS[day.getDay()]} ${MONTHS[day.getMonth()]} ${day.getDate()} · ${range} · ${this.people} ${word}${slot}`;
        },

        /** Date tile in the footer summary: { day: 'FRI', num: 18, month: 'DEC' } (empty strings while the date is blank). */
        get tile() {
            const day = parseDay(this.date);
            if (!day) return { day: '', num: '', month: '' };
            return { day: DAYS[day.getDay()].toUpperCase(), num: day.getDate(), month: MONTHS[day.getMonth()].toUpperCase() };
        },

        /** Footer title: the typed name, the picked service, or config.t.new_event. */
        get title() {
            if (this.kind === 'regular') return this.services.find((s) => s.id === this.serviceId)?.name ?? this.t.new_event ?? '';
            return this.name.trim() || (this.t.new_event ?? '');
        },

        openNotes() {
            this.notesOpen = true;
            this.$nextTick(() => this.$refs.notes?.focus());
        },
    };
}
