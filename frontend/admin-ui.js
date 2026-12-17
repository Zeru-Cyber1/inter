/* Interconnect - System Admin panel redesign (live data).
   Reads the same API responses the page already loads (admin_stats / admin_announcements) and paints
   richer cards. The original elements stay in the page (hidden) so the existing code keeps working. */
(function () {
  if (window.__adLoaded) return; window.__adLoaded = true;
  var $ = function (id) { return document.getElementById(id); };
  function esc(v) { return window.escapeHtml ? escapeHtml(v) : String(v == null ? '' : v); }
  function nfmt(n) { return Number(n || 0).toLocaleString(); }
  function etb(n) { return 'ETB ' + Number(n || 0).toLocaleString(undefined, { maximumFractionDigits: 0 }); }
  var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var lat = [], lastStats = null, lastAnn = null, annFilter = 'all';

  var st = document.createElement('style');
  st.textContent = `
  #page-admin .ad-hide { display:none !important; }
  .ad-chips { display:flex; flex-wrap:wrap; gap:6px; margin-top:6px; }
  .ad-chip { font-size:11.5px; font-weight:600; padding:3px 10px; border-radius:20px; background:#fff; border:1px solid rgba(44,26,14,.12); color:var(--bark); }
  .ad-chip.live { background:#dff3e8; border-color:transparent; color:#25704a; } .ad-chip.warn { background:#fff6e5; }
  .ad-pill { font-family:'DM Sans',sans-serif; font-size:11.5px; font-weight:600; background:rgba(44,26,14,.07); color:var(--bark); padding:3px 10px; border-radius:20px; margin-left:8px; white-space:nowrap; }
  #page-admin .card-header h3 { display:flex; align-items:center; flex-wrap:wrap; gap:4px; }
  #page-admin .card-header .ad-link { margin-left:auto; font-size:12.5px; font-weight:600; color:var(--wheat,#c8860a); cursor:pointer; white-space:nowrap; }
  .ad-sub { font-size:12.5px; color:var(--muted); font-weight:400; font-family:'DM Sans',sans-serif; }
  .ad-trend { display:flex; align-items:center; justify-content:space-between; gap:12px; background:#faf6ee; border:1px solid rgba(44,26,14,.08); border-radius:12px; padding:9px 14px; margin:2px 0 10px; flex-wrap:wrap; }
  .ad-trend small { display:block; font-size:11.5px; color:var(--muted); } .ad-trend b { font-weight:700; color:var(--soil); }
  .ad-trend .m { font-size:13px; margin-top:2px; } .ad-trend .m span { color:var(--muted); margin:0 5px; }
  .ad-table { width:100%; border-collapse:collapse; }
  .ad-table th { text-align:left; font-size:11.5px; font-weight:600; color:var(--muted); letter-spacing:.04em; padding:8px 12px; background:#faf6ee; text-transform:uppercase; }
  .ad-table td:nth-child(3){white-space:nowrap} .ad-table td { padding:8px 12px; border-top:1px solid rgba(44,26,14,.07); font-size:13px; vertical-align:middle; }
  .ad-av { width:34px; height:34px; border-radius:50%; background:#efe6d6; display:inline-flex; align-items:center; justify-content:center; font-size:16px; flex:0 0 34px; }
  .ad-nm { display:flex; align-items:center; gap:10px; } .ad-nm b { display:block; color:var(--soil); } .ad-nm small { color:var(--muted); font-size:12px; }
  .ad-type { font-size:11.5px; font-weight:600; padding:3px 10px; border-radius:20px; white-space:nowrap; }
  .ad-body { padding:12px 16px; }
  .ad-split { display:flex; gap:16px; align-items:center; flex-wrap:wrap; }
  .ad-ringbox { position:relative; width:130px; height:130px; flex:0 0 130px; margin:0 auto; } .ad-ringbox svg { width:100%; height:100%; transform:rotate(-90deg); }
  .ad-ringbox .c { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; }
  .ad-ringbox .c b { font-family:'Playfair Display',serif; font-size:30px; color:var(--soil); line-height:1; } .ad-ringbox .c span { font-size:11.5px; color:var(--muted); }
  .ad-empty { text-align:center; flex:1 1 200px; min-width:180px; }
  .ad-empty .seal { width:72px; height:72px; margin:0 auto 6px; border-radius:50%; background:radial-gradient(circle,#fff6da,#f0d98a); display:flex; align-items:center; justify-content:center; font-size:34px; box-shadow:0 0 0 6px rgba(240,217,138,.25); position:relative; }
  .ad-empty h4 { font-family:'Playfair Display',serif; font-size:17px; color:var(--soil); margin:4px 0; } .ad-empty p { font-size:12.5px; color:var(--muted); }
  .ad-bar { height:6px; background:#ece8e1; border-radius:6px; overflow:hidden; margin-top:4px; } .ad-bar i { display:block; height:100%; border-radius:6px; }
  .ad-legend { flex:1 1 150px; min-width:140px; } .ad-lg { display:flex; align-items:center; gap:8px; font-size:12.5px; margin:5px 0; color:var(--soil); } .ad-lg i { width:9px; height:9px; border-radius:50%; flex:0 0 9px; } .ad-lg b { margin-left:auto; }
  .ad-tile { display:flex; align-items:center; gap:12px; background:#fff; border:1px solid rgba(44,26,14,.09); border-radius:12px; padding:9px 12px; }
  .ad-tile .ic { width:36px; height:36px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:17px; flex:0 0 36px; }
  .ad-tile small { display:block; font-size:12px; color:var(--muted); } .ad-tile b { font-size:18px; color:var(--soil); font-family:'Playfair Display',serif; }
  .ad-tile .r { margin-left:auto; text-align:right; font-size:12px; color:#2f7a55; font-weight:600; }
  .ad-tiles { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:12px; } .ad-tiles .wide { grid-column:1 / -1; }
  .ad-count { text-align:right; font-size:11px; color:var(--muted); margin:-6px 0 8px; }
  .ad-prev { display:flex; align-items:center; gap:10px; background:#faf6ee; border:1px solid rgba(44,26,14,.08); border-radius:12px; padding:9px 12px; margin-top:10px; font-size:12.5px; }
  .ad-prev b { display:block; color:var(--soil); } .ad-prev small { color:var(--muted); }
  .ad-hs { display:flex; align-items:center; gap:10px; background:#e9f6ee; border-radius:12px; padding:9px 12px; margin-bottom:8px; }
  .ad-hs b { display:block; font-size:13px; color:#1f6b47; } .ad-hs small { font-size:11.5px; color:#4b7d63; }
  .ad-spark { display:block; margin:2px 0 0 auto; }
  .ad-st3 { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; } @media (max-width:700px) { .ad-st3 { grid-template-columns:1fr 1fr; } }
  .ad-sbox { background:#faf6ee; border:1px solid rgba(44,26,14,.08); border-radius:14px; padding:12px; text-align:center; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:3px; }
  .ad-sbox small { font-size:12px; color:var(--muted); } .ad-sbox b { font-size:22px; font-family:'Playfair Display',serif; color:var(--soil); }
  .ad-eng { grid-column:span 1; text-align:left; align-items:stretch; }
  @media (min-width:900px) { .ad-st3 { grid-template-columns:1fr 1fr 1fr 2fr; } }
  .ad-read { display:flex; align-items:center; gap:8px; } .ad-read .ad-bar { flex:0 0 70px; margin:0; } .ad-read em { font-style:normal; font-size:11.5px; color:#2f7a55; font-weight:600; }
  .ad-tools { display:flex; gap:8px; margin-left:auto; flex-wrap:wrap; }
  `;
  document.head.appendChild(st);

  /* keep a hidden copy of the original content, put ours next to it */
  function box(card, id) {
    var b = $(id);
    if (!b) {
      b = document.createElement('div'); b.id = id; b.className = 'ad-body';
      var body = card.querySelector('.card-body');
      Array.prototype.forEach.call(card.children, function (c) { if (c !== card.firstElementChild) c.classList.add('ad-hide'); });
      card.appendChild(b);
    }
    return b;
  }
  function pill(h3, cls, text) {
    var p = h3.querySelector('.' + cls); if (!p) { p = document.createElement('span'); p.className = 'ad-pill ' + cls; h3.appendChild(p); } p.textContent = text; return p;
  }
  function ring(pct, color, size, w) {
    var R = 50, C = 2 * Math.PI * R; pct = Math.max(0, Math.min(100, pct));
    return '<svg viewBox="0 0 120 120"><circle cx="60" cy="60" r="' + R + '" fill="none" stroke="#e6efe9" stroke-width="' + (w || 9) + '"/><circle cx="60" cy="60" r="' + R + '" fill="none" stroke="' + color + '" stroke-width="' + (w || 9) + '" stroke-linecap="round" stroke-dasharray="' + (C * pct / 100) + ' ' + C + '"/></svg>';
  }
  function spark(vals, w, h, color) {
    if (!vals.length) return '';
    var mx = Math.max.apply(null, vals.concat([1])), n = vals.length, pts = vals.map(function (v, i) { return [n === 1 ? w / 2 : i * (w - 4) / (n - 1) + 2, h - 3 - (h - 6) * v / mx]; });
    var d = 'M' + pts.map(function (p) { return p[0].toFixed(1) + ',' + p[1].toFixed(1); }).join(' L');
    return '<svg class="ad-spark" width="' + w + '" height="' + h + '" viewBox="0 0 ' + w + ' ' + h + '"><path d="' + d + ' L' + pts[n - 1][0] + ',' + h + ' L' + pts[0][0] + ',' + h + ' Z" fill="' + color + '" opacity=".14"/><path d="' + d + '" fill="none" stroke="' + color + '" stroke-width="2"/></svg>';
  }
  var RIC = { 'Logistics': '🚚', 'Hotel Manager': '🏨', 'Wholesaler': '🏭', 'Cooperative Admin': '🌾', 'System Admin': '⚙️' };
  var RCOL = { 'Logistics': ['#dcecf7', '#1d5c88'], 'Hotel Manager': ['#fbefcf', '#8a6208'], 'Wholesaler': ['#fbefcf', '#8a6208'], 'Cooperative Admin': ['#dff3e8', '#25704a'], 'System Admin': ['#e4e3fa', '#3d3a92'] };

  /* ---------------- stats ---------------- */
  function renderStats(d) {
    lastStats = d;
    var page = $('page-admin'); if (!page) return;
    var u = d.users || {}, dp = d.disputes || {};
    if (d.health && d.health.db_ms != null) { lat.push(Number(d.health.db_ms)); if (lat.length > 24) lat.shift(); }

    /* header */
    var head = page.querySelector('.section-head > div');
    var chips = $('adChips');
    if (!chips) { chips = document.createElement('div'); chips.id = 'adChips'; chips.className = 'ad-chips'; head.appendChild(chips); }
    chips.innerHTML = '<span class="ad-chip live">● Active • System Live</span><span class="ad-chip">👥 Total Users: ' + nfmt(u.total) + '</span><span class="ad-chip warn">⚠ Open Disputes: ' + nfmt(dp.open) + '</span>';

    /* recent registrations */
    var grid = page.querySelectorAll('.grid-2')[0], cards = grid ? grid.children : [];
    var c1 = cards[0], c2 = cards[1];
    if (c1) {
      var h = c1.querySelector('.card-header h3'); pill(h, 'ad-new', nfmt(d.new_30d) + ' New');
      var hd = c1.querySelector('.card-header'); if (!hd.querySelector('.ad-link')) { var a = document.createElement('span'); a.className = 'ad-link'; a.textContent = 'View All →'; a.onclick = function () { if (window.goToPage) goToPage('users'); }; hd.appendChild(a); }
      var b = box(c1, 'adRegBox'), reg = d.registrations || [];
      var last3 = reg.slice(-3).map(function (r) { return '<span>' + MON[Number(r.m.slice(5, 7)) - 1] + ': <b>' + r.n + '</b></span>'; }).join('<span>•</span>');
      var vals = reg.map(function (r) { return r.n; });
      var bars = (function () { var mx = Math.max.apply(null, vals.concat([1])); return '<svg width="88" height="30" viewBox="0 0 88 30">' + vals.map(function (v, i) { var hh = Math.max(3, 28 * v / mx); return '<rect x="' + (i * 15 + 2) + '" y="' + (30 - hh) + '" width="9" height="' + hh + '" rx="2" fill="' + (i === vals.length - 1 ? '#a37d4e' : '#d8c5a5') + '"/>'; }).join('') + '</svg>'; })();
      var rows = (d.recent_users || []).map(function (x) {
        var c = RCOL[x.role] || ['#eee', '#555'];
        return '<tr><td><div class="ad-nm"><span class="ad-av">' + (RIC[x.role] || '👤') + '</span><div><b>' + esc(x.name) + '</b><small>' + esc(x.organization || '') + '</small></div></div></td>' +
          '<td><span class="ad-type" style="background:' + c[0] + ';color:' + c[1] + '">' + esc(x.role) + '</span></td><td>' + esc(String(x.created_at || '').slice(0, 10)) + '</td>' +
          '<td><button type="button" class="btn btn-ghost btn-sm" onclick="openProfile(' + Number(x.id) + ')">View</button></td></tr>';
      }).join('');
      b.innerHTML = '<div class="ad-trend"><div><small>Registration over time</small><div class="m">' + last3 + '</div></div><div style="display:flex;align-items:flex-end;gap:10px">' + spark(vals, 90, 30, '#a37d4e') + bars + '</div></div>' +
        '<div style="overflow-x:auto"><table class="ad-table"><thead><tr><th>Name</th><th>Type</th><th>Joined</th><th></th></tr></thead><tbody>' +
        (rows || '<tr><td colspan="4" style="text-align:center;color:var(--muted);padding:18px">No users yet.</td></tr>') + '</tbody></table></div>';
    }

    /* disputes */
    if (c2) {
      var h2 = c2.querySelector('.card-header h3'); pill(h2, 'ad-act', nfmt(dp.open) + ' Active');
      var b2 = box(c2, 'adDispBox'), tot = Number(dp.total || 0), op = Number(dp.open || 0), resolved = tot ? Math.round((tot - op) / tot * 100) : 100;
      var clear = op === 0;
      b2.innerHTML = '<div class="ad-split" style="justify-content:space-around;padding:6px 0"><div style="text-align:center"><div class="ad-ringbox">' + ring(resolved, clear ? '#4fae7b' : '#e0a21c', 130, 9) + '<div class="c"><b>' + op + '</b><span>Active Disputes</span></div></div>' +
        '<div style="margin-top:6px;font-weight:700;color:' + (clear ? '#25704a' : '#9a5a05') + '">' + resolved + '% / ' + (clear ? 'All Clear' : 'Resolved') + '</div></div>' +
        '<div class="ad-empty"><div class="seal">⚖️</div><h4>' + (clear ? 'All Disputes Resolved' : op + ' dispute' + (op === 1 ? ' needs' : 's need') + ' attention') + '</h4>' +
        '<p>' + (dp.available ? 'Resolved ' + (tot - op) + ' of ' + tot + ' disputes.' : 'Dispute tracking has not been set up yet, so there is nothing to show here.') + '</p>' +
        '<div style="display:flex;justify-content:space-between;font-size:12px;color:var(--muted);margin-top:8px"><span>' + (dp.available ? 'Resolution rate' : 'Empty state') + '</span><span>' + (tot - op) + ' / ' + tot + '</span></div><div class="ad-bar"><i style="width:' + resolved + '%;background:#4fae7b"></i></div></div></div>';
    }

    /* platform stats */
    var g3 = page.querySelector('.grid-3'), k = g3 ? g3.children : [];
    if (k[0]) {
      var hs = k[0].querySelector('.card-header h3');
      var val = d.orders ? d.orders.month_value : 0;
      var sb = hs.querySelector('.ad-sub2'); if (!sb) { sb = document.createElement('span'); sb.className = 'ad-pill ad-sub2'; hs.appendChild(sb); } sb.textContent = 'Total: ' + etb(val);
      var br = d.by_role || {}, parts = [['Cooperatives', br['Cooperative Admin'] || 0, '#4a90d9'], ['Hotels', br['Hotel Manager'] || 0, '#e0a21c'], ['Wholesalers', br['Wholesaler'] || 0, '#3fae82'], ['Logistics', br['Logistics'] || 0, '#8e6fd1'], ['Admins', br['System Admin'] || 0, '#e08a4a']];
      var tt = parts.reduce(function (a, p) { return a + p[1]; }, 0) || 1, R = 46, C = 2 * Math.PI * R, off = 0;
      var arcs = parts.map(function (p) { var len = p[1] / tt * C, s = '<circle cx="60" cy="60" r="' + R + '" fill="none" stroke="' + p[2] + '" stroke-width="16" stroke-dasharray="' + Math.max(0, len - 1.5) + ' ' + C + '" stroke-dashoffset="' + (-off) + '"/>'; off += len; return s; }).join('');
      var leg = parts.map(function (p) { return '<div class="ad-lg"><i style="background:' + p[2] + '"></i>' + p[0] + '<b>' + p[1] + '</b></div>'; }).join('');
      var dly = d.orders_daily || [], mxv = Math.max.apply(null, dly.map(function (x) { return x.val; }).concat([1]));
      var mini = '<svg width="100%" height="46" viewBox="0 0 ' + (dly.length * 14) + ' 46" preserveAspectRatio="none">' + dly.map(function (x, i) { var hh = Math.max(2, 44 * x.val / mxv); return '<rect x="' + (i * 14 + 2) + '" y="' + (46 - hh) + '" width="9" height="' + hh + '" rx="2" fill="' + (x.cnt ? '#8e6fd1' : '#ddd2f0') + '"><title>' + x.d + ': ' + x.cnt + ' orders, ' + etb(x.val) + '</title></rect>'; }).join('') + '</svg>';
      var active = u.total ? Math.round((u.total - (u.suspended || 0)) / u.total * 100) : 100;
      var T = function (ic, bg, label, v, right) { return '<div class="ad-tile"><span class="ic" style="background:' + bg + '">' + ic + '</span><div><small>' + label + '</small><b>' + v + '</b></div>' + (right ? '<div class="r">' + right + '</div>' : '') + '</div>'; };
      var bs = box(k[0], 'adStatBox');
      bs.innerHTML = '<div class="ad-split"><div class="ad-ringbox" style="width:110px;height:110px;flex-basis:110px"><svg viewBox="0 0 120 120" style="transform:rotate(-90deg)"><circle cx="60" cy="60" r="46" fill="none" stroke="#ece8e1" stroke-width="16"/>' + arcs + '</svg><div class="c"><b style="font-size:24px">' + u.total + '</b><span>Users</span></div></div>' +
        '<div class="ad-legend">' + leg + '<div style="font-size:11.5px;color:var(--muted);margin-top:6px">Orders &amp; value (12 days)</div>' + mini + '</div></div>' +
        '<div class="ad-tiles">' + T('👥', '#dcecf7', 'Total Users', nfmt(u.total), active + '% active') + T('🤝', '#dff3e8', 'Cooperatives', nfmt(u.coops)) + T('🏢', '#fbefcf', 'Hotels/Buyers', nfmt(u.buyers)) +
        '<div class="wide">' + T('🌿', '#dff3e8', 'Products Listed', d.products ? nfmt(d.products.listed) : '—') + '</div><div class="wide">' + T('🛒', '#ece4fa', 'Orders This Month', d.orders ? nfmt(d.orders.month_count) : '—') + '</div>' +
        '<div class="wide">' + T('💰', '#fbefcf', 'Order Value This Month', d.orders ? etb(d.orders.month_value) : '—', spark(dly.map(function (x) { return x.val; }), 70, 26, '#c8860a')) + '</div></div>';
    }

    /* announcements: counter + preview (form stays the original one) */
    if (k[1]) wireAnnouncements(k[1], d);

    /* system health */
    if (k[2]) paintHealth(k[2], d);
    if (lastAnn) renderAnn(lastAnn);
  }

  /* ---------------- announcements form ---------------- */
  function wireAnnouncements(card, d) {
    var msg = $('annMessage'), aud = $('annAudience'); if (!msg || !aud) return;
    if (!card.__wired) {
      card.__wired = true;
      var h = card.querySelector('.card-header h3'); var q = document.createElement('span'); q.className = 'ad-pill'; q.textContent = '📢 Quick Broadcast'; h.appendChild(q);
      var cnt = document.createElement('div'); cnt.className = 'ad-count'; cnt.id = 'annCount'; msg.parentNode.appendChild(cnt);
      var upd = function () { cnt.textContent = msg.value.length + ' / ' + (msg.maxLength > 0 ? msg.maxLength : 500); };
      msg.addEventListener('input', upd); upd();
      var pv = document.createElement('div'); pv.className = 'ad-prev'; pv.id = 'annPreview'; card.querySelector('.card-body').appendChild(pv);
      aud.addEventListener('change', reach);
    }
    reach();
  }
  function reach() {
    var pv = $('annPreview'), aud = $('annAudience'); if (!pv || !aud || !window.adminBroadcastPost) return;
    var total = lastStats && lastStats.users ? lastStats.users.total : 0;
    adminBroadcastPost({ action: 'count', audience: aud.value }).then(function (r) {
      if (!r || !r.success) return;
      var pct = total ? Math.round(r.recipients / total * 100) : 0;
      pv.innerHTML = '<span style="font-size:20px">📣</span><div><b>Broadcast preview</b><small>Estimated reach: ' + nfmt(r.recipients) + ' user' + (r.recipients === 1 ? '' : 's') + ' (' + pct + '%)</small></div>';
    }).catch(function () {});
  }

  /* ---------------- health ---------------- */
  function paintHealth(card, d) {
    var h = d.health || {}, checks = [true, true, !!h.uploads_writable, !h.config_error], ok = checks.filter(Boolean).length, pct = Math.round(ok / checks.length * 100);
    var body = card.querySelector('.card-body'), s = $('adHealthTop');
    if (!s) { s = document.createElement('div'); s.id = 'adHealthTop'; s.className = 'ad-hs'; body.insertBefore(s, body.firstChild); }
    s.style.background = pct === 100 ? '#e9f6ee' : '#fff4dc';
    s.innerHTML = '<div style="width:44px;height:44px;position:relative;flex:0 0 44px"><div class="ad-ringbox" style="width:44px;height:44px;flex-basis:44px;margin:0">' + ring(pct, pct === 100 ? '#3fae82' : '#e0a21c', 44, 14) + '</div></div><div><b style="color:' + (pct === 100 ? '#1f6b47' : '#8a5a00') + '">' + (pct === 100 ? 'All Systems Operational' : 'Needs attention') + ' • ' + pct + '%</b><small>Last checked ' + new Date().toLocaleTimeString() + '</small></div>';
    var dbRow = $('healthDb') && $('healthDb').parentNode, sp = $('adLat');
    if (dbRow && !sp) { sp = document.createElement('div'); sp.id = 'adLat'; dbRow.parentNode.insertBefore(sp, dbRow.nextSibling); }
    if (sp) sp.innerHTML = spark(lat, 120, 26, '#3fae82') + '<div style="text-align:right;font-size:11.5px;color:var(--muted)">Latency ' + (h.db_ms != null ? h.db_ms : '—') + ' ms</div>';
  }

  /* ---------------- sent announcements ---------------- */
  function renderAnn(d) {
    lastAnn = d;
    var tb = $('annHistoryBody'); if (!tb) return;
    var card = tb.closest('.card'), list = (d.announcements || []).slice();
    var now = Date.now(), lim = annFilter === 'all' ? 0 : Number(annFilter) * 86400000;
    list = list.filter(function (a) { return !lim || now - new Date(String(a.created_at).replace(' ', 'T')).getTime() <= lim; });
    var hd = card.querySelector('.card-header');
    if (!hd.__w) {
      hd.__w = true; hd.style.flexWrap = 'wrap'; hd.style.gap = '8px';
      var h3 = hd.querySelector('h3'), p = document.createElement('span'); p.className = 'ad-pill'; p.id = 'annCnt'; h3.appendChild(p);
      var tools = document.createElement('div'); tools.className = 'ad-tools';
      tools.innerHTML = '<select class="form-control" id="annFilter" style="width:auto;padding:5px 10px;font-size:12.5px"><option value="all">All Time</option><option value="7">Last 7 days</option><option value="30">Last 30 days</option></select>' +
        '<button type="button" class="btn btn-primary btn-sm" id="annNew">+ New Announcement</button><button type="button" class="btn btn-ghost btn-sm" id="annExport">⬇ Export Report</button>';
      hd.appendChild(tools);
      $('annFilter').onchange = function () { annFilter = this.value; if (lastAnn) renderAnn(lastAnn); };
      $('annNew').onclick = function () { var t = $('annTitle'); if (t) { t.scrollIntoView({ behavior: 'smooth', block: 'center' }); t.focus(); } };
      $('annExport').onclick = exportAnn;
    }
    $('annCnt').textContent = list.length + ' Broadcast' + (list.length === 1 ? '' : 's');
    var deliv = list.reduce(function (a, x) { return a + x.recipients; }, 0), read = list.reduce(function (a, x) { return a + x.read_count; }, 0), rate = deliv ? Math.round(read / deliv * 100) : 0;
    var pts = list.slice(0, 8).reverse();
    var W = 360, H = 90, eng;
    if (pts.length) {
      var step = pts.length > 1 ? (W - 60) / (pts.length - 1) : 0, xy = pts.map(function (a, i) { var pc = a.recipients ? a.read_count / a.recipients : 0; return [30 + i * step, 8 + (H - 36) * (1 - pc), pc, a]; });
      var line = xy.map(function (p, i) { return (i ? 'L' : 'M') + p[0] + ',' + p[1]; }).join(' ');
      eng = '<svg viewBox="0 0 ' + W + ' ' + H + '" style="width:100%;height:auto"><path d="' + line + ' L' + xy[xy.length - 1][0] + ',' + (H - 28) + ' L' + xy[0][0] + ',' + (H - 28) + ' Z" fill="#2f9e63" opacity=".12"/><path d="' + line + '" fill="none" stroke="#2f9e63" stroke-width="2"/>' +
        xy.map(function (p) { return '<rect x="' + (p[0] - 9) + '" y="' + p[1] + '" width="18" height="' + (H - 28 - p[1]) + '" fill="#2f9e63" opacity=".85" rx="2"/><circle cx="' + p[0] + '" cy="' + p[1] + '" r="4" fill="#fff" stroke="#2f9e63" stroke-width="2"/><text x="' + p[0] + '" y="' + (H - 16) + '" text-anchor="middle" font-size="9.5" fill="#4a3d31">' + esc(String(p[3].created_at).slice(11, 16)) + '</text><text x="' + p[0] + '" y="' + (H - 5) + '" text-anchor="middle" font-size="8.5" fill="#8a7d70">' + p[3].recipients + ' • ' + Math.round(p[2] * 100) + '%</text>'; }).join('') + '</svg>';
    } else eng = '<div style="color:var(--muted);font-size:12.5px;padding:18px 0;text-align:center">No broadcasts yet.</div>';
    var rows = list.map(function (a) {
      var pc = a.recipients ? Math.round(a.read_count / a.recipients * 100) : 0, m = String(a.message || '');
      return '<tr><td style="white-space:nowrap">📅 ' + esc(String(a.created_at || '').slice(0, 16)) + '</td><td><b style="color:var(--soil)">' + esc(a.title) + '</b><div style="font-size:12.5px;color:var(--muted)">' + esc(m.length > 140 ? m.slice(0, 140) + '…' : m) + '</div></td>' +
        '<td><b>' + nfmt(a.recipients) + ' user' + (a.recipients === 1 ? '' : 's') + '</b></td><td>' + nfmt(a.read_count) + ' of ' + nfmt(a.recipients) + ' <span style="color:var(--muted)">(' + pc + '%)</span><div class="ad-read"><div class="ad-bar"><i style="width:' + pc + '%;background:#3fae82"></i></div><em>' + pc + '% Read</em></div></td></tr>';
    }).join('') || '<tr><td colspan="4" style="text-align:center;color:var(--muted);padding:20px">No announcements sent yet.</td></tr>';
    var b = box(card, 'adAnnBox');
    b.innerHTML = '<div class="ad-st3"><div class="ad-sbox"><span style="font-size:22px">👥</span><small>Total Delivered</small><b>' + nfmt(deliv) + ' Users</b></div>' +
      '<div class="ad-sbox"><div class="ad-ringbox" style="width:58px;height:58px;flex-basis:58px;margin:0">' + ring(rate, '#2f9e63', 58, 11) + '<div class="c"><b style="font-size:12px">' + rate + '%</b></div></div><small>Overall Read Rate</small><b>' + rate + '%</b></div>' +
      '<div class="ad-sbox"><span style="font-size:22px">📢</span><small>Broadcasts</small><b>' + list.length + '</b></div>' +
      '<div class="ad-sbox ad-eng"><small style="font-weight:600;color:var(--soil)">Engagement Over Time</small>' + eng + '</div></div>' +
      '<div style="overflow-x:auto;margin-top:12px"><table class="ad-table"><thead><tr><th>Sent</th><th>Announcement</th><th>Delivered to</th><th>Read</th></tr></thead><tbody>' + rows + '</tbody></table></div>';
  }
  function exportAnn() {
    if (!lastAnn || !(lastAnn.announcements || []).length) { if (window.showToast) showToast('⚠️ No announcements to export.'); return; }
    var q = function (v) { return '"' + String(v == null ? '' : v).replace(/"/g, '""') + '"'; };
    var csv = ['Sent,Title,Message,Delivered,Read,Read %'].concat(lastAnn.announcements.map(function (a) {
      return [q(a.created_at), q(a.title), q(a.message), a.recipients, a.read_count, a.recipients ? Math.round(a.read_count / a.recipients * 100) : 0].join(',');
    })).join('\r\n');
    var url = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' })), a = document.createElement('a');
    a.href = url; a.download = 'announcements-' + new Date().toISOString().slice(0, 10) + '.csv'; document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
  }

  /* ================= admin tools: disputes, unfinished transactions, verify phone, report a problem ================= */
  var ADH = { 'X-Requested-With': 'InterconnectAdmin' };
  function post(url, fields) {
    var fd = new FormData(); Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); });
    return window.fetch(url, { method: 'POST', body: fd, headers: ADH, credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }
  function toast(m) { if (window.showToast) showToast(m); }
  function ask(title, body, okText, cb) {
    var o = document.createElement('div'); o.className = 'ad-ov';
    o.innerHTML = '<div class="ad-md"><h3>' + title + '</h3>' + body + '<div class="ad-ma"><button type="button" class="btn btn-ghost btn-sm" data-x>Cancel</button><button type="button" class="btn btn-primary btn-sm" data-ok>' + okText + '</button></div></div>';
    document.body.appendChild(o);
    o.querySelector('[data-x]').onclick = function () { o.remove(); };
    o.querySelector('[data-ok]').onclick = function () { var btn = this; btn.disabled = true; Promise.resolve(cb(o)).then(function (done) { if (done) o.remove(); else btn.disabled = false; }); };
    var f = o.querySelector('input,textarea,select'); if (f) f.focus();
  }
  var st3 = document.createElement('style');
  st3.textContent = '.ad-ov{position:fixed;inset:0;background:rgba(30,20,10,.5);z-index:9999;display:flex;align-items:center;justify-content:center;padding:16px}.ad-md{background:#fff;border-radius:16px;padding:20px;max-width:440px;width:100%}.ad-md h3{font-family:"Playfair Display",serif;margin-bottom:10px;color:var(--soil)}.ad-md label{display:block;font-size:12.5px;color:var(--muted);margin:8px 0 3px}.ad-md .form-control{width:100%}.ad-ma{display:flex;justify-content:flex-end;gap:8px;margin-top:14px}' +
    '.ad-dl{margin-top:12px;border-top:1px solid rgba(44,26,14,.08)}.ad-di{padding:9px 0;border-bottom:1px solid rgba(44,26,14,.06);font-size:12.5px}.ad-di b{color:var(--soil)}.ad-di p{color:var(--muted);margin:2px 0 6px}.ad-st{font-size:11px;padding:2px 8px;border-radius:12px;font-weight:600}.ad-st.o{background:#fff0d6;color:#9a5a05}.ad-st.r{background:#dff3e8;color:#25704a}.ad-st.d{background:#eee;color:#666}';
  document.head.appendChild(st3);


  /* ---------- Dispute Center: investigate, talk to both sides, record notes, decide ---------- */
  function openDispute(id) {
    window.fetch('api/disputes.php?action=detail&id=' + id, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (!d.success) { toast('⚠️ ' + d.message); return; }
      var x = d.dispute, o = d.order || {}, live = x.status === 'Open' || x.status === 'Investigating';
      var ov = document.createElement('div'); ov.className = 'ad-ov'; var refo = '#ORD-' + String(x.order_id).padStart(5, '0');
      var log = (d.log || []).map(function (l) { var ic = { note: '🔒 Private note', message: '💬 Message', status: '🔎 Status', decision: '⚖️ Decision' }[l.kind] || l.kind; return '<div class="ad-di"><b>' + ic + '</b> <span style="color:var(--muted)">· ' + esc(l.actor || '') + ' · ' + esc(String(l.created_at).slice(0, 16)) + '</span><p style="margin:2px 0 0">' + esc(l.body) + '</p></div>'; }).join('') || '<div style="color:var(--muted);font-size:12.5px">No activity yet.</div>';
      ov.innerHTML = '<div class="ad-md" style="max-width:640px;max-height:90vh;overflow:auto"><h3>Dispute #' + x.id + ' · ' + esc(x.subject) + ' <span class="ad-st ' + (live ? 'o' : x.status === 'Resolved' ? 'r' : 'd') + '">' + esc(x.status) + '</span></h3>' +
        '<div class="ad-dl" style="margin-top:0"><div class="ad-di"><b>Complaint</b> <span style="color:var(--muted)">· ' + esc(x.raised_name || '') + ' (' + esc(x.raised_role || '') + ') ' + esc(x.raised_phone || '') + '</span><p>' + esc(x.details) + '</p></div>' +
        '<div class="ad-di"><b>Other party</b> · ' + esc(x.against_name || '—') + ' (' + esc(x.against_role || '') + ') ' + esc(x.against_phone || '') + '</div>' +
        '<div class="ad-di"><b>Reported transaction ' + refo + '</b><p>' + esc(o.product_name || '-') + ' · ' + Number(o.quantity || 0) + ' ' + esc(o.unit || '') + ' · ' + etb(o.total_price) + '<br>Buyer: ' + esc(o.buyer || '-') + ' · Seller: ' + esc(o.seller || '-') + ' · Carrier: ' + esc(o.carrier || '-') + '<br>Order: ' + esc(o.status || '-') + ' · Payment: ' + esc(o.payment_status || '-') + ' · Created ' + esc(String(o.created_at || '').slice(0, 10)) + ' · Delivery ' + esc(o.delivery_date || '-') + '</p>' + ((d.other || []).length ? '<small>Other disputes on this order: ' + d.other.map(function (z) { return '#' + z.id + ' (' + esc(z.status) + ')'; }).join(', ') + '</small>' : '') + '</div>' +
        '<h4 style="margin:10px 0 4px;font-size:13px">History</h4>' + log + '</div>' +
        (live ? '<div style="margin-top:10px"><label style="font-size:12.5px;color:var(--muted)">Write here, then choose what to do</label><textarea class="form-control" id="adDt" rows="3" maxlength="1000" style="width:100%"></textarea>' +
          '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px"><button type="button" class="btn btn-outline btn-sm" data-a="investigate">🔎 Start investigation</button><select class="form-control" id="adTo" style="width:auto;padding:4px 8px;font-size:12.5px"><option value="both">Both parties</option><option value="raiser">Complainant only</option><option value="other">Other party only</option></select><button type="button" class="btn btn-outline btn-sm" data-a="message">💬 Send message</button><button type="button" class="btn btn-ghost btn-sm" data-a="note">🔒 Save private note</button></div>' +
          '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:10px;border-top:1px solid rgba(44,26,14,.08);padding-top:10px"><span style="font-size:12.5px;color:var(--muted);align-self:center">Record decision:</span><button type="button" class="btn btn-primary btn-sm" data-a="resolve">✅ Resolve</button><button type="button" class="btn btn-outline btn-sm" data-a="dismiss">✖ Close (dismiss)</button></div></div>' : '<p style="margin-top:10px"><i>Decision: ' + esc(x.resolution || '') + '</i></p>') +
        '<div class="ad-ma"><button type="button" class="btn btn-ghost btn-sm" data-x>Close window</button></div></div>';
      document.body.appendChild(ov); ov.querySelector('[data-x]').onclick = function () { ov.remove(); };
      Array.prototype.forEach.call(ov.querySelectorAll('[data-a]'), function (b) {
        b.onclick = function () {
          var a = b.getAttribute('data-a'), text = ov.querySelector('#adDt').value, f = { id: x.id, text: text, to: ov.querySelector('#adTo').value };
          var url = 'api/disputes.php';
          if (a === 'resolve' || a === 'dismiss') { f.action = 'resolve'; f.outcome = a === 'dismiss' ? 'Dismissed' : 'Resolved'; f.resolution = text; if (!text.trim()) { toast('⚠️ Write the decision in the box first.'); return; } if (!confirm('Record this decision and tell both parties?')) return; }
          else f.action = a;
          b.disabled = true;
          post(url, f).then(function (r) { toast((r.success ? '✅ ' : '⚠️ ') + r.message); b.disabled = false; if (r.success) { ov.remove(); loadDisputes(); if (window.__adAfterDispute) window.__adAfterDispute(); if (a !== 'resolve' && a !== 'dismiss') openDispute(x.id); } });
        };
      });
    });
  }
  window.__adOpenDispute = openDispute; window.__adReloadDisputes = function () { return loadDisputes(); };
  var inLD = false;
  function loadDisputes() {
    return window.fetch('api/disputes.php?action=list', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (!d || !d.success) return;
      var list = d.disputes || [], open = list.filter(function (x) { return x.status === 'Open' || x.status === 'Investigating'; }).length;
      if (lastStats) { lastStats.disputes = { available: true, open: open, total: list.length }; inLD = true; try { renderStats(lastStats); } finally { inLD = false; } }
      var box = $('adDispBox'); if (!box) return;
      var l = $('adDispList'); if (!l) { l = document.createElement('div'); l.id = 'adDispList'; l.className = 'ad-dl'; box.appendChild(l); }
      l.innerHTML = list.slice(0, 15).map(function (x) {
        var cls = (x.status === 'Open' || x.status === 'Investigating') ? 'o' : x.status === 'Resolved' ? 'r' : 'd';
        return '<div class="ad-di"><div style="display:flex;justify-content:space-between;gap:8px"><b>' + esc(x.subject) + '</b><span class="ad-st ' + cls + '">' + esc(x.status) + '</span></div>' +
          '<div style="color:var(--muted)">#ORD-' + String(x.order_id).padStart(5, '0') + ' · ' + esc(x.raised_name || '') + (x.against_name ? ' ⇄ ' + esc(x.against_name) : '') + ' · ' + esc(String(x.created_at).slice(0, 10)) + '</div><p>' + esc(x.details) + '</p>' +
          ((x.status === 'Open' || x.status === 'Investigating') ? '<button type="button" class="btn btn-primary btn-sm" data-dr="' + x.id + '">Manage</button>' : (x.resolution ? '<p><i>Decision: ' + esc(x.resolution) + '</i></p>' : '')) + '</div>';
      }).join('') || '';
      Array.prototype.forEach.call(l.querySelectorAll('[data-dr]'), function (b) { b.onclick = function () { openDispute(b.getAttribute('data-dr')); }; });
    }).catch(function () {});
  }

  function loadTx() {
    var pg = $('page-admin'); if (!pg) return;
    var card = $('adTxCard');
    if (!card) {
      card = document.createElement('div'); card.id = 'adTxCard'; card.className = 'card'; card.style.marginBottom = '16px';
      card.innerHTML = '<div class="card-header"><h3>Unfinished Transactions<span class="ad-pill" id="adTxN"></span></h3></div><div class="ad-body" id="adTxBody"></div>';
      var g = pg.querySelector('.grid-2'); g.parentNode.insertBefore(card, g.nextSibling);
    }
    window.fetch('api/admin_orders.php?action=list', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (!d || !d.success) return;
      var rows = (d.orders || []).map(function (o) {
        var canc = String(o.status).toLowerCase() === 'cancelled', stale = Number(o.age_days) >= 7 && !canc;
        return '<tr><td>#ORD-' + String(o.id).padStart(5, '0') + '</td><td>' + esc(o.product_name || '-') + '<div style="font-size:11.5px;color:var(--muted)">' + esc(o.buyer || '') + ' → ' + esc(o.supplier || '') + '</div></td><td>' + etb(o.total_price) + '</td>' +
          '<td><span class="ad-st ' + (canc ? 'd' : 'o') + '">' + esc(o.status) + '</span>' + (stale ? ' <span title="Older than 7 days" style="font-size:11px;color:#b3541e">⏰ ' + o.age_days + 'd</span>' : '') + '<div style="font-size:11px;color:var(--muted)">Pay: ' + esc(o.payment_status || '-') + '</div></td>' +
          '<td>' + (canc ? '<button type="button" class="btn btn-outline btn-sm" data-del="' + o.id + '">Remove</button>' : '<button type="button" class="btn btn-outline btn-sm" data-can="' + o.id + '">Cancel order</button>') + '</td></tr>';
      }).join('');
      $('adTxN').textContent = (d.orders || []).filter(function (o) { return String(o.status).toLowerCase() !== 'cancelled'; }).length + ' open';
      $('adTxBody').innerHTML = '<div style="overflow-x:auto"><table class="ad-table"><thead><tr><th>Order</th><th>Product</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>' + (rows || '<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:16px">No unfinished transactions 🎉</td></tr>') + '</tbody></table></div>';
      Array.prototype.forEach.call($('adTxBody').querySelectorAll('[data-can]'), function (b) {
        b.onclick = function () { var id = b.getAttribute('data-can'); ask('Cancel order', '<p style="font-size:13px">The stock goes back and the buyer, cooperative and carrier are notified.</p><label>Reason</label><textarea class="form-control" id="adRsn" rows="2" maxlength="200"></textarea>', 'Cancel order', function (o) {
          return post('api/admin_orders.php', { action: 'cancel', order_id: id, reason: o.querySelector('#adRsn').value }).then(function (r) { toast((r.success ? '✅ ' : '⚠️ ') + r.message); if (r.success) loadTx(); return r.success; }); }); };
      });
      Array.prototype.forEach.call($('adTxBody').querySelectorAll('[data-del]'), function (b) {
        b.onclick = function () { if (!confirm('Permanently remove this cancelled order?')) return; post('api/admin_orders.php', { action: 'delete', order_id: b.getAttribute('data-del') }).then(function (r) { toast((r.success ? '✅ ' : '⚠️ ') + r.message); if (r.success) loadTx(); }); };
      });
    }).catch(function () {});
  }

  /* Users page: the Re-verify / Send link button opens a chooser (email or phone) */
  new MutationObserver(function () {
    Array.prototype.forEach.call(document.querySelectorAll('.admin-actions button[onclick^="adminRequestVerification("]'), function (b) {
      if (b.__ad) return; b.__ad = 1;
      var id = (b.getAttribute('onclick').match(/\d+/) || [])[0];
      b.removeAttribute('onclick'); b.textContent = '🔁 Re-verify';
      b.onclick = function () {
        ask('Re-verify account', '<p style="font-size:13px;margin-bottom:8px">What should be verified?</p>' +
          '<label><input type="radio" name="adRv" value="email" checked> 📧 Email — send a new verification link</label>' +
          '<label><input type="radio" name="adRv" value="phone_reset"> 📱 Phone — ask the user to verify the number again</label>' +
          '<label><input type="radio" name="adRv" value="phone_ok"> ✅ Phone — mark the number as verified (admin check)</label>', 'Continue', function (o) {
          var v = o.querySelector('input[name=adRv]:checked').value;
          if (v === 'email') { if (window.adminRequestVerification) adminRequestVerification(Number(id)); return Promise.resolve(true); }
          return post('api/admin_update_user.php', { action: v === 'phone_ok' ? 'verify_phone' : 'reset_phone', user_id: id }).then(function (r) { toast((r.success ? '✅ ' : '⚠️ ') + r.message); return r.success; });
        });
      };
    });
  }).observe(document.body, { childList: true, subtree: true });

  /* Admin: delete from Logistics and Orders pages, delete products */
  function adminDelOrder(id) {
    ask('Remove order #ORD-' + String(id).padStart(5, '0'), '<p style="font-size:13px">The order is cancelled (stock goes back, everyone is notified) and then removed. Delivered orders cannot be removed.</p><label>Reason</label><textarea class="form-control" id="adRsn" rows="2" maxlength="200"></textarea>', 'Remove', function (o) {
      var reason = o.querySelector('#adRsn').value;
      return post('api/admin_orders.php', { action: 'cancel', order_id: id, reason: reason }).then(function (r) {
        if (!r.success && !/Already cancelled/.test(r.message)) { toast('⚠️ ' + r.message); return false; }
        return post('api/admin_orders.php', { action: 'delete', order_id: id }).then(function (r2) {
          toast((r2.success ? '✅ ' : '⚠️ ') + r2.message);
          if (r2.success) { if (window.loadOrders) loadOrders(); if (window.loadLogistics) loadLogistics(); if (window.loadPayments) loadPayments(); }
          return r2.success;
        });
      });
    });
  }
  window.__adAsk = ask; window.__adPost = post; window.__adDelOrder = adminDelOrder;
  function isAdminNow() { return (typeof currentRole !== 'undefined') && currentRole === 'System Admin'; }
  function addDel() {
    if (!isAdminNow()) return;
    Array.prototype.forEach.call(document.querySelectorAll('#ordersTableBody tr, #logisticsTableBody tr'), function (tr) {
      if (tr.querySelector('.ad-rm')) return;
      var m = tr.textContent.match(/(?:ORD|SHP)-(\d{5})/); var host = tr.querySelector('button.btn'); if (!m || !host) return;
      var id = Number(m[1]), b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-outline btn-sm ad-rm'; b.textContent = '🗑 Remove'; b.onclick = function () { adminDelOrder(id); };
      host.parentNode.appendChild(document.createTextNode(' ')); host.parentNode.appendChild(b);
    });
    Array.prototype.forEach.call(document.querySelectorAll('#productsContainer .product-card'), function (c) {
      if (c.querySelector('.ad-pd')) return;
      var id = c.getAttribute('data-product-id'), info = c.querySelector('.product-info'); if (!id || !info) return;
      var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-outline btn-sm ad-pd'; b.style.marginTop = '6px'; b.textContent = '🗑 Delete (quality)';
      b.onclick = function () { ask('Delete product', '<p style="font-size:13px">Only the cooperative can edit a product; the admin can remove one that fails quality rules. The owner is notified.</p><label>Reason</label><textarea class="form-control" id="adRsn" rows="2" maxlength="200"></textarea>', 'Delete', function (o) {
        return post('api/admin_delete_product.php', { product_id: id, reason: o.querySelector('#adRsn').value }).then(function (r) { toast((r.success ? '✅ ' : '⚠️ ') + r.message); if (r.success) { c.remove(); if (window.loadProducts) loadProducts(); } return r.success; }); }); };
      info.appendChild(b);
    });
  }
  new MutationObserver(addDel).observe(document.body, { childList: true, subtree: true });

  /* Everyone else: "Report a problem" on their orders */
  function reportBtns() {
    var role = (typeof currentRole !== 'undefined') ? currentRole : '';
    if (role === 'System Admin') return;
    Array.prototype.forEach.call(document.querySelectorAll('#ordersTableBody tr'), function (tr) {
      if (tr.querySelector('.ad-rep')) return;
      var idEl = tr.querySelector('.order-id'), cell = tr.querySelector('button.btn'); if (!idEl || !cell) return;
      var id = Number(idEl.textContent.replace(/\D/g, ''));
      var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-ghost btn-sm ad-rep'; b.textContent = '⚠ Report'; b.title = 'Report a problem with this order to the System Admin';
      b.onclick = function () { ask('Report a problem', '<label>Title</label><input class="form-control" id="adSub" maxlength="120" placeholder="e.g. Goods not as described"><label>What happened?</label><textarea class="form-control" id="adDet" rows="4" maxlength="1500"></textarea>', 'Send to admin', function (o) {
        return post('api/disputes.php', { action: 'create', order_id: id, subject: o.querySelector('#adSub').value, details: o.querySelector('#adDet').value }).then(function (r) { toast((r.success ? '✅ ' : '⚠️ ') + r.message); return r.success; }); }); };
      cell.parentNode.appendChild(document.createTextNode(' ')); cell.parentNode.appendChild(b);
    });
  }
  new MutationObserver(reportBtns).observe(document.body, { childList: true, subtree: true });

  var _rs = renderStats;
  renderStats = function (d) { _rs(d); if (inLD) return; loadDisputes(); loadTx(); };
  
  /* ---------------- hook the existing API calls ---------------- */
  var f = window.fetch;
  window.fetch = function (url) {
    var p = f.apply(this, arguments);
    try {
      if (typeof url === 'string' && url.indexOf('api/admin_stats.php') >= 0) p.then(function (r) { return r.clone().json(); }).then(function (d) { if (d && d.success) renderStats(d); }).catch(function () {});
      else if (typeof url === 'string' && url.indexOf('api/admin_announcements.php') >= 0) p.then(function (r) { return r.clone().json(); }).then(function (d) { if (d && d.success) renderAnn(d); }).catch(function () {});
    } catch (e) {}
    return p;
  };

  /* keep the numbers fresh while the Admin Panel is open */
  setInterval(function () {
    var pg = $('page-admin');
    if (pg && pg.classList.contains('active') && !document.hidden) {
      if (window.loadAdminOverview) loadAdminOverview();
      if (window.loadAnnouncementHistory) loadAnnouncementHistory();
    }
  }, 30000);
})();
