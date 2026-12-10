"""Admin nav fix check: the admin menu is IDENTICAL on every admin page at the same width.

At phone, tablet and PC widths, collects the items of `[data-admin-nav]` (nav items and the Add boxes) on each page:
  - visible: label + order + badge of the items a person can see at that width (pill bar, or bottom bar);
  - all: the same for every item, hidden ones too (the More and Add pop-ups), so those must match as well.
Also checks the top row: brand, pill bar, bell and account button never overlap, and nothing scrolls sideways. 1024, 1100, 1190 and
1280 are in the list for that reason (the row drops the brand text, then the last items).
Fails (exit 1) when any page differs from the first page, or when a page has no admin nav.

Usage (no -I: Playwright lives in user site-packages; Git Bash: prefix MSYS_NO_PATHCONV=1):
    python tests/e2e/v14_admin_nav_same.py <base_url> <role> <path> [<path> ...]
Roles: branchadmin | superadmin (demo accounts, brain/Demo-Accounts.md, password "password").
"""
import sys
from playwright.sync_api import sync_playwright

BASE, ROLE, PATHS = sys.argv[1].rstrip('/'), sys.argv[2], sys.argv[3:]
EMAILS = {'branchadmin': 'admin@cogdasma.audio', 'superadmin': 'superadmin@cogdasma.audio'}
SIZES = {360: 780, 390: 844, 834: 1112, 1024: 768, 1100: 800, 1190: 800, 1280: 800, 1440: 900}
COLLECT = """() => [...document.querySelectorAll('[data-admin-nav] :is([data-nav-item], [data-add-item])')].map(el => {
  const label = (el.querySelector('[data-nav-label], [data-add-label]')?.textContent || '').trim();
  const badge = (el.querySelector('[data-nav-badge]')?.textContent || '').trim();
  const r = el.getBoundingClientRect();
  const visible = !!(r.width && r.height) && getComputedStyle(el).visibility !== 'hidden';
  return { key: el.dataset.navItem || 'add:' + el.dataset.addItem, label, badge, visible };
})"""

OVERLAP = """() => {
  const boxes = ['.an-brand', '.an-pills ul', '.an-tools'].map(s => document.querySelector('[data-admin-nav] ' + s)?.getBoundingClientRect()).filter(r => r && r.width);
  const gaps = boxes.slice(1).map((r, i) => Math.round(r.left - boxes[i].right));
  return { gap: Math.min(...gaps), sideways: document.documentElement.scrollWidth - window.innerWidth };
}"""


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


problems = []
with sync_playwright() as p:
    browser = p.chromium.launch()
    state = login(browser, EMAILS[ROLE])
    for w, h in SIZES.items():
        ctx = browser.new_context(viewport={'width': w, 'height': h}, is_mobile=w < 500, has_touch=w < 900,
                                  reduced_motion='reduce', storage_state=state)
        page = ctx.new_page()
        first = None
        for path in PATHS:
            page.goto(BASE + path, wait_until='networkidle')
            items = page.evaluate(COLLECT)
            if not items:
                problems.append(f'{ROLE} {w} {path}: no admin nav')
                continue
            row = page.evaluate(OVERLAP)
            if row['gap'] < 8 or row['sideways'] > 0:
                problems.append(f'{ROLE} {w} {path}: top row gap {row["gap"]}px, sideways scroll {row["sideways"]}px')
            visible = [f"{i['label']}|{i['badge']}" for i in items if i['visible']]
            every = [f"{i['key']}|{i['label']}|{i['badge']}" for i in items]
            if first is None:
                first = (path, visible, every)
                print(f'{ROLE} {w}: {len(visible)} visible items: ' + ', '.join(visible))
                continue
            if visible != first[1]:
                problems.append(f'{ROLE} {w} {path}: visible nav differs from {first[0]}: {visible} != {first[1]}')
            if every != first[2]:
                problems.append(f'{ROLE} {w} {path}: full nav (incl. More) differs from {first[0]}')
        ctx.close()
    browser.close()

print(f'nav-same {ROLE}: {len(PATHS)} page(s) x {len(SIZES)} widths; problems: {len(problems)}')
for x in problems:
    print('PROBLEM', x)
sys.exit(1 if problems else 0)
