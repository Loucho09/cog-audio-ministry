import json, time
from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
def login(ctx,email):
    p=ctx.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]',email); p.fill('input[name=password]','password')
    p.click('button[type=submit]'); p.wait_for_load_state('networkidle'); return p
with sync_playwright() as pw:
    b=pw.chromium.launch()
    am=b.new_context(viewport={'width':1440,'height':900},device_scale_factor=1)
    mm=b.new_context(viewport={'width':360,'height':740},device_scale_factor=1,is_mobile=True,has_touch=True)
    ap=login(am,'admin@cogdasma.audio'); mp=login(mm,'member1@cogdasma.audio')
    mp.goto(BASE+'/dashboard'); mp.wait_for_load_state('networkidle'); ap.goto(BASE+'/admin'); ap.wait_for_load_state('networkidle')
    print('member buttons:',mp.evaluate("()=>[...document.querySelectorAll('form button,button')].map(e=>(e.innerText||'').trim()).filter(t=>/accept|can't|yes|no/i.test(t)).slice(0,6)"))
    print('admin badge/unread:',ap.evaluate("()=>window.Alpine&&Alpine.store('notices')?Alpine.store('notices').unread:null"))
    mp.screenshot(path='docs/qa-full/screens/3c-member-dashboard-before.png',full_page=False)
    b.close()
