/**
 * Reads the text of a scanned QR code and returns the equipment token, or null.
 *
 * Only our own labels count: an absolute http(s) URL on the same origin as the app (APP_URL)
 * whose path is exactly {base}/e/{32 letters or digits}. Everything else (other hosts, other
 * paths, javascript:, credentials in the URL, bad token length) returns null, so a fake sticker
 * can never send a member to another site.
 */
const TOKEN = /^[A-Za-z0-9]{32}$/;

export function parseLabel(text, origin) {
    if (typeof text !== 'string' || text.length > 2048) {
        return null;
    }

    let app;
    let url;
    try {
        app = new URL(origin);
        url = new URL(text.trim());
    } catch {
        return null;
    }

    if (!['http:', 'https:'].includes(url.protocol) || url.origin !== app.origin || url.username || url.password) {
        return null;
    }

    const base = app.pathname.replace(/\/+$/, '');
    const prefix = `${base}/e/`;
    if (!url.pathname.startsWith(prefix)) {
        return null;
    }

    const token = url.pathname.slice(prefix.length).replace(/\/$/, '');

    return TOKEN.test(token) ? token : null;
}

/** The in-app path for a token, on the current host (relative, never another origin). */
export function labelPath(token, origin) {
    const base = new URL(origin).pathname.replace(/\/+$/, '');

    return `${base}/e/${token}`;
}
