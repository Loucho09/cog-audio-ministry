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
    const words = JSON.parse(root.dataset.words || "{}");
    const steps = JSON.parse(root.dataset.steps || "[]")
        .map((step) => ({
            ...step,
            target: TARGETS[root.dataset.walkthrough]?.[step.key] ?? null,
        }))
        .filter((step) => !step.target || visibleTarget(step.target));
    if (steps.length === 0) return;

    const layer = element("div", "wt-layer", { "data-walkthrough-layer": "" });
    const light = element("div", "wt-light", { "aria-hidden": "true" });
    const card = element("div", "wt-card", {
        role: "dialog",
        "aria-modal": "true",
        "aria-labelledby": "wt-title",
        "aria-describedby": "wt-body",
    });
    card.innerHTML = `
        <div class="wt-top"><span class="wt-label"></span><button type="button" class="wt-skip" data-wt-skip></button></div>
        <h2 id="wt-title" class="wt-title"></h2>
        <p id="wt-body" class="wt-body"></p>
        <div class="wt-foot">
            <div class="wt-dots" aria-hidden="true"></div>
            <span class="sr-only wt-count" aria-live="polite"></span>
            <div class="wt-buttons">
                <button type="button" class="wt-btn" data-wt-back></button>
                <a class="wt-btn" data-wt-action hidden></a>
                <button type="button" class="wt-btn wt-main" data-wt-next></button>
            </div>
        </div>`;
    layer.append(light, card);
    document.body.append(layer);

    const $ = (selector) => card.querySelector(selector);
    $(".wt-label").textContent = words.label ?? "";
    $("[data-wt-skip]").textContent = words.skip ?? "";
    $("[data-wt-back]").textContent = words.back ?? "";
    const dots = $(".wt-dots");
    steps.forEach(() => dots.append(element("span", "wt-dot")));

    const opener = document.activeElement;
    let index = 0;
    let target = null;
    let frame = 0;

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
        tell(root.dataset.doneUrl);
        window.removeEventListener("resize", place);
        window.removeEventListener("scroll", place, true);
        document.removeEventListener("keydown", keys, true);
        layer.classList.add("wt-leaving");
        setTimeout(() => layer.remove(), reducedMotion() ? 0 : 260);
        if (!finished && opener instanceof HTMLElement) opener.focus?.();
    };

    const show = (to) => {
        index = Math.max(0, Math.min(steps.length - 1, to));
        const step = steps[index];
        const last = index === steps.length - 1;
        card.classList.remove("wt-in");
        void card.offsetWidth;
        card.classList.add("wt-in");
        $(".wt-title").textContent = step.title;
        $(".wt-body").textContent = step.body;
        $(".wt-count").textContent = fill(words.step ?? "", {
            n: index + 1,
            total: steps.length,
        });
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

        target = visibleTarget(step.target);
        if (target) {
            const box = target.getBoundingClientRect();
            const offscreen =
                box.top < 80 || box.bottom > window.innerHeight - 160;
            if (
                offscreen &&
                getComputedStyle(target).position !== "fixed" &&
                !target.closest("[data-member-bottom], .an-dock")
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
    };

    function keys(event) {
        if (event.key === "Escape") {
            event.preventDefault();
            close(false);
        } else if (event.key === "ArrowRight") {
            show(index + 1);
        } else if (event.key === "ArrowLeft") {
            show(index - 1);
        } else if (event.key === "Tab") {
            const items = [
                ...card.querySelectorAll(
                    "button:not([hidden]), a:not([hidden])",
                ),
            ];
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

    $("[data-wt-skip]").addEventListener("click", () => close(false));
    $("[data-wt-back]").addEventListener("click", () => show(index - 1));
    $("[data-wt-next]").addEventListener("click", () =>
        index === steps.length - 1 ? close(true) : show(index + 1),
    );
    $("[data-wt-action]").addEventListener("click", () =>
        tell(root.dataset.doneUrl),
    );
    window.addEventListener("resize", place);
    window.addEventListener("scroll", place, true);
    document.addEventListener("keydown", keys, true);

    requestAnimationFrame(() => layer.classList.add("wt-open"));
    show(0);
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
