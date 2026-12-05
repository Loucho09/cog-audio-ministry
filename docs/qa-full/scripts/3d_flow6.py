from playwright.sync_api import sync_playwright
BASE = 'http://localhost:8010'


def login(c, email):
    p = c.new_page()
    p.goto(BASE + '/login')
    p.fill('input[name=email]', email)
    p.fill('input[name=password]', 'password')
    p.click('button[type=submit]')
    p.wait_for_load_state('networkidle')
    return p


with sync_playwright() as pw:
    b = pw.chromium.launch()
    c0 = b.new_context()
    login(c0, 'admin@cogdasma.audio')
    st = c0.storage_state()
    c0.close()
    for path in ('/admin/gallery-images/create', '/admin/team-members/create'):
        for w, mob in ((360, True), (1440, False)):
            c = b.new_context(viewport={'width': w, 'height': 800}, is_mobile=mob, has_touch=mob, storage_state=st)
            p = c.new_page()
            p.goto(BASE + path)
            p.wait_for_load_state('networkidle')
            for f in ('notimage.txt', 'big.png'):
                p.set_input_files('input[type=file]', 'docs/qa-full/' + f)
                p.wait_for_timeout(2500)
                txt = p.evaluate("()=>[...document.querySelectorAll('.filepond--file-status-main,.filepond--file-status-sub,.fi-fo-field-wrp-error-message')].map(e=>(e.innerText||'').trim().slice(0,100)).filter(Boolean)")
                print(path, w, f, '->', txt[:4])
                p.screenshot(path=f'docs/qa-full/screens/3d-upload-{path.split("/")[2]}-{f.split(".")[0]}-{w}.png')
                rb = p.query_selector('.filepond--action-remove-item')
                if rb:
                    rb.click()
                    p.wait_for_timeout(500)
            c.close()
    b.close()
