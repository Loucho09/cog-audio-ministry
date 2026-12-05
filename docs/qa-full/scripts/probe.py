from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
with sync_playwright() as pw:
    b=pw.chromium.launch(); c=b.new_context()
    p=c.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]','admin@cogdasma.audio'); p.fill('input[name=password]','password'); p.click('button[type=submit]'); p.wait_for_load_state('networkidle')
    p.goto(BASE+'/admin/users'); p.wait_for_load_state('networkidle')
    t=p.inner_text('body'); i=t.find('Baby Stanton'); print(t[i-50:i+200])
    p.goto(BASE+'/admin/users?tableSearch=member1'); p.wait_for_load_state('networkidle'); print([a.get_attribute('href') for a in p.locator('a[href*="/admin/users/"]').all()][:4])
