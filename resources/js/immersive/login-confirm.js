/**
 * Login confirm (auth/login.blade.php, form[data-login-confirm]): sends the same login post with fetch, so the page can
 * show "Signed in" with a drawn check once the server has really accepted the password, then moves on.
 *
 * - The server answers JSON only when the X-Login-Confirm header is sent (AuthenticatedSessionController@store).
 * - A wrong password or a lockout answers 422 with the login page's address; the errors and the email are flashed
 *   exactly like a normal post, so loading that page shows the usual server-rendered error state.
 * - Anything unexpected (expired page, offline, an HTML answer) falls back to a normal form post, as before this file.
 * - Runs after submit-guard (registered later on document), so the double-submit guard and the spinner stay as they are.
 */
import { announce } from '../live-region';

const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export function initLoginConfirm(form) {
    document.addEventListener('submit', (event) => {
        if (event.target !== form || event.defaultPrevented || !('fetch' in window)) {
            return;
        }
        event.preventDefault();
        form.setAttribute('data-login-sending', '');
        send(form);
    });

    // Back/forward cache: drop the finished state.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            form.removeAttribute('data-login-done');
            form.removeAttribute('data-login-sending');
        }
    });
}

async function send(form) {
    let response;
    try {
        response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-Login-Confirm': '1' },
        });
    } catch {
        return form.submit();
    }

    let target = null;
    if ((response.headers.get('content-type') || '').includes('application/json')) {
        target = (await response.json().catch(() => null))?.redirect ?? null;
    }

    if (target === null || (response.status !== 200 && response.status !== 422)) {
        return response.redirected ? window.location.assign(response.url) : form.submit();
    }

    if (response.status === 422) {
        return window.location.assign(target);
    }

    form.setAttribute('data-login-done', '');
    announce(form.querySelector('.imm-login-done span')?.textContent.trim() || 'Signed in');
    // The password motion (password-motion.js) turns its spinning dots into a check and opens the page itself.
    const open = () => window.location.assign(target);
    const saved = new CustomEvent('pw-saved', { cancelable: true, detail: { go: open } });
    if (form.querySelector('[data-pw-motion] .imm-login-input')?.dispatchEvent(saved) === false) {
        return;
    }
    setTimeout(open, reduced() ? 250 : 750);
}
