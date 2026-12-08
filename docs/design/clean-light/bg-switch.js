// Preview-only: compare softer light-mode backgrounds (Original, A, B, C). Loaded in <head> before paint.
(function () {
  var opts = {
    O: { name: 'Original', bg: '#F8FAFC', hex: 0xf8fafc, panel: '255,255,255' },
    A: { name: 'A Soft slate', bg: '#F1F5F9', hex: 0xf1f5f9, panel: '248,250,252' },
    B: { name: 'B Mist', bg: '#EEF2F6', hex: 0xeef2f6, panel: '246,248,251' },
    C: { name: 'C Cloud grey', bg: '#E8EDF3', hex: 0xe8edf3, panel: '241,245,249' },
    D: { name: 'D Porcelain', bg: '#F3F5F7', hex: 0xf3f5f7, panel: '251,252,253' },
    E: { name: 'E Pearl', bg: '#EEF0F3', hex: 0xeef0f3, panel: '248,249,251' },
    F: { name: 'F Ice', bg: '#EAF1F7', hex: 0xeaf1f7, panel: '246,250,253' },
    G: { name: 'G Stone', bg: '#ECECEE', hex: 0xececee, panel: '247,247,248' },
    H: { name: 'H Platinum', bg: '#E4E8ED', hex: 0xe4e8ed, panel: '243,245,248' },
    I: { name: 'I Silver', bg: '#DCE2E9', hex: 0xdce2e9, panel: '238,241,245' },
  };
  var key = localStorage.getItem('cleanBg') || 'H';
  if (!opts[key]) key = 'H';
  var o = opts[key];
  window.__lightBg = o.hex;
  var css =
    'html:not(.dark){--bg:' + o.bg + ';--panel:rgba(' + o.panel + ',.6)}' +
    'html:not(.dark),html:not(.dark) body{background:' + o.bg + '}' +
    'html:not(.dark) .panel{--chip:rgba(' + o.panel + ',.7)}' +
    '.bgsw{position:fixed;left:12px;bottom:12px;z-index:100;display:flex;align-items:center;gap:4px;padding:4px 4px 4px 12px;border-radius:999px;' +
    'background:rgba(15,23,42,.88);font:600 12px/1 system-ui,sans-serif}' +
    '.bgsw b{color:#E2E8F0;margin-right:6px;white-space:nowrap}' +
    '.bgsw button{border:2px solid transparent;border-radius:999px;width:30px;height:30px;padding:0;background:transparent;color:#E2E8F0;cursor:pointer;display:grid;place-items:center;font-size:10px}' +
    '.bgsw button i{width:22px;height:22px;border-radius:50%;border:1px solid rgba(255,255,255,.35);display:grid;place-items:center;color:#0F172A;font-style:normal;font-weight:700}' +
    '.bgsw button[aria-pressed=true]{border-color:#38BDF8}';
  document.write('<style>' + css + '</style>');
  addEventListener('DOMContentLoaded', function () {
    var bar = document.createElement('div');
    bar.className = 'bgsw';
    bar.setAttribute('aria-label', 'Preview background');
    var lbl = document.createElement('b');
    lbl.textContent = o.name;
    bar.appendChild(lbl);
    Object.keys(opts).forEach(function (k) {
      var b = document.createElement('button');
      b.type = 'button';
      b.setAttribute('aria-pressed', String(k === key));
      b.title = opts[k].name;
      b.setAttribute('aria-label', opts[k].name);
      b.innerHTML = '<i style="background:' + opts[k].bg + '">' + (k === 'O' ? '' : k) + '</i>';
      b.onclick = function () { localStorage.setItem('cleanBg', k); location.reload(); };
      bar.appendChild(b);
    });
    document.body.appendChild(bar);
  });
})();
