from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
with sync_playwright() as pw:
    b=pw.chromium.launch()
    c=b.new_context(viewport={'width':1440,'height':900}); p=c.new_page()
    p.goto(BASE+'/login'); p.fill('input[name=email]','admin@cogdasma.audio'); p.fill('input[name=password]','password'); p.click('button[type=submit]'); p.wait_for_load_state('networkidle')
    p.goto(BASE+'/admin'); p.wait_for_load_state('networkidle')
    print(p.evaluate("()=>[...document.querySelectorAll('.fi-user-menu button, .fi-dropdown-trigger button')].map(e=>e.className.slice(0,40)+'|'+e.outerHTML.slice(0,160))"))
    p.click('.fi-user-menu button, .fi-dropdown-trigger button'); p.wait_for_timeout(400)
    print(p.evaluate("()=>[...document.querySelectorAll('[aria-expanded=true]')].map(e=>e.className.slice(0,50)+'|'+e.getAttribute('aria-controls')+'|'+e.getAttribute('aria-haspopup'))"))
    print(p.evaluate("()=>[...document.querySelectorAll('.fi-dropdown-panel')].map(e=>e.className+'|'+getComputedStyle(e).display)"))
    b.close()
