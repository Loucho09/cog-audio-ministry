/**
 * Invite links (?ref=...) are remembered on this device for 30 days, so a friend who applies later still credits the
 * member. Only the signed code is kept; the server checks it again (App\Support\Referral). Cleared after applying.
 */
export const INVITE_KEY = 'cog-invite';
export const INVITE_DAYS = 30;
const INVITE_CODE = /^\d{1,10}-[a-f0-9]{8}$/;

const store = (storage) => storage ?? (typeof localStorage === 'undefined' ? null : localStorage);

export function rememberInvite(ref, storage, now = Date.now()) {
    const s = store(storage);
    try {
        if (ref && INVITE_CODE.test(ref)) {
            s?.setItem(INVITE_KEY, JSON.stringify({ ref, at: now }));
            return ref;
        }
        const saved = JSON.parse(s?.getItem(INVITE_KEY) || 'null');
        if (saved && typeof saved.ref === 'string' && INVITE_CODE.test(saved.ref) && now - Number(saved.at) < INVITE_DAYS * 864e5) {
            return saved.ref;
        }
        s?.removeItem(INVITE_KEY);
    } catch (e) {
        // Private mode or storage turned off: the link still works for this visit.
    }
    return '';
}

export function forgetInvite(storage) {
    try {
        store(storage)?.removeItem(INVITE_KEY);
    } catch (e) {
        // Nothing to clear.
    }
}
