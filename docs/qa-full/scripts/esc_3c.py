import time
from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
TOAST=open('docs/qa-full/scripts/toast2_3c.py').read().split('TOAST="')[1].split('"\nwith')[0]
def login(ctx,email):
    p=ctx.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]',email); p.fill('input[name=password]','password')
    p.click('button[type=submit]'); p.wait_for_load_state('networkidle'); return p
def wait(p,n=35):
    t=time.time()
    while time.time()-t<n:
        g=p.evaluate(TOAST)
        if g: return g
        time.sleep(1)
with sync_playwright() as pw:
    b=pw.chromium.launch()
    ad=b.new_context(viewport={'width':1024,'height':800}); ap=login(ad,'admin@cogdasma.audio')
    for who in ('member3','member2','member1'):
        mm=b.new_context(viewport={'width':360,'height':740},is_mobile=True); mp=login(mm,f'{who}@cogdasma.audio'); mp.goto(BASE+'/dashboard')
        btn=mp.locator("button:has-text(\"Yes, I'll serve\")")
        print(who,'accept buttons',btn.count())
        if btn.count()==0: mm.close(); continue
        ap.goto(BASE+'/admin'); ap.wait_for_load_state('networkidle')
        btn.first.click(); mp.wait_for_load_state('networkidle')
        g=wait(ap); print('admin toast',bool(g))
        if g:
            menu=ap.locator('[aria-haspopup]').last
            print('haspopup count',ap.locator('[aria-haspopup]').count())
            ap.locator('.fi-user-menu-trigger >> visible=true').first.click(); ap.wait_for_timeout(400)
            print('menu panels visible',ap.evaluate("[...document.querySelectorAll('[role=menu],.fi-dropdown-panel,[x-show]')].filter(e=>e.getBoundingClientRect().height>0&&(e.matches('[role=menu],.fi-dropdown-panel'))).length")); print('menu html:',ap.evaluate("[...document.querySelectorAll('[aria-expanded=true]')].filter(e=>e.getBoundingClientRect().height>0).map(e=>e.className.slice(0,30)+' hp='+e.getAttribute('aria-haspopup'))")); print('menu open expanded:',ap.evaluate("document.querySelectorAll('[aria-expanded=true][aria-haspopup]').length"))
            ap.keyboard.press('Escape'); ap.wait_for_timeout(600)
            print('after esc1 panels',ap.evaluate("[...document.querySelectorAll('[role=menu],.fi-dropdown-panel,[x-show]')].filter(e=>e.getBoundingClientRect().height>0&&(e.matches('[role=menu],.fi-dropdown-panel'))).length"),'toasts',len(ap.evaluate(TOAST)),'popups',ap.evaluate("document.querySelectorAll('[aria-expanded=true][aria-haspopup]').length"))
            ap.keyboard.press('Escape'); ap.wait_for_timeout(800)
            print('after esc2 toasts',len(ap.evaluate(TOAST)))
        mm.close()
        if g: break
    b.close()
