# Gear sticker QR with the COG Audio logo
Date: 2026-12-11
Status: built on `feature/qr-logo`; owner checked the sample and said commit (2026-12-11)

Owner asked for a QR with the COG logo inside the dots, black only, clear on a small sticker. Picked option E (official one-line "COG Audio") out of seven.

Decided:
- Solid black logo, not dots: tiny dots turn gray on a small print.
- "Audio" strokes are slightly thicker than the official logo, on the sticker only, so thin lines do not fade. The shape is traced from `public/images/logo-full.png`, not redrawn. File: `resources/svg/qr-logo.svg`.
- Round dots, but solid corner eyes: dotted corners failed most scan tests.
- Error correction H (was M), so the code survives the covered middle. The code is denser (49 modules, was 37), so the QR grew from 26 mm to 29 mm. Sticker stays 63 x 34 mm.
- Gear names are cut after 4 lines on the sticker, because the text column is narrower.
- No new package; see [[package-php-qrcode]].

Limits:
- Do not print the QR smaller than 20 mm (15 mm failed at 203 dpi in the simulation).
- `QrLabel::LOGO_GAPS` follows the outline of the logo file. A new logo needs new gaps.
- Stickers printed before this keep working: the link is the same.

Related: [[equipment-qr-loans]]
