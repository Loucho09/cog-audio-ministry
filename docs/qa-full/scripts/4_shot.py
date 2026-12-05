"""Step 4 screenshots. Usage: python 4_shot.py <slice> <before|after> <role> <path> [js-to-run-before-shot] [selector-to-clip]
role: member|admin|super|public. Saves docs/qa-full/screens/4-<slice>-<phase>-<w>-<theme>.png"""
import os, sys
from playwright.sync_api import sync_playwright
BASE = 'http://localhost:8010'
STATE_DIR = 'C:/Users/Loucho/AppData/Local/Temp/claude/s/264627663330/scratchpad'
EMAILS = {'member': 'member1@cogdasma.audio', 'admin': 'admin@cogdasma.audio', 'super': 'superadmin@cogdasma.audio'}
slice_, phase, role, path = sys.argv[1:5]
js = sys.argv[5] if len(sys.argv) > 5 and sys.argv[5] else None
sel = sys.argv[6] if len(sys.argv) > 6 else None
with sync_playwright() as pw:
    b = pw.chromium.launch()
    state = None
    if role != 'public':
        state = f'{STATE_DIR}/state-{role}.json'
        if not os.path.exists(state):
            c = b.new_context(viewport={'width': 1440, 'height': 900})
            p = c.new_page(); p.goto(BASE + '/login')
            p.fill('input[name=email]', EMAILS[role]); p.fill('input[name=password]', 'password')
            p.click('button[type=submit]'); p.wait_for_load_state('networkidle')
            c.storage_state(path=state); c.close()
    for w, h, mob in ((360, 740, True), (1440, 900, False)):
        for theme in ('light', 'dark'):
            kw = dict(viewport={'width': w, 'height': h}, device_scale_factor=1, is_mobile=mob, has_touch=mob, color_scheme=theme, reduced_motion='reduce')
            if state: kw['storage_state'] = state
            c = b.new_context(**kw)
            pg = c.new_page()
            pg.add_init_script(f"try{{localStorage.setItem('theme','{theme}')}}catch(e){{}}")
            pg.goto(BASE + path); pg.wait_for_load_state('networkidle')
            if js:
                pg.evaluate(js); pg.wait_for_load_state('networkidle'); pg.wait_for_timeout(500)
            pg.wait_for_timeout(300)
            out = f'docs/qa-full/screens/4-{slice_}-{phase}-{w}-{theme}.png'
            if sel and pg.locator(sel).count():
                pg.locator(sel).first.screenshot(path=out)
            else:
                pg.screenshot(path=out, full_page=True)
            print(out, pg.url.replace(BASE, ''))
            c.close()
    b.close()
