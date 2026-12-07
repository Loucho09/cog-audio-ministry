"""V14 redesign check: screenshots + console errors + sideways scroll (+ axe if given) for the pages a slice changed.

Sizes: 390 (phone), 834 (tablet), 1440 (PC), light + dark -> <out_dir>/<role>-<page>-<w>-<theme>.png
Also loads each page at 360 to check for sideways scroll (no screenshot).

Usage (no -I: Playwright lives in user site-packages):
    python tests/e2e/v14_shots.py <base_url> <out_dir> <role> <path> [<path> ...] [--axe <axe.min.js>] [--motion]
Roles: member | branchadmin | superadmin | visitor (demo accounts, brain/Demo-Accounts.md, password "password").
--motion keeps normal motion (default: reduced motion, so entrances are settled in the shots).
Exit 1 when any console error, page error, 5xx, sideways scroll or axe serious/critical is found.
"""
import re
import sys
from pathlib import Path
from playwright.sync_api import sync_playwright

args = sys.argv[1:]
AXE = None
if '--axe' in args:
    i = args.index('--axe')
    AXE = Path(args[i + 1]).read_text(encoding='utf-8')
    del args[i:i + 2]
MOTION = '--motion' in args
args = [a for a in args if a != '--motion']
BASE, OUT, ROLE, PATHS = args[0].rstrip('/'), Path(args[1]), args[2], args[3:]
OUT.mkdir(parents=True, exist_ok=True)
SIZES = {390: 844, 834: 1112, 1440: 900}
EMAILS = {'member': 'member1@cogdasma.audio', 'branchadmin': 'admin@cogdasma.audio',
          'superadmin': 'superadmin@cogdasma.audio', 'visitor': None}
AXE_JS = """async () => { const r = await axe.run(document, {resultTypes:['violations']});
  return r.violations.filter(v => ['serious','critical'].includes(v.impact)).map(v => ({id:v.id, impact:v.impact, n:v.nodes.length,
  target:v.nodes.slice(0,3).map(n=>n.target.join(' '))})) }"""
problems = []


def slug(path):
    return re.sub(r'[^a-z0-9]+', '-', path.strip('/').lower()) or 'home'


def login(browser, email):
    ctx = browser.new_context()
    page = ctx.new_page()
    page.goto(BASE + '/login')
    page.fill('input[name=email]', email)
    page.fill('input[name=password]', 'password')
    page.locator('form button[type=submit]').first.click()
    page.wait_for_load_state('networkidle')
    state = ctx.storage_state()
    ctx.close()
    return state


with sync_playwright() as p:
    browser = p.chromium.launch()
    email = EMAILS[ROLE]
    state = login(browser, email) if email else None
    runs = [(w, h, t, True) for t in ('light', 'dark') for w, h in SIZES.items()] + [(360, 740, 'light', False)]
    for w, h, theme, shoot in runs:
        ctx = browser.new_context(viewport={'width': w, 'height': h}, color_scheme=theme, is_mobile=w < 500,
                                  has_touch=w < 900, reduced_motion='no-preference' if MOTION else 'reduce',
                                  storage_state=state)
        ctx.add_init_script(f"try{{localStorage.setItem('theme','{theme}')}}catch(e){{}}")
        page = ctx.new_page()
        errs = []
        page.on('console', lambda m: errs.append(m.text) if m.type == 'error' else None)
        page.on('pageerror', lambda e: errs.append('pageerror: ' + str(e)))
        for path in PATHS:
            errs.clear()
            resp = page.goto(BASE + path, wait_until='networkidle')
            code = resp.status if resp else 0
            tag = f'{ROLE} {path} {w} {theme}'
            if code >= 500:
                problems.append(f'{tag}: HTTP {code}')
            page.wait_for_timeout(700 if MOTION else 300)
            if shoot and MOTION:
                # scroll through once so scroll reveals run before the full-page capture
                page.evaluate("""async () => { for (let y = 0; y < document.body.scrollHeight; y += innerHeight / 2) {
                    scrollTo(0, y); await new Promise(r => setTimeout(r, 120)); } scrollTo(0, 0); }""")
                page.wait_for_timeout(700)
            if shoot:
                page.screenshot(path=str(OUT / f'{ROLE}-{slug(path)}-{w}-{theme}.png'), full_page=True)
                if AXE:
                    page.add_script_tag(content=AXE)
                    for v in page.evaluate(AXE_JS):
                        problems.append(f'{tag}: axe {v}')
            for e in errs:
                problems.append(f'{tag}: console {e[:220]}')
            over = page.evaluate('document.documentElement.scrollWidth - document.documentElement.clientWidth')
            if over > 1:
                problems.append(f'{tag}: sideways scroll {over}px')
        ctx.close()
    browser.close()

print(f'checked {len(PATHS)} page(s) as {ROLE}; problems: {len(problems)}')
for x in problems[:60]:
    print('PROBLEM', x)
sys.exit(1 if problems else 0)
