import asyncio, sys
from playwright.async_api import async_playwright

RES = []
def rec(name, ok, detail=''):
    RES.append((name, ok, detail))
    print(('PASS ' if ok else 'FAIL ') + name + ('  ' + detail if detail else ''), flush=True)

async def main():
    async with async_playwright() as p:
        b = await p.chromium.launch(executable_path='/usr/bin/google-chrome',
            args=['--no-sandbox', '--autoplay-policy=no-user-gesture-required'])
        pg = await b.new_page(viewport={'width': 600, 'height': 700})
        errs = []
        pg.on('pageerror', lambda e: errs.append(str(e)))
        pg.on('console', lambda m: errs.append(m.text) if m.type == 'error' else None)
        await pg.goto('file:///home/claude/vf/t_audio.html')
        await pg.wait_for_timeout(800)

        async def peak(expr, ms=2500):
            return await pg.evaluate("""async([e,ms])=>{const M=window.__mix;const f=new Function('M','return '+e);let m=0;const t0=performance.now();while(performance.now()-t0<ms){m=Math.max(m,f(M));await new Promise(r=>setTimeout(r,40))}return m}""", [expr, ms])
        ch = lambda i: f"M.rms(M.an[{i}])"
        L = "M.rms(M.anL)"; R = "M.rms(M.anR)"

        async def layer(i):
            await pg.click(f'.lay[data-l="{0 if i < 8 else 1}"]'); await pg.wait_for_timeout(450)
        async def key(cls, i):
            await layer(i); await pg.click(f'.{cls}[data-i="{i}"]'); await pg.wait_for_timeout(250)
        async def drag(sel, dy):
            bb = await pg.locator(sel).bounding_box()
            x, y = bb['x'] + bb['width'] / 2, bb['y'] + bb['height'] / 2
            await pg.mouse.move(x, y); await pg.mouse.down()
            for k in range(1, 11): await pg.mouse.move(x, y + dy * k / 10)
            await pg.mouse.up(); await pg.wait_for_timeout(250)

        # 1. start
        await pg.click('#spk'); await pg.wait_for_timeout(1500)
        state = await pg.evaluate("window.__mix.ac.state")
        label = (await pg.inner_text('#spk')).strip()
        rec('HEAR IT starts audio', state == 'running' and 'ON' in label, f'state={state} label={label!r}')

        # 2. baselines (unmute PLAYBK/HOST first, they are muted in WORSHIP)
        await key('kmu', 12); await key('kmu', 13)
        base = {}
        for i in [0,1,2,3,4,5,6,7,8,9,10,11,12,13,15]:
            v = await peak(ch(i), 11000 if i == 13 else 3000)
            base[i] = v
            rec(f'baseline {["KICK","SNARE","BASS","AG","KEYS","PASTOR","WL 1","WL 2","CHOIR L","CHOIR R","EG","PAD","PLAYBK","HOST","STREAM","FX"][i]}', v > (0.0015 if i==5 else 0.003), f'rms={v:.4f}')
        ml = await peak(L, 2000); mr = await peak(R, 2000)
        rec('MAIN L/R carry signal', ml > .01 and mr > .01, f'L={ml:.4f} R={mr:.4f}')

        # 3. MUTE every channel via the real key
        for i in [0,1,2,3,4,5,6,7,8,9,10,11,12,15]:
            await key('kmu', i); v = await peak(ch(i), 1500)
            await key('kmu', i); back = await peak(ch(i), 3000)
            rec(f'MUTE ch{i+1:02d}', v < 0.0005 and back > 0.0015, f'muted={v:.4f} restored={back:.4f}')

        # 4. fader drag to bottom, then keyboard up
        await layer(3)
        await drag('.cap[data-i="3"]', 500)
        f = await pg.evaluate("window.__mix.st[3].f"); v = await peak(ch(3), 1500)
        rec('Fader drag to bottom silences AG', f < 0.01 and v < 0.002, f'f={f:.3f} rms={v:.4f}')
        await pg.focus('.cap[data-i="3"]')
        for _ in range(30): await pg.keyboard.press('ArrowUp')
        f2 = await pg.evaluate("window.__mix.st[3].f"); v2 = await peak(ch(3), 2500)
        rec('Fader keyboard ArrowUp brings AG back', f2 > .55 and v2 > .003, f'f={f2:.2f} rms={v2:.4f}')
        await drag('.cap[data-i="3"]', -60)
        f3 = await pg.evaluate("window.__mix.st[3].f")
        rec('Fader drag up moves value', f3 > f2, f'{f2:.2f} -> {f3:.2f}')

        # 5. SOLO
        await key('kso', 5)
        p5 = await peak(ch(5), 3000); o6 = await peak(ch(6), 2000); o0 = await peak(ch(0), 2000)
        rec('SOLO PASTOR: others silent, pastor plays', p5 > .0015 and o6 < .002 and o0 < .002, f'pastor={p5:.4f} WL1={o6:.4f} KICK={o0:.4f}')
        await key('kso', 5)
        o6b = await peak(ch(6), 2500)
        rec('SOLO off restores band', o6b > .003, f'WL1={o6b:.4f}')

        # 6. gain knob drag on AG
        await layer(3)
        g0 = await peak(ch(3), 3000)
        await drag('.knob:not(.pan)[data-i="3"]', -60)
        g = await pg.evaluate("window.__mix.st[3].g"); g1 = await peak(ch(3), 3000)
        rec('GAIN knob up raises AG level', g > .6 and g1 > g0 * 1.3, f'gain={g:.2f} {g0:.4f}->{g1:.4f}')
        await drag('.knob:not(.pan)[data-i="3"]', 60)

        # 7. PAN: solo KEYS, pan hard left
        await key('kso', 4)
        await drag('.knob.pan[data-i="4"]', 120)
        p = await pg.evaluate("window.__mix.st[4].p")
        l = await peak(L, 3000); r = await peak(R, 3000)
        rec('PAN knob hard left moves KEYS to left', p < .05 and l > r * 3, f'pan={p:.2f} L={l:.4f} R={r:.4f}')
        await drag('.knob.pan[data-i="4"]', -200)
        p2 = await pg.evaluate("window.__mix.st[4].p")
        l = await peak(L, 3000); r = await peak(R, 3000)
        rec('PAN knob hard right moves KEYS to right', p2 > .95 and r > l * 3, f'pan={p2:.2f} L={l:.4f} R={r:.4f}')
        await pg.evaluate("(()=>{})()")
        await drag('.knob.pan[data-i="4"]', 54)
        await key('kso', 4)

        # 8. EQ via card
        await layer(2); await pg.click('.lcd[data-i="2"]'); await pg.wait_for_timeout(300)
        vis = await pg.evaluate("document.getElementById('card').classList.contains('show')")
        title = await pg.inner_text('#cardt')
        rec('LCD tap opens EQ card', vis and 'Bass' in title, title)
        b0 = await peak(ch(2), 3000)
        await drag('.eqk[data-b="0"]', 80)
        e = await pg.evaluate("window.__mix.st[2].eq[0]"); b1 = await peak(ch(2), 3000)
        rec('EQ LOW cut drops BASS', e < .05 and b1 < b0 * .5, f'low={e:.2f} {b0:.4f}->{b1:.4f}')
        await drag('.eqk[data-b="0"]', -40)
        d = await pg.get_attribute('#eqp', 'd')
        rec('EQ graph draws a curve', d is not None and d.count('L') > 50)
        await pg.click('#cardx')
        await layer(3); await pg.click('.lcd[data-i="3"]'); await pg.wait_for_timeout(300)
        a0 = await peak("""(()=>{const a=M.an[3],d=new Float32Array(a.frequencyBinCount);a.getFloatFrequencyData(d);const bw=M.ac.sampleRate/a.fftSize;let s=0;for(let k=0;k<d.length;k++)if(k*bw>2500)s+=Math.pow(10,d[k]/10);return s})()""", 3000)
        await drag('.eqk[data-b="2"]', 80)
        a1 = await peak("""(()=>{const a=M.an[3],d=new Float32Array(a.frequencyBinCount);a.getFloatFrequencyData(d);const bw=M.ac.sampleRate/a.fftSize;let s=0;for(let k=0;k<d.length;k++)if(k*bw>2500)s+=Math.pow(10,d[k]/10);return s})()""", 3000)
        rec('EQ HIGH cut removes AG treble (>2.5 kHz energy)', a1 < a0 * .2, f'{a0:.2e}->{a1:.2e}')
        await drag('.eqk[data-b="2"]', -40); await pg.click('#cardx')
        await layer(6); await pg.click('.lcd[data-i="6"]'); await pg.wait_for_timeout(300)
        w0 = await peak(ch(6), 3000)
        await drag('.eqk[data-b="1"]', -80)
        w1 = await peak(ch(6), 3000)
        rec('EQ MID boost raises WL 1', w1 > w0 * 1.3, f'{w0:.4f}->{w1:.4f}')
        await drag('.eqk[data-b="1"]', 40)
        await drag('.eqk[data-b="2"]', -40); await pg.click('#cardx')

        # 9. FX return mute
        f0 = await peak(ch(15), 3000); await key('kmu', 15); f1 = await peak(ch(15), 2000); await key('kmu', 15)
        rec('FX reverb return mute', f0 > .003 and f1 < .002, f'{f0:.4f}->{f1:.4f}')

        # 10. STREAM meter follows MAIN, MAIN fader + mute
        m0 = await peak(L, 2000)
        await drag('.capm', 50)
        mf = await pg.evaluate("window.__mix.ms.f"); m1 = await peak(L, 2500)
        rec('MAIN fader down lowers mix', mf < .6 and m1 < m0 * .75, f'f={mf:.2f} {m0:.4f}->{m1:.4f}')
        await drag('.capm', -50)
        await pg.click('.kmm'); await pg.wait_for_timeout(300); mm = await peak(L, 2000)
        await pg.click('.kmm'); await pg.wait_for_timeout(300); mb = await peak(L, 2500)
        rec('MAIN MUTE silences everything', mm < .002 and mb > .01, f'muted={mm:.4f} back={mb:.4f}')
        await layer(14); await pg.wait_for_timeout(600)
        lit = await pg.evaluate("document.querySelectorAll('.met[data-i=\"14\"] i.on').length")
        rec('STREAM meter shows the mix', lit > 0, f'lit={lit}')

        # 11. scenes via buttons
        exp = {'MESSAGE': ([5, 2], [0, 6, 7, 8]), 'PRAYER': ([5, 11, 6], [0, 1]), 'ALTAR CALL': ([6, 5, 0], [1]), 'WORSHIP': ([0, 6, 7], [12, 13])}
        for sc, (on, off) in exp.items():
            await pg.click(f'.scn[data-s="{sc}"]'); await pg.wait_for_timeout(1200)
            ons = [await peak(ch(i), 3500) for i in on]; offs = [await peak(ch(i), 1200) for i in off]
            readout = await pg.inner_text('#scrbar')
            rec(f'Scene {sc}', all(v > .002 for v in ons) and all(v < .002 for v in offs) and sc in readout,
                'on=' + ','.join(f'{v:.3f}' for v in ons) + ' off=' + ','.join(f'{v:.3f}' for v in offs))

        # 12. feedback warning + challenge
        await pg.click('.scn[data-s="MESSAGE"]'); await pg.wait_for_timeout(1000)
        await layer(5)
        await drag('.cap[data-i="5"]', -200); await pg.wait_for_timeout(300)
        warn = await pg.evaluate("document.getElementById('warn').classList.contains('show')")
        rec('Feedback warning when PASTOR too hot', warn)
        await pg.focus('.cap[data-i="5"]')
        for _ in range(12): await pg.keyboard.press('ArrowDown')
        await pg.wait_for_timeout(400)
        pf = await pg.evaluate("window.__mix.st[5].f")
        done = await pg.evaluate("document.getElementById('chal').classList.contains('done')")
        warn2 = await pg.evaluate("document.getElementById('warn').classList.contains('show')")
        rec('Challenge completes, warning clears', done and not warn2, f'pastor f={pf:.2f}')

        # 13. song keeps looping (next verse queued)
        await pg.click('.scn[data-s="WORSHIP"]')
        n0 = await pg.evaluate("window.__mix.nextT"); t = await pg.evaluate("window.__mix.ac.currentTime")
        wait = max(0, n0 - 4 - t) + 2
        print(f'... waiting {wait:.0f}s for verse 2', flush=True)
        await pg.wait_for_timeout(int(wait * 1000))
        n1 = await pg.evaluate("window.__mix.nextT")
        await pg.wait_for_timeout(6000)
        w = await peak(ch(6), 3000)
        rec('Song loops into verse 2 without a gap', n1 > n0 + 30 and w > .003, f'nextT {n0:.1f}->{n1:.1f} WL1={w:.4f}')

        # 14. stop / resume / tab hidden
        await pg.click('#spk'); await pg.wait_for_timeout(300)
        s1 = await pg.evaluate("window.__mix.ac.state"); l1 = (await pg.inner_text('#spk')).strip()
        await pg.click('#spk'); await pg.wait_for_timeout(800)
        s2 = await pg.evaluate("window.__mix.ac.state"); v = await peak(L, 2000)
        rec('Sound OFF then ON again', s1 == 'suspended' and 'HEAR IT' in l1 and s2 == 'running' and v > .01, f'{s1}/{l1!r} -> {s2} L={v:.4f}')
        await pg.evaluate("Object.defineProperty(document,'hidden',{get:()=>true,configurable:true});document.dispatchEvent(new Event('visibilitychange'))")
        await pg.wait_for_timeout(400)
        s3 = await pg.evaluate("window.__mix.ac.state")
        rec('Auto-stops when tab is hidden', s3 == 'suspended', s3)

        # 15. sanity
        bad = await pg.evaluate("window.__mix.st.filter(s=>!isFinite(s.f)||!isFinite(s.g)||!isFinite(s.p)).length")
        rec('No NaN / non-finite values', bad == 0)
        rec('No page or console errors', not errs, '; '.join(errs[:3]))
        await b.close()
    fails = [r for r in RES if not r[1]]
    print(f'\nTOTAL {len(RES)}  PASS {len(RES)-len(fails)}  FAIL {len(fails)}')

asyncio.run(main())
