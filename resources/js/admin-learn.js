/**
 * Admin learning center (App\Support\AdminTutorials, components/admin-help.blade.php, Filament page Guides).
 * Runs one admin page's guide on that page with the shared glass engine (walkthrough.js runTour): Step n of m, Back, Skip step, Next,
 * Close. Every step shown is saved to the admin's own progress, so Close, a reload or signing out never loses the place.
 *
 * Starts when the address asks for it: ?learn=<key> resumes at the saved step (a finished guide starts over, and stays finished),
 * &from=start starts over, &chain=next|every is the full walkthrough and offers the next page at the end.
 */
import { runTour } from "./walkthrough.js";

const fill = (text, values) =>
    (text ?? "").replace(/:(\w+)/g, (all, key) => (key in values ? values[key] : all));

/** Save a step. Returns the server's answer (percent, overall …) or null when the save failed; the tour carries on either way. */
export async function saveStep(url, body, doFetch = globalThis.fetch) {
    const token = globalThis.document?.querySelector('meta[name="csrf-token"]')?.content ?? "";
    try {
        const res = await doFetch(url, {
            method: "POST",
            keepalive: true,
            credentials: "same-origin",
            headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": token },
            body: JSON.stringify(body),
        });

        return res.ok ? await res.json() : null;
    } catch (e) {
        return null;
    }
}

/** Where to open: from=start or a finished guide opens on step 1, else on the saved step. */
export function startIndex(saved, fromStart) {
    if (fromStart || !saved || saved.completed) return 0;

    return Math.max(0, saved.step | 0);
}

export function startGuide(config, { fromStart = false, chain = null } = {}) {
    const w = config.words;
    let restart = fromStart && !config.saved?.completed;
    let total = 0;

    const finish = async () => {
        const answer = await saveStep(config.saveUrl, { step: total - 1, total, done: true });
        const buttons = [];
        if (chain && config.next) {
            buttons.push({ label: fill(w.end_next, { name: config.next.name }), href: config.next.url, main: true, data: "data-learn-next" });
        }
        buttons.push({ label: w.end_review, data: "data-learn-review", onClick: ({ restart: again }) => again() });
        buttons.push({ label: w.end_return, data: "data-learn-return", onClick: ({ close }) => close() });
        buttons.push({ label: w.end_explore, href: config.guidesUrl, main: !(chain && config.next), data: "data-learn-explore" });

        if (chain && !config.next && answer) {
            return {
                title: w.all_title,
                body: fill(w.all_body, { done: answer.finished, count: answer.count, percent: answer.overall }),
                buttons: buttons.filter((b) => b.data !== "data-learn-review"),
            };
        }

        return { title: w.end_title, body: fill(w.end_body, { name: config.name }), buttons };
    };

    return runTour({
        steps: config.steps,
        admin: true,
        start: startIndex(config.saved, fromStart),
        words: { label: config.name, next: w.next, back: w.back, skip: w.skip, close: w.close, done: w.finish, step: w.step },
        onStep: (index, count) => {
            total = count;
            saveStep(config.saveUrl, { step: index, total: count, restart });
            restart = false;
        },
        finish,
    });
}

/** The page's guide comes base64-encoded (UTF-8 JSON), so its selectors never show up as page markup. */
export function readConfig(encoded) {
    try {
        const bytes = Uint8Array.from(atob(encoded || ""), (c) => c.charCodeAt(0));
        return JSON.parse(new TextDecoder().decode(bytes) || "{}");
    } catch {
        return {};
    }
}

export function initAdminLearn() {
    const root = document.querySelector("[data-admin-learn]");
    if (!root) return;
    const config = readConfig(root.dataset.adminLearn);
    if (!config.key) return;

    // Buttons on this page that start its own guide (help panel, welcome) start it here, without a reload.
    document.addEventListener("click", (event) => {
        const button = event.target.closest?.("[data-learn-start]");
        if (!button || button.dataset.learnStart !== config.key || !config.here) return;
        event.preventDefault();
        window.dispatchEvent(new CustomEvent("admin-learn-close"));
        setTimeout(() => startGuide(config, { fromStart: button.dataset.learnFrom === "start" }), 50);
    });

    const url = new URL(location.href);
    const asked = url.searchParams.get("learn");
    if (asked !== config.key || !config.here) return;
    const fromStart = url.searchParams.get("from") === "start";
    const chain = url.searchParams.get("chain");
    ["learn", "from", "chain"].forEach((key) => url.searchParams.delete(key));
    history.replaceState(history.state, "", url.pathname + url.search + url.hash);

    // Let the page settle (Filament tables load with the page), so the spotlight finds each part where it ends up.
    const reduce = window.matchMedia?.("(prefers-reduced-motion: reduce)").matches;
    setTimeout(() => startGuide(config, { fromStart, chain: chain === "next" || chain === "every" ? chain : null }), reduce ? 0 : 700);
}
