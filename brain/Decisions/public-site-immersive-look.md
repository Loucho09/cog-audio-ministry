# Public site immersive look (all public pages)
Date: 2026-12-22. Owner approved (chose "Unify then polish" and "Include all of them" in the design review). Status: being built on branch `claude/confident-ritchie-iqryvk` (site unify and polish v1), not merged.
Related: [[site-unify-polish]], [[site-unify-polish-tasks]], [[homepage-immersive-3d]], [[clean-platinum-theme]], [[login-immersive-exception]], [[homepage-console-brand]]

## Decision
The immersive Platinum look (today on `/`, `/login`, forgot/reset password and Get the app) extends to every public page:
- `/serve`, `/churches`, `/churches/{slug}`, `/join`, `/join/thanks`, `/privacy`, `/terms`
- the error pages
- every remaining plain-card guest page: verify email, confirm password, change password, the secure-account setup steps (`security/setup/password`, `recovery`, `inbox`), `security/verified`, `security/email-confirmed`
- the public certificate check `/verify/{code}`

## What it covers
- One shared header (`x-immersive.bar`) and footer (`x-immersive.footer`, keeps Facebook, Messenger and email links from config) on the homepage and inner pages.
- Inner pages use the light 2D dust canvas (`login-dust.js`). The three.js scene stays on `/` only.
- Shared style values in `resources/css/tokens.css`: radius 4/6/12px and pill, fluid type steps, spacing, elevation, motion 140/240/600ms.
- Palette unchanged: Platinum `#E4E8ED`, panels `#F3F5F8`, blue `#0284C7` / `#0369A1` / `#0EA5E9`, navy dark `#0B1120`.

## What stays the same
- Console rules still apply to the member area and `/admin`. v2 only aligns shared values there.
- The console hero colour exceptions and the mixer meter exception are unchanged.
- No gradients, no glows outside the approved exceptions, no emoji, no purple.
- No routes, data or permissions change.

## Note
- CLAUDE.md's brand section still names `/` and `/login` only for the immersive exception. The owner updates CLAUDE.md.
