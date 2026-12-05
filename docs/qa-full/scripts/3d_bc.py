from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
with sync_playwright() as pw:
    b=pw.chromium.launch()
    c0=b.new_context(); p=c0.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]','admin@cogdasma.audio'); p.fill('input[name=password]','password'); p.click('button[type=submit]'); p.wait_for_load_state('networkidle'); st=c0.storage_state()
    c=b.new_context(viewport={'width':360,'height':740},is_mobile=True,has_touch=True,storage_state=st)
    for path in ('/admin/gallery-images/create','/admin/team-members/create','/admin/equipment/create'):
        p=c.new_page(); p.goto(BASE+path); p.wait_for_load_state('networkidle')
        print(path,p.evaluate("()=>[...document.querySelectorAll('.fi-breadcrumbs a')].map(e=>Math.round(e.getBoundingClientRect().height))"), p.evaluate("document.documentElement.scrollWidth>document.documentElement.clientWidth"))
        p.screenshot(path='docs/qa-full/screens/3d-breadcrumb-'+path.split('/')[2]+'-360.png')
    b.close()
