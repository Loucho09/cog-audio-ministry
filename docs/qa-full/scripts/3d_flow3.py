from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
AXE='C:/Users/Loucho/AppData/Local/npm-cache/_npx/0f94ee7615faf582/node_modules/axe-core/axe.min.js'
def login(c,email):
    p=c.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]',email); p.fill('input[name=password]','password'); p.click('button[type=submit]'); p.wait_for_load_state('networkidle'); return p
with sync_playwright() as pw:
    b=pw.chromium.launch(args=['--use-fake-ui-for-media-stream'] if False else [])
    c0=b.new_context(); login(c0,'member1@cogdasma.audio'); st=c0.storage_state(); c0.close()
    for scheme in ('light','dark'):
        # camera permission denied: no permissions granted + deny via init script
        c=b.new_context(viewport={'width':360,'height':740},device_scale_factor=1,is_mobile=True,has_touch=True,color_scheme=scheme,storage_state=st)
        c.add_init_script("navigator.mediaDevices.getUserMedia=()=>Promise.reject(new DOMException('denied','NotAllowedError'))")
        p=c.new_page(); errs=[]; p.on('pageerror',lambda e:errs.append(str(e)))
        p.goto(BASE+'/scan'); p.wait_for_load_state('networkidle')
        btns=p.evaluate("()=>[...document.querySelectorAll('main button, main a, main input')].map(e=>e.tagName+':'+(e.innerText||e.name||'').trim().slice(0,30))")
        print(scheme,'scan controls',btns)
        # try start camera
        sb=p.query_selector('[x-ref=startBtn]')
        print(' start visible',sb.is_visible())
        if sb.is_visible(): sb.click(); p.wait_for_timeout(1000)
        print(' body after camera click:',p.inner_text('main')[:400].replace('\n',' / '))
        p.screenshot(path=f'docs/qa-full/screens/3d-scan-denied-360-{scheme}.png',full_page=True)
        # manual entry: junk, unknown, other-branch
        inp=p.query_selector('main input[name=code]')
        for v in ('hello','EQ-9999'):
            inp.fill(v); inp.press('Enter'); p.wait_for_load_state('networkidle')
            print(' manual',v,'->',p.url.replace(BASE,''), '|', p.evaluate("()=>[...document.querySelectorAll('[role=alert],.text-live,p.text-red-600,[id*=error]')].map(e=>e.innerText.trim().slice(0,100))"))
            inp=p.query_selector('main input[name=code]')
        print(' input value kept:',inp.input_value(),'| keyboard overlap?')
        p.screenshot(path=f'docs/qa-full/screens/3d-scan-manual-error-360-{scheme}.png',full_page=True)
        print(' errs',errs)
        c.close()
    b.close()
