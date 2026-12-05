import json, time
from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
def login(ctx,email):
    p=ctx.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]',email); p.fill('input[name=password]','password')
    p.click('button[type=submit]'); p.wait_for_load_state('networkidle'); return p
TOAST="()=>[...document.querySelectorAll('[aria-live=polite] > *')].filter(e=>e.getBoundingClientRect().height>0).map(e=>({t:e.innerText.trim().split(' ').join('_').slice(0,160),w:Math.round(e.getBoundingClientRect().width),x:Math.round(e.getBoundingClientRect().x),btns:[...e.querySelectorAll('button,a,[type=submit]')].map(x=>Math.round(x.getBoundingClientRect().height))}))"
with sync_playwright() as pw:
    b=pw.chromium.launch()
    for scheme in ('light','dark'):
        am=b.new_context(viewport={'width':1440,'height':900},device_scale_factor=1,color_scheme=scheme)
        mm=b.new_context(viewport={'width':360,'height':740},device_scale_factor=1,is_mobile=True,has_touch=True,color_scheme=scheme)
        ap=login(am,'admin@cogdasma.audio'); mp=login(mm,'member1@cogdasma.audio')
        mp.goto(BASE+'/dashboard'); ap.goto(BASE+'/admin'); ap.wait_for_load_state('networkidle'); mp.wait_for_load_state('networkidle')
        before=ap.evaluate("()=>Alpine.store('notices').unread")
        btn=mp.locator("button:has-text(\"Yes, I'll serve\")").first
        if btn.count()==0: print(scheme,'no accept button left'); 
        else:
            btn.click(); mp.wait_for_load_state('networkidle')
            t0=time.time(); got=None
            while time.time()-t0<40:
                got=ap.evaluate(TOAST)
                if got: break
                time.sleep(1)
            print(scheme,'admin toast after',round(time.time()-t0),'s:',got,'unread',before,'->',ap.evaluate("()=>Alpine.store('notices').unread"))
            ap.screenshot(path=f'docs/qa-full/screens/3c-toast-admin-1440-{scheme}.png')
            if got:
                ap.keyboard.press('Escape'); time.sleep(.5); print(' after Escape:',len(ap.evaluate(TOAST)))
        # 360 member side: admin posts private message? use page open and check toast layout via synthetic
        am.close(); mm.close()
    b.close()
