# Package: chillerlan/php-qrcode
Date: 2026-11-30
Status: installed 2026-11-30 (v5.0.5) in slice 5 of [[equipment-qr-loans]]

Note: it was already in `composer.lock` as a transitive dependency; now a direct dependency. Only `app/Support/QrLabel.php` uses it.

Why: generate QR labels for equipment server-side as SVG (sharp when printed, no images stored).
Why this one: pure PHP, no Imagick needed for SVG, actively maintained, no JS.
Alternatives: `simplesoftwareio/simple-qrcode` (wraps bacon-qr-code, older release cadence); JS QR generation in the browser (extra npm package, labels would not render server-side).
Not added in v1: a JS camera scanner. The QR holds a URL, so the phone's own camera opens it. Revisit in v2 only if admins want a fast stock-check mode.
