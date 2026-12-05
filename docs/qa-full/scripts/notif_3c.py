import json, time, re
from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
out={}
LABEL_JS="""()=>[...document.querySelectorAll('a[aria-label],button[aria-label],[role=button][aria-label]')].filter(e=>{const t=(e.innerText||'').trim().toLowerCase();const a=e.getAttribute('aria-label').toLowerCase();return t&&!a.includes(t)&&e.getBoundingClientRect().width>0}).slice(0,8).map(e=>e.getAttribute('aria-label')+' | '+e.innerText.trim().slice(0,30))"""
AUDIT="""()=>({sideways:document.documentElement.scrollWidth>document.documentElement.clientWidth+1,
small:[...document.querySelectorAll('main a, main button, [data-reply] a, [data-toast] button, [role=status] button')].filter(e=>{const b=e.getBoundingClientRect();return b.width>0&&b.height>0&&b.height<43.5}).slice(0,8).map(e=>e.tagName+':'+(e.innerText||e.ariaLabel||'').trim().slice(0,25)+' h='+Math.round(e.getBoundingClientRect().height))})"""
def login(ctx,email):
    p=ctx.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]',email); p.fill('input[name=password]','password')
    p.click('button[type=submit]'); p.wait_for_load_state('networkidle'); return p
with sync_playwright() as pw:
    b=pw.chromium.launch()
    states={}
    for role,email in (('member','member1@cogdasma.audio'),('admin','admin@cogdasma.audio'),('super','superadmin@cogdasma.audio')):
        c=b.new_context(viewport={'width':1440,'height':900}); login(c,email); states[role]=c.storage_state(); c.close()
    for role,paths in (('admin',['/admin','/dashboard','/notifications']),('super',['/admin']),('member',['/dashboard','/notifications'])):
        for w,h,mob in ((360,740,True),(834,1112,False),(1440,900,False)):
            for scheme in ('light','dark'):
                c=b.new_context(viewport={'width':w,'height':h},device_scale_factor=1,is_mobile=mob,has_touch=mob,color_scheme=scheme,storage_state=states[role])
                errs=[]
                for path in paths:
                    pg=c.new_page(); pg.on('pageerror',lambda e:errs.append(str(e)))
                    pg.goto(BASE+path); pg.wait_for_load_state('networkidle')
                    tag=f'{role}{path}-{w}-{scheme}'
                    out[tag]={'label_mismatch':pg.evaluate(LABEL_JS),**pg.evaluate(AUDIT),'errs':errs[:2],'url':pg.url}
                    if scheme=='light' or w==360: pg.screenshot(path=f'docs/qa-full/screens/3c-{role}-{path.strip("/").replace("/","_")}-{w}-{scheme}.png',full_page=True)
                    pg.close()
                c.close()
    b.close()
bad={k:v for k,v in out.items() if v['label_mismatch'] or v['sideways'] or v['small'] or v['errs']}
print(len(out),'pages;',len(bad),'with findings'); 
for k,v in bad.items():
    if k.split('-')[-2]=='360' or v['label_mismatch'] or v['sideways'] or v['errs']: print(k,json.dumps({x:v[x] for x in ('label_mismatch','sideways','small','errs')}))
