{{-- Live notification pop-up logic (brain/Features/live-notifications.md). Inline on purpose: the same script runs with the site's Alpine
     (resources/js/app.js) and with Filament's Alpine (Livewire), with no extra bundle. Registers on alpine:init, so it must be printed before
     Alpine starts (site pages: anywhere, app.js is a deferred module; Filament: the STYLES_AFTER head hook).
     Store "notices": { unread, started }. Bells read it; only the first liveNotices component polls, so a page never runs two pollers.
     Polling: every 20s while the tab is visible; stops after 15 min with no pointer/key/scroll/touch activity (so an open tab does not
     keep the session alive forever) and checks again on the next activity. --}}
@once
<script>
    (function () {
        var BASE = 20000;
        var MAX_BACKOFF = 300000;
        var IDLE_MS = 15 * 60 * 1000;
        var MIN_GAP = 10000;
        var SHOW_MS = 8000;
        var MAX_TOASTS = 3;
        var MAX_KNOWN = 50;
        var ACTIVITY = ['pointerdown', 'keydown', 'scroll', 'touchstart'];

        function register(Alpine) {
            if (Alpine.store('notices')) return;

            Alpine.store('notices', { unread: null, started: false });

            Alpine.data('liveNotices', function (config) {
                var timers = {};

                return {
                    toasts: [],
                    after: config.after,
                    known: new Set(config.known || []),
                    poll: null,
                    fails: 0,
                    busy: false,
                    stopped: false,
                    idle: false,
                    owner: false,
                    lastCheck: Date.now(),
                    lastActivity: Date.now(),
                    onVisible: null,
                    onActivity: null,

                    init: function () {
                        var store = Alpine.store('notices');
                        if (store.started) return;
                        store.started = true;
                        store.unread = config.unread;
                        this.owner = true;

                        var self = this;
                        this.onVisible = function () {
                            if (document.hidden) { clearTimeout(self.poll); return; }
                            var since = Date.now() - self.lastCheck;
                            // Back on the tab: check at once only if the last check is more than 10s old.
                            if (since > MIN_GAP) self.check();
                            else self.schedule(BASE - since);
                        };
                        this.onActivity = function () {
                            self.lastActivity = Date.now();
                            if (self.idle && !document.hidden) { self.idle = false; self.check(); }
                        };
                        document.addEventListener('visibilitychange', this.onVisible);
                        ACTIVITY.forEach(function (name) { window.addEventListener(name, self.onActivity, { passive: true }); });
                        this.schedule(BASE);
                    },

                    destroy: function () {
                        var self = this;
                        if (!this.owner) return;
                        clearTimeout(this.poll);
                        Object.keys(timers).forEach(function (id) { clearTimeout(timers[id]); delete timers[id]; });
                        document.removeEventListener('visibilitychange', this.onVisible);
                        ACTIVITY.forEach(function (name) { window.removeEventListener(name, self.onActivity, { passive: true }); });
                        this.stopped = true;
                        this.owner = false;
                        Alpine.store('notices').started = false;
                    },

                    schedule: function (ms) {
                        var self = this;
                        clearTimeout(this.poll);
                        if (!this.stopped) this.poll = setTimeout(function () { self.check(); }, ms);
                    },

                    check: function () {
                        var self = this;
                        if (this.stopped || this.busy) return;
                        if (document.hidden) { clearTimeout(this.poll); return; }
                        // No activity for 15 min: stop until the next pointer/key/scroll/touch (onActivity).
                        if (Date.now() - this.lastActivity > IDLE_MS) { this.idle = true; clearTimeout(this.poll); return; }
                        this.busy = true;
                        this.lastCheck = Date.now();

                        var url = config.url + (this.after ? '?after=' + encodeURIComponent(this.after) : '');
                        var next = BASE;

                        fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store' })
                            .then(function (res) {
                                // Signed out (or the session ended): stop for good on this page.
                                if (res.status === 401 || res.status === 403 || res.status === 419) { self.stopped = true; return; }
                                // Too many checks: wait for the server's Retry-After (default 60s).
                                if (res.status === 429) { next = (parseInt(res.headers.get('Retry-After'), 10) || 60) * 1000; return; }
                                if (!res.ok) throw new Error('HTTP ' + res.status);
                                return res.json().then(function (data) { self.fails = 0; self.apply(data); });
                            })
                            .catch(function () {
                                self.fails += 1;
                                next = Math.min(BASE * Math.pow(2, self.fails), MAX_BACKOFF);
                            })
                            .then(function () {
                                self.busy = false;
                                self.schedule(next);
                            });
                    },

                    apply: function (data) {
                        var self = this;
                        var store = Alpine.store('notices');
                        if (typeof data.unread === 'number') store.unread = data.unread;
                        if (data.latest) this.after = data.latest;

                        var fresh = (data.items || []).filter(function (item) { return !self.known.has(item.id); });
                        fresh.forEach(function (item) { self.remember(item.id); });
                        // Items come newest first; add the oldest first so the newest ends up on top.
                        fresh.slice(0, MAX_TOASTS).reverse().forEach(function (item) { self.push(item); });
                        // More than the server sends in one go: one extra pop-up that links to the notifications page.
                        if (data.more) this.push({ id: 'more-' + Date.now(), title: config.moreText, text: '', url: config.allUrl, more: true });
                    },

                    remember: function (id) {
                        this.known.add(id);
                        // Keep the list small: the oldest ids can no longer come back once "after" has moved past them.
                        while (this.known.size > MAX_KNOWN) this.known.delete(this.known.values().next().value);
                    },

                    push: function (item) {
                        this.toasts.unshift({ id: item.id, title: item.title, text: item.text, url: item.url, more: !!item.more });
                        while (this.toasts.length > MAX_TOASTS) this.dismiss(this.toasts[this.toasts.length - 1].id);
                        this.resume(item.id);
                    },

                    freshToken: function (form) {
                        var meta = document.querySelector('meta[name="csrf-token"]');
                        if (meta && meta.content && form._token) form._token.value = meta.content;
                    },

                    pause: function (id) { clearTimeout(timers[id]); },

                    resume: function (id) {
                        var self = this;
                        clearTimeout(timers[id]);
                        timers[id] = setTimeout(function () { self.dismiss(id); }, SHOW_MS);
                    },

                    dismiss: function (id) {
                        clearTimeout(timers[id]);
                        delete timers[id];
                        this.toasts = this.toasts.filter(function (toast) { return toast.id !== id; });
                    },
                };
            });
        }

        document.addEventListener('alpine:init', function () { register(window.Alpine); });
    })();
</script>
@endonce
