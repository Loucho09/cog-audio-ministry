"""Release v1 browser sweep: screenshots (360/834/1440, light/dark) + axe (serious/critical) + console errors.
Usage: python -I e2e_release.py <base_url> <out_dir> <axe_js_path>
"""
import json, sys, re
from pathlib import Path
from playwright.sync_api import sync_playwright

BASE, OUT, AXE = sys.argv[1].rstrip('/'), Path(sys.argv[2]), Path(sys.argv[3]).read_text(encoding='utf-8')
OUT.mkdir(parents=True, exist_ok=True)
WIDTHS = {360: 740, 834: 1112, 1440: 900}
PASSWORD = 'password'

FLOWS = {
    'visitor': (None, ['/', '/join', '/login', '/forgot-password', '/nope-404']),
    'member': ('member1@cogdasma.audio', ['/dashboard', '/notifications', '/settings', '/profile', '/scan']),
    'branchadmin': ('admin@cogdasma.audio', ['/admin', '/admin/users', '/admin/join-applications', '/admin/events',
                    '/admin/duty-swaps', '/roster', '/admin/announcements', '/admin/equipment', '/admin/training-records',
                    '/admin/reports', '/admin/gallery-images', '/admin/services', '/admin/events/create']),
    'superadmin': ('superadmin@cogdasma.audio', ['/admin', '/admin/branches', '/admin/users', '/admin/skills', '/admin/reports']),
}

results = {'axe': [], 'console': [], 'status': []}


def login(page, email):
    page.goto(BASE + '/login')
    page.fill('input[name=email]', email)
    page.fill('input[name=password]', PASSWORD)
    page.locator('form button[type=submit]').first.click()
    page.wait_for_load_state('networkidle')


def slug(path):
    return re.sub(r'[^a-z0-9]+', '-', path.strip('/').lower()) or 'home'


with sync_playwright() as p:
    browser = p.chromium.launch()
    for who, (email, paths) in FLOWS.items():
        for theme in ('light', 'dark'):
            for w, h in WIDTHS.items():
                ctx = browser.new_context(viewport={'width': w, 'height': h}, color_scheme=theme,
                                          is_mobile=w < 500, has_touch=w < 900, reduced_motion='reduce')
                ctx.add_init_script(f"try{{localStorage.setItem('theme','{theme}')}}catch(e){{}}")
                page = ctx.new_page()
                errs = []
                page.on('console', lambda m: errs.append(m.text) if m.type == 'error' else None)
                if email:
                    login(page, email)
                for path in paths:
                    errs.clear()
                    resp = page.goto(BASE + path, wait_until='networkidle')
                    code = resp.status if resp else 0
                    if w == 1440 and theme == 'light':
                        results['status'].append({'who': who, 'path': path, 'status': code, 'final': page.url.replace(BASE, '')})
                    page.wait_for_timeout(300)
                    page.screenshot(path=str(OUT / f'{who}-{slug(path)}-{w}-{theme}.png'), full_page=False)
                    if w in (360, 1440):
                        page.add_script_tag(content=AXE)
                        res = page.evaluate("""async () => { const r = await axe.run(document, {resultTypes:['violations']});
                            return r.violations.filter(v => ['serious','critical'].includes(v.impact)).map(v => ({id:v.id, impact:v.impact, n:v.nodes.length, target:v.nodes.slice(0,3).map(n=>n.target.join(' '))})) }""")
                        for v in res:
                            results['axe'].append({'who': who, 'path': path, 'w': w, 'theme': theme, **v})
                    for e in errs:
                        results['console'].append({'who': who, 'path': path, 'w': w, 'theme': theme, 'error': e[:200]})
                    # sideways scroll check
                    over = page.evaluate('document.documentElement.scrollWidth - document.documentElement.clientWidth')
                    if over > 1:
                        results['console'].append({'who': who, 'path': path, 'w': w, 'theme': theme, 'error': f'horizontal overflow {over}px'})
                ctx.close()
    browser.close()

(OUT.parent / 'sweep-results.json').write_text(json.dumps(results, indent=1), encoding='utf-8')
print('status', json.dumps(results['status']))
print('axe', len(results['axe']), 'console', len(results['console']))
