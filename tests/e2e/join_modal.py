"""
Browser checks for the homepage Apply flow (join sheet / modal) and the mobile menu.

Run against a local server with the seeded demo data:
    php artisan serve            (http://localhost:8000)
    npm run build
    python tests/e2e/join_modal.py [--base http://localhost:8000] [--shots DIR]

Needs Python Playwright (pip install playwright && playwright install chromium). It is not a Composer/NPM
dependency; see brain/Decisions/e2e-python-playwright.md. Exits 1 if any check fails.

Viewports (brief docs/hero/apply-flow-fix-prompt.md section 5): phones 360x640, 390x844, 430x932 (bottom sheet,
< 640px), tablets 768x1024 and 1024x768 and desktop 1440x900 (centred modal). Every viewport runs in light and dark.
The full flow (submit) runs once per viewport in light; dark repeats the layout checks and takes screenshots.
The join form allows 5 posts a minute per IP, so the script waits out the limit after every 5 submits.
"""
import argparse
import sys
import time
from pathlib import Path

from playwright.sync_api import sync_playwright

VIEWPORTS = [
    ('phone-360', 360, 640, True),
    ('phone-390', 390, 844, True),
    ('phone-430', 430, 932, True),
    ('tablet-768', 768, 1024, True),
    ('tablet-1024', 1024, 768, True),
    ('desktop-1440', 1440, 900, False),
]

failures = []
passes = 0
submits = []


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
  const b = backdrop.getBoundingClientRect();
  const hit = document.elementFromPoint(Math.min(innerWidth - 1, r.left + r.width / 2), Math.min(innerHeight - 1, r.top + 40));
  const corner = document.elementFromPoint(3, 3);
  const bottom = document.elementFromPoint(3, innerHeight - 3);
  const header = document.querySelector('header');
  const hr = header.getBoundingClientRect();
  const headerHit = document.elementFromPoint(hr.left + 10, hr.top + Math.min(hr.height / 2, 20));
  return {
    vw: innerWidth, vh: innerHeight,
    panel: { top: r.top, bottom: r.bottom, left: r.left, right: r.right, width: r.width, height: r.height },
    backdrop: { top: b.top, left: b.left, width: b.width, height: b.height },
    centerHitsPanel: panel.contains(hit),
    cornerOverlay: corner === backdrop,
    bottomCovered: bottom === backdrop || panel.contains(bottom),
    headerCovered: headerHit === backdrop || panel.contains(headerHit),
    role: panel.getAttribute('role'), modal: panel.getAttribute('aria-modal'), labelled: panel.getAttribute('aria-labelledby'),
    notInJoin: !document.getElementById('join').contains(panel),
    mainInert: document.getElementById('main').closest('[inert]') !== null,
  };
}"""


def covers(rect, vw, vh, tol=1):
    return rect['top'] <= tol and rect['left'] <= tol and rect['width'] >= vw - tol and rect['height'] >= vh - tol


def scroll_locked(page):
    before = page.evaluate('scrollY')
    page.mouse.move(3, page.evaluate('innerHeight') - 3)
    page.mouse.wheel(0, 600)
    page.wait_for_timeout(300)
    return abs(page.evaluate('scrollY') - before) < 2


def swipe_down(page, dy=160):
    page.evaluate("""(dy) => {
      const handle = document.querySelector('#join-form [data-drag-handle]');
      const r = handle.getBoundingClientRect();
      const x = r.left + r.width / 2, y0 = r.top + r.height / 2;
      const touch = (y) => new Touch({ identifier: 1, target: handle, clientX: x, clientY: y });
      handle.dispatchEvent(new TouchEvent('touchstart', { bubbles: true, cancelable: true, touches: [touch(y0)] }));
      for (let i = 1; i <= 8; i++) handle.dispatchEvent(new TouchEvent('touchmove', { bubbles: true, cancelable: true, touches: [touch(y0 + (dy * i) / 8)] }));
      handle.dispatchEvent(new TouchEvent('touchend', { bubbles: true, cancelable: true, touches: [] }));
    }""", dy)
    page.wait_for_timeout(500)


def is_open(page):
    return page.locator('#join-form').is_visible()


def focused_is_apply(page):
    return page.evaluate("document.activeElement?.textContent?.trim().startsWith('Apply to join') === true")


def goto_join(page, base):
    page.goto(base + '/', wait_until='networkidle')
    page.evaluate("document.getElementById('join').scrollIntoView({block: 'start', behavior: 'instant'})")
    page.wait_for_timeout(800)


def apply_button(page):
    return page.locator('#join').get_by_role('link', name='Apply to join')


def settle(page):
    # Wait until the open animation is over (the panel stops changing size), up to 2s.
    page.wait_for_function("""() => new Promise((ok) => {
      const el = document.getElementById('join-form');
      const w = el.getBoundingClientRect().width;
      requestAnimationFrame(() => requestAnimationFrame(() => ok(el.getAnimations({ subtree: false }).length === 0 && el.getBoundingClientRect().width === w)));
    })""", timeout=2000) if is_open(page) else None


def open_apply(page):
    apply_button(page).click()
    page.wait_for_timeout(550)
    try:
        settle(page)
    except Exception:
        pass


def layout_checks(page, label, phone):
    geo = page.evaluate(GEOMETRY)
    p = geo['panel']
    check(f'[{label}] sheet is open', is_open(page))
    check(f'[{label}] sheet is outside the Join section (teleported)', geo['notInJoin'])
    check(f'[{label}] role=dialog aria-modal aria-labelledby', geo['role'] == 'dialog' and geo['modal'] == 'true' and bool(geo['labelled']))
    check(f'[{label}] sheet fully inside the viewport', p['top'] >= -1 and p['left'] >= -1 and p['bottom'] <= geo['vh'] + 1 and p['right'] <= geo['vw'] + 1, str(p))
    if phone:
        check(f'[{label}] phone: bottom sheet, full width, ~93dvh', abs(p['bottom'] - geo['vh']) <= 1 and p['width'] >= geo['vw'] - 1 and p['height'] >= geo['vh'] * 0.9, str(p))
    else:
        cx = (p['left'] + p['right']) / 2
        cy = (p['top'] + p['bottom']) / 2
        check(f'[{label}] centred modal, max 560px wide, max 86dvh', abs(cx - geo['vw'] / 2) <= 2 and abs(cy - geo['vh'] / 2) <= 2 and p['width'] <= 561 and p['height'] <= geo['vh'] * 0.86 + 1, str(p))
    check(f'[{label}] centre of the sheet hits the sheet', geo['centerHitsPanel'])
    check(f'[{label}] overlay covers the whole viewport', covers(geo['backdrop'], geo['vw'], geo['vh']), str(geo['backdrop']))
    check(f'[{label}] overlay is above the header', geo['headerCovered'] and (geo['cornerOverlay'] or phone))
    check(f'[{label}] overlay covers the page below (next section)', geo['bottomCovered'])
    check(f'[{label}] rest of the page is inert', geo['mainInert'])
    check(f'[{label}] page does not scroll behind', scroll_locked(page))


def closes_and_restores(page, label, how, y0):
    page.wait_for_timeout(450)
    check(f'[{label}] {how} closes', not is_open(page))
    check(f'[{label}] {how}: scroll position restored', abs(page.evaluate('scrollY') - y0) < 2, f"{y0} -> {page.evaluate('scrollY')}")
    check(f'[{label}] {how}: page unlocked', page.evaluate("getComputedStyle(document.documentElement).overflow !== 'hidden' && !document.body.classList.contains('overflow-hidden')"))


def wait_rate_limit():
    # 5 posts a minute per IP: after 5 submits in the last minute, wait until the oldest is > 61s old.
    now = time.time()
    recent = [t for t in submits if now - t < 61]
    if len(recent) >= 5:
        pause = 61 - (now - recent[0])
        print(f'  ...waiting {pause:.0f}s for the join form rate limit')
        time.sleep(max(0, pause))


def run_flow(page, label, base, shots, phone):
    goto_join(page, base)
    y0 = page.evaluate('scrollY')
    open_apply(page)
    layout_checks(page, label, phone)
    check(f'[{label}] CONTINUE disabled until a role is picked', page.locator('#join-form [data-join-next]').is_disabled())

    # Esc, x, overlay tap, browser back: each closes and restores the scroll position.
    page.keyboard.press('Escape')
    closes_and_restores(page, label, 'Esc', y0)
    check(f'[{label}] Esc: focus returns to Apply to join', focused_is_apply(page))
    open_apply(page)
    page.locator('#join-form [data-close]').click()
    closes_and_restores(page, label, 'x button', y0)
    open_apply(page)
    page.mouse.click(4, 4)
    closes_and_restores(page, label, 'overlay tap', y0)
    url = page.url
    open_apply(page)
    page.go_back()
    closes_and_restores(page, label, 'browser back', y0)
    check(f'[{label}] browser back stays on the page', page.url.split('#')[0] == url.split('#')[0], page.url)
    if phone:
        open_apply(page)
        swipe_down(page, 40)
        check(f'[{label}] short swipe (40px) keeps it open', is_open(page))
        swipe_down(page, 180)
        check(f'[{label}] swipe down on the handle closes', not is_open(page))

    # Role chip opens with that role selected.
    page.locator('[data-role-chip="livestream"]').click()
    page.wait_for_timeout(550)
    check(f'[{label}] role chip opens the sheet', is_open(page))
    check(f'[{label}] role chip preselects the role', page.evaluate("document.querySelector('#join-form input[name=\"roles[]\"][value=livestream]').checked"))
    if shots:
        page.screenshot(path=str(Path(shots) / f'{label}-light-step1.png'))
    form = page.locator('#join-form')
    form.locator('label:has(input[name="roles[]"][value=sound])').click()
    check(f'[{label}] roles are multi-select', page.evaluate("document.querySelectorAll('#join-form input[name=\"roles[]\"]:checked').length") == 2)
    form.locator('[data-join-next]').click()
    page.wait_for_timeout(300)
    check(f'[{label}] step 2 shown', form.locator('[data-step="2"]').is_visible())

    # Draft: type, Esc shows the in-sheet "Leave for now?" box; Esc again keeps going; Leave closes with a toast; reopen: restored.
    form.locator('#join-full_name').fill('Juan Dela Cruz')
    form.locator('#join-full_name').blur()
    page.wait_for_timeout(300)
    page.keyboard.press('Escape')
    page.wait_for_timeout(250)
    box = page.locator('#join-form [role="alertdialog"]')
    check(f'[{label}] close with answers shows the leave box', is_open(page) and box.is_visible() and not dialogs)
    check(f'[{label}] leave box focuses Keep going', page.evaluate("document.activeElement?.hasAttribute('data-join-keep') === true"))
    page.keyboard.press('Escape')
    page.wait_for_timeout(250)
    check(f'[{label}] Esc on the box keeps the sheet open', is_open(page) and not box.is_visible())
    page.keyboard.press('Escape')
    page.wait_for_timeout(250)
    page.locator('#join-form [data-join-leave]').click()
    page.wait_for_timeout(450)
    check(f'[{label}] Leave closes and shows the draft toast', not is_open(page) and page.locator('[data-join-toast]').is_visible())
    open_apply(page)
    check(f'[{label}] reopen hides the toast and shows welcome back', not page.locator('[data-join-toast]').is_visible() and page.locator('#join-form [data-join-resumed]').is_visible())
    restored = page.evaluate("document.getElementById('join-full_name').value") == 'Juan Dela Cruz' or (
        page.locator('#join-form [data-step="1"]').is_visible() and page.evaluate("document.querySelectorAll('#join-form input[name=\"roles[]\"]:checked').length") == 2)
    if form.locator('[data-step="1"]').is_visible():
        form.locator('[data-join-next]').click()
        page.wait_for_timeout(300)
    check(f'[{label}] draft restored after close and reopen', restored and page.evaluate("document.getElementById('join-full_name').value") == 'Juan Dela Cruz')

    # Validation on blur with friendly messages; error is a message, not only colour.
    form.locator('#join-full_name').fill('Juan')
    form.locator('#join-contact_number').click()
    page.wait_for_timeout(200)
    check(f'[{label}] one-word name: friendly message', 'first and last name' in form.locator('#join-err-full_name').inner_text())
    form.locator('#join-full_name').fill('Juan Dela Cruz')
    form.locator('#join-contact_number').fill('12345')
    form.locator('#join-email').click()
    page.wait_for_timeout(200)
    check(f'[{label}] bad mobile: friendly message + aria-invalid', 'PH mobile number' in form.locator('#join-err-contact_number').inner_text()
          and form.locator('#join-contact_number').get_attribute('aria-invalid') == 'true')
    check(f'[{label}] +63 prefix, tel inputmode, tel-national', '+63' in form.inner_text() and form.locator('#join-contact_number').get_attribute('inputmode') == 'tel'
          and form.locator('#join-contact_number').get_attribute('autocomplete') == 'tel-national')
    form.locator('#join-contact_number').fill('')
    form.locator('#join-contact_number').type('9171234567')
    check(f'[{label}] number auto-formats as 917 123 4567', form.locator('#join-contact_number').input_value() == '917 123 4567', form.locator('#join-contact_number').input_value())
    form.locator('#join-email').fill('juan@')
    form.locator('#join-full_name').click()
    page.wait_for_timeout(200)
    check(f'[{label}] bad email: friendly message', 'looks incomplete' in form.locator('#join-err-email').inner_text())
    form.locator('#join-email').fill(f'e2e+{label}-{int(time.time() * 1000)}@example.com')
    if form.locator('#join-branch_id').input_value() == '':
        form.locator('#join-branch_id').select_option(index=1)

    # Keyboard: a shorter viewport (the on-screen keyboard); the focused field and the footer button stay visible.
    vw, vh = page.viewport_size['width'], page.viewport_size['height']
    form.locator('#join-email').focus()
    page.set_viewport_size({'width': vw, 'height': max(300, int(vh * 0.55))})
    page.wait_for_timeout(500)
    vis = page.evaluate("""() => { const f = document.getElementById('join-email').getBoundingClientRect();
        const b = document.querySelector('#join-form [data-join-next]').getBoundingClientRect();
        const H = window.visualViewport ? visualViewport.height : innerHeight;
        return { field: f.top >= 0 && f.bottom <= H + 1, button: b.top >= 0 && b.bottom <= H + 1, f: [f.top, f.bottom], b: [b.top, b.bottom], H }; }""")
    check(f'[{label}] keyboard: focused field visible', vis['field'], str(vis))
    check(f'[{label}] keyboard: footer button visible', vis['button'], str(vis))
    page.set_viewport_size({'width': vw, 'height': vh})
    page.wait_for_timeout(400)

    form.locator('[data-join-next]').click()
    page.wait_for_timeout(300)
    check(f'[{label}] step 3 shown', form.locator('[data-step="3"]').is_visible())
    check(f'[{label}] SEND disabled until availability + experience', form.locator('[data-join-next]').is_disabled())
    services = form.locator('label:has(input[name="available_services[]"])')
    if services.count():
        services.first.click()
    form.locator('label:has(input[name=special_events])').click()
    form.locator('label:has(input[name=experience][value=none])').click()
    form.locator('#join-consent').check()
    check(f'[{label}] last step label is SEND APPLICATION', 'SEND APPLICATION' in form.locator('[data-join-next]').inner_text().upper())
    if shots:
        page.screenshot(path=str(Path(shots) / f'{label}-light-step3.png'))
    wait_rate_limit()
    form.locator('[data-join-next]').click()
    submits.append(time.time())
    try:
        page.wait_for_selector('#join-form [data-join-success]:visible', timeout=30000)
    except Exception:
        pass
    text = form.inner_text()
    alert = form.locator('.js-form-error')
    detail = alert.inner_text() if alert.count() and alert.is_visible() else ' '.join(text[:200].split())
    check(f'[{label}] success shows the first name', 'Thank you, Juan!' in text, detail)
    check(f'[{label}] success shows the number', '+63 917 123 4567' in text)
    check(f'[{label}] draft cleared after submit', page.evaluate("(() => { try { return localStorage.getItem('cog-join-draft') === null } catch { return true } })()"))
    if shots:
        page.screenshot(path=str(Path(shots) / f'{label}-light-success.png'))
    form.locator('[data-join-success] .js-btn-primary').click()
    page.wait_for_timeout(450)
    check(f'[{label}] BACK TO SITE closes', not is_open(page))


def run_url_open(page, label, base):
    page.goto(base + '/?role=sound', wait_until='networkidle')
    page.wait_for_timeout(900)
    check(f'[{label}] /?role=sound opens the form', is_open(page))
    check(f'[{label}] /?role=sound preselects the role', page.evaluate("document.querySelector('#join-form input[name=\"roles[]\"][value=sound]').checked"))
    page.keyboard.press('Escape')
    page.wait_for_timeout(400)


def run_menu(page, label, base):
    page.goto(base + '/', wait_until='networkidle')
    page.wait_for_timeout(300)
    button = page.get_by_role('button', name='Toggle navigation menu')
    if not button.is_visible():
        check(f'[{label}] menu: wide nav shown instead of the hamburger', page.get_by_role('navigation', name='Main').is_visible())
        return
    button.click()
    page.wait_for_timeout(300)
    m = page.evaluate("(() => { const r = document.getElementById('mobile-menu').getBoundingClientRect(); return { top: r.top, bottom: r.bottom, vh: innerHeight }; })()")
    check(f'[{label}] menu opens inside the viewport', m['top'] >= 0 and m['bottom'] <= m['vh'] + 1, str(m))
    check(f'[{label}] menu locks background scroll', scroll_locked(page))
    page.keyboard.press('Escape')
    page.wait_for_timeout(300)
    check(f'[{label}] ESC closes the menu', not page.locator('#mobile-menu').is_visible())


dialogs = []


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
            phone = w < 640
            for theme in ('light', 'dark'):
                label = f'{name} {theme}'
                print(f'{name} {w}x{h} {theme}')
                ctx = browser.new_context(viewport={'width': w, 'height': h}, is_mobile=touch and w < 1024, has_touch=touch, color_scheme=theme)
                page = ctx.new_page()
                errors = []
                page.on('pageerror', lambda e: errors.append(str(e)))
                page.on('console', lambda m: errors.append(m.text) if m.type == 'error' else None)
                page.on('dialog', lambda d: (dialogs.append(d.message), d.accept()))
                if theme == 'light':
                    run_flow(page, name, args.base, args.shots, phone)
                    run_url_open(page, name, args.base)
                    run_menu(page, name, args.base)
                else:
                    goto_join(page, args.base)
                    open_apply(page)
                    layout_checks(page, label, phone)
                    if args.shots:
                        page.screenshot(path=str(Path(args.shots) / f'{name}-dark-step1.png'))
                    page.keyboard.press('Escape')
                check(f'[{label}] no console errors', not errors, '; '.join(errors[:3]))
                ctx.close()
        browser.close()

    print(f'\n{passes} passed, {len(failures)} failed')
    for f in failures:
        print('  - ' + f)
    sys.exit(1 if failures else 0)


if __name__ == '__main__':
    main()
