"""Browser sweep: every page in brain/Reports/qa-full/inventory.md for 4 roles x 3 sizes x 2 themes.
Checks per page: HTTP status (no 5xx, allowed pages are 200), axe serious/critical, console errors, sideways scroll.
Screenshots are saved per role/page/size/theme.

Needs the demo seed (php artisan migrate:fresh --seed on a SCRATCH database, never the real one):
    DB_DATABASE=cog_audio_test_qa php -S localhost:8010 -t public public/index.php

Usage (no -I: Playwright lives in user site-packages):
    python tests/e2e/release_sweep.py <base_url> <out_dir> <axe_js_path> [--only visitor,member]
Writes <out_dir>/../sweep-results.json and exits 1 when anything fails.
Hero console small keys are an intentional brand exception (CLAUDE.md); they are listed, not hidden.
"""
import json, re, sys
from pathlib import Path
from playwright.sync_api import sync_playwright

BASE, OUT, AXE = sys.argv[1].rstrip('/'), Path(sys.argv[2]), Path(sys.argv[3]).read_text(encoding='utf-8')
ONLY = sys.argv[sys.argv.index('--only') + 1].split(',') if '--only' in sys.argv else None
OUT.mkdir(parents=True, exist_ok=True)
SIZES = {360: 740, 834: 1112, 1440: 900}
PASSWORD = 'password'

ADMIN_INDEX = ['announcements', 'branches', 'duty-roles', 'duty-swaps', 'equipment', 'events', 'gallery-images',
               'join-applications', 'services', 'skills', 'team-members', 'training-records', 'users']
ADMIN_CREATE = ['announcements', 'branches', 'duty-roles', 'equipment', 'events', 'gallery-images', 'services',
                'skills', 'team-members', 'training-records', 'users']
ADMIN_COMMON = ['/admin', '/admin/reports', '/roster', '/dashboard', '/notifications',
                '/settings', '/profile', '/scan', '/confirm-password']

# role -> (login email, paths expected 200, paths expected to be denied or redirected)
ROLES = {
    'visitor': (None,
                ['/', '/join', '/join/thanks', '/login', '/forgot-password', '/reset-password/faketoken', '/admin/login',
                 '/dev/kit'],
                ['/dashboard', '/admin', '/settings', '/roster', '/nope-404']),
    'member': ('member1@cogdasma.audio',
               ['/dashboard', '/notifications', '/settings', '/profile', '/scan', '/join', '/confirm-password'],
               ['/admin', '/admin/users', '/admin/events', '/admin/reports', '/roster', '/admin/equipment/labels',
                '/change-password', '/nope-404']),
    'branchadmin': ('admin@cogdasma.audio',
                    ADMIN_COMMON + [f'/admin/{r}' for r in ADMIN_INDEX if r != 'branches']
                    + [f'/admin/{r}/create' for r in ADMIN_CREATE if r not in ('branches', 'skills', 'users')],
                    ['/admin/branches/create', '/admin/skills/create', '/admin/users/create', '/nope-404']),
    'superadmin': ('superadmin@cogdasma.audio',
                   ADMIN_COMMON + [f'/admin/{r}' for r in ADMIN_INDEX] + [f'/admin/{r}/create' for r in ADMIN_CREATE],
                   ['/nope-404']),
}
# non-HTML endpoints, status only
RAW = ['/sitemap.xml', '/robots.txt', '/up']

results = {'axe': [], 'console': [], 'status': [], 'pages': 0}
AXE_JS = """async () => { const r = await axe.run(document, {resultTypes:['violations']});
  return r.violations.filter(v => ['serious','critical'].includes(v.impact)).map(v => ({id:v.id, impact:v.impact, n:v.nodes.length,
  target:v.nodes.slice(0,3).map(n=>n.target.join(' '))})) }"""


def slug(path):
    return re.sub(r'[^a-z0-9]+', '-', path.strip('/').lower()) or 'home'


def login(browser, email):
    ctx = browser.new_context()
    page = ctx.new_page()
    page.goto(BASE + '/login')
    page.fill('input[name=email]', email)
    page.fill('input[name=password]', PASSWORD)
    page.locator('form button[type=submit]').first.click()
    page.wait_for_load_state('networkidle')
    state = ctx.storage_state()
    ctx.close()
    return state


def record_links(browser, state, role):
    """First record view/edit link of every admin index, so detail pages are swept too."""
    ctx = browser.new_context(storage_state=state)
    page = ctx.new_page()
    paths = []
    for res in ADMIN_INDEX:
        page.goto(f'{BASE}/admin/{res}', wait_until='networkidle')
        hrefs = page.eval_on_selector_all(f'a[href*="/admin/{res}/"]', 'els => els.map(e => e.getAttribute("href"))')
        for h in hrefs:
            m = re.search(rf'/admin/{res}/(\d+)(/edit)?$', h.split('?')[0])
            if m:
                rid = m.group(1)
                paths += [f'/admin/{res}/{rid}', f'/admin/{res}/{rid}/edit']
                break
    ctx.close()
    return paths


with sync_playwright() as p:
    browser = p.chromium.launch()
    for who, (email, ok_paths, deny_paths) in ROLES.items():
        if ONLY and who not in ONLY:
            continue
        state = login(browser, email) if email else None
        extra = record_links(browser, state, who) if who in ('branchadmin', 'superadmin') else []
        # any status below 500 is fine for record pages (a view-only record may 403 its edit page)
        # /change-password only shows while a password change is forced; otherwise it bounces to /profile (denied-style)
        pages = [(x, 'ok') for x in ok_paths] + [(x, 'deny') for x in deny_paths] + [(x, 'any') for x in extra]
        if who in ('branchadmin', 'superadmin'):
            pages.append(('/admin/equipment/labels', 'any'))  # bounces to the equipment list without picked items
            # /admin/preview-site is POST-only now (CSRF form); auth_redirect.py clicks the button instead
        if who == 'visitor':
            pages += [(x, 'raw') for x in RAW]
        for theme in ('light', 'dark'):
            for w, h in SIZES.items():
                # exact viewport (Windows 125% scale safe); mobile flags only on the phone size
                ctx = browser.new_context(viewport={'width': w, 'height': h}, color_scheme=theme, is_mobile=w < 500,
                                          has_touch=w < 900, reduced_motion='reduce', storage_state=state)
                ctx.add_init_script(f"try{{localStorage.setItem('theme','{theme}')}}catch(e){{}}")
                page = ctx.new_page()
                errs = []
                page.on('console', lambda m: errs.append(m.text) if m.type == 'error' else None)
                for path, kind in pages:
                    errs.clear()
                    resp = page.goto(BASE + path, wait_until='networkidle')
                    code = resp.status if resp else 0
                    final = page.url.replace(BASE, '')
                    ctype = (resp.headers.get('content-type', '') if resp else '')
                    results['pages'] += 1
                    results['status'].append({'who': who, 'path': path, 'w': w, 'theme': theme, 'status': code, 'final': final, 'kind': kind})
                    bad = code >= 500 or (kind == 'ok' and (code != 200 or final.split('?')[0] != path.split('?')[0])) \
                        or (kind == 'deny' and code == 200 and final.split('?')[0] == path.split('?')[0])
                    if path == '/dev/kit' and code == 404:
                        bad = False  # local-only page; 404 is correct outside local env
                    if bad:
                        results['console'].append({'who': who, 'path': path, 'w': w, 'theme': theme, 'error': f'unexpected status {code} -> {final} (expected {kind})'})
                    if kind == 'raw' or 'html' not in ctype:
                        continue
                    page.wait_for_timeout(250)
                    page.screenshot(path=str(OUT / f'{who}-{slug(path)}-{w}-{theme}.png'), full_page=False)
                    page.add_script_tag(content=AXE)
                    for v in page.evaluate(AXE_JS):
                        results['axe'].append({'who': who, 'path': path, 'w': w, 'theme': theme, **v})
                    for e in errs:
                        if code in (403, 404) and 'Failed to load resource' in e:
                            continue  # the failed document load of an intentional 404 page
                        results['console'].append({'who': who, 'path': path, 'w': w, 'theme': theme, 'error': e[:200]})
                    over = page.evaluate('document.documentElement.scrollWidth - document.documentElement.clientWidth')
                    if over > 1:
                        results['console'].append({'who': who, 'path': path, 'w': w, 'theme': theme, 'error': f'horizontal overflow {over}px'})
                ctx.close()
        print('done', who, flush=True)
    browser.close()

(OUT.parent / 'sweep-results.json').write_text(json.dumps(results, indent=1), encoding='utf-8')
print('pages', results['pages'], 'axe', len(results['axe']), 'console/status problems', len(results['console']))
for r in results['axe'][:20]:
    print('AXE', r)
for r in results['console'][:30]:
    print('PROBLEM', r)
sys.exit(1 if results['axe'] or results['console'] else 0)
