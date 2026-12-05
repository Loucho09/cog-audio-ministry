import json, sys
from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
AXE='C:/Users/Loucho/AppData/Local/npm-cache/_npx/0f94ee7615faf582/node_modules/axe-core/axe.min.js'
AUDIT="""()=>({sideways:document.documentElement.scrollWidth>document.documentElement.clientWidth+1,
small:[...document.querySelectorAll('main a, main button, form button, form input:not([type=hidden]):not([type=checkbox]):not([type=radio]), form select')].filter(e=>{const b=e.getBoundingClientRect();const cs=getComputedStyle(e);return b.width>0&&b.height>0&&b.height<43.5&&cs.visibility!='hidden'&&!e.closest('.sr-only')&&!e.classList.contains('sr-only')}).slice(0,6).map(e=>e.tagName+':'+(e.innerText||e.ariaLabel||e.name||'').trim().slice(0,25)+' h='+Math.round(e.getBoundingClientRect().height))})"""
def login(ctx,email):
    p=ctx.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]',email); p.fill('input[name=password]','password')
    p.click('button[type=submit]'); p.wait_for_load_state('networkidle'); return p
PAGES={
 'public':['/','/join','/join/thanks','/login','/forgot-password'],
 'member':['/dashboard','/profile','/settings','/scan','/notifications'],
 'admin':['/admin','/admin/users','/admin/users/create','/admin/gallery-images','/admin/gallery-images/create','/admin/team-members','/admin/team-members/create','/admin/services','/admin/equipment','/admin/equipment/create','/admin/training-records','/admin/training-records/create','/admin/reports','/admin/join-applications','/profile','/settings','/scan'],
 'super':['/admin/branches','/admin/branches/create','/admin/users','/admin/reports','/admin/join-applications','/admin/equipment'],
}
only=sys.argv[1:] 
out={}
with sync_playwright() as pw:
    b=pw.chromium.launch()
    states={'public':None}
    for role,email in (('member','member1@cogdasma.audio'),('admin','admin@cogdasma.audio'),('super','superadmin@cogdasma.audio')):
        c=b.new_context(viewport={'width':1440,'height':900}); login(c,email); states[role]=c.storage_state(); c.close()
    for role,paths in PAGES.items():
        if only and role not in only: continue
        for w,h,mob in ((360,740,True),(834,1112,False),(1440,900,False)):
            for scheme in ('light','dark'):
                kw=dict(viewport={'width':w,'height':h},device_scale_factor=1,is_mobile=mob,has_touch=mob,color_scheme=scheme)
                if states[role]: kw['storage_state']=states[role]
                c=b.new_context(**kw)
                for path in paths:
                    pg=c.new_page(); errs=[]; pg.on('pageerror',lambda e:errs.append(str(e)))
                    pg.on('response',lambda r:errs.append(f'{r.status} {r.url}') if r.status>=400 and 'fonts' not in r.url else None)
                    pg.goto(BASE+path); pg.wait_for_load_state('networkidle'); pg.wait_for_timeout(300)
                    tag=f'{role}{path}-{w}-{scheme}'
                    r={'url':pg.url.replace(BASE,''),'errs':errs[:3],**pg.evaluate(AUDIT)}
                    try:
                        pg.add_script_tag(path=AXE)
                        ax=pg.evaluate("async()=>(await axe.run(document,{resultTypes:['violations']})).violations.filter(v=>['serious','critical'].includes(v.impact)).map(v=>v.id+':'+v.nodes.length+':'+v.nodes[0].target.join(' ').slice(0,80))")
                        r['axe']=ax
                    except Exception as e: r['axe']=['axe-fail '+str(e)[:60]]
                    out[tag]=r
                    if w==360 and scheme=='light' or (w==1440 and scheme=='dark'): pg.screenshot(path=f'docs/qa-full/screens/3d-{role}-{path.strip("/").replace("/","_") or "home"}-{w}-{scheme}.png',full_page=True)
                    pg.close()
                c.close()
    b.close()
json.dump(out,open('docs/qa-full/3d_sweep.json','w'),indent=1)
bad={k:v for k,v in out.items() if v['errs'] or v['sideways'] or v['axe'] or (v['small'] and '-360-' in k)}
print(len(out),'pages;',len(bad),'with findings')
for k,v in bad.items(): print(k,json.dumps({x:v[x] for x in ('url','errs','sideways','axe','small') if v[x]})[:400])
