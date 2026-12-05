from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
AXE='C:/Users/Loucho/AppData/Local/npm-cache/_npx/0f94ee7615faf582/node_modules/axe-core/axe.min.js'
with sync_playwright() as pw:
    b=pw.chromium.launch()
    c0=b.new_context(); p=c0.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]','admin@cogdasma.audio'); p.fill('input[name=password]','password'); p.click('button[type=submit]'); p.wait_for_load_state('networkidle'); st=c0.storage_state()
    for w in (360,1440):
        for scheme in ('light','dark'):
            c=b.new_context(viewport={'width':w,'height':800},color_scheme=scheme,storage_state=st)
            for path in ('/profile','/settings','/scan','/notifications','/dashboard'):
                p=c.new_page(); p.goto(BASE+path); p.wait_for_load_state('networkidle'); p.add_script_tag(path=AXE)
                print(w,scheme,path,p.evaluate("async()=>(await axe.run()).violations.filter(v=>['serious','critical'].includes(v.impact)).map(v=>v.id)"),p.get_attribute('[x-ref=bell]','aria-label') if p.query_selector('[x-ref=bell]') else '')
                p.close()
            c.close()
    b.close()
