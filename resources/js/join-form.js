import { lockScroll, unlockScroll } from './scroll-lock';

/**
 * Join form (Alpine component "joinForm"), used by the homepage Join section and the /join page, so both stay in sync.
 *
 * - Three steps with client-side required checks; the server (StoreJoinApplicationRequest) stays the source of truth
 *   and its 422 errors are shown on the step that owns the field.
 * - Below 1024px the form is a modal: a bottom sheet on phones (< 768px), a centred dialog on tablets (768-1023px).
 *   From 1024px it is an inline card that is always visible. On /join (sheet: false) it is always inline.
 * - While it is a modal, its host (backdrop + panel) is moved to the end of <body>. Homepage sections below the hero use
 *   content-visibility on phones and tablets (app.css), which makes each section the containing block of its
 *   position: fixed children, so a fixed sheet left inside #join is placed against the section, not the screen.
 *   From 1024px the host goes back to its place in the section. (Alpine keeps a moved node's bindings.)
 * - Open: page scroll locked (position restored on close), the rest of the page inert, focus trapped, Esc / backdrop /
 *   swipe down (phone) close it, focus returns to the opener. Touch devices do not autofocus a field (no keyboard pop).
 * - Opens from: the Apply button and role chips (openForm), the window event "join:open" ({ role }),
 *   and the URL: "#join?role=sound" or "?role=sound".
 */
const STEP_FIELDS = {
    1: ['full_name', 'contact_number', 'email'],
    2: ['role', 'branch_id'],
    3: ['experience', 'available_services', 'message', 'consent'],
};

// Philippine mobile number: 09XX XXX XXXX or +63 9XX XXX XXXX (spaces or dashes optional). Same rule as the server.
const PHONE = /^(?:09\d{2}|\+63[\s-]?9\d{2})[\s-]?\d{3}[\s-]?\d{4}$/;

const DESKTOP = '(min-width: 1024px)';
const PHONE_LAYOUT = '(max-width: 767.98px)';
const DRAG_CLOSE = 80;
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

export default (config) => {
    // The form's own elements, kept outside Alpine's reactive data (DOM nodes must not be proxied). $refs cannot be used
    // once the host is moved to <body>: it resolves from the element a handler runs on, which is then outside the component.
    const els = {};

    return {
        sheet: config.sheet,
        roles: config.roles,
        branches: config.branches,
        services: config.services,
        open: !config.sheet,
        desktop: window.matchMedia(DESKTOP).matches,
        anchor: null,
        drag: null,
        locked: false,
        step: 1,
        done: false,
        submitting: false,
        message: '',
        formError: '',
        errors: {},
        opener: null,
        data: {
            full_name: '',
            contact_number: '',
            email: '',
            role: '',
            branch_id: '',
            experience: '',
            available_services: [],
            message: '',
            consent: false,
            website: '',
            ...config.old,
        },

        init() {
            const mq = window.matchMedia(DESKTOP);
            mq.addEventListener('change', (event) => {
                this.desktop = event.matches;
                if (this.desktop) {
                    // Into the inline layout while open: release the page; the card is simply shown inline.
                    this.release();
                    this.open = true;
                } else if (this.sheet) {
                    // Back to a modal (rotate or resize below 1024px): start closed so nothing is left half-open.
                    this.open = false;
                }
                this.place();
            });
            if (this.sheet && this.desktop) this.open = true;
            // After Alpine has initialised the children: a node moved out of the component before that is never bound.
            this.$nextTick(() => {
                ['host', 'panel', 'form', 'success'].forEach((name) => (els[name] = this.$refs[name]));
                this.place();
            });

            // Keyboard on phones: keep the panel above it (iOS shrinks only the visual viewport) and the field in view.
            const vv = window.visualViewport;
            if (vv && this.sheet) {
                const fit = () => this.fitViewport();
                vv.addEventListener('resize', fit);
                vv.addEventListener('scroll', fit);
            }

            if (Object.keys(config.serverErrors || {}).length) {
                this.errors = config.serverErrors;
                this.step = this.firstErrorStep() ?? 1;
            }

            // Branch with a single choice is preselected.
            if (!this.data.branch_id && this.branches.length === 1) this.data.branch_id = String(this.branches[0].id);

            if (config.listen) {
                window.addEventListener('join:open', (event) => this.openFromEvent(event.detail?.role, null));
                window.addEventListener('hashchange', () => this.openFromUrl());
                // Wait for layout to settle (fonts, pins) so the scroll lands on the section.
                setTimeout(() => this.openFromUrl(true), 350);
            }
        },

        /** True when the form is currently hidden on a phone (the closed sheet). */
        get hidden() {
            return this.sheet && !this.desktop && !this.open;
        },

        get isSheet() {
            return this.sheet && !this.desktop;
        },

        ref(name) {
            return els[name] ?? this.$refs[name];
        },

        /** Modal host (backdrop + panel): at the end of <body> below 1024px, back in the section from 1024px. */
        place() {
            const host = this.ref('host');
            if (!this.sheet || !host) return;
            if (!this.anchor) {
                this.anchor = document.createComment('join-form');
                host.before(this.anchor);
            }
            if (this.desktop) {
                if (host.previousSibling !== this.anchor) this.anchor.after(host);
            } else if (host.parentElement !== document.body) {
                document.body.append(host);
            }
        },

        fitViewport() {
            const panel = this.ref('panel');
            const vv = window.visualViewport;
            if (!panel || !vv || !this.isSheet || !this.open) return;
            const keyboard = Math.max(0, window.innerHeight - vv.height - vv.offsetTop);
            panel.style.setProperty('--vv-h', `${vv.height}px`);
            panel.style.setProperty('--vv-top', `${vv.offsetTop}px`);
            panel.style.setProperty('--kb', `${keyboard}px`);
            const field = document.activeElement;
            if (keyboard > 0 && field && panel.contains(field) && field.matches('input, select, textarea')) {
                field.scrollIntoView({ block: 'nearest', behavior: 'instant' });
            }
        },

        clearViewport() {
            ['--vv-h', '--vv-top', '--kb', '--drag'].forEach((name) => this.ref('panel')?.style.removeProperty(name));
        },

        // ---- swipe down to close (phone sheet) ----
        dragStart(event) {
            if (!this.isSheet || !this.open || !window.matchMedia(PHONE_LAYOUT).matches) return;
            // From the handle always; from the rest of the sheet only when its content is scrolled to the top.
            if (this.ref('panel').scrollTop > 0 && !event.target.closest('[data-drag-handle]')) return;
            if (event.target.closest('input, select, textarea')) return;
            this.drag = { y: event.touches[0].clientY, dy: 0 };
        },

        dragMove(event) {
            if (!this.drag) return;
            this.drag.dy = Math.max(0, event.touches[0].clientY - this.drag.y);
            const panel = this.ref('panel');
            panel.dataset.dragging = 'true';
            panel.style.setProperty('--drag', `${this.drag.dy}px`);
            if (this.drag.dy > 0 && event.cancelable) event.preventDefault();
        },

        dragEnd() {
            if (!this.drag) return;
            const { dy } = this.drag;
            this.drag = null;
            const panel = this.ref('panel');
            delete panel.dataset.dragging;
            panel.style.removeProperty('--drag');
            if (dy > DRAG_CLOSE) this.close();
        },

        get visibleServices() {
            const branch = Number(this.data.branch_id);
            return this.services.filter((service) => !branch || service.branch_id === branch);
        },

        get roleLabel() {
            return this.roles.find((role) => role.value === this.data.role)?.label ?? '';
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
            this.openFromEvent(role, null, true);
        },

        openFromEvent(role, opener, scroll = true) {
            // Below 1024px scroll first: the lock saves the scroll position, and closing returns to the Join section.
            if (scroll && !this.desktop && !this.open) document.getElementById('join')?.scrollIntoView({ block: 'start', behavior: 'instant' });
            this.openForm(role, opener);
            if (scroll && this.desktop) document.getElementById('join')?.scrollIntoView({ block: 'start', behavior: 'smooth' });
        },

        openForm(role = null, opener = null) {
            if (role && this.roles.some((r) => r.value === role)) {
                this.data.role = role;
                delete this.errors.role;
            }
            // Keep the first opener while open (a chip, event or hash while open would point inside the sheet).
            if (!this.open || this.desktop) this.opener = opener || document.activeElement;
            if (this.done) this.reset();
            if (!this.sheet) return;
            if (this.desktop) {
                this.open = true;
                return;
            }
            if (this.open) return;
            this.place();
            this.open = true;
            this.locked = lockScroll({ keep: this.ref('host') });
            this.$nextTick(() => {
                this.fitViewport();
                // Touch: focus the dialog itself, not a field, so the keyboard does not pop up and shift the layout.
                if (window.matchMedia('(pointer: coarse)').matches) this.ref('panel').focus({ preventScroll: true });
                else this.focusFirst();
            });
        },

        close() {
            if (!this.sheet || !this.open || this.desktop) return;
            this.open = false;
            this.release();
            const opener = this.opener;
            this.opener = null;
            this.$nextTick(() => opener?.focus?.({ preventScroll: true }));
        },

        /** Unlocks the page (once per open). */
        release() {
            if (!this.locked) return;
            const token = this.locked;
            this.locked = false;
            this.drag = null;
            this.clearViewport();
            unlockScroll(token);
        },

        reset() {
            this.done = false;
            this.step = 1;
            this.errors = {};
            this.formError = '';
            this.data.message = '';
            this.data.consent = false;
            this.data.experience = '';
            this.data.available_services = [];
        },

        focusFirst() {
            const target = this.ref('panel')?.querySelector(`[data-step="${this.step}"] input:not([type="hidden"]):not([type="radio"]), [data-step="${this.step}"] select, [data-step="${this.step}"] textarea`)
                ?? this.ref('panel')?.querySelector('[data-close]');
            target?.focus({ preventScroll: true });
        },

        trapFocus(event) {
            if (!this.isSheet || !this.open) return;
            const items = [...this.ref('panel').querySelectorAll(FOCUSABLE)].filter((el) => el.offsetParent !== null || el === document.activeElement);
            if (!items.length) return;
            const first = items[0];
            const last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            } else if (!this.ref('panel').contains(document.activeElement)) {
                event.preventDefault();
                first.focus();
            }
        },

        // ---- steps ----
        validate(step) {
            const errors = {};
            const d = this.data;

            if (step === 1) {
                if (!d.full_name.trim()) errors.full_name = 'Please tell us your name.';
                if (!d.contact_number.trim()) errors.contact_number = 'Please add a mobile number we can reach.';
                else if (!PHONE.test(d.contact_number.trim())) errors.contact_number = 'Please use a PH mobile number, e.g. 0917 123 4567 or +63 917 123 4567.';
                if (!d.email.trim()) errors.email = 'Please add your email.';
                else if (!EMAIL.test(d.email.trim())) errors.email = 'That email does not look right.';
            }
            if (step === 2) {
                if (!d.role) errors.role = 'Please choose where you would like to serve.';
                if (!d.branch_id) errors.branch_id = 'Please choose your church.';
            }
            if (step === 3) {
                if (!d.experience) errors.experience = 'Please tell us your experience level.';
                if (!d.consent) errors.consent = 'Please tick the box so we can contact you.';
                if (d.message.length > 1000) errors.message = 'Please keep it under 1000 characters.';
            }

            STEP_FIELDS[step].forEach((field) => delete this.errors[field]);
            Object.assign(this.errors, errors);
            return Object.keys(errors).length === 0;
        },

        firstErrorStep() {
            return [1, 2, 3].find((step) => STEP_FIELDS[step].some((field) => this.errors[field] || this.errors[`${field}.0`])) ?? null;
        },

        next() {
            if (!this.validate(this.step)) {
                this.$nextTick(() => this.ref('panel').querySelector(`[data-step="${this.step}"] [aria-invalid="true"]`)?.focus());
                return;
            }
            this.step += 1;
            this.$nextTick(() => this.focusFirst());
        },

        back() {
            if (this.step > 1) this.step -= 1;
            this.$nextTick(() => this.focusFirst());
        },

        goTo(step) {
            if (step < this.step) this.step = step;
        },

        error(field) {
            return this.errors[field] ?? this.errors[`${field}.0`] ?? '';
        },

        async submit() {
            if (this.step < 3) return this.next();
            if (this.submitting) return;

            // Re-check every step (the user may have jumped back and edited).
            for (const step of [1, 2, 3]) {
                if (!this.validate(step)) {
                    this.step = step;
                    this.$nextTick(() => this.ref('panel').querySelector(`[data-step="${step}"] [aria-invalid="true"]`)?.focus());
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
                        'X-CSRF-TOKEN': this.ref('form').querySelector('input[name="_token"]')?.value ?? '',
                    },
                    body: JSON.stringify({
                        ...this.data,
                        full_name: this.data.full_name.trim(),
                        email: this.data.email.trim(),
                        available_services: this.data.available_services.map(Number),
                        consent: this.data.consent ? 1 : 0,
                    }),
                });

                if (response.status === 422) {
                    const body = await response.json();
                    this.errors = Object.fromEntries(Object.entries(body.errors ?? {}).map(([key, list]) => [key.replace(/\.\d+$/, ''), list[0]]));
                    this.step = this.firstErrorStep() ?? this.step;
                    this.formError = 'Please check the highlighted answers.';
                    this.$nextTick(() => this.ref('panel').querySelector(`[data-step="${this.step}"] [aria-invalid="true"]`)?.focus());
                } else if (response.status === 429) {
                    this.formError = 'Too many tries. Please wait a minute and try again.';
                } else if (response.status === 419) {
                    this.formError = 'This page has been open a while. Please refresh it and try again.';
                } else if (response.ok) {
                    const body = await response.json().catch(() => ({}));
                    this.message = body.message || "Salamat! We'll message you within the week.";
                    this.done = true;
                    this.errors = {};
                    this.$nextTick(() => this.ref('success')?.focus());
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
