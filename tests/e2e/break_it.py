"""Browser check for the four fixes from the "19 ways to break it" test (2026-12-28):
admin menu fits every PC width, blocked vs missing camera message, join form gives up on a silent server, hero button at 280px.

Needs built assets and the demo seed on a SCRATCH database, never the real one.
Usage: python tests/e2e/break_it.py http://localhost:8000
"""
import sys
from playwright.sync_api import sync_playwright

BASE = sys.argv[1].rstrip('/')
failed = []


def check(name, ok, detail=''):
    print('PASS' if ok else 'FAIL', name, detail)
    if not ok:
        failed.append(name)


def login(browser, email, **options):
    page = browser.new_context(**options).new_page()
    page.goto(BASE + '/login')
    page.fill('input[name=email]', email)
    page.fill('input[name=password]', 'password')
    page.locator('form button[type=submit]').first.click()
    page.wait_for_url(lambda url: '/login' not in url)
    return page


with sync_playwright() as p:
    browser = p.chromium.launch(args=['--use-fake-device-for-media-stream'])

    page = login(browser, 'admin@cogdasma.audio', viewport={'width': 1440, 'height': 800})
    page.goto(BASE + '/roster')
    page.evaluate("document.querySelectorAll('.an-pills [data-nav-badge]').forEach(b => b.textContent = '99+')")
    cut = []
    for width in [*range(1024, 1441, 8), 1349, 1365, 1366]:
        page.set_viewport_size({'width': width, 'height': 800})
        if page.evaluate('document.documentElement.scrollWidth') > width:
            cut.append(width)
    check('admin menu fits 1024-1440', not cut, cut)

    for reason, text in {'NotAllowedError': 'The camera is blocked', 'NotFoundError': 'could not find a camera'}.items():
        page = login(browser, 'member1@cogdasma.audio')
        page.add_init_script(f"MediaDevices.prototype.getUserMedia = () => Promise.reject(new DOMException('x', '{reason}'))")
        page.goto(BASE + '/scan')
        page.wait_for_timeout(2500)
        check(f'scan page on {reason}', text in page.locator('main').inner_text())

    page = browser.new_context(viewport={'width': 390, 'height': 780}).new_page()
    page.clock.install()
    page.goto(BASE + '/join')
    page.clock.run_for(1000)
    page.locator('.js-role').first.click()
    send = page.locator('[data-join-next]')
    send.click()
    for field, value in {'full_name': 'Juan Dela Cruz', 'contact_number': '9171234567', 'email': 'silent-server@example.com',
                         'facebook_url': 'facebook.com/juan.delacruz'}.items():
        page.fill(f'#join-{field}', value)
    page.select_option('#join-branch_id', index=1)
    send.click()
    page.locator('.js-chip', has_text='Special events').click()
    page.locator('.js-chip', has_text='Brand new').click()
    page.locator('#join-consent').check()
    held = []
    page.route('**/join', lambda route: held.append(route))  # the server never answers
    send.click()
    page.clock.run_for(29000)
    check('join form still waits at 29s', send.is_disabled())
    page.clock.run_for(2000)
    page.wait_for_function("!document.querySelector('[data-join-next]').disabled", timeout=5000)
    check('join form gives up at 30s', 'could not reach the server' in page.locator('.js-form-error').inner_text()
          and page.locator('#join-full_name').input_value() == 'Juan Dela Cruz')
    held[0].abort()

    page = browser.new_context(viewport={'width': 280, 'height': 653}).new_page()
    page.goto(BASE + '/')
    for width in (280, 319, 320, 360):
        page.set_viewport_size({'width': width, 'height': 653})
        lines = page.evaluate("(() => { const r = document.createRange(); r.selectNodeContents(document.querySelector('.imm-jlbl span')); return r.getClientRects().length })()")
        check(f'"Join the team" on one line at {width}px', lines == 1, lines)
    page.set_viewport_size({'width': 280, 'height': 653})
    if len(sys.argv) > 2:
        page.screenshot(path=sys.argv[2])
    browser.close()

sys.exit(1 if failed else 0)
