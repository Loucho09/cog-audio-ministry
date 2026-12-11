/**
 * The COG Audio Android app on the site (brain/Features/android-app.md).
 * [data-android-only]  starts hidden, shown on Android phones (components/duty-alarm.blade.php).
 * [data-leave-to]      a link that opens the app and works once (alarm/open.blade.php). Whoever comes back from the app goes on to that address.
 */
// userAgentData also knows a phone in Chrome's "Desktop site" mode, whose userAgent says Linux.
export const isAndroid = ({ userAgent = '', userAgentData = null }) => /Android/i.test(userAgent) || userAgentData?.platform === 'Android';

export function initAndroidApp() {
    if (isAndroid(navigator)) {
        document.querySelectorAll('[data-android-only]').forEach((part) => {
            part.hidden = false;
            // The browser could not scroll to it while it was hidden.
            if (location.hash === `#${part.id}`) part.scrollIntoView();
        });
    }

    document.querySelectorAll('[data-leave-to]').forEach((link) => leaveAfterApp(link, document, (to) => location.replace(to)));
}

/** After a tap on [link]: once the app really opened (this page went to the background) and the member is back, go on. If the app did not open, the page stays, and its button with it. */
export function leaveAfterApp(link, page, go) {
    let left = false;
    let armed = false;
    link.addEventListener('click', () => {
        if (armed) return;
        armed = true;
        page.addEventListener('visibilitychange', () => {
            if (page.visibilityState === 'hidden') left = true;
            else if (left) go(link.dataset.leaveTo);
        });
    });
}
