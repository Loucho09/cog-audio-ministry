import { announce } from './live-region';
import { labelPath, parseLabel } from './equipment/parse-label';

/**
 * Alpine component for /scan: reads equipment QR labels with the back camera.
 *
 * Interface: start(), stop(), toggleTorch(), flipCamera(). Torch and flip show only when the device supports them. The qr-scanner package is fetched only here
 * (dynamic import), never on other pages. A valid label goes to /e/{token} on this host;
 * anything else shows a message and keeps scanning. The camera stops when the page is
 * left or the tab is hidden, and restarts when the member comes back.
 */
const NOT_OURS = 'This is not a COG Audio equipment label.';

export default function equipmentScanner({ origin }) {
    // Kept outside Alpine's reactive state: the library object must not be proxied.
    let scanner = null;
    let QrScannerClass = null;
    let video = null;
    let resumeOnShow = false;
    let hintTimer = null;
    let foundTimer = null;
    // Bumped by stop()/destroy(): a start() that was still awaiting sees a newer run and gives up.
    let run = 0;
    let destroyed = false;
    const cleanups = [];

    return {
        // idle | starting | scanning | found | denied | nocamera | insecure | error
        state: 'idle',
        hint: '',
        torchAvailable: false,
        torchOn: false,
        canFlip: false,
        facing: 'environment',

        get status() {
            return {
                idle: 'Camera off.',
                starting: 'Starting camera… Allow camera access if your browser asks.',
                scanning: 'Point the camera at the QR label.',
                found: 'Label found. Opening…',
                denied: 'The camera is blocked. Open your browser settings, allow the camera for this site, then tap Start camera. Or type the code below.',
                nocamera: 'We could not find a camera on this device. Please type the code below.',
                insecure: 'The camera needs a secure link (https). Please type the code below.',
                error: 'The camera did not start. Tap Start camera to try again, or type the code below.',
            }[this.state];
        },

        get canStart() {
            return ['idle', 'error', 'denied'].includes(this.state);
        },

        init() {
            video = this.$refs.video;

            if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
                this.state = window.isSecureContext ? 'nocamera' : 'insecure';
                return;
            }

            // Resume only when the camera was on (or a label was just found) as the page went away,
            // never after the member pressed "Stop camera".
            const pause = () => {
                resumeOnShow = resumeOnShow || ['scanning', 'starting', 'found'].includes(this.state);
                this.stop();
            };
            const resume = () => {
                if (resumeOnShow) {
                    resumeOnShow = false;
                    this.start();
                }
            };
            const onVisibility = () => (document.hidden ? pause() : resume());
            // Back button from the item page (bfcache): resume.
            const onPageShow = (event) => event.persisted && resume();
            const onPageHide = pause;

            document.addEventListener('visibilitychange', onVisibility);
            window.addEventListener('pagehide', onPageHide);
            window.addEventListener('pageshow', onPageShow);
            cleanups.push(
                () => document.removeEventListener('visibilitychange', onVisibility),
                () => window.removeEventListener('pagehide', onPageHide),
                () => window.removeEventListener('pageshow', onPageShow),
            );

            this.start();
        },

        destroy() {
            destroyed = true;
            run++;
            cleanups.forEach((cleanup) => cleanup());
            clearTimeout(hintTimer);
            clearTimeout(foundTimer);
            scanner?.destroy();
            scanner = null;
        },

        async start() {
            if (destroyed || ['starting', 'scanning', 'found', 'insecure', 'nocamera'].includes(this.state)) {
                return;
            }

            const current = ++run;
            this.state = 'starting';
            this.hint = '';

            try {
                if (!scanner) {
                    const { default: QrScanner } = await import('qr-scanner');
                    if (current !== run) {
                        return;
                    }
                    QrScannerClass = QrScanner;
                    scanner = new QrScanner(video, (result) => this.onDecode(result.data), {
                        preferredCamera: this.facing,
                        maxScansPerSecond: 8,
                        returnDetailedScanResult: true,
                    });
                }

                await scanner.start();

                // stop() or destroy() ran while the camera was opening (tab hidden, page left).
                if (current !== run) {
                    if (destroyed) {
                        scanner?.destroy();
                        scanner = null;
                    } else if (this.state !== 'starting' && this.state !== 'scanning') {
                        scanner.stop();
                    }
                    return;
                }

                this.state = 'scanning';
                announce(this.status);
                const torch = await scanner.hasFlash().catch(() => false);
                if (current === run) {
                    this.torchAvailable = torch;
                    this.torchOn = false;
                }
                const cameras = await QrScannerClass.listCameras(false).catch(() => []);
                if (current === run) {
                    this.canFlip = cameras.length > 1;
                }
            } catch (error) {
                if (current !== run) {
                    return;
                }
                let state = this.errorState(error);
                if (state === 'nocamera') {
                    // qr-scanner says "Camera not found" for every failure, so ask the browser for the real reason.
                    state = await navigator.mediaDevices.getUserMedia({ video: true }).then((stream) => {
                        stream.getTracks().forEach((track) => track.stop());
                        return 'error';
                    }, (reason) => this.errorState(reason));
                    if (current !== run) {
                        return;
                    }
                }
                this.state = state;
                announce(this.status);
            }
        },

        stop() {
            run++;
            scanner?.stop();
            clearTimeout(foundTimer);
            if (['scanning', 'starting', 'found'].includes(this.state)) {
                this.state = 'idle';
            }
            this.torchOn = false;
            this.torchAvailable = false;
        },

        async toggleTorch() {
            if (!scanner || this.state !== 'scanning') {
                return;
            }

            try {
                await scanner.toggleFlash();
            } catch {
                this.torchAvailable = false;
            }
            this.torchOn = scanner.isFlashOn();
        },

        async flipCamera() {
            if (!scanner || this.state !== 'scanning') {
                return;
            }

            const current = run;
            this.facing = this.facing === 'environment' ? 'user' : 'environment';
            try {
                await scanner.setCamera(this.facing);
                const torch = await scanner.hasFlash().catch(() => false);
                if (current === run) {
                    this.torchAvailable = torch;
                    this.torchOn = false;
                }
            } catch {
                this.canFlip = false;
            }
        },

        onDecode(text) {
            if (this.state !== 'scanning') {
                return;
            }

            const token = parseLabel(text, origin);

            if (!token) {
                if (this.hint !== NOT_OURS) {
                    this.hint = NOT_OURS;
                    announce(NOT_OURS);
                }
                clearTimeout(hintTimer);
                hintTimer = setTimeout(() => (this.hint = ''), 3000);
                return;
            }

            this.state = 'found';
            this.hint = '';
            scanner.stop();
            navigator.vibrate?.(60);
            announce(this.status);
            window.location.assign(labelPath(token, origin));
            // If the page does not change (offline, navigation cancelled), let the member scan again.
            clearTimeout(foundTimer);
            foundTimer = setTimeout(() => {
                if (this.state === 'found') {
                    this.state = 'idle';
                }
            }, 5000);
        },

        errorState(error) {
            const name = error?.name ?? '';
            const text = String(error?.message ?? error ?? '');

            if (name === 'NotAllowedError' || name === 'SecurityError') {
                return 'denied';
            }
            if (name === 'NotFoundError' || name === 'OverconstrainedError' || /camera not found/i.test(text)) {
                return 'nocamera';
            }

            return 'error';
        },
    };
}
