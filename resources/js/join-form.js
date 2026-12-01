import { lockScroll, unlockScroll } from './scroll-lock';

/**
 * Apply form (Alpine component "joinForm"), shared by the homepage modal and the inline /join form.
 *
 * - Homepage (sheet: true): components/join/form.blade.php teleports the overlay and panel to <body>, so no transformed,
 *   filtered or contained section can clip them. Below 640px: a bottom sheet (93dvh, swipe down on the handle closes).
 *   From 640px: a centred dialog (max 560px wide, 86dvh tall). Overlay z-join-overlay (90), sheet z-join-sheet (100).
 * - Open: page scroll locked (scroll-lock.js; Lenis pauses through the body class; position restored on close), the rest of
 *   the page inert, focus trapped, Esc / overlay tap / x close (confirm when answers are filled in). history.pushState on
 *   open; popstate (Android back) closes; a close from the UI goes back one history entry so none is left behind.
 * - Draft: every change is saved to localStorage (try/catch). Reopening keeps it; a successful send clears it.
 * - Keyboard: the overlay follows visualViewport, so the focused field and the footer stay on screen.
 * - Steps: client checks on blur and on CONTINUE. The server (StoreJoinApplicationRequest) stays the source of truth; its
 *   422 errors are mapped to fields and the first step with an error is shown. Without JS the form posts normally.
 * - sheet: false (/join page): the same steps as an inline card; no overlay, history or scroll lock.
 * - Opens from: the Apply button and role chips (openForm), the window event "join:open" ({ role }), and the URL:
 *   "#join?role=sound" or "?role=sound".
 */

const STEP_FIELDS = {
    1: ['roles'],
    2: ['full_name', 'contact_number', 'email', 'branch_id'],
    3: ['availability', 'experience', 'message', 'consent'],
};

const DRAFT_KEY = 'cog-join-draft';
const DRAFT_TTL = 7 * 24 * 60 * 60 * 1000;
const DRAFT_KEYS = ['roles', 'full_name', 'contact_number', 'email', 'branch_id', 'available_services', 'special_events', 'experience', 'message', 'consent'];
const SHEET_LAYOUT = '(max-width: 639.98px)';
const DRAG_CLOSE = 80;
const CLOSE_CONFIRM = 'Leave? Your answers are saved.';
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const MOBILE = /^9\d{9}$/;
const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

/** Digits only; a 63 country code (12 digits) or a leading 0 (11 digits) is dropped. Same rule as the server. */
export function normalizeMobile(value) {
    let digits = String(value ?? '').replace(/\D/g, '');
    if (digits.length === 12 && digits.startsWith('63')) digits = digits.slice(2);
    else if (digits.length === 11 && digits.startsWith('0')) digits = digits.slice(1);
    return digits;
}

/** Display while typing: "917 123 4567" (the +63 is a fixed prefix in the field). */
export function formatMobile(value) {
    let digits = String(value ?? '').replace(/\D/g, '');
    if (digits.length >= 12 && digits.startsWith('63')) digits = digits.slice(2);
    else if (digits.length > 1 && digits.startsWith('0')) digits = digits.slice(1);
    digits = digits.slice(0, 10);
    return [digits.slice(0, 3), digits.slice(3, 6), digits.slice(6)].filter(Boolean).join(' ');
}

const blank = () => ({
    roles: [],
    full_name: '',
    contact_number: '',
    email: '',
    branch_id: '',
    available_services: [],
    special_events: false,
    experience: '',
    message: '',
    consent: false,
    website: '',
});

const coarsePointer = () => window.matchMedia('(pointer: coarse)').matches;

export default (config) => {
    return {
        sheet: config.sheet,
        roles: config.roles,
        branches: config.branches,
        services: config.services,
        open: !config.sheet,
        step: 1,
        done: false,
        submitting: false,
        firstName: '',
        phone: '',
        formError: '',
        errors: {},
        data: {
            ...blank(),
            ...(config.old || {}),
            roles: [...((config.old || {}).roles || [])],
            available_services: [...((config.old || {}).available_services || [])].map(String),
        },
        locked: null,
        opener: null,
        pushed: false,
        ignorePop: false,
        drag: null,

        init() {
            const serverErrors = config.serverErrors || {};
            if (Object.keys(serverErrors).length) {
                this.errors = this.mapErrors(serverErrors);
                this.step = this.firstErrorStep() ?? 1;
            } else {
                this.restoreDraft();
            }

            // A single church is preselected.
            if (!this.data.branch_id && this.branches.length === 1) this.data.branch_id = String(this.branches[0].id);

            this.pruneServices();
            // Another church: drop ticked services that belong to the previous one (the server rejects them).
            this.$watch('data.branch_id', () => this.pruneServices());
            this.$watch('data', () => this.saveDraft());

            if (this.sheet) {
                window.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && this.open) {
                        event.preventDefault();
                        this.requestClose();
                    }
                });
                window.addEventListener('popstate', () => this.onPop());
                // Keyboard on phones: the overlay follows the visual viewport (iOS shrinks only that).
                const vv = window.visualViewport;
                if (vv) {
                    vv.addEventListener('resize', () => this.fit());
                    vv.addEventListener('scroll', () => this.fit());
                }
                window.addEventListener('resize', () => this.fit());
                // A field focused in the sheet: bring it into view once the keyboard has settled.
                document.addEventListener('focusin', () => this.open && setTimeout(() => this.revealField(), 250));
                // Server errors came back on a page load (no-JS post): show the sheet with them.
                if (Object.keys(serverErrors).length) this.$nextTick(() => this.openForm(null, null, false));
            }

            if (config.listen) {
                window.addEventListener('join:open', (event) => this.openForm(event.detail?.role ?? null, null, false));
                window.addEventListener('hashchange', () => this.openFromUrl());
                // Wait for layout to settle (fonts, pins) so the scroll lands on the section.
                setTimeout(() => this.openFromUrl(true), 350);
            }
        },

        // ---- opening and closing ----

        openFromUrl(initial = false) {
            const hash = decodeURIComponent(window.location.hash || '');
            const params = new URLSearchParams(window.location.search);
            let role = params.get('role');
            let wants = initial ? params.has('role') : false;

            if (hash.startsWith('#join')) {
                const query = hash.split('?')[1];
                if (query) role = new URLSearchParams(query).get('role') ?? role;
                wants = wants || hash.includes('?');
            }

            if (!wants) return;
            // A deep link lands on the section first, so closing returns there.
            this.openForm(role, null, true);
        },

        /**
         * Opens the sheet (homepage) or resets the inline form after a send. `role` is added to the selection.
         * `scroll` moves to the Join section first (deep links only).
         */
        openForm(role = null, opener = null, scroll = false) {
            if (role && this.roles.includes(role) && !this.data.roles.includes(role)) this.data.roles.push(role);
            if (role) this.step = 1;
            if (this.done) this.reset();
            if (!this.sheet || this.open) return;

            this.opener = opener || document.activeElement;
            if (scroll) document.getElementById('join')?.scrollIntoView({ block: 'start', behavior: 'instant' });
            this.open = true;
            this.locked = lockScroll({ keep: this.$refs.root });
            // One history entry per open: Android back closes the sheet instead of leaving the page.
            history.pushState({ joinSheet: true }, '', window.location.href);
            this.pushed = true;

            this.$nextTick(() => {
                this.fit();
                // Touch: focus the dialog itself, so the keyboard does not pop up over the layout.
                if (coarsePointer()) this.$refs.panel.focus({ preventScroll: true });
                else this.focusFirst();
            });
        },

        /** x, Esc and overlay tap. Asks first when answers are filled in. */
        requestClose() {
            if (!this.sheet || !this.open) return;
            if (!this.done && this.hasAnswers() && !window.confirm(CLOSE_CONFIRM)) return;
            this.close();
        },

        close() {
            if (!this.open) return;
            const opener = this.opener;
            this.opener = null;
            this.open = false;
            this.release();
            // The entry pushed on open is removed here; its popstate is ignored (ignorePop).
            if (this.pushed) {
                this.pushed = false;
                if (history.state?.joinSheet) {
                    this.ignorePop = true;
                    history.back();
                    // Never let a missed popstate swallow the next real back press.
                    setTimeout(() => (this.ignorePop = false), 500);
                }
            }
            this.$nextTick(() => opener?.focus?.({ preventScroll: true }));
        },

        /** Browser back (Android) while open: close, unless the user keeps answers and cancels. */
        onPop() {
            if (this.ignorePop) {
                this.ignorePop = false;
                return;
            }
            if (!this.open) return;
            if (!this.done && this.hasAnswers() && !window.confirm(CLOSE_CONFIRM)) {
                history.pushState({ joinSheet: true }, '', window.location.href);
                this.pushed = true;
                return;
            }
            this.pushed = false;
            this.close();
        },

        /** Unlocks the page (once per open). */
        release() {
            if (!this.locked) return;
            const token = this.locked;
            this.locked = null;
            this.drag = null;
            this.clearViewport();
            unlockScroll(token);
        },

        reset() {
            this.done = false;
            this.step = 1;
            this.errors = {};
            this.formError = '';
            const single = this.branches.length === 1 ? String(this.branches[0].id) : '';
            Object.assign(this.data, blank(), { branch_id: single });
        },

        // ---- keyboard and viewport ----

        /** Sizes the overlay to the visual viewport and keeps the focused field inside the scrolling body. */
        fit() {
            const root = this.$refs.root;
            const vv = window.visualViewport;
            if (!root || !vv || !this.sheet || !this.open) return;
            root.style.setProperty('--vv-top', `${vv.offsetTop}px`);
            root.style.setProperty('--vv-h', `${vv.height}px`);
            // Any viewport change while a field is focused: iOS shrinks only the visual viewport, Android
            // (interactive-widget=resizes-content) shrinks the whole page, so do not test for a "keyboard" height.
            requestAnimationFrame(() => this.revealField());
        },

        /** Scrolls the focused field into view inside the sheet body (above the sticky footer). */
        revealField() {
            const field = document.activeElement;
            if (!this.open || !field || !this.$refs.body?.contains(field) || !field.matches('input, select, textarea')) return;
            field.scrollIntoView({ block: 'nearest', behavior: 'instant' });
        },

        clearViewport() {
            ['--vv-top', '--vv-h'].forEach((name) => this.$refs.root?.style.removeProperty(name));
        },

        // ---- swipe down to close (phone sheet) ----

        dragStart(event) {
            if (!this.sheet || !this.open || !window.matchMedia(SHEET_LAYOUT).matches) return;
            // From the handle always; from the rest of the sheet only when the body is scrolled to the top.
            if (!event.target.closest('[data-drag-handle]') && this.$refs.body.scrollTop > 0) return;
            if (event.target.closest('input, select, textarea')) return;
            this.drag = { y: event.touches[0].clientY, dy: 0 };
        },

        dragMove(event) {
            if (!this.drag) return;
            this.drag.dy = Math.max(0, event.touches[0].clientY - this.drag.y);
            const panel = this.$refs.panel;
            panel.dataset.dragging = 'true';
            panel.style.setProperty('--drag', `${this.drag.dy}px`);
            if (this.drag.dy > 0 && event.cancelable) event.preventDefault();
        },

        dragEnd() {
            if (!this.drag) return;
            const { dy } = this.drag;
            this.drag = null;
            const panel = this.$refs.panel;
            delete panel.dataset.dragging;
            panel.style.removeProperty('--drag');
            if (dy > DRAG_CLOSE) this.requestClose();
        },

        /** Keeps Tab inside the dialog (the rest of the page is inert while open). */
        trapFocus(event) {
            if (!this.sheet || !this.open) return;
            const panel = this.$refs.panel;
            const items = [...panel.querySelectorAll(FOCUSABLE)].filter((el) => el.offsetParent !== null || el === document.activeElement);
            if (!items.length) return;
            const first = items[0];
            const last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            } else if (!panel.contains(document.activeElement)) {
                event.preventDefault();
                first.focus();
            }
        },

        focusFirst() {
            // Touch screens: no field focus on a step change (it would pop the keyboard).
            if (coarsePointer()) return;
            this.$refs.panel?.querySelector(`[data-step="${this.step}"] input, [data-step="${this.step}"] select, [data-step="${this.step}"] textarea`)?.focus({ preventScroll: true });
        },

        focusInvalid() {
            this.$nextTick(() => {
                const panel = this.$refs.panel;
                const target = panel?.querySelector(`[data-step="${this.step}"] [aria-invalid="true"]`) ?? panel?.querySelector(`[data-step="${this.step}"] input`);
                target?.focus({ preventScroll: true });
            });
        },

        get visibleServices() {
            const branch = Number(this.data.branch_id);
            return this.services.filter((service) => !branch || service.branch_id === branch);
        },

        // ---- draft (localStorage, never the honeypot) ----

        hasAnswers() {
            const d = this.data;
            return d.roles.length > 0
                || d.full_name.trim() !== ''
                || d.contact_number.trim() !== ''
                || d.email.trim() !== ''
                || d.available_services.length > 0
                || d.special_events
                || d.experience !== ''
                || d.message.trim() !== ''
                || d.consent
                || (this.branches.length > 1 && d.branch_id !== '');
        },

        saveDraft() {
            if (this.done) return;
            try {
                if (!this.hasAnswers()) {
                    localStorage.removeItem(DRAFT_KEY);
                    return;
                }
                const draft = Object.fromEntries(DRAFT_KEYS.filter((key) => key !== 'consent').map((key) => [key, this.data[key]]));
                draft.savedAt = Date.now();
                localStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
            } catch {
                // Private mode or storage full: the form still works without a draft.
            }
        },

        restoreDraft() {
            try {
                const raw = localStorage.getItem(DRAFT_KEY);
                if (!raw) return;
                const draft = JSON.parse(raw);
                if (!draft || typeof draft !== 'object') return;
                // Personal details on a possibly shared device: drafts older than 7 days are dropped.
                if (typeof draft.savedAt !== 'number' || Date.now() - draft.savedAt > DRAFT_TTL) {
                    localStorage.removeItem(DRAFT_KEY);
                    return;
                }
                if (Array.isArray(draft.roles)) this.data.roles = draft.roles.filter((role) => this.roles.includes(role));
                ['full_name', 'contact_number', 'email', 'branch_id', 'experience', 'message'].forEach((key) => {
                    if (typeof draft[key] === 'string') this.data[key] = draft[key];
                });
                if (Array.isArray(draft.available_services)) this.data.available_services = draft.available_services.map(String);
                if (typeof draft.special_events === 'boolean') this.data.special_events = draft.special_events;
            } catch {
                // Unreadable draft: start empty.
            }
        },

        clearDraft() {
            try {
                localStorage.removeItem(DRAFT_KEY);
            } catch {
                // Nothing stored.
            }
        },

        // ---- validation ----

        /** The friendly message for one field, or '' when it is fine. */
        fieldError(field) {
            const d = this.data;
            switch (field) {
                case 'roles':
                    return d.roles.length ? '' : 'Please choose at least one place to serve.';
                case 'full_name': {
                    const name = d.full_name.trim();
                    if (!name || name.split(/\s+/).length < 2) return 'Please add your first and last name.';
                    return name.length > 80 ? 'Please keep your name under 80 characters.' : '';
                }
                case 'contact_number': {
                    const digits = normalizeMobile(d.contact_number);
                    if (!digits) return 'Please add a mobile number we can reach.';
                    return MOBILE.test(digits) ? '' : 'Use a PH mobile number like 917 123 4567.';
                }
                case 'email': {
                    const email = d.email.trim();
                    if (!email) return 'Please add your email.';
                    return email.length <= 255 && EMAIL.test(email) ? '' : 'That email looks incomplete.';
                }
                case 'branch_id':
                    return d.branch_id ? '' : 'Please choose your church.';
                case 'availability':
                    return d.available_services.length || d.special_events ? '' : 'Please pick at least one time you are free.';
                case 'experience':
                    return d.experience ? '' : 'Please tell us your experience level.';
                case 'message':
                    return d.message.length > 500 ? 'Please keep your note under 500 characters.' : '';
                case 'consent':
                    return d.consent ? '' : 'Please tick the box so we can contact you.';
                default:
                    return '';
            }
        },

        /** Shows (or clears) the message for the given fields. True when all of them are fine. */
        validateFields(fields) {
            let valid = true;
            fields.forEach((field) => {
                const message = this.fieldError(field);
                if (message) {
                    this.errors[field] = message;
                    valid = false;
                } else {
                    delete this.errors[field];
                }
            });
            return valid;
        },

        validate(step) {
            return this.validateFields(STEP_FIELDS[step]);
        },

        /** Blur: check one field. */
        touch(field) {
            this.validateFields([field]);
        },

        /** Input: re-check only a field that already shows an error, so the message clears as soon as it is fixed. */
        live(field) {
            if (this.errors[field]) this.touch(field);
        },

        /** CONTINUE is enabled only when the step is valid (no messages shown here). */
        stepValid(step) {
            return STEP_FIELDS[step].every((field) => !this.fieldError(field));
        },

        error(field) {
            return this.errors[field] ?? '';
        },

        mapErrors(errors) {
            // available_services(.n) errors belong to the "When are you free?" choice on step 3.
            const field = (key) => {
                const base = key.replace(/\.\d+$/, '');
                return base === 'available_services' || base === 'special_events' ? 'availability' : base;
            };
            return Object.fromEntries(Object.entries(errors).map(([key, list]) => [field(key), Array.isArray(list) ? list[0] : list]));
        },

        pruneServices() {
            const allowed = new Set(this.visibleServices.map((service) => String(service.id)));
            const kept = this.data.available_services.filter((id) => allowed.has(String(id)));
            if (kept.length !== this.data.available_services.length) this.data.available_services = kept;
        },

        firstErrorStep() {
            return [1, 2, 3].find((step) => STEP_FIELDS[step].some((field) => this.errors[field])) ?? null;
        },

        onPhone(event) {
            const formatted = formatMobile(event.target.value);
            this.data.contact_number = formatted;
            event.target.value = formatted;
            this.live('contact_number');
        },

        // ---- steps ----

        next() {
            if (!this.validate(this.step)) {
                this.focusInvalid();
                return;
            }
            this.step += 1;
            this.$nextTick(() => this.focusFirst());
        },

        back() {
            if (this.step > 1) this.step -= 1;
            this.formError = '';
            this.$nextTick(() => this.focusFirst());
        },

        // ---- send ----

        async submit() {
            if (this.step < 3) return this.next();
            if (this.submitting) return;

            // Re-check every step (the user may have jumped back and edited).
            for (const step of [1, 2, 3]) {
                if (!this.validate(step)) {
                    this.step = step;
                    this.focusInvalid();
                    return;
                }
            }

            this.submitting = true;
            this.formError = '';

            try {
                const response = await fetch(config.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': this.$refs.form.querySelector('input[name="_token"]')?.value ?? '',
                    },
                    body: JSON.stringify({
                        roles: this.data.roles,
                        full_name: this.data.full_name.trim(),
                        contact_number: normalizeMobile(this.data.contact_number),
                        email: this.data.email.trim(),
                        branch_id: this.data.branch_id,
                        available_services: this.data.available_services.map(Number),
                        special_events: this.data.special_events,
                        experience: this.data.experience,
                        message: this.data.message,
                        consent: this.data.consent,
                        website: this.data.website,
                    }),
                });

                if (response.status === 422) {
                    const body = await response.json().catch(() => ({}));
                    this.errors = this.mapErrors(body.errors ?? {});
                    this.step = this.firstErrorStep() ?? this.step;
                    this.formError = 'Please check the highlighted answers.';
                    this.focusInvalid();
                } else if (response.status === 429) {
                    this.formError = 'Too many tries. Please wait a minute and try again.';
                } else if (response.status === 419) {
                    this.formError = 'This page has been open a while. Please refresh it and try again.';
                } else if (response.ok) {
                    const body = await response.json().catch(() => ({}));
                    this.firstName = body.first_name || this.data.full_name.trim().split(/\s+/)[0] || '';
                    this.phone = body.contact_number || `+63 ${formatMobile(this.data.contact_number)}`;
                    this.errors = {};
                    this.done = true;
                    this.clearDraft();
                    // Admin "View site" preview: the server saved nothing; say so (toast in the preview banner).
                    if (body.preview) window.dispatchEvent(new CustomEvent('site-toast', { detail: body.message }));
                    this.$nextTick(() => this.$refs.success?.focus());
                } else {
                    this.formError = 'Something went wrong. Please try again in a moment.';
                }
            } catch {
                this.formError = 'We could not reach the server. Please check your connection and try again.';
            } finally {
                this.submitting = false;
            }
        },
    };
};
