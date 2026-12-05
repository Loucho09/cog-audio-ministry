from playwright.sync_api import sync_playwright
B='http://localhost:8010'
with sync_playwright() as p:
    b=p.chromium.launch(); c=b.new_context(viewport={'width':360,'height':740},device_scale_factor=1,is_mobile=True,has_touch=True); pg=c.new_page()
    pg.goto(B+'/login'); pg.fill('input[name=email]','member1@cogdasma.audio'); pg.fill('input[name=password]','password'); pg.click('button[type=submit]'); pg.wait_for_load_state('networkidle')
    pg.goto(B+'/dashboard')
    pg.evaluate("()=>{const i=document.querySelector('#availability-date'); if(i){i.removeAttribute('min'); i.value='2020-01-01'; i.form.querySelector('[name=note]').value='<b>Tagalog po ñ 😀</b>'}}")
    pg.locator('#availability').scroll_into_view_if_needed(); pg.wait_for_timeout(1200); pg.locator('#availability form button[type=submit]').click(timeout=8000); pg.wait_for_load_state('networkidle')
    print(pg.url, pg.locator('[role=alert]').all_inner_texts()[:2])
    pg.screenshot(path='docs/qa-full/screens/3b-avail-error-360.png')
    pg.goto(B+'/dashboard'); pg.click('text=Yes, I\'ll serve', timeout=5000); pg.wait_for_load_state('networkidle')
    print(pg.locator('[role=status], .toast').all_inner_texts()[:2], pg.evaluate("document.documentElement.scrollWidth>document.documentElement.clientWidth"))
    b.close()
