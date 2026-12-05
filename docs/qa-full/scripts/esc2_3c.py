import time
from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
TOAST=open('docs/qa-full/scripts/toast2_3c.py').read().split('TOAST="')[1].split('"\nwith')[0]
def login(ctx,email):
    p=ctx.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]',email); p.fill('input[name=password]','password')
    p.click('button[type=submit]'); p.wait_for_load_state('networkidle'); return p
with sync_playwright() as pw:
    b=pw.chromium.launch()
    ad=b.new_context(viewport={'width':1440,'height':900}); ap=login(ad,'admin@cogdasma.audio')
    mm=b.new_context(viewport={'width':360,'height':740},is_mobile=True); mp=login(mm,'member1@cogdasma.audio'); mp.goto(BASE+'/dashboard'); mp.wait_for_load_state('networkidle')
    # admin sends private message to member1 via form (recipient id unknown) -> use member accept->admin; here make member toast by admin message
    ap.goto(BASE+'/admin/announcements/create?recipient=6&assignment=3')
    mm2=b.new_context(viewport={'width':360,'height':740},is_mobile=True); mp2=login(mm2,'member3@cogdasma.audio'); mp2.goto(BASE+'/dashboard'); mp2.wait_for_load_state('networkidle')
    ap.fill('input[id$="title"]','ESC test'); ap.fill('textarea[id$="body"]','x'); ap.get_by_role('button',name='Create').first.click(); ap.wait_for_timeout(1500)
    t=time.time(); g=None
    while time.time()-t<35:
        g=mp2.evaluate(TOAST)
        if g: break
        time.sleep(1)
    print('toast',bool(g))
    bell=mp2.locator('button[aria-controls=notification-panel]:visible').first
    bell.click(); mp2.wait_for_timeout(400)
    print('bell open',mp2.evaluate("document.querySelectorAll('[aria-expanded=true][aria-haspopup]').length"))
    mp2.keyboard.press('Escape'); mp2.wait_for_timeout(800)
    print('after esc1: bell open',mp2.evaluate("document.querySelectorAll('[aria-expanded=true][aria-haspopup]').length"),'toasts',len(mp2.evaluate(TOAST)))
    mp2.keyboard.press('Escape'); mp2.wait_for_timeout(800)
    print('after esc2 toasts',len(mp2.evaluate(TOAST)))
    mp2.screenshot(path='docs/qa-full/screens/3c-esc-360.png')
    b.close()
