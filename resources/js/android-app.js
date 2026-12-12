/**
 * The COG Audio Android app on the site (brain/Features/android-app.md).
 * [data-android-only]  starts hidden, shown on Android phones (components/duty-alarm.blade.php).
 * [data-iphone-only]   starts hidden, shown on iPhones in a browser, not inside the iPhone app (brain/Features/iphone-app.md).
 * [data-leave-to]      a link that opens the app and works once (alarm/open.blade.php). Whoever comes back from the app goes on to that address.
 */
// userAgentData also knows a phone in Chrome's "Desktop site" mode, whose userAgent says Linux.
export const isAndroid = ({ userAgent = '', userAgentData = null }) => /Android/i.test(userAgent) || userAgentData?.platform === 'Android';

/** An iPhone (or iPod) in a browser. The iPhone app's web view says COGAudioApp-iOS and does not count. */
export const isIphoneBrowser = ({ userAgent = '' }) => /iPhone|iPod/.test(userAgent) && !userAgent.includes('COGAudioApp-iOS/');

export function initAndroidApp() {
    if (isAndroid(navigator)) showParts('[data-android-only]');
    if (isIphoneBrowser(navigator)) showParts('[data-iphone-only]');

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

function showParts(selector) {
    document.querySelectorAll(selector).forEach((part) => {
        part.hidden = false;
        // The browser could not scroll to it while it was hidden.
        if (location.hash === `#${part.id}`) part.scrollIntoView();
    });
}
