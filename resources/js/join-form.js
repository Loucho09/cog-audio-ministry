/**
 * Join form (Alpine component "joinForm"), used by the homepage Join section and the /join page, so both stay in sync.
 *
 * - Three steps with client-side required checks; the server (StoreJoinApplicationRequest) stays the source of truth
 *   and its 422 errors are shown on the step that owns the field.
 * - Below 1024px the form is a bottom sheet (open/close, focus trap, Esc, focus returns to the opener).
 *   From 1024px it is an inline card that is always visible. On /join (sheet: false) it is always inline.
 * - Opens from: the Apply button and role chips (openForm), the window event "join:open" ({ role }),
 *   and the URL: "#join?role=sound" or "?role=sound".
 */
const STEP_FIELDS = {
    1: ['full_name', 'contact_number', 'email'],
    2: ['role', 'branch_id'],
    3: ['experience', 'available_services', 'message', 'consent'],
};

const PHONE = /^[0-9+\-\s()]{7,30}$/;
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

export default (config) => ({
    sheet: config.sheet,
    roles: config.roles,
    branches: config.branches,
    services: config.services,
    open: !config.sheet,
    desktop: window.matchMedia('(min-width: 1024px)').matches,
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
        const mq = window.matchMedia('(min-width: 1024px)');
        mq.addEventListener('change', (event) => {
            this.desktop = event.matches;
            if (this.desktop) this.unlock();
            else if (this.sheet && !this.open) this.unlock();
        });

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
        this.openForm(role, opener);
        if (scroll && this.desktop) document.getElementById('join')?.scrollIntoView({ block: 'start', behavior: 'smooth' });
        else if (scroll) document.getElementById('join')?.scrollIntoView({ block: 'start', behavior: 'instant' });
    },

    openForm(role = null, opener = null) {
        if (role && this.roles.some((r) => r.value === role)) {
            this.data.role = role;
            delete this.errors.role;
        }
        this.opener = opener || document.activeElement;
        if (this.done) this.reset();
        if (!this.sheet) return;
        this.open = true;
        if (!this.desktop) {
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => this.focusFirst());
        }
    },

    close() {
        if (!this.sheet || !this.open) return;
        this.open = false;
        this.unlock();
        const opener = this.opener;
        this.opener = null;
        this.$nextTick(() => opener?.focus?.());
    },

    unlock() {
        document.body.classList.remove('overflow-hidden');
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
        const target = this.$refs.panel?.querySelector(`[data-step="${this.step}"] input:not([type="hidden"]):not([type="radio"]), [data-step="${this.step}"] select, [data-step="${this.step}"] textarea`)
            ?? this.$refs.panel?.querySelector('[data-close]');
        target?.focus({ preventScroll: true });
    },

    trapFocus(event) {
        if (!this.isSheet || !this.open) return;
        const items = [...this.$refs.panel.querySelectorAll(FOCUSABLE)].filter((el) => el.offsetParent !== null || el === document.activeElement);
        if (!items.length) return;
        const first = items[0];
        const last = items[items.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        } else if (!this.$refs.panel.contains(document.activeElement)) {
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
            else if (!PHONE.test(d.contact_number.trim())) errors.contact_number = 'Use digits, spaces, + or - (7 to 30 characters).';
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
            this.$nextTick(() => this.$refs.panel.querySelector(`[data-step="${this.step}"] [aria-invalid="true"]`)?.focus());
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
                this.$nextTick(() => this.$refs.panel.querySelector(`[data-step="${step}"] [aria-invalid="true"]`)?.focus());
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
                this.$nextTick(() => this.$refs.panel.querySelector(`[data-step="${this.step}"] [aria-invalid="true"]`)?.focus());
            } else if (response.status === 429) {
                this.formError = 'Too many tries. Please wait a minute and try again.';
            } else if (response.status === 419) {
                this.formError = 'This page has been open a while. Please refresh it and try again.';
            } else if (response.ok) {
                const body = await response.json().catch(() => ({}));
                this.message = body.message || "Salamat! We'll message you within the week.";
                this.done = true;
                this.errors = {};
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
});
