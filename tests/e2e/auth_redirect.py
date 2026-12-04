"""
Browser checks for "logged-in users go to their dashboard" and the admin "View site as visitor" preview
(spec docs/login-redirect-prompt.md, section 5).

Run against a local server with the seeded demo data:
    php artisan serve            (http://localhost:8000)
    npm run build
    python tests/e2e/auth_redirect.py [--base http://localhost:8000] [--shots DIR]

Needs Python Playwright (see brain/Decisions/e2e-python-playwright.md). Uses the demo accounts
member1@cogdasma.audio and admin@cogdasma.audio (password "password"). Exits 1 if any check fails.

Per viewport (390x844 phone, 1440x900 desktop):
  - member logs in -> URL is /dashboard; Back -> still not the homepage content;
  - admin logs in -> /admin; clicks "View site as visitor" -> homepage with the preview banner (light and dark
    screenshots); "Back to admin" -> /admin; then Exit preview clears the flag.
"""
import argparse
import re
import sys
from pathlib import Path

from playwright.sync_api import sync_playwright

VIEWPORTS = [
    ('phone-390', 390, 844),
    ('desktop-1440', 1440, 900),
]
PASSWORD = 'password'
MEMBER = 'member1@cogdasma.audio'
ADMIN = 'admin@cogdasma.audio'

failures = []
passes = 0


def check(name, ok, detail=''):
    global passes
    if ok:
        passes += 1
        print(f'  ok   {name}')
    else:
        failures.append(f'{name} {detail}'.strip())
        print(f'  FAIL {name} {detail}')


def path_of(page, base):
    return page.url.replace(base, '').split('?')[0].split('#')[0] or '/'


def login(page, base, email):
    page.goto(base + '/login', wait_until='domcontentloaded')
    page.fill('input[name=email]', email)
    page.fill('input[name=password]', PASSWORD)
    page.get_by_role('button', name='Log in').click()
    page.wait_for_load_state('domcontentloaded')


def set_theme(page, theme):
    page.evaluate(
        """(t) => { localStorage.setItem('theme', t); document.documentElement.classList.toggle('dark', t === 'dark'); }""",
        theme,
    )


def run(base, shots):
    shots.mkdir(parents=True, exist_ok=True)
    with sync_playwright() as p:
        browser = p.chromium.launch()
        for name, w, h in VIEWPORTS:
            print(f'\n[{name}] {w}x{h}')

            # ---- Member: lands on the dashboard; Back never shows the homepage content ----
            ctx = browser.new_context(viewport={'width': w, 'height': h})
            page = ctx.new_page()
            page.goto(base + '/', wait_until='domcontentloaded')
            check('guest sees the homepage', page.locator('[data-hero]').count() > 0)
            login(page, base, MEMBER)
            check('member lands on /dashboard', path_of(page, base) == '/dashboard', page.url)
            page.go_back(wait_until='domcontentloaded')
            page.wait_for_timeout(600)
            check(
                'Back after login does not show the homepage',
                path_of(page, base) != '/' or page.locator('[data-hero]').count() == 0,
                page.url,
            )
            page.goto(base + '/', wait_until='domcontentloaded')
            check('member opening / is sent to /dashboard', path_of(page, base) == '/dashboard', page.url)
            page.goto(base + '/admin', wait_until='domcontentloaded')
            check('member opening /admin is sent to /dashboard', path_of(page, base) == '/dashboard', page.url)
            check('member sees the friendly admin note', page.get_by_text('That area is for admins.').count() > 0)
            ctx.close()

            # ---- Admin: /admin, View site as visitor, banner, Back to admin, Exit preview ----
            ctx = browser.new_context(viewport={'width': w, 'height': h})
            page = ctx.new_page()
            login(page, base, ADMIN)
            check('admin lands on /admin', path_of(page, base) == '/admin', page.url)

            # Phones/tablets (admin restyle v2): the link sits in the "More" sheet.
            if page.locator('[data-preview-site-link]:visible').count() == 0:
                page.get_by_role('button', name=re.compile(r'^More', re.I)).locator('visible=true').first.click()
            page.locator('[data-preview-site-link]:visible').first.click()
            page.wait_for_load_state('domcontentloaded')
            banner = page.locator('[data-preview-banner]')
            check('View site opens the homepage', path_of(page, base) == '/', page.url)
            check('preview banner is visible', banner.is_visible())
            check('guest header in preview (Member Login)', page.get_by_text('Member Login').count() > 0)
            box = banner.bounding_box()
            header = page.locator('header').first.bounding_box()
            check('banner sits at the top', box is not None and abs(box['y']) < 1, str(box))
            if w < 640:
                check('banner is 32px on phones', box is not None and round(box['height']) == 32, str(box))
            check(
                'header sits below the banner (no overlap)',
                box is not None and header is not None and header['y'] >= box['y'] + box['height'] - 1,
                f'banner={box} header={header}',
            )

            for theme in ('light', 'dark'):
                set_theme(page, theme)
                page.wait_for_timeout(300)
                page.screenshot(path=str(shots / f'preview-banner-{name}-{theme}.png'))
                page.locator('[data-preview-banner]').screenshot(path=str(shots / f'preview-banner-strip-{name}-{theme}.png'))
            set_theme(page, 'light')

            page.locator('[data-preview-back]').click()
            page.wait_for_load_state('domcontentloaded')
            check('Back to admin goes to /admin', path_of(page, base) == '/admin', page.url)

            page.goto(base + '/', wait_until='domcontentloaded')
            check('flag kept after Back to admin', path_of(page, base) == '/' and page.locator('[data-preview-banner]').count() == 1, page.url)

            page.locator('[data-preview-exit]').click()
            page.wait_for_load_state('domcontentloaded')
            check('Exit preview goes to /admin', path_of(page, base) == '/admin', page.url)
            page.goto(base + '/', wait_until='domcontentloaded')
            check('after Exit, / redirects the admin to /admin', path_of(page, base) == '/admin', page.url)
            ctx.close()

        browser.close()


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('--base', default='http://localhost:8000')
    parser.add_argument('--shots', default='storage/app/e2e-shots/auth-redirect')
    args = parser.parse_args()
    run(args.base.rstrip('/'), Path(args.shots))
    print(f'\n{passes} passed, {len(failures)} failed')
    if failures:
        print('\n'.join('  - ' + f for f in failures))
        sys.exit(1)
