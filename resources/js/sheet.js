/**
 * Alpine data for <x-sheet> (resources/views/components/sheet.blade.php), V14 app pages.
 *
 * show(trigger): opens, locks page scroll, makes the rest of the page inert, moves focus into the dialog.
 * hide(): closes, unlocks, returns focus to the element that opened it.
 * trap(event): keeps Tab and Shift+Tab inside the dialog.
 * The dialog is found by id (it is teleported to <body>), not through $refs.
 */
import { lockScroll, unlockScroll } from './scroll-lock';

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

export default function sheet(id) {
    return {
        open: false,
        from: null,
        lock: null,
        // True while the sheet slides in: taps then must not close it or land on what is underneath.
        settling: false,

        panel() {
            return document.getElementById(id);
        },

        show(trigger = null) {
            if (this.open) return;
            this.from = trigger ?? document.activeElement;
            this.open = true;
            this.settling = true;
            setTimeout(() => { this.settling = false; }, 300);
            this.$nextTick(() => {
                const panel = this.panel();
                if (!panel) return;
                this.lock = lockScroll({ keep: panel.closest('[data-sheet]') });
                const target = panel.querySelector('[autofocus]') ?? panel.querySelector(`[data-sheet-body] ${FOCUSABLE}`) ?? panel;
                target.focus();
            });
        },

        hide() {
            if (!this.open) return;
            this.open = false;
            if (this.lock !== null) {
                unlockScroll(this.lock);
                this.lock = null;
            }
            this.from?.focus?.();
        },

        trap(event) {
            const panel = this.panel();
            if (!panel) return;
            const items = [...panel.querySelectorAll(FOCUSABLE)].filter((el) => el.offsetParent !== null);
            if (!items.length) {
                event.preventDefault();
                return;
            }
            const first = items[0];
            const last = items[items.length - 1];
            if (!panel.contains(document.activeElement) || document.activeElement === panel) {
                event.preventDefault();
                (event.shiftKey ? last : first).focus();
            } else if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    };
}
