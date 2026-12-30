import { forgetInvite, rememberInvite } from './invite-memory';
import { lockScroll, unlockScroll } from './scroll-lock';

/**
 * Apply form (Alpine component "joinForm"), shared by the homepage modal and the inline /join form.
 *
 * - Homepage (sheet: true): components/join/form.blade.php teleports the overlay and panel to <body>, so no transformed,
 *   filtered or contained section can clip them. Below 640px: a bottom sheet (93dvh, swipe down on the handle closes).
 *   From 640px: a centred dialog (max 560px wide, 86dvh tall). Overlay z-join-overlay (90), sheet z-join-sheet (100).
 * - Open: page scroll locked (scroll-lock.js; Lenis pauses through the body class; position restored on close), the rest of
 *   the page inert, focus trapped, Esc / overlay tap / x / swipe / back close. With answers filled in, closing first shows
 *   the in-sheet "Leave for now?" box (confirming); Leave closes and shows the "Draft saved" toast (outside the sheet,
 *   components/join/scope), Keep going returns to the form. history.pushState on open; popstate (Android back) closes;
 *   a close from the UI goes back one history entry so none is left behind.
 * - Draft: every change is saved to localStorage (try/catch). Reopening keeps it ("Welcome back" strip, Start over
 *   clears it); a successful send clears it.
 * - Keyboard: the overlay follows visualViewport, so the focused field and the footer stay on screen.
 * - Steps: client checks on blur and on CONTINUE. The server (StoreJoinApplicationRequest) stays the source of truth; its
 *   422 errors are mapped to fields and the first step with an error is shown. Without JS the form posts normally.
 * - sheet: false (/join page): the same steps as an inline card; no overlay, history or scroll lock.
 * - Opens from: the Apply button and role chips (openForm), the window event "join:open" ({ role }), and the URL:
 *   "#join?role=sound" or "?role=sound".
 */

const STEP_FIELDS = {
    1: ['roles'],
    2: ['full_name', 'contact_number', 'email', 'facebook_url', 'branch_id'],
    3: ['availability', 'visit_service_id', 'experience', 'message', 'consent'],
};

const DRAFT_KEY = 'cog-join-draft';
const DRAFT_TTL = 7 * 24 * 60 * 60 * 1000;
const DRAFT_KEYS = ['roles', 'full_name', 'contact_number', 'email', 'facebook_url', 'branch_id', 'available_services', 'visit_service_id', 'special_events', 'experience', 'message', 'heard_from', 'consent'];
const SHEET_LAYOUT = '(max-width: 639.98px)';
const DRAG_CLOSE = 80;
const TOAST_MS = 6000;
const SEND_TIMEOUT_MS = 30000; // same as submit-guard.js; sending again is safe, the server saves one application per email
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const MOBILE = /^9\d{9}$/;
// Same hosts as App\Support\FacebookUrl; the server does the full check.
const FACEBOOK = /^(https?:\/\/)?((www|m|web|mbasic|touch)\.)?(facebook\.com|fb\.com)\/[^\s]+$/i;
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
    facebook_url: '',
    branch_id: '',
    available_services: [],
    visit_service_id: '',
    special_events: false,
    experience: '',
    message: '',
    heard_from: '',
    inviter_id: '',
    consent: false,
    website: '',
});

const coarsePointer = () => window.matchMedia('(pointer: coarse)').matches;

export default (config) => {
    config.ref = rememberInvite(config.ref);

    return {
        sheet: config.sheet,
        roles: config.roles,
        branches: config.branches,
        services: config.services,
        open: !config.sheet,
        step: 1,
        done: false,
        submitting: false,
        // "Who invited you?" search (optional; hidden when an invite link is used).
        hasInviteLink: Boolean(config.ref),
        inviterQuery: '',
        inviterLabel: '',
        inviterResults: [],
        inviterTimer: null,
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
        // "Leave for now?" box inside the sheet, and the element to refocus on Keep going.
        confirming: false,
        confirmReturn: null,
        // "Draft saved" toast after Leave (step shown in it, opener reused by Continue).
        toast: false,
        toastStep: 1,
        toastOpener: null,
        toastTimer: null,
        // "Welcome back" strip: a restored draft, or answers kept after Leave.
        resumed: false,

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
                        // The box first: Esc returns to the form.
                        if (this.confirming) this.keepGoing();
                        else this.requestClose();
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

            this.hideToast();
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

        /** x, Esc, overlay tap and swipe. Shows the "Leave for now?" box first when answers are filled in. */
        requestClose() {
            if (!this.sheet || !this.open || this.confirming) return;
            if (!this.done && this.hasAnswers()) {
                this.askLeave();
                return;
            }
            this.close();
        },

        /** Opens the in-sheet box; Keep going has the focus. */
        askLeave() {
            if (this.confirming) return;
            const active = document.activeElement;
            this.confirmReturn = this.$refs.panel?.contains(active) ? active : null;
            this.confirming = true;
            this.$nextTick(() => this.$refs.keepGoing?.focus({ preventScroll: true }));
        },

        /** Box: Keep going, Esc or a tap on the dim layer. Back to the form, focus where it was. */
        keepGoing() {
            if (!this.confirming) return;
            const target = this.confirmReturn;
            this.confirming = false;
            this.confirmReturn = null;
            this.$nextTick(() => {
                if (target && target.offsetParent !== null) target.focus({ preventScroll: true });
                else this.$refs.panel?.focus({ preventScroll: true });
            });
        },

        /** Box: Leave. Closes the sheet (answers stay saved) and shows the "Draft saved" toast. */
        leave() {
            const kept = !this.done && this.hasAnswers();
            const opener = this.opener;
            this.confirming = false;
            this.confirmReturn = null;
            this.close();
            if (!kept) return;
            this.resumed = true;
            this.saveDraft();
            this.showToast(opener);
        },

        showToast(opener = null) {
            this.toastStep = this.step;
            this.toastOpener = opener;
            this.toast = true;
            this.startToastTimer();
        },

        startToastTimer() {
            clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => this.hideToast(), TOAST_MS);
        },

        /** Hover or focus on the toast holds it; leaving restarts the timer. */
        holdToast() {
            clearTimeout(this.toastTimer);
        },

        hideToast() {
            clearTimeout(this.toastTimer);
            this.toastTimer = null;
            this.toast = false;
        },

        /** Toast: Continue. Reopens the sheet on the same step. */
        resume() {
            const opener = this.toastOpener;
            this.toastOpener = null;
            this.hideToast();
            this.openForm(null, opener, false);
        },

        /** Strip: Start over. Clears the draft and the answers, back to step 1. */
        startOver() {
            this.clearDraft();
            this.reset();
            this.resumed = false;
            this.$nextTick(() => {
                if (coarsePointer() && this.sheet) this.$refs.panel?.focus({ preventScroll: true });
                else this.$refs.panel?.querySelector('[data-step="1"] input')?.focus({ preventScroll: true });
            });
        },

        close() {
            if (!this.open) return;
            this.confirming = false;
            this.confirmReturn = null;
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

        /** Browser back (Android) while open: close; with answers, stay open (entry pushed again) and show the box. */
        onPop() {
            if (this.ignorePop) {
                this.ignorePop = false;
                return;
            }
            if (!this.open) return;
            if (!this.done && this.hasAnswers()) {
                history.pushState({ joinSheet: true }, '', window.location.href);
                this.pushed = true;
                this.askLeave();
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
            this.resumed = false;
            this.step = 1;
            this.errors = {};
            this.formError = '';
            const single = this.branches.length === 1 ? String(this.branches[0].id) : '';
            Object.assign(this.data, blank(), { branch_id: single });
        },

        // ---- keyboard and viewport ----

        /** Matches after 2 letters, a short pause after typing. Only short names come back from the server. */
        findInviters() {
            clearTimeout(this.inviterTimer);
            this.data.inviter_id = '';
            this.inviterLabel = '';
            const q = this.inviterQuery.trim();
            if (q.length < 2 || !config.invitersUrl) {
                this.inviterResults = [];
                return;
            }
            this.inviterTimer = setTimeout(async () => {
                try {
                    const response = await fetch(`${config.invitersUrl}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
                    this.inviterResults = response.ok ? ((await response.json()).results ?? []) : [];
                } catch (e) {
                    this.inviterResults = [];
                }
            }, 250);
        },

        pickInviter(person) {
            this.data.inviter_id = String(person.id);
            this.inviterLabel = person.label;
            this.inviterQuery = person.label;
            this.inviterResults = [];
        },

        clearInviter() {
            this.data.inviter_id = '';
            this.inviterLabel = '';
            this.inviterQuery = '';
            this.inviterResults = [];
        },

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
            if (!this.sheet || !this.open || this.confirming || !window.matchMedia(SHEET_LAYOUT).matches) return;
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

        /** Keeps Tab inside the dialog, or inside the "Leave for now?" box while it is open. */
        trapFocus(event) {
            if (!this.sheet || !this.open) return;
            const panel = this.confirming ? this.$refs.confirm : this.$refs.panel;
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
                || d.facebook_url.trim() !== ''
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
                ['full_name', 'contact_number', 'email', 'facebook_url', 'branch_id', 'visit_service_id', 'experience', 'message', 'heard_from'].forEach((key) => {
                    if (typeof draft[key] === 'string') this.data[key] = draft[key];
                });
                if (Array.isArray(draft.available_services)) this.data.available_services = draft.available_services.map(String);
                if (typeof draft.special_events === 'boolean') this.data.special_events = draft.special_events;
                this.resumed = this.hasAnswers();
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
                case 'facebook_url': {
                    const link = d.facebook_url.trim();
                    if (!link) return 'Please add your Facebook profile link so the team knows who you are.';
                    return link.length <= 255 && FACEBOOK.test(link) ? '' : 'Paste the link of your Facebook profile, like facebook.com/yourname.';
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
            if (this.data.visit_service_id && !allowed.has(String(this.data.visit_service_id))) this.data.visit_service_id = '';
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
            // Not AbortSignal.timeout(): older phones do not have it, and every send would fail there.
            const controller = new AbortController();
            const timer = setTimeout(() => controller.abort(), SEND_TIMEOUT_MS);

            try {
                const response = await fetch(config.action, {
                    method: 'POST',
                    signal: controller.signal,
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
                        facebook_url: this.data.facebook_url.trim(),
                        branch_id: this.data.branch_id,
                        available_services: this.data.available_services.map(Number),
                        visit_service_id: this.data.visit_service_id ? Number(this.data.visit_service_id) : null,
                        special_events: this.data.special_events,
                        experience: this.data.experience,
                        message: this.data.message,
                        heard_from: this.data.heard_from,
                        consent: this.data.consent,
                        website: this.data.website,
                        ref: config.ref || '',
                        inviter_id: config.ref ? null : this.data.inviter_id || null,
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
                    this.resumed = false;
                    this.clearDraft();
                    if (!body.preview) forgetInvite();
                    // Admin "View site" preview: the server saved nothing; say so (toast in the preview banner).
                    if (body.preview) window.dispatchEvent(new CustomEvent('site-toast', { detail: body.message }));
                    this.$nextTick(() => this.$refs.success?.focus());
                } else {
                    this.formError = 'Something went wrong. Please try again in a moment.';
                }
            } catch {
                this.formError = 'We could not reach the server. Please check your connection and try again.';
            } finally {
                clearTimeout(timer);
                this.submitting = false;
            }
        },
    };
};
