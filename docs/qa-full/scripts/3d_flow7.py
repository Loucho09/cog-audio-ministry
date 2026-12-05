from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
AXE='C:/Users/Loucho/AppData/Local/npm-cache/_npx/0f94ee7615faf582/node_modules/axe-core/axe.min.js'
with sync_playwright() as pw:
    b=pw.chromium.launch()
    c=b.new_context(viewport={'width':360,'height':740},is_mobile=True,has_touch=True)
    p=c.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]','member1@cogdasma.audio'); p.fill('input[name=password]','password'); p.click('button[type=submit]'); p.wait_for_load_state('networkidle')
    # find an available item via admin? use scanner with EQ codes 1..7
    found=None
    for i in range(1,8):
        p.goto(BASE+'/scan'); p.fill('#code',f'EQ-{i:04d}'); p.press('#code','Enter'); p.wait_for_load_state('networkidle')
        if '/e/' in p.url:
            txt=p.inner_text('main')
            print(i,p.url.replace(BASE,'')[:30],'|',txt[:120].replace('\n',' / '))
            if found is None and p.get_by_role('button',name='Borrow',exact=True).count(): found=p.url
    print('found',found)
    print('buttons on last item page', [x.inner_text() for x in p.query_selector_all('main button')])
    if not found:
        found=BASE+'/e/7DK7IaEaN48P2cApVOvf7URjj9gSuloE'
        p.goto(found); p.screenshot(path='docs/qa-full/screens/3d-item-mine-360.png',full_page=True)
        print(' return controls',p.evaluate("()=>[...document.querySelectorAll('main button,main select,main textarea,main label')].map(e=>e.tagName+':'+(e.innerText||e.name||'').trim().slice(0,25)+' h='+Math.round(e.getBoundingClientRect().height))"))
        p.add_script_tag(path=AXE); print(' axe',p.evaluate("async()=>(await axe.run()).violations.filter(v=>['serious','critical'].includes(v.impact)).map(v=>v.id)"))
        found=None
    if found:
        p.goto(found); p.wait_for_load_state('networkidle')
        p.screenshot(path='docs/qa-full/screens/3d-item-available-360.png',full_page=True)
        btn=p.get_by_role('button',name='Borrow')
        btn.dblclick(); p.wait_for_load_state('networkidle'); p.wait_for_timeout(500)
        print('after dblclick borrow:',p.inner_text('main')[:200].replace('\n',' / '))
        p.screenshot(path='docs/qa-full/screens/3d-item-borrowed-360.png',full_page=True)
        p.add_script_tag(path=AXE); print(' axe',p.evaluate("async()=>(await axe.run()).violations.filter(v=>['serious','critical'].includes(v.impact)).map(v=>v.id)"))
        print(' controls',p.evaluate("()=>[...document.querySelectorAll('main button,main select,main textarea,main a')].map(e=>e.tagName+':'+(e.innerText||e.name||'').trim().slice(0,25)+' h='+Math.round(e.getBoundingClientRect().height))"))
        p.fill('textarea[name=note]','<script>alert(1)</script> Nasira ang cable 🙏')
        p.get_by_role('button',name='Good').dblclick(); p.wait_for_load_state('networkidle'); p.wait_for_timeout(500)
        print('after return:',p.inner_text('main')[:160].replace('\n',' / '))
    # logout + back button
    p.goto(BASE+'/dashboard')
    p.evaluate("()=>{const f=document.querySelector('form[action$=\"/logout\"]'); f.submit()}"); p.wait_for_load_state('networkidle')
    print('after logout',p.url)
    p.go_back(); p.wait_for_load_state('networkidle'); print('back ->',p.url, p.title())
    p.reload(); p.wait_for_load_state('networkidle'); print('reload ->',p.url)
    b.close()
