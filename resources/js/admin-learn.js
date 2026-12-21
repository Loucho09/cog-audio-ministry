/**
 * Admin learning center (App\Support\AdminTutorials, components/admin-help.blade.php, Filament page Guides).
 * Runs one admin page's guide on that page with the shared glass engine (walkthrough.js runTour): Step n of m, Back, Skip step, Next,
 * Close. Every step shown is saved to the admin's own progress, so Close, a reload or signing out never loses the place.
 *
 * Starts when the address asks for it: ?learn=<key> resumes at the saved step (a finished guide starts over, and stays finished),
 * &chapter=<chapter> runs one chapter of a busy page (each saves its own progress), &from=start starts over, &chain=next|every is the
 * full walkthrough and offers the next page or chapter at the end. Steps with "open" show a sheet to point at its fields, never saving it.
 */
import { runTour, visibleTarget } from "./walkthrough.js";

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

/** The sheet a step showed last ("sheet:<id>" or "click:<part>"), so the next step can close it. */
let opened = null;

const closeSheets = () => window.dispatchEvent(new CustomEvent("close-sheet", { detail: "*" }));

/** Can this step's form be shown here? (The sheet is on the page, or the button that opens it is on the screen.) */
export function canOpen(open, doc = globalThis.document) {
    if (!open || !doc) return false;
    if (open.startsWith("sheet:")) return doc.querySelector(`[data-sheet="${open.slice(6)}"]`) !== null;
    if (open.startsWith("click:")) return visibleTarget(open.slice(6), doc) !== null;

    return false;
}

/**
 * Before a step shows: open the sheet it explains, or close the one the step before opened. Only ever opens a form to look at it:
 * the guide's dim layer keeps clicks away from the page, so nothing in the sheet is saved, sent or deleted. Returns ms to wait.
 */
export function prepareStep(step) {
    const want = step.open ?? null;
    if (want === opened) return want ? 60 : 0;
    const closed = opened !== null;
    if (closed) closeSheets();
    opened = null;
    if (!want) return closed ? 120 : 0;
    if (want.startsWith("sheet:")) window.dispatchEvent(new CustomEvent("open-sheet", { detail: want.slice(6) }));
    else if (want.startsWith("click:")) visibleTarget(want.slice(6))?.click();
    opened = want;

    return 420;
}

/** The chapter (or the one tutorial) to run: the unit asked for, if it runs on this page, else the page's own. */
function guideFor(config, unit) {
    const chapter = (config.chapters ?? []).find((c) => c.unit === unit && c.here);
    if (chapter) return { ...chapter, label: `${config.name} · ${chapter.name}` };

    return { unit: config.unit, chapter: config.chapter, steps: config.steps, saveUrl: config.saveUrl, saved: config.saved,
        label: config.chapters?.length ? `${config.name} · ${(config.chapters.find((c) => c.unit === config.unit) ?? {}).name ?? ""}` : config.name,
        name: (config.chapters ?? []).find((c) => c.unit === config.unit)?.name ?? config.name };
}

export function startGuide(config, { fromStart = false, chain = null, unit = null } = {}) {
    const w = config.words;
    const guide = guideFor(config, unit ?? config.unit);
    const chapters = config.chapters ?? [];
    const at = chapters.findIndex((c) => c.unit === guide.unit);
    const nextChapter = at >= 0 ? chapters[at + 1] ?? null : null;
    let restart = fromStart && !guide.saved?.completed;
    let total = 0;

    /** Run another chapter: here at once if its steps are on this page, else open its page. */
    const go = (chapter, close) => {
        if (chapter.here && chapter.steps?.length) {
            close?.();
            setTimeout(() => startGuide(config, { fromStart: chapter.status !== "in_progress", unit: chapter.unit }), 300);
        } else {
            location.href = chapter.url;
        }
    };

    const finish = async () => {
        const answer = await saveStep(guide.saveUrl, { step: total - 1, total, done: true });
        const buttons = [];
        if (chain && config.next) {
            buttons.push({ label: fill(w.end_next, { name: config.next.name }), href: config.next.url, main: true, data: "data-learn-next" });
        } else if (nextChapter) {
            buttons.push({ label: fill(w.chapter_next, { name: nextChapter.name }), href: nextChapter.url, main: true, data: "data-learn-next-chapter",
                onClick: ({ close }) => go(nextChapter, close) });
        }
        buttons.push({ label: w.end_review, data: "data-learn-review", onClick: ({ restart: again }) => again() });
        buttons.push({ label: w.end_return, data: "data-learn-return", onClick: ({ close }) => close() });
        buttons.push({ label: w.end_explore, href: config.guidesUrl, main: !buttons.some((b) => b.main), data: "data-learn-explore" });

        if (chain && !config.next && answer) {
            return {
                title: w.all_title,
                body: fill(w.all_body, { done: answer.finished, count: answer.count, percent: answer.overall }),
                buttons: buttons.filter((b) => b.data !== "data-learn-review"),
            };
        }
        if (chapters.length) return { title: w.chapter_title, body: fill(w.chapter_body, { name: guide.name }), buttons };

        return { title: w.end_title, body: fill(w.end_body, { name: config.name }), buttons };
    };

    opened = null;

    return runTour({
        steps: guide.steps ?? [],
        admin: true,
        start: startIndex(guide.saved, fromStart),
        words: { label: guide.label, next: w.next, back: w.back, skip: w.skip, close: w.close, done: w.finish, step: w.step },
        keep: (step) => (step.open ? canOpen(step.open) : !step.target || visibleTarget(step.target) !== null),
        prepare: prepareStep,
        menu: chapters.length
            ? {
                  label: w.chapters,
                  items: chapters.map((chapter, i) => ({
                      label: `${i + 1}. ${chapter.name}`,
                      note: `${chapter.percent}%`,
                      current: chapter.unit === guide.unit,
                      onSelect: ({ close }) => (chapter.unit === guide.unit ? null : go(chapter, close)),
                  })),
              }
            : null,
        onStep: (index, count) => {
            total = count;
            saveStep(guide.saveUrl, { step: index, total: count, restart });
            restart = false;
        },
        onClose: () => {
            if (opened) closeSheets();
            opened = null;
        },
        finish: async () => {
            if (opened) closeSheets();
            opened = null;

            return finish();
        },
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
        if (!button || button.dataset.learnStart !== config.key) return;
        const wanted = button.dataset.learnChapter && button.dataset.learnChapter !== "basics" ? `${config.key}.${button.dataset.learnChapter}` : config.key;
        const unit = (config.chapters ?? []).length ? wanted : config.unit;
        const runsHere = (config.chapters ?? []).length ? config.chapters.some((c) => c.unit === unit && c.here) : config.here;
        if (!runsHere) return;
        event.preventDefault();
        window.dispatchEvent(new CustomEvent("admin-learn-close"));
        setTimeout(() => startGuide(config, { fromStart: button.dataset.learnFrom === "start", unit }), 50);
    });

    const url = new URL(location.href);
    const asked = url.searchParams.get("learn");
    if (asked !== config.key || !config.here) return;
    const fromStart = url.searchParams.get("from") === "start";
    const chain = url.searchParams.get("chain");
    ["learn", "chapter", "from", "chain"].forEach((key) => url.searchParams.delete(key));
    history.replaceState(history.state, "", url.pathname + url.search + url.hash);

    // Let the page settle (Filament tables load with the page), so the spotlight finds each part where it ends up.
    const reduce = window.matchMedia?.("(prefers-reduced-motion: reduce)").matches;
    setTimeout(() => startGuide(config, { fromStart, chain: chain === "next" || chain === "every" ? chain : null }), reduce ? 0 : 700);
}
