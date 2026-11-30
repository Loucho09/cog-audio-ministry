# Package: qr-scanner (npm)
Date: 2026-12-01
Status: approved by owner 2026-12-01
Installed as qr-scanner ^1.4.2 (2026-12-01, branch `feature/equipment-scanner`).

Why: read equipment QR labels with the phone camera inside the site.
Why this one: small, no framework, uses native BarcodeDetector where available and a Web Worker fallback (needed for iPhone Safari, which has no BarcodeDetector). Loaded only on `/scan` via dynamic import.
Alternatives: `html5-qrcode` (bigger, ships its own UI), `barcode-detector` polyfill (zxing WASM; larger download, must self-host the WASM file), native BarcodeDetector only (does not work on iPhone).
Risk: library is mature with slow releases; the wrapper is one small Alpine component, so swapping later is cheap.
