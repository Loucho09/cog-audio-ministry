/**
 * V14 motion inside the Filament panel (/admin), which does not load app.js: the one-time count-up on big numbers and the
 * page-entrance bookkeeping. Same helpers as the member pages (resources/js/app-motion.js); the entrance CSS comes from
 * resources/css/app-motion.css through the admin skin. Loaded by resources/views/filament/head.blade.php. Reduced motion: no-op.
 * Also the phone messages card on the overview (phone-push.js).
 */
import { initCountUp, initPageEnter } from './app-motion';
import { initPhonePush } from './phone-push';
import { initAdminLearn } from './admin-learn';

const start = () => {
    initCountUp();
    initPageEnter();
    initPhonePush();
    initAdminLearn();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start, { once: true });
} else {
    start();
}
