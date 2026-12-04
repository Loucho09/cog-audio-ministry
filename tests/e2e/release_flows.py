"""Release v1 interactive flows on the demo SQLite build (server MAIL_MAILER=log, QUEUE sync).
1. Admin approves a pending join application in Filament -> set-password link in the mail log -> new member sets
   a password -> lands on member home.
2. Member accepts a duty from member home.
3. Member borrows and returns gear via /e/{token}.
4. Member is denied at /admin. Branch admin cannot open another branch's user edit page.
Usage: python e2e_flows.py <base> <laravel.log path> <shots dir> <sqlite path>
"""
import re, sys, sqlite3, time
from pathlib import Path
from playwright.sync_api import sync_playwright, expect

BASE, LOG, SHOTS, DB = sys.argv[1].rstrip('/'), Path(sys.argv[2]), Path(sys.argv[3]), sys.argv[4]
SHOTS.mkdir(parents=True, exist_ok=True)
ok, bad = [], []


def check(name, cond, extra=''):
    (ok if cond else bad).append(name + (f' ({extra})' if extra else ''))
    print(('PASS ' if cond else 'FAIL ') + name, extra)


def q(sql, *a):
    con = sqlite3.connect(DB)
    try:
        return con.execute(sql, a).fetchall()
    finally:
        con.close()


def login(page, email, pw='password'):
    page.goto(BASE + '/login')
    page.fill('input[name=email]', email)
    page.fill('input[name=password]', pw)
    page.locator('form button[type=submit]').first.click()
    page.wait_for_load_state('networkidle')


with sync_playwright() as p:
    b = p.chromium.launch()

    # 1. approve -> set password -> member home
    app = q("select ja.id, ja.email from join_applications ja join branches br on br.id = ja.branch_id "
            "where ja.status = 'pending' and br.slug = 'dasma' order by ja.id limit 1")
    check('pending dasma application exists', bool(app))
    if app:
        app_id, app_email = app[0]
        ctx = b.new_context(viewport={'width': 1440, 'height': 900})
        page = ctx.new_page()
        login(page, 'admin@cogdasma.audio')
        check('branch admin lands on /admin', page.url.rstrip('/').endswith('/admin'), page.url)
        page.goto(f'{BASE}/admin/join-applications/{app_id}')
        page.wait_for_load_state('networkidle')
        log_before = LOG.stat().st_size if LOG.exists() else 0
        page.get_by_role('button', name=re.compile(r'^Approve', re.I)).first.click()
        page.wait_for_timeout(800)
        modal_btn = page.locator('.fi-modal-window button', has_text=re.compile(r'Approve', re.I))
        if modal_btn.count():
            modal_btn.last.click()
        page.wait_for_load_state('networkidle')
        page.wait_for_timeout(1500)
        page.screenshot(path=str(SHOTS / 'flow-approve-1440.png'))
        status = q('select status from join_applications where id = ?', app_id)[0][0]
        check('application approved', status == 'approved', status)
        user = q('select id from users where email = ?', app_email)
        check('account created', bool(user))
        ctx.close()
        text = LOG.read_bytes()[log_before:].decode('utf-8', 'ignore') if LOG.exists() else ''
        text = text.replace('=\r\n', '').replace('=\n', '').replace('=3D', '=')
        m = re.search(r'(https?://[^\s"<>]*/reset-password/[A-Za-z0-9.]+\?email=[^\s"<>\]]+)', text)
        check('set-password mail logged', bool(m))
        if m:
            link = m.group(1).replace('&amp;', '&')
            ctx = b.new_context(viewport={'width': 360, 'height': 740}, is_mobile=True, has_touch=True)
            page = ctx.new_page()
            page.goto(link)
            page.wait_for_load_state('networkidle')
            page.fill('input[name=password]', 'Release2026pass')
            page.fill('input[name=password_confirmation]', 'Release2026pass')
            page.locator('form button[type=submit]').first.click()
            page.wait_for_load_state('networkidle')
            if '/login' in page.url:
                login(page, app_email, 'Release2026pass')
            page.screenshot(path=str(SHOTS / 'flow-new-member-home-360.png'))
            check('new member lands on member home', page.url.rstrip('/').endswith('/dashboard'), page.url)
            ctx.close()

    # 2. member accepts a duty from member home
    ctx = b.new_context(viewport={'width': 360, 'height': 740}, is_mobile=True, has_touch=True)
    page = ctx.new_page()
    login(page, 'member1@cogdasma.audio')
    check('member lands on /dashboard', page.url.rstrip('/').endswith('/dashboard'), page.url)
    uid = q("select id from users where email = 'member1@cogdasma.audio'")[0][0]
    pending_before = q("select count(*) from duty_assignments where user_id = ? and status = 'assigned'", uid)[0][0]
    yes = page.get_by_role('button', name=re.compile(r"Yes, I.ll serve", re.I))
    if yes.count():
        yes.first.click()
        page.wait_for_load_state('networkidle')
        page.wait_for_timeout(800)
        pending_after = q("select count(*) from duty_assignments where user_id = ? and status = 'assigned'", uid)[0][0]
        check('member accepted a duty', pending_after == pending_before - 1, f'{pending_before}->{pending_after}')
        page.screenshot(path=str(SHOTS / 'flow-accept-360.png'))
    else:
        check('accept button on member home', False, 'no pending duty button')

    # 4a. member denied at /admin
    r = page.goto(BASE + '/admin')
    check('member denied at /admin', '/admin' not in page.url.replace(BASE, '') or (r and r.status == 403), page.url)

    # 3. borrow + return by scan
    item = q("select ei.qr_token, ei.id from equipment_items ei join branches br on br.id = ei.branch_id where br.slug = 'dasma' "
             "and ei.id not in (select equipment_item_id from equipment_loans where returned_at is null) and ei.status = 'available' limit 1")
    if item:
        token, item_id = item[0]
        page.goto(f'{BASE}/e/{token}')
        page.wait_for_load_state('networkidle')
        page.screenshot(path=str(SHOTS / 'flow-scan-360.png'))
        borrow = page.locator(f'form[action$="/e/{token}/borrow"] button[type=submit]')
        if borrow.count():
            borrow.first.click()
            page.wait_for_load_state('networkidle')
        open_loan = q('select count(*) from equipment_loans where equipment_item_id = ? and returned_at is null', item_id)[0][0]
        check('borrow by scan', open_loan == 1)
        page.goto(f'{BASE}/e/{token}')
        page.wait_for_load_state('networkidle')
        ret = page.locator(f'form[action$="/e/{token}/return"] button[type=submit]')
        if ret.count():
            ret.first.click()
            page.wait_for_timeout(500)
            # condition step may follow
            for label in ('Good',):
                opt = page.get_by_text(label, exact=True)
                if opt.count():
                    opt.first.click()
            sub = page.locator(f'form[action$="/e/{token}/return"] button[type=submit]')
            if sub.count() and q('select count(*) from equipment_loans where equipment_item_id = ? and returned_at is null', item_id)[0][0]:
                sub.last.click()
            page.wait_for_load_state('networkidle')
        open_loan = q('select count(*) from equipment_loans where equipment_item_id = ? and returned_at is null', item_id)[0][0]
        check('return by scan', open_loan == 0)
        page.screenshot(path=str(SHOTS / 'flow-return-360.png'))
    else:
        check('available dasma gear exists', False)
    ctx.close()

    # 4b. branch admin cannot open another branch's user
    other = q("select u.id from users u join branches br on br.id = u.branch_id where br.slug = 'trece' limit 1")[0][0]
    ctx = b.new_context(viewport={'width': 1440, 'height': 900})
    page = ctx.new_page()
    login(page, 'admin@cogdasma.audio')
    r = page.goto(f'{BASE}/admin/users/{other}/edit')
    check('branch admin blocked from other-branch user', r is not None and r.status in (403, 404), str(r.status if r else None))
    ctx.close()
    b.close()

print(f'\n{len(ok)} pass, {len(bad)} fail')
for x in bad:
    print('FAIL', x)
