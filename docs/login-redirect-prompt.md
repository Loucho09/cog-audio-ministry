# Logged-in users go to their dashboard, and admins get a "View site" preview mode

Work on a new branch, `auth-dashboard-redirect`, created from `main`.

**Before changing anything, read and summarize for me in 5 to 8 lines:**
- how login works (Fortify, Breeze or custom; and where the redirect after login is set);
- the roles and permissions that exist (the permissions migration, the User model and any role enum);
- the member dashboard route;
- the Filament admin panel and its `canAccessPanel`;
- the `/` route;
- the header partial (logo link, Home link, Login button).

Then build the following.

---

## 1. After login

| Role | Goes to |
|---|---|
| Member (and any non-admin role, e.g. team lead) | the member dashboard (`route('dashboard')` or whatever exists) |
| Admin / super admin | the admin panel (`/admin`, Filament) |

- **The "intended URL":** if the user was sent to login from a protected page, send them back there after login. **Never send them to `/`.** If the intended URL is the homepage, ignore it and use the role's dashboard.
- Put the "which dashboard is home for this user" logic in **one place**, for example `User::homeRoute()` or a `HomeRedirect` service. Use it everywhere below.

---

## 2. Logged-in users can't land on the homepage

- **The route:** add middleware on the `/` route only. When the user is logged in, redirect to `homeRoute()` with a 302. Guests see the homepage as normal.
- **Other public pages** stay reachable for logged-in users: About, Services, Events, Gallery and so on, if they exist. Only `/` redirects.
- **The header, when logged in:**
  - the logo links to the user's dashboard, not `/`;
  - any "Home" nav item becomes "Dashboard";
  - the Login button becomes the user's name/avatar with a menu: Dashboard, Profile, Log out.
- **Log out** goes to the homepage as a guest (this is the one time `/` is shown).
- **The browser Back button:** send `Cache-Control: no-store, private` on `/`, so pressing Back after login re-requests the page and gets redirected instead of showing a cached homepage. Also add a `pageshow` listener: if `event.persisted` and the user is logged in, reload.
- **Members can't open `/admin`:** `canAccessPanel()` allows admins only. A member who opens `/admin` is redirected to their dashboard with a friendly flash message ("That area is for admins."). Don't show a raw 403.

---

## 3. Admin "View site" mode (to check how visitors see the site)

Admins land in `/admin` but need a safe way to look at the public homepage.

**How it works:**
- **Where to start it:**
  - a **"View site as visitor"** button in the Filament top bar (render hook `panels::topbar.end` or the user menu), with an eye icon;
  - the same link on the admin dashboard.
- **The route:** `GET /admin/preview-site`, admins only.
  - It sets a session flag `site_preview` that expires after **30 minutes**.
  - Then it redirects to `/`.
- **While the flag is set:**
  - the `/` redirect middleware lets admins through;
  - the page renders **exactly as a guest sees it**: guest header (Login, Join us), guest content, no admin-only bits.
- **A thin sticky banner at the very top** (above the header, shown only to admins in preview):
  > 👁 Viewing as a visitor · **Back to admin** · **Exit preview**
  - **Back to admin** goes to `/admin` and keeps the flag, so they can come back.
  - **Exit preview** clears the flag and goes to `/admin`.
  - The banner follows the site's light/dark tokens, uses mono text and a soft amber accent, and has no hard edges.
  - It is about 32px tall on phones, and the header shifts down so nothing overlaps.
- **Navigation:** the flag stays while they click around public pages. The banner shows on every public page.
- **Forms are safe in preview:** Apply to Join and Contact must **not** save or send anything in preview mode.
  - The server checks the flag and returns a fake success, with a toast: "Preview mode: nothing was sent."
  - Don't rely on hiding it in JavaScript alone.
- **SEO:** preview responses add `X-Robots-Tag: noindex`.
- **Analytics:** don't count preview visits, if analytics exist.
- **Members and guests can't use it:** `/admin/preview-site` gives 403 for non-admins and redirects guests to login. Members can never bypass the `/` redirect.

**Optional, ask me first:** a "View as member" mode that shows the member dashboard read-only for a demo member. Don't build it unless I say yes.

---

## 4. Edge cases

- A user with no role or an unknown role goes to the member dashboard. Log a warning.
- An admin who is also a member goes to `/admin`.
- An already-logged-in user who opens `/login` or `/register` is sent to `homeRoute()`.
- An email-verification or password-reset flow that ends on `/` is redirected the same way.
- An expired session in preview means the banner disappears, and `/` behaves normally for whatever state they're in.

---

## 5. Tests (Pest), all required

- A guest sees `/` with 200.
- A member logs in and lands on the dashboard. A member visiting `/` gets a 302 to the dashboard. A member visiting `/admin` is redirected to the dashboard with the flash message.
- An admin logs in and lands on `/admin`. An admin visiting `/` without preview gets a 302 to `/admin`.
- An admin hits `/admin/preview-site`: the flag is set and `/` returns 200 with the guest header and the preview banner. After 30 minutes it expires (use `travel()`).
- Exit preview clears the flag.
- A member and a guest can't start preview.
- The intended URL works, but `/` as the intended URL is ignored.
- `/` sends `Cache-Control: no-store` when logged in.
- An Apply form submit in preview stores nothing in the DB (assert count unchanged) and returns success with the preview message.
- Logout lands on `/` as a guest.
- **Browser test (Playwright or Dusk, whatever the project uses):**
  - log in as a member and check the URL is the dashboard;
  - press Back and check the URL is still not the homepage content;
  - log in as admin, click "View site as visitor", see the banner, click "Back to admin".
  - Do this at 390px and 1440px.

---

## 6. Before you push

- Run `php artisan test` for **the whole app**, `npm run build`, Pint and lint, and the browser tests.
- **Don't push if anything fails. Tell me what failed even in other features, not only these pages.**
- If everything passes, push the `auth-dashboard-redirect` branch, **do not merge into main yet**, and give me a short summary:
  - the files changed;
  - where the redirect logic lives;
  - screenshots of the preview banner (phone and desktop, light and dark);
  - test results;
  - the commit hash.
- Also note this decision in `brain/Decisions/`.
