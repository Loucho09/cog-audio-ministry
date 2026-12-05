"""Escape closes the live toast; with a popup open the first Escape closes only the popup. Run against the QA server."""
from playwright.sync_api import sync_playwright

BASE = 'http://localhost:8010'
PUSH = "()=>{const el=document.querySelector('[data-live-notices]');Alpine.$data(el).toasts=[{id:'qa1',title:'QA',text:'hello',url:null,more:false}];}"
COUNT = "()=>Alpine.$data(document.querySelector('[data-live-notices]')).toasts.length"
TRIG = "[aria-haspopup=menu]:visible"
EXPANDED = "()=>[...document.querySelectorAll('[aria-haspopup=menu]')].filter(e=>e.getBoundingClientRect().width>0)[0].getAttribute('aria-expanded')"
fails = []


def check(name, ok):
    print(('PASS ' if ok else 'FAIL ') + name)
    if not ok:
        fails.append(name)


def login(c, email):
    p = c.new_page()
    p.goto(BASE + '/login')
    p.fill('input[name=email]', email)
    p.fill('input[name=password]', 'password')
    p.click('button[type=submit]')
    p.wait_for_load_state('networkidle')


with sync_playwright() as pw:
    b = pw.chromium.launch()
    for role, email, path, w, mob in (('admin', 'admin@cogdasma.audio', '/admin', 1440, False), ('member', 'member1@cogdasma.audio', '/dashboard', 360, True)):
        c = b.new_context(viewport={'width': w, 'height': 800}, is_mobile=mob, has_touch=mob)
        login(c, email)
        p = c.new_page()
        p.goto(BASE + path)
        p.wait_for_load_state('networkidle')
        if p.query_selector('[data-live-notices]') is None:
            print('no live-notices on', role, path)
            fails.append(role + ' no live-notices')
            continue
        p.evaluate(PUSH)
        p.wait_for_timeout(200)
        check(f'{role} {w}: toast present', p.evaluate(COUNT) == 1)
        p.keyboard.press('Escape')
        p.wait_for_timeout(300)
        check(f'{role} {w}: Escape closes toast', p.evaluate(COUNT) == 0)
        if role == 'admin':
            p.goto(BASE + '/admin/users')
            p.wait_for_load_state('networkidle')
            p.evaluate(PUSH)
            p.wait_for_timeout(200)
            p.locator(TRIG).first.click()
            p.wait_for_timeout(400)
            print('aria-expanded after open:', p.evaluate(EXPANDED))
            p.keyboard.press('Escape')
            p.wait_for_timeout(300)
            check('admin: first Escape keeps toast', p.evaluate(COUNT) == 1)
            check('admin: first Escape closes menu', p.evaluate(EXPANDED) != 'true' and not p.is_visible('.fi-dropdown-panel'))
            p.keyboard.press('Escape')
            p.wait_for_timeout(300)
            check('admin: second Escape closes toast', p.evaluate(COUNT) == 0)
        c.close()
    b.close()
raise SystemExit(1 if fails else 0)
