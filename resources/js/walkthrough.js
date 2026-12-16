/**
 * Member walkthrough (brain/Features/walkthrough.md, components/walkthrough.blade.php, resources/css/walkthrough.css).
 * A frosted-glass card with Back, Next and a step counter, and a spotlight that moves to the part of the page each step talks about.
 * Phones: the card floats at the bottom, or at the top when the spotlight is low on the screen (the bottom tabs). Larger screens: the card
 * sits under or over the spotlight. Esc skips, the arrow keys move. Finishing or skipping tells the site, so the tour does not start again.
 */
const GAP = 14;
const EDGE = 12;
const PAD = 8;

/** The part of the page each step points at (app/Support/Walkthrough.php has the order and the words). No entry: a card in the middle. */
export const TARGETS = {
    home: {
        next_duty: "[data-next-duty]",
        duties: '[data-nav-item="duties"]',
        scan: '[data-nav-item="scan"]',
        alerts: '[data-nav-item="alerts"]',
        tiles: '[data-tour="tiles"]',
        me: '[data-nav-item="more"]',
        phone: "[data-phone-push]",
    },
    settings: {
        language: '[data-tour="language"]',
        appearance: '[data-tour="appearance"]',
        account: '[data-tour="account"]',
        emails: '[data-tour="emails"]',
        app: "[data-settings-app-card]",
        arrival: "[data-settings-arrival]",
        phone: "[data-phone-push]",
        alarm: "#duty-alarm, #duty-alarm-iphone",
        security: "#security",
    },
};

/** The first element for a selector that is really on screen (the phone tabs and the computer menu both have one), or null. */
export function visibleTarget(selector, root = document) {
    if (!selector) return null;
    for (const el of root.querySelectorAll(selector)) {
        if (el.closest("[hidden]")) continue;
        const box = el.getBoundingClientRect();
        if (box.width > 0 && box.height > 0) return el;
    }

    return null;
}

/**
 * Where the card goes. target: the spotlight box or null. Returns {top, left, dock}: dock is 'top' or 'bottom' on phones (the card spans
 * the width), 'center' without a target, else null (the card sits under or over the target).
 */
export function placeCard({ target, card, viewport, phone }) {
    if (!target) {
        return {
            dock: "center",
            top: Math.max(EDGE, (viewport.height - card.height) / 2),
            left: Math.max(EDGE, (viewport.width - card.width) / 2),
        };
    }
    if (phone) {
        const low = target.top + target.height / 2 > viewport.height * 0.55;

        return low
            ? { dock: "top", top: EDGE, left: EDGE }
            : {
                  dock: "bottom",
                  top: viewport.height - card.height - EDGE,
                  left: EDGE,
              };
    }
    const below = target.top + target.height + GAP;
    const above = target.top - GAP - card.height;
    const top =
        below + card.height <= viewport.height - EDGE || above < EDGE
            ? below
            : above;
    const centered = target.left + target.width / 2 - card.width / 2;
    const left = Math.min(
        Math.max(EDGE, centered),
        viewport.width - card.width - EDGE,
    );

    return {
        dock: null,
        top: Math.min(
            Math.max(EDGE, top),
            viewport.height - card.height - EDGE,
        ),
        left,
    };
}

const reducedMotion = () =>
    window.matchMedia?.("(prefers-reduced-motion: reduce)").matches;
const isPhone = () => window.matchMedia?.("(max-width: 639.98px)").matches;
const fill = (text, values) =>
    text.replace(/:(\w+)/g, (all, key) => (key in values ? values[key] : all));

function element(tag, className, attrs = {}) {
    const el = document.createElement(tag);
    if (className) el.className = className;
    Object.entries(attrs).forEach(([key, value]) =>
        el.setAttribute(key, value),
    );

    return el;
}

function tell(url) {
    const token =
        document.querySelector('meta[name="csrf-token"]')?.content ?? "";
    fetch(url, {
        method: "POST",
        keepalive: true,
        credentials: "same-origin",
        headers: { Accept: "application/json", "X-CSRF-TOKEN": token },
    }).catch(() => {});
}

export function startTour(root) {
    const steps = JSON.parse(root.dataset.steps || "[]").map((step) => ({
        ...step,
        target: TARGETS[root.dataset.walkthrough]?.[step.key] ?? null,
    }));

    return runTour({
        steps,
        words: JSON.parse(root.dataset.words || "{}"),
        onClose: () => tell(root.dataset.doneUrl),
        onAction: () => tell(root.dataset.doneUrl),
    });
}

/**
 * The glass card and spotlight, shared by the member tours and the admin guides (resources/js/admin-learn.js).
 * steps: [{key, title, body, target, action?}]; a step whose target is not on screen is left out. Options for the admin guides:
 * admin (Step n of m, a progress bar, Skip step and a Close button), start (the step to open on), onStep(index, total) after each step is
 * shown, and finish(api) when the last step is done: it may return {title, body, buttons: [{label, href?, onClick?, main?}]} for a closing
 * card, or nothing to close. onClose(finished, index, total) runs when the tour closes. Returns false when no step is on the page.
 */
/**
 * Extra options for the admin guides (admin-learn.js): keep(step) decides which steps stay (default: those whose part is on the screen),
 * prepare(step) runs before a step shows and returns how many ms to wait before finding its part (a sheet sliding open), and
 * menu {label, items: [{label, note, current, onSelect}]} adds a list in the card (chapters) to jump to.
 */
export function runTour({ steps: all, words = {}, admin = false, start = 0, onStep, onClose, onAction, finish, keep, prepare, menu }) {
    const steps = all.filter((step) => (keep ? keep(step) : !step.target || visibleTarget(step.target)));
    if (steps.length === 0) return false;

    const layer = element("div", admin ? "wt-layer wt-admin" : "wt-layer", { "data-walkthrough-layer": "" });
    const light = element("div", "wt-light", { "aria-hidden": "true" });
    const card = element("div", "wt-card", {
        role: "dialog",
        "aria-modal": "true",
        "aria-labelledby": "wt-title",
        "aria-describedby": "wt-body",
    });
    card.innerHTML = `
        <div class="wt-top"><span class="wt-label"></span><button type="button" class="wt-skip wt-menu-btn" data-wt-menu hidden aria-expanded="false"></button><button type="button" class="wt-skip" data-wt-skip></button></div>
        <div class="wt-menu" data-wt-menu-list hidden></div>
        <h2 id="wt-title" class="wt-title"></h2>
        <p id="wt-body" class="wt-body"></p>
        <div class="wt-meter" hidden><span class="wt-meter-text" aria-live="polite"></span><span class="wt-meter-bar"><i></i></span></div>
        <div class="wt-foot">
            <div class="wt-dots" aria-hidden="true"></div>
            <span class="sr-only wt-count" aria-live="polite"></span>
            <div class="wt-buttons">
                <button type="button" class="wt-btn" data-wt-back></button>
                <button type="button" class="wt-btn" data-wt-pass hidden></button>
                <a class="wt-btn" data-wt-action hidden></a>
                <button type="button" class="wt-btn wt-main" data-wt-next></button>
            </div>
        </div>
        <div class="wt-end-buttons" data-wt-end hidden></div>`;
    layer.append(light, card);
    document.body.append(layer);

    const $ = (selector) => card.querySelector(selector);
    $(".wt-label").textContent = words.label ?? "";
    $("[data-wt-skip]").textContent = admin ? words.close ?? "" : words.skip ?? "";
    $("[data-wt-back]").textContent = words.back ?? "";
    const dots = $(".wt-dots");
    if (menu?.items?.length) {
        const toggle = $("[data-wt-menu]");
        const list = $("[data-wt-menu-list]");
        toggle.hidden = false;
        toggle.textContent = menu.label ?? "";
        toggle.addEventListener("click", () => {
            list.hidden = !list.hidden;
            toggle.setAttribute("aria-expanded", String(!list.hidden));
            place();
            if (!list.hidden) list.querySelector("button")?.focus({ preventScroll: true });
        });
        for (const item of menu.items) {
            const button = element("button", item.current ? "wt-menu-item is-current" : "wt-menu-item", { type: "button" });
            if (item.current) button.setAttribute("aria-current", "step");
            const name = element("span", "wt-menu-name");
            name.textContent = item.label;
            const note = element("span", "wt-menu-note");
            note.textContent = item.note ?? "";
            button.append(name, note);
            button.addEventListener("click", () => item.onSelect?.({ close: () => close(false) }));
            list.append(button);
        }
    }
    if (admin) {
        $(".wt-meter").hidden = false;
        dots.hidden = true;
        $(".wt-count").remove();
        $("[data-wt-pass]").textContent = words.skip ?? "";
    } else {
        steps.forEach(() => dots.append(element("span", "wt-dot")));
    }

    const opener = document.activeElement;
    let index = 0;
    let target = null;
    let frame = 0;
    let ended = false;

    const place = () => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(() => {
            const viewport = {
                width: window.innerWidth,
                height: window.innerHeight,
            };
            const box = target?.getBoundingClientRect();
            const spot = box
                ? {
                      top: box.top - PAD,
                      left: box.left - PAD,
                      width: box.width + PAD * 2,
                      height: box.height + PAD * 2,
                  }
                : null;
            layer.classList.toggle("wt-no-target", !spot);
            if (spot) {
                Object.assign(light.style, {
                    top: `${spot.top}px`,
                    left: `${spot.left}px`,
                    width: `${spot.width}px`,
                    height: `${spot.height}px`,
                });
            } else {
                Object.assign(light.style, {
                    top: `${viewport.height / 2}px`,
                    left: `${viewport.width / 2}px`,
                    width: "0px",
                    height: "0px",
                });
            }
            const phone = isPhone();
            const spot2 = {
                width: card.offsetWidth,
                height: card.offsetHeight,
            };
            const where = placeCard({
                target: spot,
                card: spot2,
                viewport,
                phone,
            });
            card.dataset.dock = where.dock ?? "float";
            card.style.top = `${where.top}px`;
            card.style.left =
                phone && where.dock !== "center" ? "" : `${where.left}px`;
        });
    };

    const close = (finished) => {
        onClose?.(finished, index, steps.length);
        window.removeEventListener("resize", place);
        window.removeEventListener("scroll", place, true);
        document.removeEventListener("keydown", keys, true);
        layer.classList.add("wt-leaving");
        setTimeout(() => layer.remove(), reducedMotion() ? 0 : 260);
        if (!finished && opener instanceof HTMLElement) opener.focus?.();
    };

    const enter = () => {
        card.classList.remove("wt-in");
        void card.offsetWidth;
        card.classList.add("wt-in");
    };

    const show = (to) => {
        ended = false;
        card.classList.remove("wt-ending");
        $("[data-wt-end]").hidden = true;
        $(".wt-foot").hidden = false;
        index = Math.max(0, Math.min(steps.length - 1, to));
        const step = steps[index];
        const last = index === steps.length - 1;
        enter();
        $(".wt-title").textContent = step.title;
        $(".wt-body").textContent = step.body;
        const count = fill(words.step ?? "", { n: index + 1, total: steps.length });
        if (admin) {
            $(".wt-meter-text").textContent = count;
            $(".wt-meter-bar i").style.width = `${((index + 1) / steps.length) * 100}%`;
            $("[data-wt-pass]").hidden = last;
        } else {
            $(".wt-count").textContent = count;
        }
        dots.querySelectorAll(".wt-dot").forEach((dot, i) =>
            dot.classList.toggle("is-on", i === index),
        );
        $("[data-wt-back]").hidden = index === 0;
        $("[data-wt-next]").textContent = last ? words.done : words.next;
        const action = $("[data-wt-action]");
        action.hidden = !(last && step.action);
        if (last && step.action) {
            action.textContent = step.action.label;
            action.href = step.action.url;
        }

        const shown = index;
        const wait = prepare?.(step) ?? 0;
        target = wait > 0 ? null : visibleTarget(step.target);
        if (wait > 0) {
            // A sheet is sliding open for this step: find its part once it is there, and keep the focus on this card.
            setTimeout(() => {
                if (ended || index !== shown) return;
                target = visibleTarget(step.target);
                target?.scrollIntoView?.({ block: "nearest", behavior: "auto" });
                place();
                $("[data-wt-next]").focus({ preventScroll: true });
            }, wait);
        }
        if (target) {
            const box = target.getBoundingClientRect();
            const offscreen =
                box.top < 80 || box.bottom > window.innerHeight - 160;
            if (
                offscreen &&
                getComputedStyle(target).position !== "fixed" &&
                !target.closest("[data-member-bottom], .an-dock, .an-top")
            ) {
                target.scrollIntoView({
                    block: "center",
                    behavior: reducedMotion() ? "auto" : "smooth",
                });
            }
        }
        place();
        setTimeout(place, reducedMotion() ? 0 : 420);
        $("[data-wt-next]").focus({ preventScroll: true });
        onStep?.(index, steps.length);
    };

    /** The closing card ("Tutorial completed!") in the middle of the screen, with its own buttons. */
    const showEnd = (end) => {
        ended = true;
        target = null;
        enter();
        card.classList.add("wt-ending");
        $(".wt-title").textContent = end.title;
        $(".wt-body").textContent = end.body;
        $(".wt-meter-text").textContent = "";
        $(".wt-meter-bar i").style.width = "100%";
        $(".wt-foot").hidden = true;
        const box = $("[data-wt-end]");
        box.replaceChildren();
        for (const button of end.buttons ?? []) {
            const el = button.href
                ? element("a", button.main ? "wt-btn wt-main" : "wt-btn", { href: button.href })
                : element("button", button.main ? "wt-btn wt-main" : "wt-btn", { type: "button" });
            el.textContent = button.label;
            if (button.data) el.setAttribute(button.data, "");
            el.addEventListener("click", (event) => {
                if (button.onClick) {
                    event.preventDefault();
                    button.onClick({ restart: () => show(0), close: () => close(true) });
                }
            });
            box.append(el);
        }
        box.hidden = false;
        place();
        box.querySelector(".wt-main, a, button")?.focus({ preventScroll: true });
    };

    const next = async () => {
        if (index < steps.length - 1) {
            show(index + 1);
            return;
        }
        const end = finish ? await finish() : null;
        if (end) showEnd(end);
        else close(true);
    };

    function keys(event) {
        if (event.key === "Escape") {
            event.preventDefault();
            close(ended);
        } else if (event.key === "ArrowRight" && !ended) {
            next();
        } else if (event.key === "ArrowLeft" && !ended) {
            show(index - 1);
        } else if (event.key === "Tab") {
            const items = [
                ...card.querySelectorAll(
                    "button:not([hidden]), a:not([hidden])",
                ),
            ].filter((el) => !el.closest("[hidden]"));
            const at = items.indexOf(document.activeElement);
            if (
                at === -1 ||
                (event.shiftKey && at === 0) ||
                (!event.shiftKey && at === items.length - 1)
            ) {
                event.preventDefault();
                items[event.shiftKey ? items.length - 1 : 0]?.focus();
            }
        }
    }

    $("[data-wt-skip]").addEventListener("click", () => close(ended));
    $("[data-wt-back]").addEventListener("click", () => show(index - 1));
    $("[data-wt-pass]").addEventListener("click", () => show(index + 1));
    $("[data-wt-next]").addEventListener("click", next);
    $("[data-wt-action]").addEventListener("click", () => onAction?.());
    window.addEventListener("resize", place);
    window.addEventListener("scroll", place, true);
    document.addEventListener("keydown", keys, true);

    requestAnimationFrame(() => layer.classList.add("wt-open"));
    show(Math.max(0, Math.min(steps.length - 1, start)));

    return true;
}

export function initWalkthrough() {
    const root = document.querySelector("[data-walkthrough]");
    if (!root) return;

    // A tour asked for by the address (Settings > Quick tour) starts once; the address loses ?tour= so a reload does not start it again.
    const url = new URL(location.href);
    if (url.searchParams.has("tour")) {
        url.searchParams.delete("tour");
        history.replaceState(
            history.state,
            "",
            url.pathname + url.search + url.hash,
        );
    }
    if (root.dataset.autostart !== "1") return;

    // Let the page's own entrance finish first, so the spotlight finds every card where it ends up.
    setTimeout(() => startTour(root), reducedMotion() ? 0 : 600);
}
