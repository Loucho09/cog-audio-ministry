import sys
from playwright.sync_api import sync_playwright
S='C:/Users/Loucho/AppData/Local/Temp/claude/s/264627663330/scratchpad/state-admin.json'
with sync_playwright() as pw:
    b=pw.chromium.launch(); c=b.new_context(viewport={'width':360,'height':740},is_mobile=True,has_touch=True,storage_state=S); p=c.new_page()
    for path in sys.argv[1:]:
        p.goto('http://localhost:8010'+path); p.wait_for_load_state('networkidle')
        print(path, p.evaluate("""()=>[...document.querySelectorAll('main a, main button, main input:not([type=hidden]), main select, main [role=checkbox]')].filter(e=>{const b=e.getBoundingClientRect();return b.width>0&&b.height>0&&b.height<43.5&&getComputedStyle(e).visibility!='hidden'}).slice(0,8).map(e=>e.tagName+'.'+[...e.classList].slice(0,4).join('.')+' type='+(e.type||'')+' parent='+[...e.parentElement.classList].slice(0,3).join('.')+' h='+Math.round(e.getBoundingClientRect().height)+' w='+Math.round(e.getBoundingClientRect().width))"""))
    b.close()
