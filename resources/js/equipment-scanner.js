import { announce } from './live-region';
import { labelPath, parseLabel } from './equipment/parse-label';

/**
 * Alpine component for /scan: reads equipment QR labels with the back camera.
 *
 * Interface: start(), stop(), toggleTorch(). The qr-scanner package is fetched only here
 * (dynamic import), never on other pages. A valid label goes to /e/{token} on this host;
 * anything else shows a message and keeps scanning. The camera stops when the page is
 * left or the tab is hidden, and restarts when the member comes back.
 */
const NOT_OURS = 'This is not a COG Audio equipment label.';

export default function equipmentScanner({ origin }) {
    // Kept outside Alpine's reactive state: the library object must not be proxied.
    let scanner = null;
    let video = null;
    let resumeOnShow = false;
    let hintTimer = null;
    const cleanups = [];

    return {
        // idle | starting | scanning | found | denied | nocamera | insecure | error
        state: 'idle',
        hint: '',
        torchAvailable: false,
        torchOn: false,

        get status() {
            return {
                idle: 'Camera off.',
                starting: 'Starting camera… Allow camera access if your browser asks.',
                scanning: 'Point the camera at the QR label.',
                found: 'Label found. Opening…',
                denied: 'Camera blocked. Allow camera access for this site in your browser settings, or type the code below.',
                nocamera: 'No camera found on this device. Type the code below.',
                insecure: 'The camera only works on a secure (https) link. Type the code below.',
                error: 'The camera could not start. Try again, or type the code below.',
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

            const onVisibility = () => {
                if (document.hidden) {
                    resumeOnShow = this.state === 'scanning' || this.state === 'starting';
                    this.stop();
                } else if (resumeOnShow) {
                    resumeOnShow = false;
                    this.start();
                }
            };
            const onPageHide = () => this.stop();
            // Back button from the item page (bfcache): start again.
            const onPageShow = (event) => event.persisted && this.start();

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
            cleanups.forEach((cleanup) => cleanup());
            clearTimeout(hintTimer);
            scanner?.destroy();
            scanner = null;
        },

        async start() {
            if (this.state === 'starting' || this.state === 'scanning' || this.state === 'insecure' || this.state === 'nocamera') {
                return;
            }

            this.state = 'starting';
            this.hint = '';

            try {
                if (!scanner) {
                    const { default: QrScanner } = await import('qr-scanner');
                    scanner = new QrScanner(video, (result) => this.onDecode(result.data), {
                        preferredCamera: 'environment',
                        maxScansPerSecond: 8,
                        returnDetailedScanResult: true,
                    });
                }

                await scanner.start();

                // stop() may have run while the camera was opening (tab hidden, page left).
                if (this.state !== 'starting') {
                    scanner.stop();
                    return;
                }

                this.state = 'scanning';
                this.torchAvailable = await scanner.hasFlash().catch(() => false);
                this.torchOn = false;
            } catch (error) {
                this.state = this.errorState(error);
                announce(this.status);
            }
        },

        stop() {
            scanner?.stop();
            if (this.state === 'scanning' || this.state === 'starting') {
                this.state = 'idle';
            }
            this.torchOn = false;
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
