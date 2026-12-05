import re
from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
AXE='C:/Users/Loucho/AppData/Local/npm-cache/_npx/0f94ee7615faf582/node_modules/axe-core/axe.min.js'
def login(c,email):
    p=c.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]',email); p.fill('input[name=password]','password'); p.click('button[type=submit]'); p.wait_for_load_state('networkidle'); return p
with sync_playwright() as pw:
    b=pw.chromium.launch()
    c0=b.new_context(); login(c0,'admin@cogdasma.audio'); st=c0.storage_state(); c0.close()
    for w,h,mob in ((360,740,True),(834,1112,False),(1440,900,False)):
        c=b.new_context(viewport={'width':w,'height':h},device_scale_factor=1,is_mobile=mob,has_touch=mob,storage_state=st)
        p=c.new_page(); p.goto(BASE+'/admin/equipment/labels?ids=1,2,3,4,5,6,7'); p.wait_for_load_state('networkidle')
        print(w,'labels sideways',p.evaluate("document.documentElement.scrollWidth>document.documentElement.clientWidth+1"),'count',p.evaluate("document.querySelectorAll('svg').length"), p.title())
        p.screenshot(path=f'docs/qa-full/screens/3d-labels-{w}.png',full_page=True)
        p.add_script_tag(path=AXE); print(' axe',p.evaluate("async()=>(await axe.run()).violations.filter(v=>['serious','critical'].includes(v.impact)).map(v=>v.id)"))
        if w==1440:
            p.emulate_media(media='print'); p.screenshot(path='docs/qa-full/screens/3d-labels-print.png',full_page=True)
            p.pdf(path='docs/qa-full/screens/3d-labels.pdf') if False else None
            print(' print buttons visible:',p.evaluate("()=>[...document.querySelectorAll('button,a')].filter(e=>e.offsetParent!==null).map(e=>e.innerText.trim())"))
        c.close()
    # bad ids
    c=b.new_context(storage_state=st); p=c.new_page()
    for q in ('ids=abc','ids=','','ids=999999'):
        r=p.goto(BASE+'/admin/equipment/labels?'+q); print(repr(q),r.status,p.url.replace(BASE,''),p.inner_text('body')[:100].replace('\n',' '))
    b.close()
