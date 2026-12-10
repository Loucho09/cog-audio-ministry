/**
 * Alpine data for the "Spots" sheet on the empty week board (resources/views/roster/partials/spots-sheet.blade.php).
 * One sheet for every service: a list button dispatches open-spots with the service id. Keeps the answers and fills hidden
 * inputs; the form posts normally to roster.service-spots.store, and App\Services\ServiceSpots checks every rule.
 *
 * config: { services: [{ id, name, day, num, month, time, slots }], roles, rolesUrl, csrf, board: {week, branch}, old, t }
 */
import roleSteppers from './role-steppers';

const SHEET = 'service-spots';
const sum = (slots) => Object.values(slots).reduce((total, people) => total + people, 0);

export default function serviceSpots(config) {
    const old = config.old;

    return {
        ...roleSteppers(config),
        services: config.services,
        t: config.t,
        serviceId: old?.service_id ?? null,
        slots: { ...(old?.slots ?? {}) },
        also: [...(old?.also_for ?? [])],
        // Messages of the last save belong to the service they were about: gone once a service is opened again.
        showErrors: Boolean(old),
        newRoleOpen: config.roles.length === 0,

        /** After a mistake the board opens the sheet itself. */
        init() {
            if (old) this.focusSheet();
        },

        load(id) {
            this.serviceId = id;
            this.slots = { ...this.service.slots };
            this.also = [];
            this.showErrors = false;
            this.newRoleOpen = this.roles.length === 0;
            this.newRoleName = '';
            this.roleError = '';
            this.$refs.body.scrollTop = 0;
            this.$dispatch('open-sheet', SHEET);
            this.focusSheet();
        },

        /** The dialog can take focus only once it is visible, so try for a second. With no roles yet, the new role name gets it. */
        focusSheet(tries = 20) {
            setTimeout(() => {
                const panel = document.getElementById(SHEET);
                (this.newRoleOpen ? this.$refs.newRole : panel)?.focus();
                if (tries > 0 && !panel?.contains(document.activeElement)) this.focusSheet(tries - 1);
            }, 50);
        },

        get service() {
            return this.services.find((s) => s.id === this.serviceId) ?? { name: '', day: '', num: '', month: '', time: '', slots: {} };
        },

        /** The services "Same spots for others?" offers: those without spots. */
        get others() {
            return this.services.filter((s) => s.id !== this.serviceId && sum(s.slots) === 0);
        },

        get ticked() {
            return this.others.filter((s) => this.also.includes(s.id)).map((s) => s.id);
        },

        toggle(id) {
            this.also = this.also.includes(id) ? this.also.filter((other) => other !== id) : [...this.also, id];
        },

        get allTicked() {
            return this.others.length > 0 && this.ticked.length === this.others.length;
        },

        toggleAll() {
            this.also = this.allTicked ? [] : this.others.map((s) => s.id);
        },

        get people() {
            return sum(this.slots);
        },

        get hadSpots() {
            return sum(this.service.slots) > 0;
        },

        get summary() {
            return this.people ? `${this.people} ${this.people === 1 ? this.t.spot : this.t.spots}` : this.t.sum_none;
        },

        get summaryNote() {
            if (!this.people) return this.hadSpots ? this.t.sum_removes : this.t.sum_start;
            return this.ticked.length ? this.t.sum_many.replace('__N__', this.ticked.length + 1) : this.t.sum_one;
        },
    };
}
