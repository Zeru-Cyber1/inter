/* Profile (every user): Security, System Preferences and Account Information as collapsible sections. */
(function () {
  if (window.__apLoaded) return; window.__apLoaded = true;
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (v) { return window.escapeHtml ? escapeHtml(v) : String(v == null ? '' : v); };
  var toast = function (m) { if (window.showToast) showToast(m); };
  var H = { 'X-Requested-With': 'InterconnectAdmin' };
  function postJson(url, f, hdr) { var fd = new FormData(); Object.keys(f).forEach(function (k) { fd.append(k, f[k]); }); return window.fetch(url, { method: 'POST', body: fd, headers: hdr || H, credentials: 'same-origin' }).then(function (r) { return r.json(); }); }
  function getJson(url) { return window.fetch(url, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }); }
  var isMine = function () { return typeof profileTargetId !== 'undefined' ? !profileTargetId : false; };

  /* ---------- preferences (saved in this browser) ---------- */
  function userKey() { var e = ''; try { e = (document.getElementById('userEmail') || {}).textContent || ''; } catch (x) {} return 'ic_prefs:' + e.trim().toLowerCase(); }
  var KEY = 'ic_prefs';
  function prefs() { KEY = userKey(); return prefs0(); }
  function prefs0() { try { return Object.assign({ theme: 'light', tz: '', toast: true, sound: false, refresh: true, lang: '' }, JSON.parse(localStorage.getItem(KEY) || '{}')); } catch (e) { return { theme: 'light', tz: '', toast: true, sound: false, refresh: true }; } }
  function savePref(k, v) { var p = prefs(); p[k] = v; try { localStorage.setItem(KEY, JSON.stringify(p)); } catch (e) {} }
  // each signed-in user has their own settings: re-apply them when the person changes, reset to the default after sign-out
  var lastUser = null;
  setInterval(function () {
    var signed = !!document.querySelector('.app, #app') && getComputedStyle(document.getElementById('userEmail') || document.body).display !== 'none';
    var k = userKey();
    if (k !== lastUser) { lastUser = k; applyTheme(); var p = prefs(); if (window.setLang && k !== 'ic_prefs:' && p.lang) window.setLang(p.lang); }
  }, 700);
  function applyTheme() {
    var t = prefs().theme === 'dark' ? 'dark' : 'light'; if (false) t = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', t);
  }
  var css = document.createElement('style');
  css.textContent = 'html[data-theme="dark"]{--soil:#F3E9D8;--bark:#D9C3A0;--cream:#1B1612;--white:#26201A;--muted:#A99884;--card-bg:rgba(38,32,26,.96);--sky:#2B3B2F;--shadow:0 4px 32px rgba(0,0,0,.45)}' +
    'html[data-theme="dark"] .sidebar{--soil:#2C1A0E;--bark:#5C3D1E;--cream:#FBF5E8;--white:#fff;--muted:#8A7060}html[data-theme="dark"] body{background:#1B1612;color:#F3E9D8}html[data-theme="dark"] .card,html[data-theme="dark"] .modal,html[data-theme="dark"] .ad-md,html[data-theme="dark"] .am-t,html[data-theme="dark"] .ad-tile,html[data-theme="dark"] .stat-card{background:#26201A;color:#F3E9D8}' +
    'html[data-theme="dark"] .ad-trend,html[data-theme="dark"] .ad-sbox,html[data-theme="dark"] .am-l,html[data-theme="dark"] .ad-prev,html[data-theme="dark"] .am-tb th,html[data-theme="dark"] .ad-table th,html[data-theme="dark"] .af-bar,html[data-theme="dark"] .sm-top,html[data-theme="dark"] .tp-legend{background:#2E261F}' +
    'html[data-theme="dark"] input,html[data-theme="dark"] select,html[data-theme="dark"] textarea,html[data-theme="dark"] .form-control{background:#2E261F;color:#F3E9D8;border-color:rgba(255,255,255,.14)}html[data-theme="dark"] .topbar{background:#211B16}html[data-theme="dark"] .btn-ghost,html[data-theme="dark"] .btn-outline{color:#F3E9D8}' +
    '.ap-acc{margin-top:14px}.ap-sec{background:var(--card-bg,#fff);border:1px solid rgba(44,26,14,.09);border-radius:14px;margin-bottom:10px;overflow:hidden}.ap-hd{display:flex;align-items:center;gap:10px;padding:13px 16px;cursor:pointer;font-weight:700;color:var(--soil)}.ap-hd span.ap-ar{margin-left:auto;transition:transform .2s}.ap-sec.open .ap-ar{transform:rotate(90deg)}.ap-bd{display:none;padding:4px 16px 16px;border-top:1px solid rgba(44,26,14,.07)}.ap-sec.open .ap-bd{display:block}' +
    '.ap-row{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:9px 0;border-bottom:1px solid rgba(44,26,14,.06);font-size:13px;flex-wrap:wrap}.ap-row:last-child{border:0}.ap-row small{color:var(--muted);display:block}.ap-k{color:var(--muted)}.ap-tb{width:100%;border-collapse:collapse;font-size:12.5px;margin-top:6px}.ap-tb td,.ap-tb th{padding:6px 8px;text-align:left;border-top:1px solid rgba(44,26,14,.07)}.ap-code{font-family:"DM Mono",monospace;background:#faf6ee;padding:8px 10px;border-radius:8px;word-break:break-all;color:#2C1A0E}' +
    '.ap-tgb{display:none;padding:0 0 8px}.ap-tg.on .ap-tgb{display:block}.ap-ar2{transition:transform .2s;color:var(--muted)}.ap-tg.on .ap-ar2{transform:rotate(90deg)}.ap-sub{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);margin:14px 0 2px}';
  document.head.appendChild(css); applyTheme();

  var TZS = ['', 'Africa/Addis_Ababa', 'Africa/Nairobi', 'UTC', 'Europe/London', 'Europe/Berlin', 'Asia/Dubai', 'America/New_York', 'America/Los_Angeles'];
  function fmt(ts) { if (!ts) return '—'; var d = new Date(String(ts).replace(' ', 'T')); if (isNaN(d)) return esc(ts); try { return d.toLocaleString([], { timeZone: prefs().tz || undefined, dateStyle: 'medium', timeStyle: 'short' }); } catch (e) { return d.toLocaleString(); } }
  var HL = { 'auth.login': ['✅', 'Signed in'], 'auth.logout': ['🚪', 'Signed out'], 'auth.login_failed': ['⚠️', 'Failed sign-in'], 'auth.account_locked': ['🔒', 'Account locked'], 'auth.2fa_failed': ['⚠️', 'Wrong 2FA code'], 'auth.password_changed': ['🔑', 'Password changed'] };
  function device(ua) { ua = String(ua || ''); var b = /Edg/.test(ua) ? 'Edge' : /Chrome/.test(ua) ? 'Chrome' : /Firefox/.test(ua) ? 'Firefox' : /Safari/.test(ua) ? 'Safari' : 'Browser'; var o = /Windows/.test(ua) ? 'Windows' : /Android/.test(ua) ? 'Android' : /iPhone|iPad/.test(ua) ? 'iOS' : /Mac/.test(ua) ? 'macOS' : /Linux/.test(ua) ? 'Linux' : ''; return b + (o ? ' on ' + o : ''); }

  function sec(id, icon, title, body) { return '<div class="ap-sec" id="' + id + '"><div class="ap-hd" data-t="' + id + '">' + icon + ' ' + title + '<span class="ap-ar">›</span></div><div class="ap-bd">' + body + '</div></div>'; }

  function build() {
    var host = $('profileContent'); if (!host || $('apAcc')) return;
    var box = document.createElement('div'); box.id = 'apAcc'; box.className = 'ap-acc';
    box.innerHTML = sec('apSec', '🔒', 'Security', '<div id="apSecBody">Loading…</div>') + sec('apPref', '⚙️', 'System Preferences', '<div id="apPrefBody"></div>') + sec('apInfo', 'ℹ️', 'Account Information', '<div id="apInfoBody">Loading…</div>');
    host.appendChild(box);
    Array.prototype.forEach.call(box.querySelectorAll('.ap-hd'), function (h) { h.onclick = function () { var s = $(h.getAttribute('data-t')); s.classList.toggle('open'); }; });
    // the older Security card is replaced by this one
    Array.prototype.forEach.call(host.querySelectorAll('.profile-section'), function (c) { var h = c.querySelector('.card-header h3'); if (h && /Security/.test(h.textContent)) c.style.display = 'none'; });
    renderPrefs(); load();
  }

  var info = null, sessions = [];
  function load() {
    Promise.all([getJson('api/admin_security.php?action=info'), getJson('api/sessions.php?_=' + Date.now())]).then(function (r) {
      info = r[0]; sessions = (r[1] && r[1].sessions) || []; renderSecurity(); renderInfo();
    }).catch(function () { if ($('apSecBody')) $('apSecBody').textContent = 'Could not load. Try again.'; });
  }

  var openSub = {};
  function tg(k, icon, title, sub, body) { return '<div class="ap-tg' + (openSub[k] ? ' on' : '') + '"><div class="ap-row ap-tgh" data-k="' + k + '" style="cursor:pointer"><div><b>' + icon + ' ' + title + '</b><small>' + sub + '</small></div><span class="ap-ar2">›</span></div><div class="ap-tgb">' + body + '</div></div>'; }
  function renderSecurity() {
    var b = $('apSecBody'); if (!b || !info || !info.success) { if (b && info) b.textContent = info.message || 'Could not load.'; return; }
    var tf = info.twofa;
    var hist = info.history.map(function (h) { var m = HL[h.action] || ['•', h.action]; return '<tr><td>' + m[0] + ' ' + m[1] + '</td><td>' + fmt(h.created_at) + '</td><td>' + esc(h.ip || '') + '</td></tr>'; }).join('') || '<tr><td colspan="3" style="color:var(--muted)">No history yet. Sign-ins from now on will appear here.</td></tr>';
    var ses = sessions.map(function (s) { return '<tr><td>' + esc(device(s.user_agent)) + (s.current ? ' <b style="color:#25704a">(this device)</b>' : '') + '</td><td>' + esc(s.ip || '') + '</td><td>' + fmt(s.last_seen) + '</td><td>' + (s.current ? '' : '<button type="button" class="btn btn-ghost btn-sm" data-rv="' + s.id + '">Sign out</button>') + '</td></tr>'; }).join('');
    b.innerHTML = '<div class="ap-row"><div><b>Change password</b><small>Update your password</small></div><button type="button" class="btn btn-outline btn-sm" onclick="openPasswordModal()">Change</button></div>' +
      '<div class="ap-row"><div><b>Two-factor authentication</b><small>' + (tf.enabled ? 'On — a code from your authenticator app is needed at sign-in (' + tf.recovery_left + ' recovery codes left)' : 'Off — add a second step at sign-in') + '</small></div><button type="button" class="btn ' + (tf.enabled ? 'btn-outline' : 'btn-primary') + ' btn-sm" id="apTf">' + (tf.enabled ? 'Turn off' : 'Turn on') + '</button></div><div id="apTfBox"></div>' +
      tg('hist', '🕘', 'Login history', 'See previous sign-ins (' + info.history.length + ')', '<table class="ap-tb"><thead><tr><th>Event</th><th>When</th><th>IP address</th></tr></thead><tbody>' + hist + '</tbody></table>') +
      tg('ses', '💻', 'Active sessions', 'Devices signed in now (' + sessions.length + ')', '<table class="ap-tb"><tbody>' + (ses || '<tr><td style="color:var(--muted)">No sessions.</td></tr>') + '</tbody></table>') +
      '<div class="ap-row"><div><b>Logout all devices</b><small>Sign out every other device; this one stays signed in</small></div><button type="button" class="btn btn-outline btn-sm" id="apAll">🚪 Logout all</button></div>';
    Array.prototype.forEach.call(b.querySelectorAll('.ap-tgh'), function (h) { h.onclick = function () { var k = h.getAttribute('data-k'); openSub[k] = !openSub[k]; h.parentNode.classList.toggle('on', !!openSub[k]); }; });
    $('apTf').onclick = tf.enabled ? tfDisable : tfSetup;
    $('apAll').onclick = function () { if (!confirm('Sign out every other device? This device stays signed in.')) return; postJson('api/sessions.php', { action: 'revoke_others' }, { 'X-Requested-With': 'Interconnect' }).then(function (r) { toast((r.success ? '✅ ' : '⚠️ ') + r.message); load(); }); };
    Array.prototype.forEach.call(b.querySelectorAll('[data-rv]'), function (x) { x.onclick = function () { postJson('api/sessions.php', { action: 'revoke', id: x.getAttribute('data-rv') }, { 'X-Requested-With': 'Interconnect' }).then(function (r) { toast((r.success ? '✅ ' : '⚠️ ') + r.message); load(); }); }; });
  }

  function tfSetup() {
    postJson('api/admin_security.php', { action: '2fa_setup' }).then(function (r) {
      if (!r.success) { toast('⚠️ ' + r.message); return; }
      $('apTfBox').innerHTML = '<div style="background:#faf6ee;border-radius:12px;padding:12px;margin:6px 0"><p style="font-size:13px;margin-bottom:6px"><b>1.</b> Open an authenticator app (Google Authenticator, Microsoft Authenticator, Authy) → add account → <i>enter a setup key</i>.</p><div class="ap-code">' + esc(r.secret) + '</div><p style="font-size:12px;color:var(--muted);margin:6px 0">Account: Interconnect · Type: time-based</p><p style="font-size:13px;margin-bottom:6px"><b>2.</b> Type the 6-digit code the app shows:</p>' +
        '<div style="display:flex;gap:8px"><input class="form-control" id="apTfC" maxlength="6" inputmode="numeric" placeholder="000000" style="width:140px;letter-spacing:3px"><button type="button" class="btn btn-primary btn-sm" id="apTfOk">Turn on</button></div></div>';
      $('apTfOk').onclick = function () { postJson('api/admin_security.php', { action: '2fa_enable', code: $('apTfC').value }).then(function (x) {
        if (!x.success) { toast('⚠️ ' + x.message); return; }
        $('apTfBox').innerHTML = '<div style="background:#fff6e5;border-radius:12px;padding:12px;margin:6px 0"><b>Save your recovery codes now</b><p style="font-size:12.5px;color:var(--muted);margin:4px 0 8px">Each code works once if you lose your phone. They will not be shown again.</p><div class="ap-code">' + x.recovery_codes.map(esc).join('<br>') + '</div></div>';
        toast('✅ ' + x.message); setTimeout(load, 15000);
      }); };
    });
  }
  function tfDisable() {
    var pw = prompt('To turn off two-factor authentication, type your password:'); if (pw === null) return;
    var code = prompt('Now type a 6-digit code from your authenticator app (or a recovery code):'); if (code === null) return;
    postJson('api/admin_security.php', { action: '2fa_disable', password: pw, code: code }).then(function (r) { toast((r.success ? '✅ ' : '⚠️ ') + r.message); load(); });
  }

  function renderPrefs() {
    var p = prefs(), b = $('apPrefBody'); if (!b) return;
        b.innerHTML = '<div class="ap-row"><div><b>Language</b><small>Choose the language of the portal</small></div><select class="form-control" id="apLang" style="width:auto"><option value="en">English</option><option value="am">አማርኛ (Amharic)</option></select></div>' +
      '<div class="ap-row"><div><b>Theme</b><small>Light or dark</small></div><select class="form-control" id="apTheme" style="width:auto"><option value="light">☀️ Light</option><option value="dark">🌙 Dark</option></select></div>' +
      '<div class="ap-row"><div><b>Notification preferences</b><small>Saved on this device</small></div></div>' +
      '<div class="ap-row"><span>Pop-up message when a new notification arrives</span><input type="checkbox" id="apN1"></div>' +
      '<div class="ap-row"><span>Play a sound for new notifications</span><input type="checkbox" id="apN2"></div>' +
      '<div class="ap-row"><span>Auto-refresh the Admin Panel every 30 seconds</span><input type="checkbox" id="apN3"></div>' +
      '<div class="ap-row"><div><b>Time zone</b><small>Used for dates in this profile (now: <span id="apNow"></span>)</small></div><select class="form-control" id="apTz" style="width:auto;max-width:220px">' + TZS.map(function (z) { return '<option value="' + z + '">' + (z || 'Device default') + '</option>'; }).join('') + '</select></div>';
    $('apTheme').value = p.theme; $('apTz').value = p.tz; $('apN1').checked = p.toast; $('apN2').checked = p.sound; $('apN3').checked = p.refresh;
    $('apTheme').onchange = function () { savePref('theme', this.value); applyTheme(); };
    $('apTz').onchange = function () { savePref('tz', this.value); tick(); renderInfo(); renderSecurity(); };
    $('apN1').onchange = function () { savePref('toast', this.checked); }; $('apN2').onchange = function () { savePref('sound', this.checked); }; $('apN3').onchange = function () { savePref('refresh', this.checked); };
    var cur = prefs().lang || 'en'; try { if (!prefs().lang) cur = localStorage.getItem('ic_lang') || 'en'; } catch (e) {} $('apLang').value = cur; $('apLang').onchange = function () { savePref('lang', this.value); if (window.setLang) window.setLang(this.value); };
    tick();
  }
  function tick() { var n = $('apNow'); if (n) try { n.textContent = new Date().toLocaleTimeString([], { timeZone: prefs().tz || undefined, hour: '2-digit', minute: '2-digit' }); } catch (e) {} }

  function renderInfo() {
    var b = $('apInfoBody'); if (!b || !info || !info.success) return; var a = info.account;
    b.innerHTML = [['Account creation date', fmt(a.created_at)], ['Last login', a.last_login ? fmt(a.last_login) : 'This is your first recorded sign-in'], ['Role', esc(a.role)], ['Account status', '<span style="color:#25704a;font-weight:700">' + esc(a.status) + '</span>']].map(function (r) { return '<div class="ap-row"><span class="ap-k">' + r[0] + '</span><b>' + r[1] + '</b></div>'; }).join('');
  }

  new MutationObserver(function () { if (isMine() && !window.__apBusy) { var act = document.querySelector('.page.active'); if (act && act.id === 'page-profile' && $('profileContent') && $('profileContent').querySelector('.card') && !$('apAcc')) { window.__apBusy = 1; setTimeout(function () { window.__apBusy = 0; if (!($('profileContent').querySelector('.card') && /Loading profile/.test($('profileContent').textContent))) build(); }, 150); } } }).observe(document.body, { childList: true, subtree: true });
  setInterval(tick, 30000);
})();
