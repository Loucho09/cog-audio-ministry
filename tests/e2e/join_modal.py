"""
Browser checks for the homepage Apply form (join modal) and the mobile menu.

Run against a local server with the seeded demo data:
    php artisan serve            (http://localhost:8000)
    npm run build
    python tests/e2e/join_modal.py [--base http://localhost:8000] [--shots DIR]

Needs Python Playwright (pip install playwright && playwright install chromium). It is not a Composer/NPM
dependency; see brain/Decisions/e2e-python-playwright.md. Exits 1 if any check fails.

Viewports: 390x844 (phone: bottom sheet), 768x1024 (tablet: centred dialog), 1440x900 (desktop: inline card).
Each run submits one application per viewport with a unique email (the join form allows 5 posts a minute per IP).
"""
import argparse
import sys
import time
from pathlib import Path

from playwright.sync_api import sync_playwright

VIEWPORTS = [
    ('phone', 390, 844, True),
    ('tablet', 768, 1024, True),
    ('desktop', 1440, 900, False),
]

failures = []
passes = 0


def check(name, ok, detail=''):
    global passes
    if ok:
        passes += 1
        print(f'  PASS  {name}')
    else:
        failures.append(f'{name} {detail}'.strip())
        print(f'  FAIL  {name} {detail}')


GEOMETRY = """() => {
  const panel = document.getElementById('join-form');
  const backdrop = document.querySelector('[data-join-backdrop]');
  const r = panel.getBoundingClientRect();
  const b = backdrop ? backdrop.getBoundingClientRect() : null;
  const cx = Math.min(innerWidth - 1, Math.max(0, r.left + r.width / 2));
  const cy = Math.min(innerHeight - 1, Math.max(0, r.top + Math.min(r.height / 2, 60)));
  const hit = document.elementFromPoint(cx, cy);
  const corner = document.elementFromPoint(4, 4);
  return {
    vw: innerWidth, vh: innerHeight,
    panel: { top: r.top, bottom: r.bottom, left: r.left, right: r.right },
    backdrop: b && { top: b.top, left: b.left, width: b.width, height: b.height, shown: getComputedStyle(backdrop).display !== 'none' },
    centerHitsPanel: panel.contains(hit),
    cornerHitsBackdrop: !!backdrop && corner === backdrop,
    role: panel.getAttribute('role'), modal: panel.getAttribute('aria-modal'),
    labelled: panel.getAttribute('aria-labelledby'),
    inBody: panel.closest('[x-ref=host]')?.parentElement === document.body,
    mainInert: document.getElementById('main').closest('[inert]') !== null,
  };
}"""


def inside(geo, tol=1):
    p = geo['panel']
    return p['top'] >= -tol and p['left'] >= -tol and p['bottom'] <= geo['vh'] + tol and p['right'] <= geo['vw'] + tol


def covers(rect, vw, vh, tol=1):
    return rect and rect['shown'] and rect['top'] <= tol and rect['left'] <= tol and rect['width'] >= vw - tol and rect['height'] >= vh - tol


def scroll_locked(page):
    before = page.evaluate('scrollY')
    # A user scroll: mouse wheel, then a touch drag over the page (a script's scrollBy still moves an overflow-hidden page).
    page.mouse.wheel(0, 600)
    page.wait_for_timeout(150)
    page.evaluate("""() => {
      const t = document.elementFromPoint(innerWidth / 2, 20);
      const touch = (y) => new Touch({ identifier: 2, target: t, clientX: innerWidth / 2, clientY: y });
      t.dispatchEvent(new TouchEvent('touchstart', { bubbles: true, cancelable: true, touches: [touch(300)] }));
      t.dispatchEvent(new TouchEvent('touchmove', { bubbles: true, cancelable: true, touches: [touch(100)] }));
      t.dispatchEvent(new TouchEvent('touchend', { bubbles: true, cancelable: true, touches: [] }));
    }""") if page.evaluate("'ontouchstart' in window") else None
    page.wait_for_timeout(250)
    return abs(page.evaluate('scrollY') - before) < 2


def swipe_down(page, dy=160):
    page.evaluate("""(dy) => {
      const handle = document.querySelector('#join-form [data-drag-handle]');
      const panel = document.getElementById('join-form');
      const r = handle.getBoundingClientRect();
      const x = r.left + r.width / 2, y0 = r.top + r.height / 2;
      const touch = (y) => new Touch({ identifier: 1, target: handle, clientX: x, clientY: y });
      handle.dispatchEvent(new TouchEvent('touchstart', { bubbles: true, cancelable: true, touches: [touch(y0)] }));
      for (let i = 1; i <= 8; i++) handle.dispatchEvent(new TouchEvent('touchmove', { bubbles: true, cancelable: true, touches: [touch(y0 + (dy * i) / 8)] }));
      handle.dispatchEvent(new TouchEvent('touchend', { bubbles: true, cancelable: true, touches: [] }));
    }""", dy)
    page.wait_for_timeout(450)


def is_open(page):
    return page.evaluate("document.getElementById('join-form').dataset.open === 'true' && getComputedStyle(document.getElementById('join-form')).visibility === 'visible'")


def focused_is_apply(page):
    return page.evaluate("document.activeElement?.textContent?.trim().startsWith('Apply to join') === true")


def goto_join(page, base):
    page.goto(base + '/', wait_until='networkidle')
    page.evaluate("document.getElementById('join').scrollIntoView({block: 'start', behavior: 'instant'})")
    page.wait_for_timeout(700)


def apply_button(page):
    return page.locator('#join').get_by_role('link', name='Apply to join')


def run_modal(page, label, base, shots, theme):
    goto_join(page, base)
    y0 = page.evaluate('scrollY')
    apply_button(page).click()
    page.wait_for_timeout(500)
    geo = page.evaluate(GEOMETRY)
    check(f'[{label}] dialog is open', is_open(page))
    check(f'[{label}] dialog moved to <body>', geo['inBody'])
    check(f'[{label}] role=dialog aria-modal=true aria-labelledby', geo['role'] == 'dialog' and geo['modal'] == 'true' and geo['labelled'] == 'join-form-title')
    check(f'[{label}] dialog fully inside viewport', inside(geo), str(geo['panel']))
    check(f'[{label}] elementFromPoint(center) hits the dialog', geo['centerHitsPanel'])
    check(f'[{label}] backdrop covers the whole viewport', covers(geo['backdrop'], geo['vw'], geo['vh']), str(geo['backdrop']))
    check(f'[{label}] backdrop is above the header (corner hit)', geo['cornerHitsBackdrop'])
    check(f'[{label}] rest of the page is inert', geo['mainInert'])
    check(f'[{label}] background scroll locked', scroll_locked(page))
    if shots:
        page.screenshot(path=str(Path(shots) / f'after-{label}-{theme}.png'))

    # ESC closes, focus back on Apply, scroll position kept.
    page.keyboard.press('Escape')
    page.wait_for_timeout(400)
    check(f'[{label}] ESC closes', not is_open(page))
    check(f'[{label}] focus returns to Apply to join', focused_is_apply(page))
    check(f'[{label}] scroll position restored', abs(page.evaluate('scrollY') - y0) < 2, f"{y0} -> {page.evaluate('scrollY')}")
    check(f'[{label}] page unlocked after close', page.evaluate("getComputedStyle(document.documentElement).overflow !== 'hidden' && !document.body.classList.contains('overflow-hidden')"))

    # Backdrop tap closes.
    apply_button(page).click()
    page.wait_for_timeout(450)
    page.mouse.click(5, 5)
    page.wait_for_timeout(400)
    check(f'[{label}] backdrop tap closes', not is_open(page))
    check(f'[{label}] focus returns after backdrop tap', focused_is_apply(page))

    if label.startswith('phone'):
        apply_button(page).click()
        page.wait_for_timeout(450)
        swipe_down(page, 40)
        check(f'[{label}] short swipe (40px) keeps it open', is_open(page))
        swipe_down(page, 160)
        check(f'[{label}] swipe down > 80px closes', not is_open(page))
        check(f'[{label}] focus returns after swipe', focused_is_apply(page))

    # A second open while open (hero event) keeps the original opener.
    apply_button(page).click()
    page.wait_for_timeout(450)
    page.evaluate("window.dispatchEvent(new CustomEvent('join:open', { detail: { role: 'stage' } }))")
    page.wait_for_timeout(250)
    page.keyboard.press('Escape')
    page.wait_for_timeout(400)
    check(f'[{label}] open while open: focus still returns to Apply', focused_is_apply(page))

    # Role chip opens with the role preselected.
    page.locator('[data-role-chip="livestream"]').click()
    page.wait_for_timeout(450)
    check(f'[{label}] chip opens the form', is_open(page))
    check(f'[{label}] chip aria-pressed=true', page.locator('[data-role-chip="livestream"]').get_attribute('aria-pressed') == 'true')
    check(f'[{label}] chip preselects the role', page.evaluate("document.querySelector('#join-form input[name=role][value=livestream]').checked"))
    fill_and_submit(page, label)
    page.keyboard.press('Escape')
    page.wait_for_timeout(300)


def run_url_open(page, label, base):
    page.goto(base + '/?role=sound', wait_until='networkidle')
    page.wait_for_timeout(900)
    check(f'[{label}] /?role=sound opens the form', is_open(page))
    check(f'[{label}] /?role=sound preselects the role', page.evaluate("document.querySelector('#join-form input[name=role][value=sound]').checked"))
    page.keyboard.press('Escape')
    page.wait_for_timeout(400)
    top = page.evaluate("document.getElementById('join').getBoundingClientRect().top")
    # Sections above use content-visibility (estimated heights until rendered), so allow some drift: the Join section must
    # still be on screen, in the top half (before the fix the page went back to the very top).
    vh = page.evaluate('innerHeight')
    check(f'[{label}] closing a URL-opened form stays at the Join section', -20 <= top <= vh / 2, f'top={top:.0f}')


def fill_and_submit(page, label):
    form = page.locator('#join-form')
    form.locator('#join-full_name').fill('E2E Tester')
    form.locator('#join-contact_number').fill('12345')
    form.locator('#join-email').fill(f'e2e+{label}-{int(time.time() * 1000)}@example.com')
    form.get_by_role('button', name='Continue').click()
    page.wait_for_timeout(250)
    err = form.locator('#join-err-contact_number')
    described = form.locator('#join-contact_number').get_attribute('aria-describedby')
    check(f'[{label}] bad mobile number shows an inline error', err.is_visible() and 'PH mobile' in err.inner_text())
    check(f'[{label}] error linked with aria-describedby', described == 'join-err-contact_number')
    check(f'[{label}] still on step 1 after the error', form.locator('[data-step="1"]').is_visible())
    form.locator('#join-contact_number').fill('0917 123 4567')
    form.get_by_role('button', name='Continue').click()
    page.wait_for_timeout(250)
    check(f'[{label}] step 2 shown', form.locator('[data-step="2"]').is_visible())
    if form.locator('#join-branch_id').input_value() == '':
        form.locator('#join-branch_id').select_option(index=1)
    form.get_by_role('button', name='Continue').click()
    page.wait_for_timeout(250)
    check(f'[{label}] step 3 shown', form.locator('[data-step="3"]').is_visible())
    check(f'[{label}] typed data kept between steps', page.evaluate("document.getElementById('join-full_name').value") == 'E2E Tester')
    form.locator('label:has(input[name=experience][value=none])').click()
    form.locator('#join-consent').check()
    footer_visible = page.evaluate("""() => { const b = [...document.querySelectorAll('#join-form button[type=submit]')][0].getBoundingClientRect();
        return b.top >= 0 && b.bottom <= innerHeight + 1; }""")
    check(f'[{label}] Send button visible in the viewport', footer_visible)
    form.get_by_role('button', name='Send application').click()
    try:
        page.wait_for_selector('#join-form [role=status]:visible', timeout=8000)
    except Exception:
        pass
    alert = form.locator('[role=alert]')
    detail = alert.inner_text() if alert.is_visible() else ' '.join(form.inner_text()[:160].split())
    check(f'[{label}] submit shows the success state', 'application sent' in form.inner_text().lower(), detail)


def run_desktop(page, base, shots, theme):
    label = 'desktop'
    goto_join(page, base)
    check(f'[{label}] form is an inline card (visible, not a dialog)', page.locator('#join-form').is_visible() and page.locator('#join-form').get_attribute('role') is None)
    apply_button(page).click()
    page.wait_for_timeout(300)
    check(f'[{label}] Apply leaves the page scrollable (no lock)', page.evaluate("!document.body.classList.contains('overflow-hidden')"))
    check(f'[{label}] no backdrop on desktop', not page.locator('[data-join-backdrop]').is_visible())
    check(f'[{label}] form stays in the section', page.evaluate("document.getElementById('join').contains(document.getElementById('join-form'))"))
    if shots:
        page.locator('#join').screenshot(path=str(Path(shots) / f'after-{label}-{theme}.png'))
    page.locator('[data-role-chip="recording"]').click()
    page.wait_for_timeout(200)
    check(f'[{label}] chip preselects the role', page.evaluate("document.querySelector('#join-form input[name=role][value=recording]').checked"))
    fill_and_submit(page, label)


def run_menu(page, label, base):
    page.goto(base + '/', wait_until='networkidle')
    page.wait_for_timeout(300)
    button = page.get_by_role('button', name='Toggle navigation menu')
    if not button.is_visible():
        check(f'[{label}] menu: wide nav shown instead of the hamburger', page.get_by_role('navigation', name='Main').is_visible())
        return
    button.click()
    page.wait_for_timeout(300)
    geo = page.evaluate("""() => {
      const m = document.getElementById('mobile-menu').getBoundingClientRect();
      const b = document.querySelector('[data-menu-backdrop]').getBoundingClientRect();
      const hit = document.elementFromPoint(m.left + m.width / 2, m.top + Math.min(m.height / 2, 40));
      const low = document.elementFromPoint(innerWidth / 2, innerHeight - 4);
      return { vw: innerWidth, vh: innerHeight, menu: { top: m.top, bottom: m.bottom, left: m.left, right: m.right },
               backdrop: { top: b.top, left: b.left, width: b.width, height: b.height, shown: true },
               hitsMenu: document.getElementById('mobile-menu').contains(hit),
               lowHit: low?.matches('[data-menu-backdrop]') || document.getElementById('mobile-menu').contains(low) };
    }""")
    m = geo['menu']
    check(f'[{label}] menu opens inside the viewport', m['top'] >= 0 and m['bottom'] <= geo['vh'] + 1 and m['left'] >= -1 and m['right'] <= geo['vw'] + 1, str(m))
    check(f'[{label}] menu elementFromPoint hits the menu', geo['hitsMenu'])
    check(f'[{label}] menu backdrop covers the viewport', covers(geo['backdrop'], geo['vw'], geo['vh']), str(geo['backdrop']))
    check(f'[{label}] page below is covered (bottom hit = backdrop/menu)', geo['lowHit'])
    check(f'[{label}] menu locks background scroll', scroll_locked(page))
    page.locator('#mobile-menu').get_by_role('link', name='Gallery').click()
    page.wait_for_timeout(900)
    top = page.evaluate("document.getElementById('gallery').getBoundingClientRect().top")
    check(f'[{label}] link closes the menu', not page.locator('#mobile-menu').is_visible())
    check(f'[{label}] link lands on the section below the header', 40 <= top <= 140, f'top={top}')
    check(f'[{label}] page unlocked after the menu closes', page.evaluate("!document.body.classList.contains('overflow-hidden')"))
    button.click()
    page.wait_for_timeout(250)
    page.mouse.click(geo['vw'] / 2, geo['vh'] - 6)
    page.wait_for_timeout(300)
    check(f'[{label}] backdrop tap closes the menu', not page.locator('#mobile-menu').is_visible())
    button.click()
    page.wait_for_timeout(250)
    page.keyboard.press('Escape')
    page.wait_for_timeout(250)
    check(f'[{label}] ESC closes the menu', not page.locator('#mobile-menu').is_visible())


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--base', default='http://localhost:8000')
    parser.add_argument('--shots', default=None)
    args = parser.parse_args()
    if args.shots:
        Path(args.shots).mkdir(parents=True, exist_ok=True)

    with sync_playwright() as p:
        browser = p.chromium.launch()
        for name, w, h, touch in VIEWPORTS:
            for theme in ('light', 'dark'):
                print(f'{name} {w}x{h} {theme}')
                ctx = browser.new_context(viewport={'width': w, 'height': h}, is_mobile=touch, has_touch=touch, color_scheme=theme)
                page = ctx.new_page()
                errors = []
                page.on('pageerror', lambda e: errors.append(str(e)))
                page.on('console', lambda m: errors.append(m.text) if m.type == 'error' else None)
                if theme == 'light':
                    if touch:
                        run_modal(page, f'{name}', args.base, args.shots, theme)
                        run_url_open(page, name, args.base)
                    else:
                        run_desktop(page, args.base, args.shots, theme)
                    run_menu(page, name, args.base)
                elif args.shots:
                    goto_join(page, args.base)
                    apply_button(page).click()
                    page.wait_for_timeout(500)
                    target = page if touch else page.locator('#join')
                    target.screenshot(path=str(Path(args.shots) / f'after-{name}-{theme}.png'))
                check(f'[{name} {theme}] no JS errors', not errors, '; '.join(errors[:3]))
                ctx.close()
        browser.close()

    print(f'\n{passes} passed, {len(failures)} failed')
    for f in failures:
        print('  - ' + f)
    sys.exit(1 if failures else 0)


if __name__ == '__main__':
    main()
