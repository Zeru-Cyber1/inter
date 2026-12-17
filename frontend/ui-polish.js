/* Interconnect - UI polish for every role:
   1) password eye hides the password again after a few seconds
   2) compact sizes / smaller gaps everywhere (Logistics tables included)
   3) Order Status Overview (donut + bars) and the Reviews page cards (Orders Ready for Review, Recent Reviews) */
(function () {
  if (window.__uiLoaded) return; window.__uiLoaded = true;

  /* ---------- 1. password auto-hide ---------- */
  // Any password box that is showing its text is switched back after SHOW_MS (checked every 500 ms).
  var SHOW_MS = 3000;
  function hidePw(i) { var b = i.parentNode && i.parentNode.querySelector('.pw-toggle'); delete i.__shownAt; if (b) b.click(); else i.type = 'password'; }
  setInterval(function () {
    document.querySelectorAll('input[data-pw-toggle]').forEach(function (i) {
      if (i.type === 'text') { if (!i.__shownAt) i.__shownAt = Date.now(); else if (Date.now() - i.__shownAt >= SHOW_MS) hidePw(i); }
      else delete i.__shownAt;
    });
  }, 500);
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) document.querySelectorAll('input[data-pw-toggle]').forEach(function (i) { if (i.type === 'text') hidePw(i); });
  });
  window.addEventListener('blur', function () {
    document.querySelectorAll('input[data-pw-toggle]').forEach(function (i) { if (i.type === 'text') hidePw(i); });
  });

  /* ---------- 2. compact sizes ---------- */
  var st = document.createElement('style');
  st.textContent = `
  :root { --gap:8px; --gap-y:10px; }
  .page-content { padding-top:16px !important; padding-bottom:18px !important; }
  .section-head { margin-bottom:10px !important; }
  .section-head h2 { font-size:22px !important; }
  .section-head p { font-size:12.5px !important; margin-top:2px !important; }
  .stat-card, .logistics-stat-card { padding:10px 14px !important; }
  .stat-icon { font-size:18px !important; margin-bottom:4px !important; }
  .stat-val { font-size:24px !important; }
  .stat-label { font-size:11.5px !important; margin-top:2px !important; }
  .card-header { padding:11px 16px !important; }
  .card-header h3 { font-size:14px !important; }
  .card-body { padding:12px 16px !important; }
  .order-filter-panel { padding:10px 14px !important; }
  .form-group { margin-bottom:10px; }
  @media (min-width:1181px) {
    thead th { padding:8px 12px !important; }
    tbody td { padding:8px 12px !important; font-size:13px !important; }
  }
  .order-action-group, .lg-actions .row { gap:4px !important; }
  .lg-actions { gap:4px !important; }
  .lg-actions .row { flex-direction:column; align-items:flex-start; }
  .btn-sm { padding:5px 10px !important; font-size:12px !important; }
  .order-empty { padding:28px 16px !important; }
  .pf-bank { padding:7px 10px !important; margin-top:4px !important; }
  .pf-btns { margin-top:3px !important; }

  /* Order Status Overview */
  .os-wrap { display:flex; gap:28px; align-items:center; justify-content:center; flex-wrap:wrap; }
  .os-donut { position:relative; width:150px; height:150px; flex:0 0 150px; margin:0 auto; }
  .os-donut svg { width:100%; height:100%; transform:rotate(-90deg); }
  .os-center { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; }
  .os-center b { font-family:'Playfair Display',serif; font-size:30px; line-height:1; color:var(--soil); }
  .os-center span { font-size:11.5px; color:var(--muted); margin-top:3px; }
  .os-list { flex:1 1 220px; min-width:200px; max-width:460px; }
  .os-row { padding:7px 0; border-bottom:1px solid rgba(44,26,14,.07); }
  .os-row:last-child { border-bottom:0; }
  .os-top { display:flex; align-items:center; gap:8px; font-size:13px; color:var(--soil); }
  .os-dot { width:9px; height:9px; border-radius:50%; flex:0 0 9px; }
  .os-top .nm { flex:1; font-weight:500; }
  .os-top .n { font-weight:600; }
  .os-pill { font-size:11px; font-weight:700; padding:2px 8px; border-radius:20px; min-width:42px; text-align:center; }
  .os-bar { height:5px; background:#ece8e1; border-radius:5px; margin-top:6px; overflow:hidden; }
  .os-bar i { display:block; height:100%; border-radius:5px; }

  /* Reviews */
  .rv-pill { font-family:'DM Sans',sans-serif; font-size:11.5px; font-weight:600; background:rgba(44,26,14,.07); color:var(--bark); padding:3px 10px; border-radius:20px; margin-left:8px; white-space:nowrap; }
  .rv-empty { text-align:center; padding:8px 8px 4px; }
  .rv-ring { width:112px; height:112px; margin:0 auto 6px; position:relative; }
  .rv-ring svg { width:100%; height:100%; transform:rotate(-90deg); }
  .rv-ring .star { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; font-size:40px; }
  .rv-empty h4 { font-family:'Playfair Display',serif; font-size:17px; color:var(--soil); margin:4px 0 2px; }
  .rv-empty p { font-size:12.5px; color:var(--muted); }
  .rv-track { height:6px; background:#ece8e1; border-radius:6px; margin:12px auto 6px; max-width:300px; overflow:hidden; }
  .rv-track i { display:block; height:100%; background:#5aa66b; border-radius:6px; }
  .rv-sub { font-size:11.5px; color:var(--muted); }
  .rv-dist { margin-bottom:8px; }
  .rv-dist .r { display:flex; align-items:center; gap:8px; font-size:12px; color:var(--soil); padding:2px 0; }
  .rv-dist .r b { width:26px; font-weight:600; }
  .rv-dist .t { flex:1; height:7px; background:#ece8e1; border-radius:7px; overflow:hidden; }
  .rv-dist .t i { display:block; height:100%; background:#d4a02a; border-radius:7px; }
  .rv-item { display:flex; gap:10px; padding:10px 0; border-top:1px solid rgba(44,26,14,.08); }
  .rv-av { width:34px; height:34px; flex:0 0 34px; border-radius:50%; background:#efe6d6; color:var(--bark); font-weight:700; display:flex; align-items:center; justify-content:center; font-size:14px; }
  .rv-main { flex:1; min-width:0; }
  .rv-head { display:flex; justify-content:space-between; gap:8px; align-items:flex-start; }
  .rv-head strong { font-size:14px; color:var(--soil); }
  .rv-meta { font-size:11.5px; color:var(--muted); margin-top:1px; }
  .rv-text { font-size:13px; line-height:1.5; margin:6px 0 6px; color:var(--soil); word-wrap:break-word; }
  .rv-ver { display:inline-block; font-size:11px; background:#f1ebdf; color:var(--bark); border-radius:20px; padding:2px 9px; }
  .rv-stars { white-space:nowrap; letter-spacing:1px; }
  .rv-el { display:flex; justify-content:space-between; gap:10px; align-items:center; padding:9px 0; border-top:1px solid rgba(44,26,14,.08); }
  .rv-el:first-child { border-top:0; }
  .rv-el .m { font-size:11.5px; color:var(--muted); margin-top:2px; }
  `;
  document.head.appendChild(st);

  function esc(v) { return window.escapeHtml ? escapeHtml(v) : String(v == null ? '' : v); }

  /* ---------- 3a. Order Status Overview ---------- */
  var COLORS = { delivered: '#1db37a', confirmed: '#2b7fb8', 'in transit': '#17a2b8', pending: '#e0a21c', cancelled: '#f59e0b', rejected: '#ef4444' };
  var PILL = { delivered: ['#d9f3e7', '#17724e'], confirmed: ['#dcecf7', '#1d5c88'], 'in transit': ['#d6eef2', '#0f6f7f'], pending: ['#fbefcf', '#8a6208'], cancelled: ['#fdeacd', '#9a5a05'], rejected: ['#fde0e0', '#a12626'] };
  function colorOf(s) { return COLORS[String(s || '').toLowerCase()] || '#8b8b8b'; }
  function paintStatus(data) {
    var el = document.getElementById('analyticsStatusList'); if (!el) return;
    var sc = el.closest('.card'); if (sc) sc.style.gridColumn = '1 / -1';
    var list = Array.isArray(data && data.statuses) ? data.statuses : [];
    if (!list.length) return;
    var total = list.reduce(function (a, r) { return a + Number(r.total || 0); }, 0) || 1;
    var R = 54, C = 2 * Math.PI * R, off = 0;
    var arcs = list.map(function (r) {
      var len = Number(r.total || 0) / total * C;
      var c = '<circle cx="70" cy="70" r="' + R + '" fill="none" stroke="' + colorOf(r.status) + '" stroke-width="18" stroke-dasharray="' + Math.max(0, len - 1.5) + ' ' + (C - Math.max(0, len - 1.5)) + '" stroke-dashoffset="' + (-off) + '"/>';
      off += len; return c;
    }).join('');
    var rows = list.map(function (r) {
      var n = Number(r.total || 0), pct = Math.round(n / total * 100), k = String(r.status || '').toLowerCase(), pc = PILL[k] || ['#eee', '#555'];
      return '<div class="os-row"><div class="os-top"><span class="os-dot" style="background:' + colorOf(r.status) + '"></span><span class="nm">' + esc(r.status || 'Unknown') + '</span><span class="n">' + n + '</span>' +
        '<span class="os-pill" style="background:' + pc[0] + ';color:' + pc[1] + '">' + pct + '%</span></div><div class="os-bar"><i style="width:' + pct + '%;background:' + colorOf(r.status) + '"></i></div></div>';
    }).join('');
    el.innerHTML = '<div class="os-wrap"><div class="os-donut"><svg viewBox="0 0 140 140"><circle cx="70" cy="70" r="' + R + '" fill="none" stroke="#ece8e1" stroke-width="18"/>' + arcs + '</svg>' +
      '<div class="os-center"><b>' + total + '</b><span>Total Orders</span></div></div><div class="os-list">' + rows + '</div></div>';
  }
  var origAn = window.renderAnalytics;
  if (origAn) window.renderAnalytics = function (data) { origAn.apply(this, arguments); try { paintStatus(data); } catch (e) { console.error(e); } };

  /* ---------- 3b. Reviews page ---------- */
  function stars(n) { n = Math.max(0, Math.min(5, Math.round(Number(n || 0)))); var s = ''; for (var i = 0; i < 5; i++) s += '<span style="color:' + (i < n ? '#d4a02a' : '#d9d0c4') + '">★</span>'; return '<span class="rv-stars">' + s + '</span>'; }
  function setPill(cardSel, text) {
    var h = document.querySelector(cardSel + ' .card-header h3'); if (!h) return;
    var p = h.parentNode.querySelector('.rv-pill'); if (!p) { p = document.createElement('span'); p.className = 'rv-pill'; h.appendChild(p); }
    p.textContent = text;
  }
  function reviewsNow() { try { return reviewData.reviews || []; } catch (e) { return []; } }
  var origEl = window.renderEligibleReviews;
  if (origEl) window.renderEligibleReviews = function (eligible) {
    var el = document.getElementById('reviewEligibleList'); if (!el) return;
    eligible = eligible || [];
    setPill('#reviewEligibleCard', eligible.length + ' Pending');
    if (!eligible.length) {
      var done = reviewsNow().length, pct = done ? 100 : 100, C = 2 * Math.PI * 50;
      el.innerHTML = '<div class="rv-empty"><div class="rv-ring"><svg viewBox="0 0 120 120"><circle cx="60" cy="60" r="50" fill="none" stroke="#ece8e1" stroke-width="9"/>' +
        '<circle cx="60" cy="60" r="50" fill="none" stroke="#5aa66b" stroke-width="9" stroke-linecap="round" stroke-dasharray="' + (C * 0.7) + ' ' + C + '"/></svg><div class="star">⭐</div></div>' +
        '<h4>All Caught Up!</h4><p>No delivered orders are waiting for a review.</p><div class="rv-track"><i style="width:' + pct + '%"></i></div><div class="rv-sub">0 orders pending • 100% reviewed</div></div>';
      return;
    }
    var rev = reviewsNow().length, tot = rev + eligible.length;
    el.innerHTML = eligible.map(function (o) {
      var id = Number(o.id || 0), unit = esc(window.productUnitLabel ? productUnitLabel(o.unit || 'kg') : (o.unit || 'kg'));
      return '<div class="rv-el"><div><strong>' + esc(o.product_name || '-') + '</strong><div class="m">#ORD-' + String(id).padStart(5, '0') + ' · ' + Number(o.quantity || 0).toLocaleString() + ' ' + unit + ' · ' + esc(o.supplier_name || 'Cooperative') + '</div></div>' +
        '<button class="btn btn-primary btn-sm" type="button" onclick="openReviewForm(' + id + ')">⭐ Review</button></div>';
    }).join('') + '<div class="rv-track" style="max-width:none"><i style="width:' + Math.round(rev / tot * 100) + '%"></i></div><div class="rv-sub" style="text-align:center">' + eligible.length + ' order' + (eligible.length > 1 ? 's' : '') + ' pending • ' + Math.round(rev / tot * 100) + '% reviewed</div>';
  };
  var origRl = window.renderReviewList;
  if (origRl) window.renderReviewList = function (reviews) {
    var el = document.getElementById('reviewList'); if (!el) return;
    reviews = reviews || [];
    var rated = reviews.filter(function (r) { return Number(r.rating) > 0; });
    var avg = rated.length ? rated.reduce(function (a, r) { return a + Number(r.rating); }, 0) / rated.length : 0;
    setPill('#reviewList'.replace('#reviewList', '.card:has(#reviewList)'), '★ Average: ' + avg.toFixed(1));
    if (!reviews.length) { el.innerHTML = '<div class="rv-empty"><p style="padding:24px 0">No reviews yet.</p></div>'; return; }
    var dist = [5, 4, 3, 2, 1].map(function (k) {
      var c = rated.filter(function (r) { return Math.round(Number(r.rating)) === k; }).length;
      return '<div class="r"><b>' + k + ' ★</b><div class="t"><i style="width:' + (rated.length ? Math.round(c / rated.length * 100) : 0) + '%"></i></div></div>';
    }).join('');
    el.innerHTML = '<div class="rv-dist">' + dist + '</div>' + reviews.slice(0, 12).map(function (r) {
      var nm = String(r.product_name || '-'), who = r.reviewer_name || 'Buyer';
      return '<div class="rv-item"><div class="rv-av">' + esc(nm.charAt(0).toUpperCase()) + '</div><div class="rv-main"><div class="rv-head"><strong>' + esc(nm) + '</strong>' + stars(r.rating) + '</div>' +
        '<div class="rv-meta">' + esc(who) + ' • ' + esc(r.created_at || '') + '</div><div class="rv-text">' + esc(r.review_text || 'No written comment.') + '</div><span class="rv-ver">Verified Purchase</span></div></div>';
    }).join('');
  };

  /* ---------- 3c. Top Products chart (revenue bars + quantity line) ---------- */
  var BAR = [['#2fd0aa', '#139b86'], ['#62b2e6', '#2f78bf'], ['#f6bd5b', '#e08e33'], ['#f0866f', '#a45ad4'], ['#8c9bb0', '#5e6e82']];
  function nf(n) { return Number(n || 0).toLocaleString(undefined, { maximumFractionDigits: 0 }); }
  function niceMax(v) { if (v <= 0) return 10; var p = Math.pow(10, Math.floor(Math.log10(v))), f = v / p; return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 2.5 ? 2.5 : f <= 5 ? 5 : 10) * p; }
  function smooth(pts, lo, hi) {
    var cl = function (y) { return lo == null ? y : Math.min(hi, Math.max(lo, y)); };
    if (pts.length < 2) return '';
    var d = 'M' + pts[0][0] + ',' + pts[0][1];
    for (var i = 0; i < pts.length - 1; i++) {
      var p0 = pts[i - 1] || pts[i], p1 = pts[i], p2 = pts[i + 1], p3 = pts[i + 2] || p2;
      d += ' C' + (p1[0] + (p2[0] - p0[0]) / 6) + ',' + cl(p1[1] + (p2[1] - p0[1]) / 6) + ' ' + (p2[0] - (p3[0] - p1[0]) / 6) + ',' + cl(p2[1] - (p3[1] - p1[1]) / 6) + ' ' + p2[0] + ',' + p2[1];
    }
    return d;
  }
  function paintTop(data) {
    var body = document.getElementById('analyticsProductsBody'); if (!body) return;
    var card = body.closest('.card'), cb = card.querySelector('.card-body'); card.style.gridColumn = '1 / -1';
    var list = (Array.isArray(data && data.top_products) ? data.top_products : []).slice(0, 5);
    var host = document.getElementById('tpChart');
    if (!host) { host = document.createElement('div'); host.id = 'tpChart'; cb.appendChild(host); var t = cb.querySelector('table'); if (t) t.style.display = 'none'; cb.style.padding = '10px 14px'; }
    var totalRev = list.reduce(function (a, p) { return a + Number(p.revenue || 0); }, 0);
    var sub = card.querySelector('.tp-sub');
    if (!sub) { sub = document.createElement('span'); sub.className = 'tp-sub'; card.querySelector('.card-header').appendChild(sub); }
    sub.textContent = list.length ? 'Top ' + list.length + ' • Total: ETB ' + totalRev.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '';
    if (!list.length) { host.innerHTML = '<div style="text-align:center;color:var(--muted);padding:30px 10px;font-size:13px">No delivered product sales yet. The chart fills in when orders are delivered.</div>'; return; }
    var W = 640, H = 300, ml = 62, mr = 46, mt = 44, mb = 34, pw = W - ml - mr, ph = H - mt - mb;
    var maxR = niceMax(Math.max.apply(null, list.map(function (p) { return Number(p.revenue || 0); })));
    var maxQ = niceMax(Math.max.apply(null, list.map(function (p) { return Number(p.qty || 0); })));
    var slot = pw / list.length, bw = Math.min(70, slot * 0.52), g = '';
    var defs = '<defs>' + list.map(function (_, i) { var c = BAR[i % 5]; return '<linearGradient id="tpg' + i + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' + c[0] + '"/><stop offset="1" stop-color="' + c[1] + '"/></linearGradient>'; }).join('') +
      '<linearGradient id="tparea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7a90ad" stop-opacity=".28"/><stop offset="1" stop-color="#7a90ad" stop-opacity="0"/></linearGradient></defs>';
    for (var k = 0; k <= 4; k++) {
      var y = mt + ph - ph * k / 4;
      g += '<line x1="' + ml + '" x2="' + (W - mr) + '" y1="' + y + '" y2="' + y + '" stroke="#e8e3da" stroke-width="1"/>' +
        '<text x="' + (ml - 8) + '" y="' + (y + 4) + '" text-anchor="end" font-size="10.5" fill="#7a6e63">' + (maxR * k / 4 >= 1000 ? nf(maxR * k / 4) : Math.round(maxR * k / 4)) + '</text>' +
        '<text x="' + (W - mr + 8) + '" y="' + (y + 4) + '" font-size="10.5" fill="#7a6e63">' + Math.round(maxQ * k / 4) + '</text>';
    }
    var pts = [], bars = '', labels = '', xl = '';
    list.forEach(function (p, i) {
      var rev = Number(p.revenue || 0), q = Number(p.qty || 0), cx = ml + slot * (i + .5), h = Math.max(3, ph * rev / maxR), y0 = mt + ph - h, c = BAR[i % 5];
      bars += '<rect x="' + (cx - bw / 2) + '" y="' + y0 + '" width="' + bw + '" height="' + h + '" rx="7" fill="url(#tpg' + i + ')"><title>' + esc(p.product_name || 'Removed product') + ': ETB ' + rev.toLocaleString() + ' (Qty ' + q + ')</title></rect>';
      pts.push([cx, mt + ph - ph * q / maxQ]);
      var txt = 'ETB ' + nf(rev) + ' (Qty: ' + nf(q) + ')', tw = txt.length * 6 + 16, lx = Math.min(Math.max(cx - tw / 2, ml - 4), W - mr + 40 - tw), ly = Math.max(y0 - 26, 4);
      labels += '<rect x="' + lx + '" y="' + ly + '" width="' + tw + '" height="20" rx="6" fill="' + c[1] + '"/><text x="' + (lx + tw / 2) + '" y="' + (ly + 14) + '" text-anchor="middle" font-size="10.5" font-weight="600" fill="#fff">' + txt + '</text>';
      var nm = String(p.product_name || 'Removed product'); if (nm.length > 14) nm = nm.slice(0, 13) + '…';
      xl += '<rect x="' + (cx - 38) + '" y="' + (mt + ph + 12) + '" width="8" height="8" rx="2" fill="' + c[1] + '"/><text x="' + (cx - 26) + '" y="' + (mt + ph + 20) + '" font-size="11" fill="#2c1a0e">' + esc(nm) + '</text>';
    });
    var line = smooth(pts, mt, mt + ph), area = pts.length > 1 ? line + ' L' + pts[pts.length - 1][0] + ',' + (mt + ph) + ' L' + pts[0][0] + ',' + (mt + ph) + ' Z' : '';
    var dots = pts.map(function (p) { return '<circle cx="' + p[0] + '" cy="' + p[1] + '" r="4.5" fill="#fff" stroke="#6f87a5" stroke-width="2"/>'; }).join('');
    var legend = '<g font-size="11" fill="#5b4d40"><rect x="' + (W - 232) + '" y="8" width="10" height="10" rx="3" fill="#2fd0aa"/><text x="' + (W - 217) + '" y="17">Revenue (ETB)</text><circle cx="' + (W - 105) + '" cy="13" r="5" fill="#8c9bb0"/><text x="' + (W - 95) + '" y="17">Quantity Sold</text></g>';
    var cards = list.map(function (p, i) { return '<div class="tp-it"><span class="tp-sq" style="background:' + BAR[i % 5][1] + '"></span><div><b>' + esc(p.product_name || 'Removed product') + '</b><small>ETB ' + Number(p.revenue || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' · Qty ' + nf(p.qty) + '</small></div></div>'; }).join('');
    host.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" style="width:100%;max-width:760px;height:auto;display:block;margin:0 auto" role="img" aria-label="Top products by revenue">' + defs + legend + g +
      '<path d="' + area + '" fill="url(#tparea)"/>' + bars + '<path d="' + line + '" fill="none" stroke="#6f87a5" stroke-width="2.5"/>' + dots + labels + xl + '</svg><div class="tp-legend">' + cards + '</div>';
  }

  /* System summary + reviews (donut, stacked bar, coloured tiles, 5-star distribution) */
  function pctOf(n, t) { return t ? Math.round(n / t * 100) : 0; }
  function paintTiles(data) {
    var x = (data && data.summary) || {};
    var sum = document.getElementById('analyticsSummary');
    if (sum) {
      var tot = Number(x.orders_total || 0), del = Number(x.delivered || 0), can = Number(x.cancelled || 0), oth = Math.max(0, tot - del - can);
      var R = 26, C = 2 * Math.PI * R, segs = [[del, '#3fae6e'], [can, '#e45b5b'], [oth, '#b4b6ba']], off = 0;
      var arcs = tot ? segs.map(function (g) { var l = g[0] / tot * C, e = '<circle cx="32" cy="32" r="' + R + '" fill="none" stroke="' + g[1] + '" stroke-width="9" stroke-dasharray="' + Math.max(0, l) + ' ' + C + '" stroke-dashoffset="' + (-off) + '"/>'; off += l; return e; }).join('') : '';
      var bar = function (h) { return '<div class="sm-bar" style="height:' + h + 'px">' + (tot ? segs.map(function (g) { return '<i style="flex:' + g[0] + ';background:' + g[1] + '"></i>'; }).join('') : '<i style="flex:1;background:#e5e0d6"></i>') + '</div>'; };
      var T = [['📦', 'Total Orders', tot, 'Total orders', '#fdf1e1', '#f0d3a8'], ['🌾', 'Products Listed', x.products, 'Products listed', '#e8f7ee', '#b9e2c8'], ['✅', 'Delivered', del, pctOf(del, tot) + '% of total', '#e8f7ee', '#8fd0a9'], ['❌', 'Cancelled', can, pctOf(can, tot) + '% of total', '#fdecec', '#f0b9b9']];
      sum.innerHTML = '<div class="sm-top"><div class="sm-donut"><svg viewBox="0 0 64 64" width="64" height="64" style="transform:rotate(-90deg)"><circle cx="32" cy="32" r="' + R + '" fill="none" stroke="#e8e3d9" stroke-width="9"/>' + arcs + '</svg></div><div class="sm-tot"><b>' + tot + '</b><small>Total Orders</small></div><span class="sm-arrow">→</span>' +
        '<div class="sm-stack">' + bar(9) + '<div class="sm-leg"><span><i style="background:#3fae6e"></i>' + del + ' Delivered<small>' + pctOf(del, tot) + '%</small></span><span><i style="background:#e45b5b"></i>' + can + ' Cancelled<small>' + pctOf(can, tot) + '%</small></span><span><i style="background:#b4b6ba"></i>' + oth + ' Active/Other<small>' + pctOf(oth, tot) + '%</small></span></div></div></div>' +
        '<div class="an-tiles">' + T.map(function (t, i) { return '<div class="an-tile" style="background:' + t[4] + ';border-color:' + t[5] + '"><span>' + t[0] + '</span><small class="tt">' + t[1] + '</small><b>' + Number(t[2] || 0) + '</b>' + (i === 2 ? '<div class="sm-mini"><i style="width:' + pctOf(del, tot) + '%"></i></div>' : '') + '<small>' + t[3] + '</small></div>'; }).join('') + '</div>' +
        '<div class="sm-dist"><b>Status Distribution</b>' + bar(8) + '<div class="sm-dl"><span>Delivered: <b>' + del + '</b></span><span>Cancelled: <b>' + can + '</b></span><span>Other: <b>' + oth + '</b></span></div></div>';
      var h = sum.closest('.card').querySelector('.card-header'); if (!h.querySelector('.an-pill')) { var p = document.createElement('span'); p.className = 'an-pill'; p.textContent = 'Performance Overview'; h.appendChild(p); }
    }
    var rv = document.getElementById('anReviewRating');
    if (rv) {
      var box = rv.closest('.card-body'), avg = Number(x.avg_rating || 0), cnt = Number(x.review_count || 0), dist = x.rating_dist || {};
      var dsum = [1, 2, 3, 4, 5].reduce(function (a, k) { return a + Number(dist[k] || 0); }, 0) || cnt;
      var pos = dsum ? Math.round((Number(dist[4] || 0) + Number(dist[5] || 0)) / dsum * 100) : 0;
      var mood = !dsum ? 'No reviews yet' : avg >= 4 ? 'Satisfied' : avg >= 3 ? 'Neutral' : 'Needs attention';
      var rows = [5, 4, 3, 2, 1].map(function (k) { var n = Number(dist[k] || 0), pc = pctOf(n, dsum); return '<div class="rd-row"><span class="rd-k">' + k + ' <em>★</em></span><div class="rd-tr"><i style="width:' + pc + '%"></i></div><span class="rd-n">' + (n ? n + ' review' + (n === 1 ? '' : 's') + ' (' + pc + '%)' : '0') + '</span></div>'; }).join('');
      box.innerHTML = '<div class="rd-wrap"><div class="rd-big"><b>' + avg.toFixed(1) + '</b>' + stars(avg) + '<small>' + cnt + ' review' + (cnt === 1 ? '' : 's') + ' total</small></div><div class="rd-dist"><b>Visual 5-star Distribution</b>' + rows +
        '<div class="rd-chips"><span class="rd-pos">' + pos + '% Positive</span><span class="rd-mood">' + mood + '</span></div></div></div>' +
        '<span id="anReviewRating" style="display:none">' + avg.toFixed(1) + '</span><span id="anReviewCount" style="display:none">' + cnt + '</span>';
      var h2 = box.closest('.card').querySelector('.card-header');
      var pl = h2.querySelector('.an-pill2'); if (!pl) { h2.insertAdjacentHTML('beforeend', '<span class="an-pill">Customer Feedback</span><span class="an-pill an-pill2 gold"></span>'); pl = h2.querySelector('.an-pill2'); }
      pl.textContent = avg.toFixed(1) + ' ★';
    }
  }
  var st2 = document.createElement('style');
  st2.textContent = `
  @media (max-width:600px){ .an-tiles { grid-template-columns:repeat(2,1fr); } }
  .tp-sub { font-family:'DM Sans',sans-serif; font-size:11.5px; color:var(--muted); font-weight:500; }
  #page-analytics .card-header:has(.tp-sub) { flex-wrap:wrap; gap:4px 10px; }
  .tp-legend { display:grid; grid-template-columns:repeat(auto-fit,minmax(120px,1fr)); gap:6px 12px; background:#f7f4ee; border:1px solid rgba(44,26,14,.07); border-radius:10px; padding:8px 12px; margin-top:6px; }
  .tp-it { display:flex; align-items:flex-start; gap:7px; font-size:12px; min-width:0; }
  .tp-it b { display:block; color:var(--soil); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .tp-it small { color:var(--muted); font-size:11px; }
  .tp-sq { width:9px; height:9px; border-radius:3px; margin-top:4px; flex:0 0 9px; }
  .an-tiles { display:grid; grid-template-columns:repeat(4,1fr); gap:8px; }
  .an-tile { background:var(--cream); border-radius:12px; padding:10px 12px; display:flex; flex-direction:column; gap:1px; }
  .an-tile span { font-size:16px; } .an-tile b { font-family:'Playfair Display',serif; font-size:22px; color:var(--soil); line-height:1.1; } .an-tile small { font-size:11.5px; color:var(--muted); }
  .an-pill { font-family:'DM Sans',sans-serif; font-size:11.5px; font-weight:500; border:1px solid rgba(44,26,14,.15); border-radius:20px; padding:3px 11px; color:var(--bark); margin-left:auto; white-space:nowrap; } .an-pill + .an-pill { margin-left:6px; } .an-pill.gold { background:#fff3d6; border-color:#f0d58f; color:#a06a00; font-weight:700; }
  .sm-top { display:flex; align-items:center; gap:12px; background:#faf6ee; border:1px solid rgba(44,26,14,.08); border-radius:12px; padding:10px 14px; margin-bottom:10px; flex-wrap:wrap; }
  .sm-tot b { font-size:24px; font-family:'Playfair Display',serif; color:var(--soil); display:block; line-height:1; } .sm-tot small { font-size:11.5px; color:var(--muted); } .sm-arrow { color:var(--muted); }
  .sm-stack { flex:1 1 220px; min-width:200px; } .sm-bar { display:flex; border-radius:6px; overflow:hidden; background:#e5e0d6; gap:2px; } .sm-bar i { display:block; min-width:0; }
  .sm-leg { display:flex; gap:14px; margin-top:6px; flex-wrap:wrap; } .sm-leg span { font-size:12px; color:var(--soil); display:inline-flex; align-items:center; gap:5px; flex-wrap:wrap; } .sm-leg i { width:8px; height:8px; border-radius:50%; } .sm-leg small { color:var(--muted); width:100%; padding-left:13px; margin-top:-2px; }
  .an-tile { border:1px solid transparent; } .an-tile .tt { font-size:13px; color:var(--soil); font-weight:600; margin:4px 0 6px; }
  .sm-mini { height:5px; border-radius:5px; background:#d4eadb; margin:3px 0 4px; overflow:hidden; } .sm-mini i { display:block; height:100%; background:#3fae6e; }
  .sm-dist { margin-top:12px; } .sm-dist > b { font-size:12.5px; color:var(--soil); display:block; margin-bottom:5px; } .sm-dl { display:flex; justify-content:space-between; font-size:12px; color:var(--muted); margin-top:5px; } .sm-dl b { color:var(--soil); }
  .rd-wrap { display:flex; gap:20px; align-items:center; flex-wrap:wrap; } .rd-big { text-align:center; flex:0 0 130px; margin:0 auto; } .rd-big b { font-family:'Playfair Display',serif; font-size:46px; color:var(--soil); line-height:1; display:block; } .rd-big small { font-size:12px; color:var(--muted); } .rd-big .rv-stars { font-size:20px; display:block; margin:2px 0; }
  .rd-dist { flex:1 1 220px; min-width:220px; border-left:1px solid rgba(44,26,14,.1); padding-left:18px; } .rd-dist > b { font-size:13px; color:var(--soil); display:block; margin-bottom:6px; }
  .rd-row { display:flex; align-items:center; gap:8px; margin:5px 0; font-size:12.5px; } .rd-k { width:28px; color:var(--soil); } .rd-k em { color:#f0a31c; font-style:normal; } .rd-tr { flex:1; height:8px; border-radius:6px; background:#ece6da; overflow:hidden; } .rd-tr i { display:block; height:100%; background:#f0a31c; border-radius:6px; } .rd-n { width:112px; text-align:right; color:var(--muted); font-size:12px; }
  .rd-chips { display:flex; gap:8px; margin-top:8px; } .rd-chips span { font-size:11.5px; padding:3px 10px; border-radius:20px; } .rd-pos { background:#dff3e8; color:#25704a; font-weight:600; } .rd-mood { background:#f4efe6; color:var(--bark); }
  @media (max-width:600px){ .rd-dist { border-left:0; padding-left:0; } }
  .af-empty { text-align:center; } .af-orb { position:relative; height:190px; max-width:360px; margin:0 auto; }
  .af-orb i { position:absolute; left:50%; top:50%; border-radius:50%; transform:translate(-50%,-50%); } .af-orb .r1 { width:80px; height:80px; border:2px solid #7fbfae; } .af-orb .r2 { width:130px; height:130px; border:1px solid #e3c88a; } .af-orb .r3 { width:180px; height:180px; border:1px dashed #cdbf9c; animation:afspin 40s linear infinite; }
  @keyframes afspin { to { transform:translate(-50%,-50%) rotate(360deg); } }
  .af-core { position:absolute; left:50%; top:50%; transform:translate(-50%,-50%); width:62px; height:62px; border-radius:50%; background:#fff; box-shadow:0 0 30px rgba(127,191,174,.45); display:flex; align-items:center; justify-content:center; font-size:26px; } .af-core em { position:absolute; right:10px; bottom:8px; font-size:15px; font-style:normal; }
  .af-orb u { position:absolute; white-space:nowrap; text-decoration:none; font-size:11.5px; background:#fff; border:1px solid rgba(44,26,14,.12); border-radius:14px; padding:2px 10px; color:var(--bark); box-shadow:0 2px 6px rgba(0,0,0,.06); } .t1 { left:66%; top:14%; } .t2 { left:72%; top:46%; } .t3 { left:66%; top:76%; }
  .af-empty h4 { font-size:17px; color:var(--soil); margin:4px 0 2px; } .af-empty p { font-size:12.5px; color:var(--muted); max-width:360px; margin:0 auto 10px; }
  .af-bar { display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; background:#faf6ee; border:1px solid rgba(44,26,14,.08); border-radius:10px; padding:7px 12px; font-size:12.5px; color:var(--muted); text-align:left; }
  .an-rate { display:flex; align-items:center; gap:14px; } .an-rate b { font-family:'Playfair Display',serif; font-size:40px; color:var(--soil); line-height:1; }
  .an-rate small { display:block; font-size:12px; color:var(--muted); margin-top:3px; } .an-rate .rv-stars { font-size:20px; }
  `;
  document.head.appendChild(st2);
  var prevRA = window.renderAnalytics;
  window.renderAnalytics = function (data) { prevRA.apply(this, arguments); try { paintTop(data); paintTiles(data); } catch (e) { console.error(e); } };

  /* numbers stay current: reload analytics every 20 s while that page is open */
  setInterval(function () {
    var pg = document.getElementById('page-analytics');
    if (pg && pg.classList.contains('active') && !document.hidden && window.loadAnalytics) loadAnalytics();
  }, 20000);

  /* ---------- 4. Dashboard: Recent Orders + Weekly Sales (every role) ---------- */
  var st3 = document.createElement('style');
  st3.textContent = `
  #page-dashboard .ro-pill { font-family:'DM Sans',sans-serif; font-size:11.5px; font-weight:600; background:rgba(44,26,14,.07); color:var(--bark); padding:3px 10px; border-radius:20px; margin-left:8px; }
  #page-dashboard .card-header h3 { display:flex; align-items:center; }
  #dashRecentOrders .order-row { display:flex; align-items:center; gap:12px; padding:9px 0; border-bottom:1px solid rgba(44,26,14,.08); }
  #dashRecentOrders .order-row:last-child { border-bottom:0; }
  .ro-ic { width:40px; height:40px; flex:0 0 40px; border-radius:11px; background:#dff3ea; display:flex; align-items:center; justify-content:center; font-size:19px; }
  .ro-info { flex:1; min-width:0; }
  .ro-info b { display:block; font-size:14.5px; color:var(--soil); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .ro-info small { display:block; font-size:12px; color:var(--muted); margin-top:1px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .ro-amt { text-align:right; flex:0 0 auto; }
  .ro-amt b { display:block; font-size:15px; color:var(--soil); }
  .ro-st { display:inline-block; font-size:11.5px; font-weight:600; padding:2px 10px; border-radius:20px; margin-top:3px; }
  .ws-top { display:flex; justify-content:space-between; align-items:flex-start; gap:10px; flex-wrap:wrap; }
  .ws-total { font-family:'Playfair Display',serif; font-size:28px; font-weight:700; color:var(--soil); line-height:1.1; }
  .ws-chg { font-family:'DM Sans',sans-serif; font-size:12px; font-weight:700; padding:3px 10px; border-radius:20px; margin-left:8px; vertical-align:middle; }
  .ws-sub { font-size:12px; color:var(--muted); margin-top:3px; }
  .ws-note { font-size:11.5px; color:var(--bark); background:rgba(44,26,14,.07); padding:4px 12px; border-radius:20px; font-weight:500; }
  .ws-leg { text-align:right; font-size:11.5px; color:var(--muted); margin-top:5px; } .ws-leg i { display:inline-block; width:18px; border-top:2px dashed #b9b3aa; vertical-align:middle; margin-right:5px; }
  .ws-chart svg { width:100%; max-width:560px; height:auto; display:block; margin:6px auto 0; }
  #page-dashboard .ws-hide { display:none !important; }
  `;
  document.head.appendChild(st3);

  var ST = { delivered: ['#d9f3e7', '#17724e'], confirmed: ['#dcecf7', '#1d5c88'], 'in transit': ['#d6eef2', '#0f6f7f'], pending: ['#fbefcf', '#8a6208'], cancelled: ['#fde0e0', '#a12626'], rejected: ['#fde0e0', '#a12626'] };
  var ICONS = { 'Logistics': '🚚', 'Hotel Manager': '🏨', 'Wholesaler': '🏭', 'Cooperative Admin': '🌾', 'System Admin': '⚙️' };
  function ago(t) { try { return window.timeAgo ? timeAgo(t) : String(t || ''); } catch (e) { return ''; } }

  function paintRecent(d) {
    var el = document.getElementById('dashRecentOrders'); if (!el) return;
    var list = d.recent_orders || [];
    var h = el.closest('.card').querySelector('.card-header h3');
    var pill = h.querySelector('.ro-pill'); if (!pill) { pill = document.createElement('span'); pill.className = 'ro-pill'; h.appendChild(pill); }
    pill.textContent = (d.recent_total != null ? d.recent_total : list.length) + ' total';
    if (!list.length) return;
    el.innerHTML = list.map(function (o) {
      var c = ST[String(o.status || '').toLowerCase()] || ST.pending, unit = window.productUnitLabel ? productUnitLabel(o.unit) : (o.unit || '');
      return '<div class="order-row" style="cursor:pointer" onclick="goToPage(\'orders\')"><div class="ro-ic">' + (ICONS[o.party_role] || '📦') + '</div>' +
        '<div class="ro-info"><b>' + esc(o.party || '—') + '</b><small>' + esc(o.product) + ' × ' + Number(o.quantity).toLocaleString(undefined, { maximumFractionDigits: 2 }) + ' ' + esc(unit) + ' · ' + esc(ago(o.created_at)) + '</small></div>' +
        '<div class="ro-amt"><b>ETB ' + Number(o.total).toLocaleString(undefined, { maximumFractionDigits: 0 }) + '</b><span class="ro-st" style="background:' + c[0] + ';color:' + c[1] + '">' + esc(o.status) + '</span></div></div>';
    }).join('');
  }

  function paintWeek(d) {
    var wk = d.week || {}, days = wk.days || [];
    var host = document.getElementById('dashWeekChart'); if (!host) return;
    var body = host.closest('.card-body'), mine = document.getElementById('wsNew');
    if (!mine) { mine = document.createElement('div'); mine.id = 'wsNew'; body.appendChild(mine); Array.prototype.slice.call(body.children).forEach(function (c) { if (c !== mine) c.classList.add('ws-hide'); }); }
    var hdr = body.closest('.card').querySelector('.card-header span'); if (hdr) hdr.className = 'ws-note', hdr.textContent = 'Last 7 days';
    var total = Number(wk.total || 0), tr = wk.trend, col = tr === 'down' ? ['#fde0e0', '#a12626', '↓'] : tr === 'up' ? ['#d9f3e7', '#17724e', '↑'] : ['#fbefcf', '#8a6208', ''];
    var W = 560, H = 260, ml = 62, mr = 14, mt = 28, mb = 28, pw = W - ml - mr, ph = H - mt - mb;
    var maxV = niceMax(Math.max.apply(null, days.map(function (x) { return Math.max(Number(x.value || 0), Number(x.prev || 0)); }).concat([1])));
    var slot = pw / Math.max(1, days.length), bw = Math.min(46, slot * 0.58), g = '', bars = '', labs = '', xl = '', cur = [], prv = [];
    for (var k = 0; k <= 4; k++) { var y = mt + ph - ph * k / 4; g += '<line x1="' + ml + '" x2="' + (W - mr) + '" y1="' + y + '" y2="' + y + '" stroke="#e5dfd5" stroke-dasharray="4 4"/><text x="' + (ml - 8) + '" y="' + (y + 4) + '" text-anchor="end" font-size="10.5" fill="#8a7d70">' + (k === 0 ? '0' : 'ETB ' + nf(maxV * k / 4)) + '</text>'; }
    days.forEach(function (x, i) {
      var v = Number(x.value || 0), pv = Number(x.prev || 0), cx = ml + slot * (i + .5), h = Math.max(v > 0 ? 4 : 0, ph * v / maxV);
      if (v > 0) bars += '<rect x="' + (cx - bw / 2) + '" y="' + (mt + ph - h) + '" width="' + bw + '" height="' + h + '" rx="6" fill="url(#wsg)"><title>' + esc(x.label) + ': ETB ' + v.toLocaleString() + '</title></rect>';
      labs += '<text x="' + cx + '" y="' + (v > 0 ? mt + ph - h - 6 : mt + ph - 6) + '" text-anchor="middle" font-size="10.5" font-weight="600" fill="#2c1a0e">ETB ' + nf(v) + '</text>';
      xl += '<text x="' + cx + '" y="' + (H - 8) + '" text-anchor="middle" font-size="11.5" fill="#6d6054">' + esc(x.label) + '</text>';
      cur.push([cx, mt + ph - ph * v / maxV]); prv.push([cx, mt + ph - ph * pv / maxV]);
    });
    var line = smooth(cur, mt, mt + ph), area = cur.length > 1 ? line + ' L' + cur[cur.length - 1][0] + ',' + (mt + ph) + ' L' + cur[0][0] + ',' + (mt + ph) + ' Z' : '';
    mine.innerHTML = '<div class="ws-top"><div><div class="ws-total">ETB ' + total.toLocaleString(undefined, { maximumFractionDigits: 0 }) +
      (wk.change_text ? '<span class="ws-chg" style="background:' + col[0] + ';color:' + col[1] + '">' + esc(wk.change_text) + '</span>' : '') + '</div><div class="ws-sub">Total, last 7 days</div></div>' +
      '<div><span class="ws-note">New vs previous 7 days</span><div class="ws-leg"><i></i>Previous 7 days</div></div></div>' +
      '<div class="ws-chart"><svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Weekly sales"><defs><linearGradient id="wsg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#34c9a4"/><stop offset="1" stop-color="#3f74cf"/></linearGradient>' +
      '<linearGradient id="wsa" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#34c9a4" stop-opacity=".25"/><stop offset="1" stop-color="#34c9a4" stop-opacity="0"/></linearGradient></defs>' + g +
      '<path d="' + area + '" fill="url(#wsa)"/><path d="' + smooth(prv, mt, mt + ph) + '" fill="none" stroke="#b9b3aa" stroke-width="2" stroke-dasharray="5 5"/>' + bars +
      '<path d="' + line + '" fill="none" stroke="#2f8fb0" stroke-width="2.5"/>' + labs + xl + '</svg></div>';
  }
  var prevRD = window.renderDashboard;
  if (prevRD) window.renderDashboard = function (d) { prevRD.apply(this, arguments); try { paintRecent(d); paintWeek(d); } catch (e) { console.error(e); } };
  setInterval(function () {
    var pg = document.getElementById('page-dashboard');
    if (pg && pg.classList.contains('active') && !document.hidden && window.loadDashboard) loadDashboard();
  }, 20000);

  /* ---------- 5. Dashboard: Activity Feed timeline + stock bars ---------- */
  var st4 = document.createElement('style');
  st4.textContent = `
  .live-pill { font-family:'DM Sans',sans-serif; font-size:11.5px; font-weight:600; color:#25704a; background:#dff3e8; padding:4px 11px; border-radius:20px; display:inline-flex; align-items:center; gap:6px; margin-left:auto; }
  .live-pill::before { content:''; width:7px; height:7px; border-radius:50%; background:#2f9e63; animation:livepulse 1.8s infinite; }
  @keyframes livepulse { 0%,100% { opacity:1 } 50% { opacity:.35 } }
  .af-list { position:relative; }
  .af-item { display:flex; gap:12px; padding-bottom:12px; position:relative; }
  .af-item:last-child { padding-bottom:0; }
  .af-item:not(:last-child)::before { content:''; position:absolute; left:15px; top:34px; bottom:2px; width:2px; background:#e3ddd2; }
  .af-ic { width:32px; height:32px; flex:0 0 32px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:15px; color:#fff; z-index:1; }
  .af-tx { font-size:13px; line-height:1.4; color:var(--soil); min-width:0; word-wrap:break-word; }
  .af-tx b { font-weight:700; } .af-tm { font-size:11.5px; color:var(--muted); margin-top:2px; }
  .mk-pill { font-family:'DM Sans',sans-serif; font-size:11.5px; font-weight:600; background:rgba(44,26,14,.07); color:var(--bark); padding:3px 10px; border-radius:20px; margin-left:auto; }
  .mk-row { margin-bottom:10px; } .mk-row:last-of-type { margin-bottom:0; }
  .mk-name { display:flex; align-items:center; gap:8px; font-size:14px; font-weight:700; color:var(--soil); margin-bottom:4px; }
  .mk-chip { font-size:11px; font-weight:600; padding:2px 9px; border-radius:20px; }
  .mk-ok { background:#dff3e8; color:#25704a; } .mk-low { background:#fdeacd; color:#9a5a05; }
  .mk-track { position:relative; }
  .mk-bar { height:34px; border-radius:9px; display:flex; align-items:center; justify-content:space-between; padding:0 10px; color:#fff; font-weight:700; font-size:13.5px; box-shadow:0 2px 6px rgba(44,26,14,.15); min-width:96px; }
  .mk-ic { font-size:16px; filter:drop-shadow(0 1px 1px rgba(0,0,0,.2)); }
  .mk-axis { display:flex; justify-content:space-between; font-size:11px; color:var(--muted); margin-top:8px; padding-top:4px; border-top:1px solid #e8e2d8; }
  #dashInventory { gap:0 !important; }
  /* Logistics: Contact and Action sit close together */
  #logisticsTableBody td:nth-child(5) { width:1%; white-space:nowrap; padding-right:4px !important; }
  #logisticsTableBody td:nth-child(6) { padding-left:6px !important; }
  #logisticsTableBody .contact-cell { min-width:0; }
  `;
  document.head.appendChild(st4);

  var AF = [[/payment|paid|receipt|fee/i, '💳', '#3a9d6a'], [/transit|dispatch/i, '✈️', '#e08a2c'], [/deliver(ed|y)/i, '✓', '#2f8f6a'], [/arrang|logistic|provider|carrier|job/i, '🚚', '#e0a82e'],
    [/review|rating/i, '⭐', '#d4a02a'], [/message/i, '💬', '#4a7fc8'], [/order|status|confirm/i, '📦', '#2f7fb5']];
  function afIcon(a) { var t = (a.title || '') + ' ' + (a.type || ''); for (var i = 0; i < AF.length; i++) if (AF[i][0].test(t)) return AF[i]; return [0, '🔔', '#8b7a66']; }
  function paintActivity(d) {
    var el = document.getElementById('dashActivity'); if (!el) return;
    var h = el.closest('.card').querySelector('.card-header');
    if (!h.querySelector('.live-pill')) { var p = document.createElement('span'); p.className = 'live-pill'; p.textContent = 'Live Updates'; h.appendChild(p); }
    var list = d.activity || [];
    if (!list.length) {
      el.innerHTML = '<div class="af-empty"><div class="af-orb"><i class="r1"></i><i class="r2"></i><i class="r3"></i><span class="af-core">📋<em>🔔</em></span><u class="t1">Pending</u><u class="t2">Awaiting stream</u><u class="t3">0 active events</u></div>' +
        '<h4>No Activity Yet</h4><p>Your activity timeline is currently quiet. New events, updates, and order status tracking will appear here live.</p>' +
        '<div class="af-bar"><span>📡 Waiting for live feed… • System Idle <small>· checked ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) + '</small></span><span><button type="button" class="btn btn-ghost btn-sm" onclick="if(window.loadDashboard)loadDashboard()">↻ Refresh</button> <button type="button" class="btn btn-ghost btn-sm" onclick="navigate(\'orders\')">View Orders</button></span></div></div>';
      return;
    }
    el.innerHTML = '<div class="af-list">' + list.map(function (a) {
      var ic = afIcon(a);
      return '<div class="af-item"><div class="af-ic" style="background:' + ic[2] + '">' + ic[1] + '</div><div><div class="af-tx"><b>' + esc(a.title) + '</b> — ' + esc(a.message) + '</div><div class="af-tm">' + esc(ago(a.created_at)) + '</div></div></div>';
    }).join('') + '</div>';
  }

  var PIC = [[/teff|tsefe|grain|wheat|barley|samo|bread/i, '🌾'], [/corn|maize|bekolo/i, '🌽'], [/pizza/i, '🍕'], [/onion|tomato|potato|cabbage|vegetable/i, '🥬'], [/milk|dairy|cheese|butter/i, '🥛'], [/coffee/i, '☕'], [/egg/i, '🥚'], [/fruit|banana|mango|avocado|apple/i, '🍎'], [/meat|beef|chicken/i, '🥩'], [/honey/i, '🍯']];
  function pic(n) { for (var i = 0; i < PIC.length; i++) if (PIC[i][0].test(n || '')) return PIC[i][1]; return '🌿'; }
  var GRAD = [['#37b58e', '#1e8f86'], ['#4aa0c8', '#2b6f9e'], ['#5fbf7a', '#2f9a5c'], ['#35b8b0', '#1f8f9a']];
  function paintStock(d) {
    var el = document.getElementById('dashInventory'); if (!el) return;
    var inv = d.inventory || {}, items = inv.items || [];
    var h = el.closest('.card').querySelector('.card-header');
    var pill = h.querySelector('.mk-pill'); if (!pill) { pill = document.createElement('span'); pill.className = 'mk-pill'; h.appendChild(pill); }
    pill.textContent = items.length + (items.length === 1 ? ' Item' : ' Items');
    if (!items.length) return;
    var max = niceMax(Math.max.apply(null, items.map(function (i) { return Number(i.quantity || 0); }).concat([1])));
    var low = Number(inv.low_limit || 0);
    // lowest stock first (as sent): show high stock at the bottom like a ranking
    el.innerHTML = items.map(function (it, k) {
      var q = Number(it.quantity || 0), isLow = q <= low, pct = Math.max(14, Math.round(q / max * 100)), g = isLow ? ['#f7c35a', '#e3963a'] : GRAD[k % 4];
      var unit = window.productUnitLabel ? productUnitLabel(it.unit || 'kg') : (it.unit || '');
      return '<div class="mk-row"><div class="mk-name">' + esc(it.product_name) + '<span class="mk-chip ' + (isLow ? 'mk-low' : 'mk-ok') + '">' + (isLow ? '⚠ Low stock' : 'Optimal') + '</span></div>' +
        '<div class="mk-track"><div class="mk-bar" style="width:' + pct + '%;background:linear-gradient(90deg,' + g[0] + ',' + g[1] + ')"><span class="mk-ic">' + pic(it.product_name) + '</span><span>' + q.toLocaleString(undefined, { maximumFractionDigits: 2 }) + ' ' + esc(unit) + '</span></div></div></div>';
    }).join('') + '<div class="mk-axis"><span>0</span><span>' + nf(max / 3) + '</span><span>' + nf(max * 2 / 3) + '</span><span>' + nf(max) + '</span></div>';
  }
  var prevRD2 = window.renderDashboard;
  if (prevRD2) window.renderDashboard = function (d) { prevRD2.apply(this, arguments); try { paintActivity(d); paintStock(d); } catch (e) { console.error(e); } };
})();
