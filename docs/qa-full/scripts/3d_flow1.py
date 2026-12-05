from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
with sync_playwright() as pw:
    b=pw.chromium.launch()
    c=b.new_context(viewport={'width':360,'height':740},device_scale_factor=1,is_mobile=True,has_touch=True)
    p=c.new_page(); p.goto(BASE+'/join'); p.wait_for_load_state('networkidle')
    print('JOIN fields:',p.evaluate("()=>[...document.querySelectorAll('form input,form select,form textarea,form button')].map(e=>e.tagName+'|'+e.type+'|'+e.name+'|'+(e.id||'')).join(' ; ')"))
    # empty submit
    p.click('form button[type=submit]'); p.wait_for_timeout(800)
    print('errs after empty:',p.evaluate("()=>[...document.querySelectorAll('[role=alert],.text-red-600,[id$=-error],p[id*=error]')].map(e=>e.id+':'+e.innerText.trim().slice(0,80))"))
    p.screenshot(path='docs/qa-full/screens/3d-join-empty-360.png',full_page=True)
    print('url',p.url)
    b.close()
