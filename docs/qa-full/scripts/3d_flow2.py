from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
with sync_playwright() as pw:
    b=pw.chromium.launch()
    for scheme in ('light','dark'):
        c=b.new_context(viewport={'width':360,'height':740},device_scale_factor=1,is_mobile=True,has_touch=True,color_scheme=scheme)
        # 419 on login: load page, wipe cookies, submit
        p=c.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]','member1@cogdasma.audio'); p.fill('input[name=password]','password')
        c.clear_cookies()
        with p.expect_navigation(): p.click('button[type=submit]')
        print(scheme,'login 419 ->',p.url, p.title(), '|', p.inner_text('body')[:200].replace('\n',' / '))
        p.screenshot(path=f'docs/qa-full/screens/3d-419-login-360-{scheme}.png',full_page=True)
        links=p.evaluate("()=>[...document.querySelectorAll('a,button')].map(e=>e.innerText.trim()+'>'+(e.href||''))")
        print(' links',links[:6])
        # 419 on join
        p2=c.new_page(); p2.goto(BASE+'/join'); p2.wait_for_load_state('networkidle')
        c.clear_cookies()
        r=p2.evaluate("""async()=>{const f=new FormData(document.querySelector('form'));const t=document.querySelector('input[name=_token]').value;const r=await fetch('/join',{method:'POST',body:f,headers:{'Accept':'application/json'}});return [r.status,(await r.text()).slice(0,200)]}""")
        print(' join json 419?',r)
        c.close()
    b.close()
