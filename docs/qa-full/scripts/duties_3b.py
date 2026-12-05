import json, sys
from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
out={}
def login(page,email):
    page.goto(BASE+'/login'); page.fill('input[name=email]',email); page.fill('input[name=password]','password')
    page.click('button[type=submit]'); page.wait_for_load_state('networkidle')
def audit(page,tag):
    r=page.evaluate("""()=>{const sw=document.documentElement.scrollWidth>document.documentElement.clientWidth+1;
    const small=[...document.querySelectorAll('main button, main a, main input, main select, main summary')].filter(e=>{const b=e.getBoundingClientRect();return b.width>0&&b.height>0&&(b.height<43.5)&&getComputedStyle(e).visibility!='hidden'&&e.type!='hidden'&&e.type!='checkbox'}).slice(0,12).map(e=>(e.tagName+':'+(e.innerText||e.name||'').trim().slice(0,25)+' h='+Math.round(e.getBoundingClientRect().height)));
    return {sideways:sw,small:small}}""")
    out[tag]=r
with sync_playwright() as p:
    b=p.chromium.launch()
    for role,email,paths in (('member','member1@cogdasma.audio',['/dashboard']),('admin','admin@cogdasma.audio',['/roster'])):
        for w,h,mob in ((360,740,True),(834,1112,False),(1440,900,False)):
            for scheme in ('light','dark'):
                ctx=b.new_context(viewport={'width':w,'height':h},device_scale_factor=1,is_mobile=mob,has_touch=mob,color_scheme=scheme)
                page=ctx.new_page(); errs=[]
                page.on('pageerror',lambda e:errs.append(str(e)))
                page.on('console',lambda m:errs.append(m.text) if m.type=='error' else None)
                login(page,email)
                for path in paths:
                    page.goto(BASE+path); page.wait_for_load_state('networkidle')
                    tag=f'{role}{path}-{w}-{scheme}'
                    page.screenshot(path=f'docs/qa-full/screens/3b-{role}-{w}-{scheme}.png',full_page=True)
                    audit(page,tag); out[tag]['errors']=errs[:3]; out[tag]['url']=page.url
                ctx.close()
    b.close()
print(json.dumps(out,indent=1))
