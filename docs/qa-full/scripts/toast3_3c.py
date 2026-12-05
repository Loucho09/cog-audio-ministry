import time,sys
from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
exec(open('docs/qa-full/scripts/toast2_3c.py').read().split('with sync_playwright')[0].split('BASE=')[0])
TOAST=open('docs/qa-full/scripts/toast2_3c.py').read().split('TOAST="')[1].split('"\nwith')[0]
def login(ctx,email):
    p=ctx.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]',email); p.fill('input[name=password]','password')
    p.click('button[type=submit]'); p.wait_for_load_state('networkidle'); return p
with sync_playwright() as pw:
    b=pw.chromium.launch()
    ad=b.new_context(viewport={'width':1440,'height':900}); ap=login(ad,'admin@cogdasma.audio')
    ap.goto(BASE+'/admin'); links=ap.locator('[data-reply] a[aria-label^="Send message"]')
    print('reply rows',ap.locator('[data-reply]').count(),'send links',links.count())
    href=links.first.get_attribute('href'); print(href)
    for scheme in ('light','dark'):
      for rm in ((False,) if scheme=='light' else (True,)):
        mm=b.new_context(viewport={'width':360,'height':740},is_mobile=True,has_touch=True,color_scheme=scheme,reduced_motion='reduce' if rm else 'no-preference')
        mp=login(mm,'member3@cogdasma.audio'); mp.goto(BASE+'/dashboard'); mp.wait_for_load_state('networkidle')
        ap.goto(href); ap.wait_for_load_state('networkidle')
        ap.fill('input[id$="title"]',f'QA 3C ñ 🙏 {scheme} {rm}'); 
        ap.fill('textarea[id$="body"]','Body <b>bold</b> test.')
        ap.screenshot(path=f'docs/qa-full/screens/3c-msgform-{scheme}.png')
        ap.get_by_role('button',name='Create').first.click(); ap.wait_for_timeout(1500)
        t0=time.time(); got=None
        while time.time()-t0<30:
            got=mp.evaluate(TOAST)
            if got: break
            time.sleep(1)
        print(scheme,'rm',rm,'member toast after',round(time.time()-t0),'s',got, 'sideways',mp.evaluate("document.documentElement.scrollWidth>document.documentElement.clientWidth+1"))
        mp.screenshot(path=f'docs/qa-full/screens/3c-toast-member-360-{scheme}{"-rm" if rm else ""}.png')
        if got and not rm:
            mp.keyboard.press('Escape'); mp.wait_for_timeout(1000); print(' esc ->',len(mp.evaluate(TOAST)))
        mm.close()
    b.close()
