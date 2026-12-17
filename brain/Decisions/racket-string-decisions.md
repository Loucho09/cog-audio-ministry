# Racket string card decisions
Date: 2026-12-17. Owner brief in the project thread "Redesign login and register pages".
Related: [[racket-string-login]], [[login-immersive-exception]], [[clean-platinum-theme]], [[recovery-email]]

- "Register" = the "Secure your account" step 1 (first own password). Accounts still come only from approved applications.
- First password rule is now `Password::min(15)->uncompromised()` (`SetOwnPasswordRequest::MIN_LENGTH`). No capital letters or numbers needed: long passphrases beat symbols. Reset password and the profile form still use `Password::defaults()` (10, letters and numbers) until the owner decides.
- Colours: the brief said green for "strong". The login exception has no green, so "strong" uses the accent blue (`--rk-good` in immersive.css, one place to change). Weak and errors use the LIVE red.
- The brief's card gradient and soft glow are allowed on these two pages only (extends [[login-immersive-exception]] to step 1).
- Login failure text: the hint shows the server's own message ("That email or password isn't right…", or the throttle text), so the wording stays the same as without JS.
- Logout still lands on the homepage; only the fade was added.
