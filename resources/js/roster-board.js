/**
 * Week board (/roster) client behaviour (roster export slices S5 + S6, docs/design/roster-export/roster-brand.html).
 *
 * Store "rosterSel": the services ticked for download, kept in localStorage per branch (event id -> Y-m-d), so the
 *   selection survives week navigation. Also holds the small client toast (text + optional undo).
 * rosterBoard(config): page root; loads the store for this branch and week.
 * rosterPicker(config): the "Who does …?" sheet: search, filters, multi-select up to the open spots (the form posts user_ids[]).
 * rosterExport(config): the Preview + download sheet: fetches roster.export.preview (sheet JSON + HTML), Fit / 100%,
 *   downloads PDF / Excel with fetch (server message shown when it fails) and draws the Picture (PNG) on a canvas.
 *
 * All rules (who may see which events, sheet layout) live on the server (App\Services\RosterExport).
 */

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

/** "one|many" → the right half for n. :count is replaced. */
export function plural(text, n) {
    const [one, many] = String(text).split('|');
    return (n === 1 || many === undefined ? one : many).replace(':count', n);
}

function parseDay(value) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
    return m ? new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3])) : null;
}

/** "2026-12-21" → "Mon Dec 21" */
export function dayLabel(value) {
    const d = parseDay(value);
    return d ? `${DAYS[d.getDay()]} ${MONTHS[d.getMonth()]} ${d.getDate()}` : '';
}

function readSaved(key) {
    try {
        const data = JSON.parse(window.localStorage.getItem(key) || '{}');
        if (!data || typeof data !== 'object' || Array.isArray(data)) return {};
        return Object.fromEntries(Object.entries(data).filter(([id, date]) => /^\d+$/.test(id) && parseDay(date)));
    } catch {
        return {};
    }
}

export function selectionStore() {
    return {
        key: null,
        items: {},
        week: [],
        toast: null,
        toastTimer: null,

        load(branchId, week) {
            this.key = `cog-roster-selection:${branchId}`;
            this.items = readSaved(this.key);
            this.week = week;
        },

        save() {
            if (!this.key) return;
            try {
                window.localStorage.setItem(this.key, JSON.stringify(this.items));
            } catch {
                // Private mode or full storage: the selection still works for this page.
            }
        },

        has(id) {
            return Object.prototype.hasOwnProperty.call(this.items, String(id));
        },

        toggle(id, date, on) {
            const next = { ...this.items };
            if (on) next[String(id)] = date;
            else delete next[String(id)];
            this.items = next;
            this.save();
        },

        get count() {
            return Object.keys(this.items).length;
        },

        /** Event ids in date order. */
        get ids() {
            return Object.entries(this.items)
                .sort((a, b) => a[1].localeCompare(b[1]) || Number(a[0]) - Number(b[0]))
                .map(([id]) => Number(id));
        },

        get allWeek() {
            return this.week.length > 0 && this.week.every((e) => this.has(e.id));
        },

        toggleWeek() {
            const all = this.allWeek;
            const next = { ...this.items };
            this.week.forEach((e) => {
                if (all) delete next[String(e.id)];
                else next[String(e.id)] = e.date;
            });
            this.items = next;
            this.save();
        },

        get otherWeeks() {
            const here = new Set(this.week.map((e) => String(e.id)));
            return Object.keys(this.items).filter((id) => !here.has(id)).length;
        },

        get range() {
            const dates = Object.values(this.items).sort();
            if (!dates.length) return '';
            const a = dayLabel(dates[0]);
            const b = dayLabel(dates[dates.length - 1]);
            return a === b ? a : `${a} – ${b}`;
        },

        clear() {
            const was = this.items;
            this.items = {};
            this.save();
            return was;
        },

        restore(was) {
            this.items = { ...was, ...this.items };
            this.save();
        },

        /** Ids the server no longer knows (deleted events): taken off quietly. */
        drop(ids) {
            const next = { ...this.items };
            ids.forEach((id) => delete next[String(id)]);
            this.items = next;
            this.save();
        },

        say(text, undo = null) {
            clearTimeout(this.toastTimer);
            this.toast = { text, undo };
            this.toastTimer = setTimeout(() => {
                this.toast = null;
            }, undo ? 8000 : 5000);
        },

        undoToast() {
            const undo = this.toast?.undo;
            this.toast = null;
            undo?.();
        },
    };
}

export function rosterBoard(config) {
    return {
        init() {
            this.$store.rosterSel.load(config.branch, config.week);
        },

        clearSelection() {
            const store = this.$store.rosterSel;
            const was = store.clear();
            store.say(config.t.cleared, () => store.restore(was));
        },

        /** Focuses the trigger first (Safari does not focus buttons on click), so Escape returns focus to it. */
        openExport(trigger = null) {
            trigger?.focus?.();
            this.$dispatch('open-sheet', 'export');
            this.$dispatch('roster-export-open');
        },
    };
}

export function rosterPicker(config) {
    return {
        // Not "open": this sits inside <x-sheet>, whose open/hide() would then read and clear this value, so the X never closed.
        spots: config.spots,
        q: '',
        filter: 'all',
        picked: [],

        shows(el) {
            const name = el.dataset.name || '';
            if (this.q.trim() !== '' && !name.includes(this.q.trim().toLowerCase())) return false;
            if (this.filter === 'all') return true;
            return (el.dataset.filter || '').split(' ').includes(this.filter);
        },

        get none() {
            return ![...this.$root.querySelectorAll('[data-person]')].some((el) => this.shows(el));
        },

        isOn(id) {
            return this.picked.some((p) => p.id === id);
        },

        get full() {
            return this.picked.length >= this.spots;
        },

        toggle(event, person) {
            if (event.target.checked) {
                if (this.full) {
                    event.target.checked = false;
                    return;
                }
                this.picked = [...this.picked, person];
            } else {
                this.picked = this.picked.filter((p) => p.id !== person.id);
            }
        },

        get names() {
            return this.picked.map((p) => p.name).join(', ');
        },

        get goLabel() {
            if (!this.picked.length) return config.t.pick;
            if (this.picked.length === 1) return config.t.addOne.replace(':name', this.picked[0].name.split(' ')[0]);
            return config.t.addMany.replace(':count', this.picked.length);
        },
    };
}

/* ---------- preview + download ---------- */

// The printed sheet's own colors (brain/Decisions/roster-export-decisions.md #5), same as roster/export/_sheet.blade.php.
const LOOKS = {
    classic: { title: '#FFF200', titleText: '#000000', date: '#FFD966', head: '#FFE699', role: '#D9EAD3', preacher: '#FFF200', border: '#000000', text: '#000000' },
    ministry: { title: '#0F172A', titleText: '#FFFFFF', date: '#E0F2FE', head: '#E0F2FE', role: '#F8FAFC', preacher: '#E0F2FE', border: '#CBD5E1', text: '#0F172A' },
};

function saveBlob(blob, name) {
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = name;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 1000);
}

/** Draws the sheet (RosterExport ScheduleSheet::toArray) on a canvas, two day blocks per row, like the PDF. */
export function drawSheet(sheet, look, t) {
    const c = LOOKS[look] ?? LOOKS.classic;
    const days = sheet.days;
    const Sc = 2;
    const pad = 30;
    const gapX = 36;
    const gapY = 30;
    const rowH = 30;
    const roleW = 150;
    const maxBlockW = 760; // keeps the picture page-shaped (like the PDF) when a day has many services
    const sw = (d) => Math.min(170, Math.max(84, Math.floor((maxBlockW - roleW) / Math.max(1, d.columns.length))));
    const bw = (d) => roleW + d.columns.length * sw(d);
    const bh = (d) => (d.rows.length + 2 + (d.hasPreacher ? 1 : 0)) * rowH;
    const cols = days.length > 1 ? 2 : 1;
    const colW = Math.max(...days.map(bw));
    const rowHts = [];
    for (let i = 0; i < days.length; i += cols) rowHts.push(Math.max(...days.slice(i, i + cols).map(bh)));
    const W = pad * 2 + colW * cols + gapX * (cols - 1);
    const H = pad * 2 + 70 + rowHts.reduce((a, b) => a + b, 0) + gapY * (rowHts.length - 1) + 30;

    const canvas = document.createElement('canvas');
    canvas.width = W * Sc;
    canvas.height = H * Sc;
    const x = canvas.getContext('2d');
    x.scale(Sc, Sc);
    x.fillStyle = '#FFFFFF';
    x.fillRect(0, 0, W, H);

    const cell = (cx, cy, w, h, fill, text, bold) => {
        x.fillStyle = fill;
        x.fillRect(cx, cy, w, h);
        x.strokeStyle = c.border;
        x.lineWidth = 1;
        x.strokeRect(cx + 0.5, cy + 0.5, w, h);
        if (text) {
            x.fillStyle = c.text;
            x.font = `${bold ? '700' : '400'} ${w < 120 ? 12 : 14}px Arial`;
            x.textAlign = 'center';
            x.textBaseline = 'middle';
            x.fillText(text, cx + w / 2, cy + h / 2 + 1, w - 8);
        }
    };

    cell(pad, pad, W - pad * 2, 44, c.title, '');
    x.fillStyle = c.titleText;
    x.font = `800 ${cols > 1 ? 20 : 16}px Arial`;
    x.textAlign = 'center';
    x.textBaseline = 'middle';
    x.fillText(sheet.title, W / 2, pad + 23, W - pad * 2 - 16);

    let top = pad + 70;
    days.forEach((d, i) => {
        const row = Math.floor(i / cols);
        if (i % cols === 0 && i) top += rowHts[row - 1] + gapY;
        const bx = pad + (i % cols) * (colW + gapX);
        let y = top;
        cell(bx, y, bw(d), rowH, c.date, d.label, true);
        y += rowH;
        cell(bx, y, roleW, rowH, c.head, '');
        d.columns.forEach((col, j) => cell(bx + roleW + j * sw(d), y, sw(d), rowH, c.head, col.header, true));
        y += rowH;
        if (d.hasPreacher) {
            cell(bx, y, roleW, rowH, c.preacher, t.preacher, true);
            d.columns.forEach((col, j) => cell(bx + roleW + j * sw(d), y, sw(d), rowH, c.preacher, col.preacher || '', true));
            y += rowH;
        }
        d.rows.forEach((r) => {
            cell(bx, y, roleW, rowH, c.role, r.role, true);
            r.cells.forEach((text, j) => cell(bx + roleW + j * sw(d), y, sw(d), rowH, '#FFFFFF', text));
            y += rowH;
        });
    });

    x.fillStyle = '#64748B';
    x.font = '400 11px Arial';
    x.textAlign = 'left';
    x.fillText(t.footer, pad, H - pad + 8);
    x.textAlign = 'right';
    x.fillText(t.updated.replace(':date', sheet.updated), W - pad, H - pad + 8);

    return canvas;
}

export function rosterExport(config) {
    const t = config.t;

    return {
        state: 'idle', // idle | loading | ready | error
        message: '',
        status: '',
        busy: false,
        fmt: 'pdf',
        look: 'classic',
        zoom: 'fit',
        sheet: null,
        html: '',
        cache: {},

        init() {
            this.onResize = () => {
                if (this.state === 'ready') this.fit();
            };
            window.addEventListener('resize', this.onResize);
        },

        destroy() {
            window.removeEventListener('resize', this.onResize);
        },

        url(base, extra = {}) {
            const params = new URLSearchParams();
            this.$store.rosterSel.ids.forEach((id) => params.append('ids[]', id));
            Object.entries(extra).forEach(([k, v]) => params.append(k, v));
            return `${base}?${params.toString()}`;
        },

        async load(retried = false) {
            const store = this.$store.rosterSel;
            this.message = '';
            this.status = '';
            if (!store.count) {
                this.state = 'error';
                this.message = t.pick;
                return;
            }
            const key = `${this.look}:${store.ids.join(',')}`;
            if (this.cache[key]) {
                this.show(this.cache[key]);
                return;
            }
            this.state = 'loading';
            try {
                const response = await fetch(this.url(config.previewUrl, { look: this.look }), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                const data = await response.json().catch(() => ({}));
                if (response.status === 404 && Array.isArray(data.missing) && data.missing.length) {
                    store.drop(data.missing);
                    store.say(plural(t.dropped, data.missing.length));
                    // Ask again once with the remaining ids; a second 404 stops here instead of looping.
                    if (store.count && !retried) return this.load(true);
                    this.state = 'error';
                    this.message = store.count ? t.failed : t.pick;
                    return;
                }
                if (!response.ok) {
                    this.state = 'error';
                    this.message = data.message && response.status === 422 ? data.message : t.failed;
                    return;
                }
                this.cache[key] = data;
                this.show(data);
            } catch {
                this.state = 'error';
                this.message = t.failed;
            }
        },

        show(data) {
            this.sheet = data.sheet;
            this.html = data.html;
            this.state = 'ready';
            this.$nextTick(() => requestAnimationFrame(() => this.fit()));
        },

        setLook(look) {
            this.look = look;
            this.load();
        },

        setZoom(zoom) {
            this.zoom = zoom;
            this.fit();
        },

        /** Scales the paper to the stage width. Resets the scaler first so a phone's narrow stage is measured, not the old size. */
        fit() {
            const stage = this.$refs.stage;
            const paper = this.$refs.paper;
            const scaler = this.$refs.scaler;
            if (!stage || !paper || !scaler) return;
            scaler.style.width = '0px';
            scaler.style.height = '0px';
            if (!stage.clientWidth) return;
            const styles = getComputedStyle(stage);
            const room = stage.clientWidth - parseFloat(styles.paddingLeft) - parseFloat(styles.paddingRight);
            const k = this.zoom === 'fit' ? Math.min(1, room / paper.offsetWidth) : 1;
            paper.style.transform = `scale(${k})`;
            scaler.style.width = `${paper.offsetWidth * k}px`;
            scaler.style.height = `${paper.offsetHeight * k}px`;
        },

        get range() {
            if (!this.sheet?.days?.length) return '';
            const days = this.sheet.days;
            const a = dayLabel(days[0].date);
            const b = dayLabel(days[days.length - 1].date);
            return a === b ? a : `${a} – ${b}`;
        },

        get fileName() {
            if (!this.sheet) return '';
            // Server value, but sanitised anyway: only a-z, 0-9 and hyphens before a fixed extension.
            const base = String(this.sheet.fileBase).toLowerCase().replace(/[^a-z0-9-]/g, '') || 'cog-audio-schedule';
            return `${base}.${{ pdf: 'pdf', png: 'png', csv: 'csv' }[this.fmt] ?? 'pdf'}`;
        },

        get goLabel() {
            return t.download.replace(':type', t.types[this.fmt]);
        },

        async download() {
            if (this.state !== 'ready' || this.busy) return;
            this.status = '';
            if (this.fmt === 'png') {
                drawSheet(this.sheet, this.look, t).toBlob((blob) => {
                    if (!blob) {
                        this.status = t.downloadFailed;
                        return;
                    }
                    saveBlob(blob, this.fileName);
                    this.status = t.downloaded.replace(':file', this.fileName);
                });
                return;
            }
            this.busy = true;
            try {
                const response = await fetch(this.url(config.downloadUrl, { format: this.fmt, look: this.look }), {
                    headers: { Accept: 'application/json, application/pdf, text/csv', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                const type = response.headers.get('Content-Type') || '';
                if (!response.ok || type.includes('application/json')) {
                    const data = await response.json().catch(() => ({}));
                    this.status = data.message || t.downloadFailed;
                    return;
                }
                saveBlob(await response.blob(), this.fileName);
                this.status = t.downloaded.replace(':file', this.fileName);
            } catch {
                this.status = t.downloadFailed;
            } finally {
                this.busy = false;
            }
        },
    };
}
