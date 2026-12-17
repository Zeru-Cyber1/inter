/* Interconnect - System Admin: Products Management, Orders Management, Reports & Analytics.
   Everything here is shown to the System Admin only; other roles keep their normal pages. */
(function () {
  if (window.__amLoaded) return; window.__amLoaded = true;
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (v) { return window.escapeHtml ? escapeHtml(v) : String(v == null ? '' : v); };
  var etb = function (n) { return 'ETB ' + Number(n || 0).toLocaleString(undefined, { maximumFractionDigits: 2 }); };
  var isAdmin = function () { return typeof currentRole !== 'undefined' && currentRole === 'System Admin'; };
  var toast = function (m) { if (window.showToast) showToast(m); };
  var ask = function () { return window.__adAsk.apply(null, arguments); }, post = function (u, f) { return window.__adPost(u, f); };
  function get(a, q) { return window.fetch('api/admin_manage.php?action=' + a + (q || ''), { credentials: 'same-origin' }).then(function (r) { return r.json(); }); }

  var st = document.createElement('style');
  st.textContent = '.am-box{margin-bottom:14px}.am-tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px;margin-bottom:10px}.am-t{background:#fff;border:1px solid rgba(44,26,14,.09);border-radius:12px;padding:9px 12px;cursor:default}.am-t b{display:block;font-family:"Playfair Display",serif;font-size:20px;color:var(--soil)}.am-t small{font-size:11.5px;color:var(--muted)}.am-t.f{cursor:pointer}.am-t.on{outline:2px solid #c8860a}' +
    '.am-chips{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px}.am-chip{font-size:12px;background:#f4efe6;border-radius:20px;padding:3px 10px;color:var(--bark)}.am-chip a{cursor:pointer;margin-left:5px;color:#c8860a}' +
    '.am-b{font-size:11px;font-weight:600;padding:2px 8px;border-radius:12px;white-space:nowrap}.am-b.g{background:#dff3e8;color:#25704a}.am-b.r{background:#fde4e4;color:#a23}.am-b.y{background:#fff0d6;color:#9a5a05}.am-b.n{background:#eee;color:#666}' +
    '.am-tw{overflow-x:auto}.am-tb{width:100%;border-collapse:collapse}.am-tb th{text-align:left;font-size:11.5px;color:var(--muted);text-transform:uppercase;padding:7px 10px;background:#faf6ee}.am-tb td{padding:7px 10px;border-top:1px solid rgba(44,26,14,.07);font-size:12.5px;vertical-align:middle}.am-tb small{display:block;color:var(--muted);font-size:11px}' +
    '.am-g2{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;margin:10px 0}.am-l{background:#faf6ee;border-radius:12px;padding:10px 12px}.am-l h4{font-size:13px;margin-bottom:5px;color:var(--soil)}.am-l div{display:flex;justify-content:space-between;gap:8px;font-size:12.5px;padding:2px 0}' +
    '.am-bar{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-left:auto}';
  document.head.appendChild(st);

  /* ---------- names in the menu and page titles (System Admin only) ---------- */
  var NAMES = [['products', 'Products Management'], ['orders', 'Orders Management'], ['analytics', 'Reports & Analytics']];
  function names() {
    NAMES.forEach(function (n) {
      var nav = document.querySelector('.nav-item[onclick*="navigate(\'' + n[0] + '\'"]');
      if (nav) {
        var tn = Array.prototype.filter.call(nav.childNodes, function (c) { return c.nodeType === 3 && c.textContent.trim(); })[0] || nav.querySelector('span:last-child');
        if (tn) { if (!nav.__o) nav.__o = tn.textContent; var want = isAdmin() ? n[1] : nav.__o; if (tn.textContent.trim() !== want.trim()) tn.textContent = want; }
      }
      var h = document.querySelector('#page-' + n[0] + ' .section-head h2');
      if (h) { if (!h.__o) h.__o = h.textContent; var w2 = isAdmin() ? n[1] : h.__o; if (h.textContent !== w2) h.textContent = w2; }
      var t = $('topbarTitle') || document.querySelector('.topbar-title');
      if (t && isAdmin() && document.querySelector('#page-' + n[0] + '.active') && t.textContent.trim() !== n[1]) t.textContent = n[1];
    });
  }

  function host(page, id) {
    var pg = $('page-' + page); if (!pg) return null; var h = $(id);
    if (!h) { h = document.createElement('div'); h.id = id; h.className = 'am-box'; var sh = pg.querySelector('.section-head'); sh.parentNode.insertBefore(h, sh.nextSibling); }
    return h;
  }
  function removeHost(id) { var h = $(id); if (h) h.remove(); }

  /* ---------- Products Management ---------- */
  var pFilter = 'all';
  function loadProductsMgmt() {
    var h = host('products', 'amProducts'); if (!h) return;
    get('products').then(function (d) {
      if (!d.success) { h.innerHTML = '<div class="card"><div class="card-body">' + esc(d.message) + '</div></div>'; return; }
      var s = d.summary, T = function (k, label, v) { return '<div class="am-t f ' + (pFilter === k ? 'on' : '') + '" data-f="' + k + '"><b>' + v + '</b><small>' + label + '</small></div>'; };
      var list = d.products.filter(function (p) {
        return pFilter === 'all' || (pFilter === 'low' && p.low) || (pFilter === 'expired' && p.expired) || (pFilter === 'unavailable' && String(p.status).toLowerCase() === 'unavailable') || (pFilter === 'rejected' && p.approval === 'Rejected') || (pFilter === 'soldout' && String(p.status).toLowerCase() === 'out of stock');
      });
      var rows = list.map(function (p) {
        var rej = p.approval === 'Rejected';
        return '<tr><td><b>' + esc(p.product_name) + '</b><small>#' + p.id + (p.expiry_date ? ' · exp ' + esc(p.expiry_date) : '') + '</small></td><td>' + esc(p.owner || '') + '<small>' + esc(p.owner_org || '') + '</small></td><td>' + esc(p.category || '-') + '</td><td>' + etb(p.price) + '</td>' +
          '<td>' + Number(p.quantity).toLocaleString() + ' ' + esc(p.unit || '') + (p.low ? ' <span class="am-b y">Low</span>' : '') + '</td>' +
          '<td><span class="am-b ' + (String(p.status).toLowerCase() === 'available' ? 'g' : 'n') + '">' + esc(p.status) + '</span>' + (p.expired ? ' <span class="am-b r">Expired</span>' : '') + (rej ? ' <span class="am-b r" title="' + esc(p.reject_reason || '') + '">Rejected</span>' : ' <span class="am-b g">Approved</span>') + '</td>' +
          '<td style="white-space:nowrap"><button type="button" class="btn btn-outline btn-sm" data-ap="' + p.id + '" data-rej="' + (rej ? 0 : 1) + '">' + (rej ? 'Approve' : 'Reject') + '</button> <button type="button" class="btn btn-outline btn-sm" data-dp="' + p.id + '">🗑</button></td></tr>';
      }).join('') || '<tr><td colspan="7" style="text-align:center;color:var(--muted);padding:16px">Nothing here.</td></tr>';
      var cats = d.categories.map(function (c) { return '<span class="am-chip">' + esc(c.category || '(none)') + ' · ' + c.n + '<a data-rc="' + esc(c.category || '') + '" title="Rename / merge">✎</a></span>'; }).join('');
      h.innerHTML = '<div class="card"><div class="card-header"><h3>Marketplace Monitor</h3><span class="ad-pill">Live</span></div><div class="ad-body">' +
        '<div class="am-tiles">' + T('all', 'All products', s.total) + T('low', 'Low stock (≤10)', s.low) + T('soldout', 'Sold out', s.soldout) + T('expired', 'Expired', s.expired) + T('unavailable', 'Unavailable', s.unavailable) + T('rejected', 'Rejected', s.rejected) + '</div>' +
        '<div style="font-size:12.5px;color:var(--muted);margin-bottom:4px">Categories</div><div class="am-chips">' + (cats || '—') + '</div>' +
        '<div class="am-tw"><table class="am-tb"><thead><tr><th>Product</th><th>Cooperative</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th></th></tr></thead><tbody>' + rows + '</tbody></table></div></div></div>';
      each(h, '[data-f]', function (b) { b.onclick = function () { pFilter = b.getAttribute('data-f'); loadProductsMgmt(); }; });
      each(h, '[data-ap]', function (b) { b.onclick = function () {
        var id = b.getAttribute('data-ap'), rej = b.getAttribute('data-rej') === '1';
        if (!rej) { post('api/admin_manage.php', { action: 'set_approval', product_id: id, decision: 'Approved' }).then(function (r) { toast((r.success ? '✅ ' : '⚠️ ') + r.message); loadProductsMgmt(); }); return; }
        ask('Reject listing', '<p style="font-size:13px">The product is hidden from the marketplace and the cooperative is told why. The cooperative can still see and edit it.</p><label>Reason</label><textarea class="form-control" id="amR" rows="2" maxlength="200"></textarea>', 'Reject', function (o) {
          return post('api/admin_manage.php', { action: 'set_approval', product_id: id, decision: 'Rejected', reason: o.querySelector('#amR').value }).then(function (r) { toast((r.success ? '✅ ' : '⚠️ ') + r.message); if (r.success) { loadProductsMgmt(); if (window.loadProducts) loadProducts(); } return r.success; }); });
      }; });
      each(h, '[data-dp]', function (b) { b.onclick = function () { var id = b.getAttribute('data-dp');
        ask('Delete product', '<p style="font-size:13px">Removes an inappropriate product. The cooperative is notified.</p><label>Reason</label><textarea class="form-control" id="amR" rows="2" maxlength="200"></textarea>', 'Delete', function (o) {
          return post('api/admin_delete_product.php', { product_id: id, reason: o.querySelector('#amR').value }).then(function (r) { toast((r.success ? '✅ ' : '⚠️ ') + r.message); if (r.success) loadProductsMgmt(); return r.success; }); }); }; });
      each(h, '[data-rc]', function (a) { a.onclick = function () { var from = a.getAttribute('data-rc');
        ask('Rename / merge category', '<p style="font-size:13px">All products in "' + esc(from) + '" move to the new name. Use an existing name to merge two categories.</p><label>New name</label><input class="form-control" id="amC" maxlength="60" value="' + esc(from) + '">', 'Save', function (o) {
          return post('api/admin_manage.php', { action: 'rename_category', from: from, to: o.querySelector('#amC').value }).then(function (r) { toast((r.success ? '✅ ' : '⚠️ ') + r.message); if (r.success) loadProductsMgmt(); return r.success; }); }); }; });
    }).catch(function () {});
  }
  function each(root, sel, fn) { Array.prototype.forEach.call(root.querySelectorAll(sel), fn); }

  /* ---------- Orders Management ---------- */
  var oFilter = 'all';
  function loadOrdersMgmt() {
    var h = host('orders', 'amOrders'); if (!h) return;
    get('orders').then(function (d) {
      if (!d.success) return;
      var T = function (k, label, v) { return '<div class="am-t f ' + (oFilter === k ? 'on' : '') + '" data-f="' + k + '"><b>' + v + '</b><small>' + label + '</small></div>'; };
      var tiles = T('all', 'All orders', d.orders.length) + T('delayed', '⏰ Delayed', d.delayed) + Object.keys(d.counts).map(function (k) { return T('s:' + k, esc(k), d.counts[k]); }).join('');
      var list = d.orders.filter(function (o) { return oFilter === 'all' || (oFilter === 'delayed' && o.delayed) || oFilter === 's:' + o.status; });
      var rows = list.map(function (o) {
        var fin = ['delivered', 'completed'].indexOf(String(o.status).toLowerCase()) >= 0;
        return '<tr><td>#ORD-' + String(o.id).padStart(5, '0') + '<small>' + esc(String(o.created_at).slice(0, 10)) + '</small></td><td>' + esc(o.product_name || '-') + '<small>' + Number(o.quantity) + ' · ' + etb(o.total_price) + '</small></td>' +
          '<td>' + esc(o.buyer || '-') + '<small>' + esc(o.buyer_phone || '') + '</small></td><td>' + esc(o.seller || '-') + '<small>' + esc(o.seller_phone || '') + '</small></td>' +
          '<td><span class="am-b ' + (fin ? 'g' : /cancel|reject/i.test(o.status) ? 'n' : 'y') + '">' + esc(o.status) + '</span><small>Pay: ' + esc(o.payment_status || '-') + '</small></td>' +
          '<td>' + (o.delivery_date ? esc(o.delivery_date) : '-') + (o.delayed ? '<small style="color:#b3541e">⏰ ' + o.late_days + ' day(s) late</small>' : '') + '</td>' +
          '<td>' + (fin ? '' : '<button type="button" class="btn btn-outline btn-sm" data-rm="' + o.id + '">Cancel / Remove</button>') + '</td></tr>';
      }).join('') || '<tr><td colspan="7" style="text-align:center;color:var(--muted);padding:16px">Nothing here.</td></tr>';
      h.innerHTML = '<div class="card"><div class="card-header"><h3>Platform Orders Monitor</h3><span class="ad-pill">Live</span><span class="ad-link" style="margin-left:auto;font-size:12.5px;font-weight:600;color:#c8860a;cursor:pointer" id="amDisp">Resolve problems → Admin Panel</span></div><div class="ad-body"><div class="am-tiles">' + tiles + '</div>' +
        '<div class="am-tw"><table class="am-tb"><thead><tr><th>Order</th><th>Product</th><th>Buyer</th><th>Seller</th><th>Status</th><th>Delivery</th><th></th></tr></thead><tbody>' + rows + '</tbody></table></div></div></div>';
      each(h, '[data-f]', function (b) { b.onclick = function () { oFilter = b.getAttribute('data-f'); loadOrdersMgmt(); }; });
      each(h, '[data-rm]', function (b) { b.onclick = function () { window.__adDelOrder(Number(b.getAttribute('data-rm'))); setTimeout(loadOrdersMgmt, 2500); }; });
      $('amDisp').onclick = function () { if (window.goToPage) goToPage('admin'); else navigate('admin'); };
    }).catch(function () {});
  }

  /* ---------- Reports & Analytics ---------- */
  var period = 'week', rep = null;
  function loadReports() {
    var h = host('analytics', 'amReports'); if (!h) return;
    get('report', '&period=' + period).then(function (d) {
      if (!d.success) return; rep = d;
      var t = d.totals, L = function (title, rows, f) { return '<div class="am-l"><h4>' + title + '</h4>' + (rows.length ? rows.map(f).join('') : '<small style="color:var(--muted)">No data in this period.</small>') + '</div>'; };
      var Tl = function (label, v) { return '<div class="am-t"><b>' + v + '</b><small>' + label + '</small></div>'; };
      h.innerHTML = '<div class="card"><div class="card-header"><h3>Report</h3><span class="ad-pill">' + esc(d.from) + ' → ' + esc(d.to) + '</span><div class="am-bar"><select class="form-control" id="amPer" style="width:auto;padding:5px 10px;font-size:12.5px"><option value="day">Daily</option><option value="week">Weekly</option><option value="month">Monthly</option></select>' +
        '<button type="button" class="btn btn-ghost btn-sm" id="amXls">⬇ Excel</button><button type="button" class="btn btn-ghost btn-sm" id="amPdf">⬇ PDF</button></div></div><div class="ad-body" id="amRepBody">' +
        '<div class="am-tiles">' + Tl('Total sales (delivered)', etb(t.sales)) + Tl('Transactions (paid)', t.transactions) + Tl('Orders', t.orders) + Tl('Delivered', t.delivered) + Tl('Cancelled', t.cancelled) + Tl('Completion rate', t.completion_rate + '%') + '</div>' +
        '<div class="am-g2">' + L('Most active cooperatives', d.coops, function (r) { return '<div><span>' + esc(r.name) + '</span><b>' + r.orders + ' orders · ' + etb(r.sales) + '</b></div>'; }) +
        L('Most active hotels', d.hotels, function (r) { return '<div><span>' + esc(r.name) + '</span><b>' + r.orders + ' orders · ' + etb(r.spent) + '</b></div>'; }) +
        L('Popular products', d.products, function (r) { return '<div><span>' + esc(r.name) + '</span><b>' + r.orders + ' orders · ' + Number(r.qty) + ' units</b></div>'; }) +
        '<div class="am-l"><h4>Dispute report</h4>' + (d.disputes.available ? '<div><span>Raised</span><b>' + d.disputes.raised + '</b></div><div><span>Resolved</span><b>' + d.disputes.resolved + '</b></div><div><span>Still open</span><b>' + d.disputes.open + '</b></div>' : '<small style="color:var(--muted)">No disputes recorded yet.</small>') + '</div></div></div></div>';
      $('amPer').value = period; $('amPer').onchange = function () { period = this.value; loadReports(); };
      $('amXls').onclick = exportXls; $('amPdf').onclick = exportPdf;
    }).catch(function () {});
  }
  function tablesHtml() {
    var d = rep, t = d.totals, T = function (title, head, rows) { return '<h3>' + title + '</h3><table border="1" cellpadding="4" style="border-collapse:collapse"><tr>' + head.map(function (x) { return '<th>' + x + '</th>'; }).join('') + '</tr>' + rows.map(function (r) { return '<tr>' + r.map(function (x) { return '<td>' + esc(x) + '</td>'; }).join('') + '</tr>'; }).join('') + '</table>'; };
    return '<h2>Interconnect report (' + esc(d.period) + ') ' + esc(d.from) + ' to ' + esc(d.to) + '</h2>' +
      T('Summary', ['Metric', 'Value'], [['Total sales (delivered)', etb(t.sales)], ['Transactions (paid)', t.transactions], ['Orders', t.orders], ['Delivered', t.delivered], ['Cancelled', t.cancelled], ['Completion rate', t.completion_rate + '%']]) +
      T('Most active cooperatives', ['Cooperative', 'Orders', 'Sales'], d.coops.map(function (r) { return [r.name, r.orders, etb(r.sales)]; })) +
      T('Most active hotels', ['Hotel', 'Orders', 'Spent'], d.hotels.map(function (r) { return [r.name, r.orders, etb(r.spent)]; })) +
      T('Popular products', ['Product', 'Orders', 'Units'], d.products.map(function (r) { return [r.name, r.orders, r.qty]; })) +
      T('Disputes', ['Raised', 'Resolved', 'Open'], [[d.disputes.raised, d.disputes.resolved, d.disputes.open]]);
  }
  function exportXls() {
    if (!rep) return;
    var html = '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="utf-8"></head><body>' + tablesHtml() + '</body></html>';
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['﻿' + html], { type: 'application/vnd.ms-excel' })); a.download = 'interconnect-report-' + rep.period + '-' + rep.to + '.xls';
    document.body.appendChild(a); a.click(); a.remove(); toast('✅ Excel file downloaded (opens in Excel).');
  }
  function exportPdf() {
    if (!rep) return;
    var w = window.open('', '_blank'); if (!w) { toast('⚠️ Allow pop-ups to export the PDF.'); return; }
    w.document.write('<html><head><title>Interconnect report</title><style>body{font-family:Arial,sans-serif;padding:20px}table{margin-bottom:14px;width:100%}h3{margin:14px 0 4px}</style></head><body>' + tablesHtml() + '</body></html>');
    w.document.close(); w.focus(); setTimeout(function () { w.print(); }, 300);   // choose "Save as PDF" in the print window
  }

  /* ---------- drive everything from the active page ---------- */
  var lastPage = '', lastAt = 0;
  setInterval(function () {
    names();
    var act = document.querySelector('.page.active'), id = act ? act.id : '';
    if (!isAdmin()) { ['amProducts', 'amOrders', 'amReports'].forEach(removeHost); lastPage = ''; return; }
    var now = Date.now();
    if (id !== lastPage || now - lastAt > 30000) {
      lastPage = id; lastAt = now;
      if (id === 'page-products') loadProductsMgmt(); else if (id === 'page-orders') loadOrdersMgmt(); else if (id === 'page-analytics') loadReports();
    }
  }, 600);
})();
