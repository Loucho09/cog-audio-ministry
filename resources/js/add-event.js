/**
 * Alpine data for the "Add event" sheet on the week board (resources/views/roster/board.blade.php).
 * Keeps the four answers (kind, what, when, who) and fills hidden inputs; the form posts normally to roster.events.store.
 * The − / + steppers and "Add role" are shared with the Spots sheet (role-steppers.js).
 * All rules are checked again by App\Services\RosterEvents on the server.
 *
 * Edit mode: an event card's Edit button dispatches edit-event with that event's answers, then opens the sheet; the same form
 * then sends PATCH to roster.events.update (formAction), and "Delete event" sends the delete form to roster.events.remove.
 * Opening the sheet from an Add button afterwards starts a fresh event again.
 *
 * config: { services, roles, hosts, slotPresets, monday, today, defaultDate, rolesUrl, csrf, storeUrl, updateUrl, removeUrl,
 *           board: {week, branch}, old, t }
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

/** The sheet's answers from saved values (old input after an error, an event to edit) or a fresh event. */
export function answers(config, values) {
    const firstRole = config.roles[0];
    const presets = config.slotPresets ?? [];
    const slot = (values?.slot_label ?? '').trim();

    return {
        editId: values?.edit_event ? Number(values.edit_event) : null,
        kind: values?.kind ?? 'special',
        serviceId: values?.service_id ? Number(values.service_id) : null,
        name: values?.name ?? '',
        preacher: values?.preacher ?? '',
        host: values?.host_ministry ?? null,
        date: values?.date ?? config.defaultDate,
        time: values?.start_time ?? '18:00',
        minutes: values?.minutes ? Number(values.minutes) : 120,
        slots: values
            ? Object.fromEntries(Object.entries(values.slots ?? {}).map(([id, qty]) => [id, Number(qty)]))
            : firstRole
              ? { [firstRole.id]: 1 }
              : {},
        // Slot: '' = none, a preset ("PM"), or 'other' with slotCustom typed in.
        slotChoice: slot === '' ? '' : presets.includes(slot) ? slot : 'other',
        slotCustom: slot !== '' && !presets.includes(slot) ? slot : '',
        notesOpen: Boolean(values?.notes),
        notes: values?.notes ?? '',
        confirmDelete: false,
    };
}

export default function addEvent(config) {
    return {
        ...roleSteppers(config),
        services: config.services,
        hosts: config.hosts,
        t: config.t,
        ...answers(config, config.old),
        editing: false,

        /** Edit button on an event card: fill the answers from that event (the sheet opens right after). */
        startEdit(event) {
            Object.assign(this, answers(config, { ...event, edit_event: event.id }));
            this.editing = true;
        },

        /** The sheet opened: from Edit keep the event; from an Add button start fresh if an edit was left open. */
        opened() {
            if (this.editing) {
                this.editing = false;
            } else if (this.editId) {
                Object.assign(this, answers(config, null));
            }
        },

        get formAction() {
            return this.editId ? config.updateUrl.replace('__ID__', this.editId) : config.storeUrl;
        },

        get deleteAction() {
            return this.editId ? config.removeUrl.replace('__ID__', this.editId) : '';
        },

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
            const daysLater = Math.floor((start + this.minutes) / 1440);
            const endDay = addDays(day, daysLater);
            const range =
                daysLater > 0
                    ? `${from.text} ${from.ap}–${DAYS[endDay.getDay()]} ${MONTHS[endDay.getMonth()]} ${endDay.getDate()} ${to.text} ${to.ap}`
                    : from.ap === to.ap
                      ? `${from.text}–${to.text} ${to.ap}`
                      : `${from.text} ${from.ap}–${to.text} ${to.ap}`;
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
