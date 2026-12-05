import re, time, subprocess
from playwright.sync_api import sync_playwright
BASE='http://localhost:8010'
AXE='C:/Users/Loucho/AppData/Local/npm-cache/_npx/0f94ee7615faf582/node_modules/axe-core/axe.min.js'
EMAIL=f'qa.d{int(time.time())}@example.test'
def login(c,email):
    p=c.new_page(); p.goto(BASE+'/login'); p.fill('input[name=email]',email); p.fill('input[name=password]','password'); p.click('button[type=submit]'); p.wait_for_load_state('networkidle'); return p
def last_link():
    out=subprocess.run(['bash','-c',f"tail -c 400000 storage/logs/laravel.log | grep -o 'http://localhost:8010/reset-password/[^\"<> ]*' | tail -1"],capture_output=True,text=True).stdout.strip()
    return out.replace('=3D','=').replace('=\r','')
with sync_playwright() as pw:
    b=pw.chromium.launch()
    c0=b.new_context(); login(c0,'admin@cogdasma.audio'); st=c0.storage_state(); c0.close()
    c=b.new_context(viewport={'width':1440,'height':900}); p=c.new_page(); p.goto(BASE+'/join'); p.wait_for_load_state('networkidle')
    tok=p.evaluate("document.querySelector('input[name=_token]').value")
    bid=p.evaluate("[...document.querySelectorAll('select[name=branch_id] option')].find(o=>o.value&&/dasma/i.test(o.textContent.normalize('NFD').replace(/[0300-036f]/g,'')))?.value")
    r=p.evaluate("""async([tok,bid,email])=>{const f=new FormData();f.append('_token',tok);f.append('full_name','Niño Peña QA <b>x</b> 🎚️');f.append('contact_number','9171234567');f.append('email',email);f.append('branch_id',bid);f.append('roles[]','sound');f.append('experience','some');f.append('special_events','1');f.append('consent','1');f.append('website','');const r=await fetch('/join',{method:'POST',body:f,headers:{'Accept':'application/json'}});return [r.status,await r.text()]}""",[tok,bid,EMAIL])
    print('join submit',r[0],r[1][:150])
    ca=b.new_context(viewport={'width':1440,'height':900},storage_state=st)
    A=ca.new_page(); B=ca.new_page()
    A.goto(BASE+'/admin/join-applications'); A.wait_for_load_state('networkidle')
    print('list shows escaped name:', A.inner_text('body').count('<b>x</b>'), 'rows with QA:', A.locator('text=Niño Peña QA').count())
    A.locator('text=Niño Peña QA').first.click(); A.wait_for_load_state('networkidle'); url=A.url; print('view',url)
    B.goto(url); B.wait_for_load_state('networkidle')
    A.screenshot(path='docs/qa-full/screens/3d-join-view-1440.png',full_page=True)
    print('script rendered raw?',A.inner_text('body').count('<b>x</b>'))
    A.get_by_role('button',name='Approve').first.click(); A.wait_for_timeout(600)
    A.screenshot(path='docs/qa-full/screens/3d-join-approve-confirm.png')
    A.locator('.fi-modal-window button:has-text("Approve and send email")').first.click(); A.wait_for_timeout(1500)
    print('A after approve:',A.inner_text('.fi-no, [role=status], .fi-notification').replace('\n',' / ')[:200] if A.locator('.fi-no,.fi-notification').count() else A.inner_text('main')[:150])
    B.get_by_role('button',name='Approve').first.click(); B.wait_for_timeout(600)
    B.screenshot(path='docs/qa-full/screens/3d-join-stale-click.png')
    print('B modal visible?',B.locator('.fi-modal-window button:has-text("Approve and send email")').count(), 'notifs', B.locator('.fi-no').count())
    if B.locator('.fi-modal-window button:has-text("Approve and send email")').count(): B.locator('.fi-modal-window button:has-text("Approve and send email")').first.click(); B.wait_for_timeout(1500)
    n=B.locator('.fi-no,.fi-notification')
    print('B stale approve msg:', n.first.inner_text().replace('\n',' / ')[:200] if n.count() else 'NO NOTIFICATION; body: '+B.inner_text('main')[:200])
    B.screenshot(path='docs/qa-full/screens/3d-join-stale-approve.png')
    link=last_link(); print('link',link[:90])
    cu=b.new_context(viewport={'width':360,'height':740},is_mobile=True,has_touch=True)
    U=cu.new_page(); U.goto(link); U.wait_for_load_state('networkidle')
    print('set-password page:',U.inner_text('main')[:200].replace('\n',' / '))
    U.screenshot(path='docs/qa-full/screens/3d-setpw-360.png',full_page=True)
    U.add_script_tag(path=AXE); print(' axe',U.evaluate("async()=>(await axe.run()).violations.filter(v=>['serious','critical'].includes(v.impact)).map(v=>v.id)"))
    # weak password then good
    U.fill('input[name=password]','short'); U.fill('input[name=password_confirmation]','short'); U.click('button[type=submit]'); U.wait_for_load_state('networkidle')
    print(' weak ->',[e.inner_text() for e in U.query_selector_all('[role=alert],.text-accent-text,.text-live,[id*=error]')][:3])
    U.fill('input[name=password]','Qa-Pass-2026x'); U.fill('input[name=password_confirmation]','Qa-Pass-2026x'); U.click('button[type=submit]'); U.wait_for_load_state('networkidle')
    print(' after set ->',U.url.replace(BASE,''),'|',U.inner_text('main')[:150].replace('\n',' / '))
    # reuse
    cu2=b.new_context(viewport={'width':360,'height':740}); R=cu2.new_page(); R.goto(link); R.wait_for_load_state('networkidle')
    R.fill('input[name=password]','Other-Pass-2026x'); R.fill('input[name=password_confirmation]','Other-Pass-2026x'); R.click('button[type=submit]'); R.wait_for_load_state('networkidle')
    print(' reuse ->',R.url.replace(BASE,''),[e.inner_text() for e in R.query_selector_all('[role=alert],.text-accent-text,.text-live,[id*=error]')][:3])
    R.screenshot(path='docs/qa-full/screens/3d-setpw-reuse-360.png',full_page=True)
    b.close()
