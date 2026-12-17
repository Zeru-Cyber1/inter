/* Interconnect: order tracking (first -> last step) for cooperatives, hotels and admins, and the new Delivery Dashboard for logistics. */
(function () {
  if (window.__tdLoaded) return; window.__tdLoaded = true;
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (v) { return window.escapeHtml ? escapeHtml(v) : String(v == null ? '' : v); };
  var ref = function (id) { return '#ORD-' + String(id).padStart(5, '0'); };
  var etb = function (n) { return 'ETB ' + Number(n || 0).toLocaleString(undefined, { maximumFractionDigits: 2 }); };
  var fdt = function (t) { if (!t) return ''; var d = new Date(String(t).replace(' ', 'T')); return isNaN(d) ? esc(t) : d.toLocaleString([], { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }); };

  var css = document.createElement('style');
  css.textContent = '.tk-ov{position:fixed;inset:0;background:rgba(30,20,10,.5);z-index:9998;display:flex;align-items:center;justify-content:center;padding:14px}.tk-md{background:#fff;border-radius:18px;max-width:600px;width:100%;max-height:92vh;overflow:auto;padding:20px 22px;color:var(--soil)}' +
    '.tk-md h3{font-family:"Playfair Display",serif;margin:0 0 2px}.tk-sub{font-size:12.5px;color:var(--muted);margin-bottom:12px}.tk-bar{height:7px;background:#ece6da;border-radius:7px;overflow:hidden;margin:6px 0 14px}.tk-bar i{display:block;height:100%;background:linear-gradient(90deg,#3fae6e,#c8860a);border-radius:7px}' +
    '.tk-st{display:flex;gap:12px;position:relative;padding-bottom:14px}.tk-st:last-child{padding-bottom:0}.tk-st:not(:last-child)::before{content:"";position:absolute;left:13px;top:28px;bottom:0;width:2px;background:#e3dccd}.tk-st.done:not(:last-child)::before{background:#3fae6e}' +
    '.tk-d{width:28px;height:28px;border-radius:50%;flex:0 0 28px;display:flex;align-items:center;justify-content:center;font-size:13px;background:#ece6da;color:#8A7060;z-index:1}.tk-st.done .tk-d{background:#3fae6e;color:#fff}.tk-st.now .tk-d{background:#c8860a;color:#fff;box-shadow:0 0 0 5px rgba(200,134,10,.22)}.tk-st.bad .tk-d{background:#d94a4a;color:#fff}' +
    '.tk-st b{display:block;font-size:13.5px}.tk-st small{display:block;color:var(--muted);font-size:12px;margin-top:1px}.tk-st.todo b{color:#a89a8a;font-weight:600}' +
    '.tk-pt{background:#fbf3e2;border-radius:12px;padding:10px 12px;margin:10px 0;font-size:13px;line-height:1.55}.tk-pt h4{font-size:13px;margin:0 0 4px}.tk-g{display:grid;grid-template-columns:1fr 1fr;gap:8px 14px;background:#faf6ee;border-radius:12px;padding:10px 12px;margin:12px 0;font-size:12.5px}.tk-g span{color:var(--muted);display:block;font-size:11px;text-transform:uppercase;letter-spacing:.04em}.tk-g .f{grid-column:1/-1}' +
    '@media(max-width:520px){.tk-g{grid-template-columns:1fr}}' +
    /* carrier dashboard */
    '.dd-h{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:14px}.dd-h h2{font-family:"Playfair Display",serif;font-size:28px;margin:0}.dd-h p{display:flex;align-items:center;gap:8px;color:var(--muted);font-size:14px;margin:2px 0 0}.dd-live{background:#dff3e8;color:#25704a;font-size:12px;font-weight:600;border-radius:20px;padding:2px 10px}.dd-live::before{content:"●";font-size:9px;margin-right:5px}' +
    '.dd-4{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:14px}@media(max-width:1000px){.dd-4{grid-template-columns:repeat(2,1fr)}}@media(max-width:520px){.dd-4{grid-template-columns:1fr}}' +
    '.dd-c{background:#fff;border-radius:16px;box-shadow:0 2px 10px rgba(44,26,14,.08);padding:14px 16px;border-top:4px solid var(--c);position:relative;overflow:hidden}.dd-c .t{display:flex;align-items:center;justify-content:space-between;gap:8px;font-weight:600;color:var(--c);font-size:15px}.dd-c .n{font-family:"Playfair Display",serif;font-size:34px;font-weight:700;color:var(--c);margin:4px 0 8px}' +
    '.dd-p{font-size:11.5px;font-weight:600;border-radius:20px;padding:2px 10px;background:var(--p);color:var(--c)}.dd-pb{height:7px;border-radius:7px;background:#ece6da;overflow:hidden}.dd-pb i{display:block;height:100%;background:var(--c);border-radius:7px}' +
    '.dd-ring{position:absolute;right:14px;top:30px;width:84px;height:84px}.dd-ring svg{transform:rotate(-90deg);width:100%;height:100%}.dd-ring div{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:10.5px;color:var(--muted);line-height:1.1}.dd-ring b{font-size:20px;color:var(--soil)}' +
    '.dd-card{background:#fff;border-radius:16px;box-shadow:0 2px 10px rgba(44,26,14,.08);margin-bottom:14px;overflow:hidden}.dd-ch{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:13px 18px;border-bottom:1px solid rgba(44,26,14,.07)}.dd-ch h3{font-family:"Playfair Display",serif;font-size:17px;margin:0}.dd-ch a{color:#2b4bd6;font-size:13.5px;font-weight:500;cursor:pointer}' +
    '.dd-badge{font-size:12px;border-radius:20px;padding:2px 10px;background:#fff0d6;color:#9a5a05}.dd-rt{display:grid;grid-template-columns:150px 1fr 1fr;gap:20px;padding:16px 18px;align-items:center}@media(max-width:900px){.dd-rt{grid-template-columns:1fr}}' +
    '.dd-big{background:#faf6ee;border-radius:14px;padding:14px;text-align:center}.dd-big b{display:block;font-family:"Playfair Display",serif;font-size:44px;line-height:1}.dd-big small{color:var(--muted);font-size:12px}' +
    '.dd-r{display:flex;align-items:center;gap:8px;font-size:12.5px;margin:6px 0}.dd-r .k{width:26px}.dd-r .k em{color:#f0a31c;font-style:normal}.dd-r .tr{flex:1;height:8px;border-radius:6px;background:#ece6da;overflow:hidden}.dd-r .tr i{display:block;height:100%;background:#d9971a;border-radius:6px}.dd-r .v{width:36px;text-align:right;color:var(--muted)}' +
    '.dd-rv{border-left:1px solid rgba(44,26,14,.1);padding-left:18px}@media(max-width:900px){.dd-rv{border-left:0;padding-left:0}}.dd-rv .it{display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid rgba(44,26,14,.07);font-size:13px}.dd-rv .it:last-child{border:0}.dd-rv .it small{color:var(--muted);font-size:12px;text-align:right}' +
    '.dd-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}@media(max-width:900px){.dd-2{grid-template-columns:1fr}}.dd-em{text-align:center;padding:26px 16px;color:var(--muted)}.dd-em .ic{font-size:44px;opacity:.55}.dd-em b{display:block;color:var(--soil);font-size:16px;margin:6px 0 2px}.dd-em small{font-size:12.5px}.dd-list{padding:2px 18px 8px}';
  document.head.appendChild(css);
  var hide = document.createElement('style');
  var sel = []; ['.pf-ok', '.pf-note', '.pf-wait', '.pf-bank', '.pf-fee', '.received-note', '.await-note', '.carrier-note'].forEach(function (c) { sel.push('#logisticsTableBody .lg-actions ' + c, '#logisticsTableBody .order-action-group ' + c, '#paymentsTableBody ' + c); });
  ['.pf-ok','.pf-note','.pf-wait','.pf-bank','.pf-fee','.received-note','.await-note','.carrier-note'].forEach(function (c) { sel.push('table td ' + c); });
  hide.textContent = sel.join(',') + '{display:none !important}';
  document.head.appendChild(hide);
  setInterval(function () { try { document.body.setAttribute('data-tk-role', typeof currentRole !== 'undefined' ? currentRole : ''); } catch (e) {} }, 400);
  // Payments page: its View button opens the same full view (status, payment, terms, timeline)
  setInterval(function () {
    Array.prototype.forEach.call(document.querySelectorAll('#paymentsTableBody tr'), function (tr) {
      var idEl = tr.querySelector('.order-id'); if (!idEl) return; var id = parseInt(String(idEl.textContent).replace(/\D/g, ''), 10);
      Array.prototype.forEach.call(tr.querySelectorAll('.order-action-group button'), function (b) { if (!b.__tk && /^(View|Details)$/.test(b.textContent.trim())) { b.__tk = 1; b.removeAttribute('onclick'); b.onclick = function () { lgTrack(id); }; } });
    });
  }, 700);

  /* ============ order tracking ============ */
  function findOrder(id) {
    var l = (window.__logisticsOrders || []).find(function (o) { return Number(o.id) === Number(id); });
    if (l) return Promise.resolve(l);
    try { if (typeof allOrders !== 'undefined') { var a = allOrders.find(function (o) { return Number(o.id) === Number(id); }); if (a) return Promise.resolve(a); } } catch (e) {}
    return fetch('api/get_my_orders.php', { cache: 'no-store', credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) { return (j.orders || []).find(function (o) { return Number(o.id) === Number(id); }); }).catch(function () { return null; });
  }
  function payInfo(id) {
    return fetch('api/payment_receipt.php?action=info', { cache: 'no-store', credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) { return (j.orders || {})[id] || (j.orders || {})[String(id)] || {}; }).catch(function () { return {}; });
  }
  window.lgTrack = function (id) {
    Promise.all([findOrder(id), payInfo(id)]).then(function (r) {
      var o = r[0], x = r[1] || {}; if (!o) { if (window.showToast) showToast('⚠️ Order not found.'); return; }
      var st = String(o.status || '').toLowerCase(), cancelled = /cancel|reject/.test(st);
      var confirmed = ['confirmed', 'in transit', 'delivered', 'completed'].indexOf(st) >= 0;
      var paid = String(o.payment_status || '').toLowerCase() === 'paid', cod = /cash|cod/i.test(o.payment_method || '');
      var assigned = !!(o.carrier_id && o.carrier_accepted_at), agreed = x.agree === 'Agreed';
      var transit = st === 'in transit' || st === 'delivered' || st === 'completed', delivered = st === 'delivered' || st === 'completed', received = !!o.received_at;
      var feePaid = String(x.fee_status || '').toLowerCase() === 'paid';
      var S = [
        ['📝', 'Order placed', 'by ' + (o.buyer_name || 'the buyer') + ' · ' + etb(o.total_price), o.created_at, true],
        ['✅', 'Confirmed by the cooperative', o.supplier_name || '', '', confirmed],
        ['💳', paid ? 'Payment confirmed' : 'Payment to the cooperative', (o.payment_method || '') + (paid ? '' : (x.pay_has_receipt ? ' · receipt sent, waiting for the cooperative' : (cod ? ' · pay on delivery' : ' · waiting for payment'))), '', paid || (cod && confirmed)],
        ['🚚', assigned ? 'Logistics provider accepted' : 'Logistics provider', assigned ? (o.carrier_name || '') : (confirmed ? 'Waiting for a provider to accept' : ''), o.carrier_accepted_at, assigned],
        ['🤝', 'Delivery terms agreed', agreed ? (x.delivery_fee != null ? 'Fee ' + etb(x.delivery_fee) : '') + (x.vehicle ? ' · ' + esc(x.vehicle) : '') + (x.distance_km ? ' · ' + x.distance_km + ' km' : '') + (x.eta ? ' · ETA ' + esc(x.eta) : '') : (assigned ? 'Waiting for the buyer to agree' : ''), '', agreed],
        ['🛣️', 'On the way (in transit)', transit ? 'Delivery started' : '', '', transit],
        ['📦', 'Delivered', delivered ? 'Delivered to ' + (o.delivery_address || 'the buyer') : 'Planned: ' + (o.delivery_date || '-'), '', delivered],
        ['🙌', 'Received by the buyer', received ? 'Buyer confirmed receipt' : '', o.received_at, received],
        ['💰', 'Delivery fee paid to the provider', feePaid ? 'Fee confirmed' : (received ? 'Buyer pays the logistics fee now' : ''), '', feePaid]
      ];
      var curIdx = S.findIndex(function (s) { return !s[4]; }); if (curIdx < 0) curIdx = S.length;
      var doneN = S.filter(function (s) { return s[4]; }).length, pct = cancelled ? 0 : Math.round(doneN / S.length * 100);
      var steps = S.map(function (s, i) { var cls = s[4] ? 'done' : (i === curIdx && !cancelled ? 'now' : 'todo'); return '<div class="tk-st ' + cls + '"><div class="tk-d">' + (s[4] ? '✓' : s[0]) + '</div><div><b>' + esc(s[1]) + '</b>' + (s[2] ? '<small>' + esc(s[2]) + '</small>' : '') + (s[3] ? '<small>' + fdt(s[3]) + '</small>' : '') + '</div></div>'; }).join('');
      if (cancelled) steps += '<div class="tk-st bad"><div class="tk-d">✕</div><div><b>Order ' + esc(o.status) + '</b><small>This order will not continue.</small></div></div>';
      var terms = '';
      if (x.delivery_fee != null) {
        terms = '<div class="tk-pt"><h4>🚚 Delivery terms</h4><div><b>Fee:</b> ' + etb(x.delivery_fee) + '</div>' + (x.vehicle ? '<div><b>Vehicle:</b> ' + esc(x.vehicle) + '</div>' : '') +
          (x.distance_km != null && x.distance_km !== '' ? '<div><b>Distance:</b> ' + esc(x.distance_km) + ' km</div>' : '') + (x.eta ? '<div><b>Delivery time:</b> ' + esc(x.eta) + '</div>' : '') + (x.terms ? '<div><b>Terms:</b> ' + esc(x.terms) + '</div>' : '') +
          '<div><b>Payment:</b> after the buyer confirms receipt, by bank / mobile transfer with a receipt</div>' +
          '<div style="margin-top:4px">' + (x.agree === 'Agreed' ? '✓ Buyer agreed to these terms' : x.agree === 'Declined' ? '⚠️ Buyer asks to change: ' + esc(x.agree_note || '') : '⏳ Waiting for the buyer to agree') + '</div></div>';
      } else if (assigned) terms = '<div class="tk-pt"><h4>🚚 Delivery terms</h4><div>⏳ Waiting for the logistics provider to send delivery terms.</div></div>';
      var payTxt = paid ? '✓ Payment confirmed by the cooperative' : (x.pay_has_receipt ? '🧾 Receipt sent (ref ' + esc(x.pay_reference || '') + ') — waiting for the cooperative' : (x.pay_reject_note ? '⚠️ Receipt not accepted: ' + esc(x.pay_reject_note) : (cod ? 'Pay on delivery' : 'Waiting for the buyer to pay and send the receipt')));
      var feeTxt = x.delivery_fee == null ? '' : (feePaid ? '✓ Delivery fee paid' : (x.fee_has_receipt ? '🧾 Fee receipt sent (ref ' + esc(x.fee_reference || '') + ') — waiting for the provider' : (received ? 'Buyer pays the delivery fee now' : 'Fee is paid after the buyer confirms receipt')));
      var note = delivered ? (received ? '✓ Buyer confirmed receipt' : 'Waiting for the buyer to confirm receipt') : (assigned && confirmed ? 'Logistics provider is handling this' : '');
      terms = '<div class="tk-pt"><h4>💳 Payment</h4><div><b>Method:</b> ' + esc(o.payment_method || '-') + ' · <b>Status:</b> ' + esc(o.payment_status || '-') + '</div><div>' + payTxt + '</div>' + (feeTxt ? '<div style="margin-top:4px"><b>Delivery fee:</b> ' + feeTxt + '</div>' : '') + (note ? '<div style="margin-top:4px">' + note + '</div>' : '') + '</div>' + terms;
      var ov = document.createElement('div'); ov.className = 'tk-ov';
      ov.innerHTML = '<div class="tk-md"><h3>📍 Order ' + ref(o.id) + ' · ' + esc(o.product_name || '') + '</h3><div class="tk-sub">Status: <b>' + esc(o.status) + '</b> · ' + pct + '% complete</div><div class="tk-bar"><i style="width:' + pct + '%"></i></div>' + steps +
        terms + '<div class="tk-g"><div><span>Quantity</span>' + Number(o.quantity || 0).toLocaleString() + ' ' + esc(window.productUnitLabel ? productUnitLabel(o.unit || 'kg') : (o.unit || '')) + '</div><div><span>Total</span>' + etb(o.total_price) + '</div>' +
        '<div><span>Cooperative</span>' + esc(o.supplier_org || o.supplier_name || '-') + '<br><small>' + esc(o.supplier_phone || '') + '</small></div><div><span>Buyer</span>' + esc(o.buyer_name || '-') + '<br><small>' + esc(o.buyer_phone || '') + '</small></div>' +
        '<div><span>Logistics provider</span>' + esc(o.carrier_name || 'Not assigned yet') + '<br><small>' + esc(o.carrier_phone || '') + '</small></div><div><span>Delivery date</span>' + esc(o.delivery_date || '-') + '</div><div class="f"><span>Pick up from</span>' + esc([o.supplier_org || o.supplier_name, o.pickup_location].filter(Boolean).join(', ') || '-') + (o.pickup_location && window.mapLink ? ' <a href="' + mapLink(o.pickup_location) + '" target="_blank" rel="noopener">📍 map</a>' : '') + '</div><div class="f"><span>Deliver to</span>' + esc(o.delivery_address || '-') + (o.delivery_address && window.mapLink ? ' <a href="' + mapLink(o.delivery_address) + '" target="_blank" rel="noopener">📍 map</a>' : '') + '</div>' + (o.special_instructions ? '<div class="f"><span>Notes</span>' + esc(o.special_instructions) + '</div>' : '') + '</div>' +
        '<div style="text-align:right"><button type="button" class="btn btn-primary btn-sm" data-x>Close</button></div></div>';
      ov.onclick = function (e) { if (e.target === ov || e.target.hasAttribute('data-x')) ov.remove(); };
      document.body.appendChild(ov);
    });
  };
  // Logistics page: the buyer / cooperative / admin "View" opens the tracker
  window.lgViewBtn = function (id) {
    return '<button type="button" class="btn btn-ghost btn-sm" onclick="lgTrack(' + id + ')">' + ((window.lgIsCarrier && lgIsCarrier()) ? 'Details' : 'View') + '</button>';
  };
  /* ============ delivery dashboard (logistics) ============ */
  function build() {
    var pg = $('page-carrierDash'); if (!pg || pg.__dd) return !!pg; pg.__dd = 1;
    pg.innerHTML = '<div class="dd-h"><div><h2>Delivery Dashboard</h2><p>Your delivery jobs at a glance <span class="dd-live">Live Updates</span></p></div><button class="btn btn-primary" type="button" id="ddRef">↻ Refresh</button></div>' +
      '<div class="dd-4">' +
      '<div class="dd-c" style="--c:#c8860a;--p:#fff0d6"><div class="t"><span>🔎 Open jobs</span><span class="dd-p" id="ddOpenP">0 Active</span></div><div class="n" id="cdOpen">0</div><div class="dd-pb"><i id="ddOpenB" style="width:0"></i></div></div>' +
      '<div class="dd-c" style="--c:#2b6cb0;--p:#dce9f7"><div class="t"><span>☑️ Accepted (ready to start)</span><span class="dd-p">Ready</span></div><div class="n" id="cdAccepted">0</div><div class="dd-pb"><i id="ddAccB" style="width:0"></i></div></div>' +
      '<div class="dd-c" style="--c:#c0392b;--p:#fde4e4"><div class="t"><span>🚚 In transit</span><span class="dd-p" id="ddTrP">0 on road</span></div><div class="n" id="cdTransit">0</div><div class="dd-pb"><i id="ddTrB" style="width:0"></i></div></div>' +
      '<div class="dd-c" style="--c:#2f8f57;--p:#dff3e8"><div class="t"><span>📦 Completed</span></div><div class="n" id="cdDone">0</div><span class="dd-p" id="ddDoneP">0% Delivered</span><div class="dd-ring"><svg viewBox="0 0 100 100"><circle cx="50" cy="50" r="42" fill="none" stroke="#e3efe7" stroke-width="10"/><circle id="ddRing" cx="50" cy="50" r="42" fill="none" stroke="#2f8f57" stroke-width="10" stroke-linecap="round" stroke-dasharray="0 264"/></svg><div><b id="ddRingN">0</b>Completed</div></div></div></div>' +
      '<div class="dd-card"><div class="dd-ch"><h3>⭐ My rating</h3><span style="display:flex;gap:10px;align-items:center;font-size:13px;color:var(--muted)"><span class="dd-badge" id="ddAvg">No ratings yet</span><span id="ddRc"></span></span></div><div class="dd-rt"><div class="dd-big" id="ddBig"><b>—</b><small>no reviews</small></div><div id="ddDist"></div><div class="dd-rv" id="cdReviews"></div></div></div>' +
      '<div class="dd-2"><div class="dd-card"><div class="dd-ch"><h3>Open &amp; offered jobs</h3><span class="dd-badge" id="ddAvail">0 Available</span></div><div id="cdOpenList"></div></div>' +
      '<div class="dd-card"><div class="dd-ch"><h3>My active deliveries</h3><a onclick="navigate(\'logistics\',document.querySelector(\'.nav-item[onclick*=&quot;logistics&quot;]\'))">All jobs →</a></div><div id="cdActiveList"></div></div></div>' +
      '<span id="cdRatingSummary" style="display:none"></span><span id="cdGreeting" style="display:none"></span>';
    $('ddRef').onclick = function () { window.loadCarrierDash(); };
    return true;
  }
  function empty(ic, t, s) { return '<div class="dd-em"><div class="ic">' + ic + '</div><b>' + t + '</b><small>' + s + '</small></div>'; }
  window.loadCarrierDash = async function () {
    if (!build()) return;
    try {
      var r = await fetch('api/get_my_orders.php', { headers: { 'Accept': 'application/json' }, cache: 'no-store', credentials: 'same-origin' }), j = await r.json();
      if (!r.ok || !j.success) throw new Error(j.message || 'Could not load jobs.');
      var orders = Array.isArray(j.orders) ? j.orders : []; window.__logisticsOrders = orders;
      var st = function (o) { return normalizeText(o.status); }, mine = function (o) { return !o.is_open && !o.is_offered; };
      var open = orders.filter(function (o) { return o.is_open || o.is_offered; }), acc = orders.filter(function (o) { return mine(o) && st(o) === 'confirmed'; }),
        tr = orders.filter(function (o) { return mine(o) && st(o) === 'in transit'; }), done = orders.filter(function (o) { return mine(o) && st(o) === 'delivered'; });
      var set = function (id, v) { var e = $(id); if (e) e.textContent = v; };
      var tot = open.length + acc.length + tr.length + done.length, pc = function (n) { return tot ? Math.max(n ? 8 : 0, Math.round(n / tot * 100)) : 0; };
      set('cdOpen', open.length); set('cdAccepted', acc.length); set('cdTransit', tr.length); set('cdDone', done.length);
      set('ddOpenP', open.length + ' Active'); set('ddTrP', tr.length + ' on road'); set('ddAvail', open.length + ' Available'); set('ddRingN', done.length);
      var rate = (acc.length + tr.length + done.length) ? Math.round(done.length / (acc.length + tr.length + done.length) * 100) : 0; set('ddDoneP', rate + '% Delivered');
      $('ddOpenB').style.width = pc(open.length) + '%'; $('ddAccB').style.width = pc(acc.length) + '%'; $('ddTrB').style.width = pc(tr.length) + '%';
      $('ddRing').setAttribute('stroke-dasharray', (264 * rate / 100) + ' 264');
      $('cdOpenList').innerHTML = open.length ? '<div class="dd-list">' + open.map(function (o) { return cdJob(o, true); }).join('') + '</div>' : empty('🎯', 'No open jobs right now.', 'We will notify you when new orders appear');
      var act = acc.concat(tr);
      $('cdActiveList').innerHTML = act.length ? '<div class="dd-list">' + act.map(function (o) { return cdJob(o, false); }).join('') + '</div>' : empty('📍', 'No active deliveries.', 'Ready to accept next delivery route');
      ratings();
    } catch (e) { var ol = $('cdOpenList'); if (ol) ol.innerHTML = '<div class="dd-em"><small>⚠️ ' + esc(e.message || 'Could not load jobs.') + '</small></div>'; }
  };
  async function ratings() {
    try {
      var r = await fetch('api/carrier_reviews.php', { headers: { 'Accept': 'application/json' }, cache: 'no-store', credentials: 'same-origin' }), j = await r.json(); if (!j.success) return;
      var all = j.reviews || [], n = Number(j.review_count || all.length), avg = Number(j.avg_rating || 0), dist = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 };
      all.forEach(function (v) { var k = Math.round(Number(v.rating)); if (dist[k] != null) dist[k]++; });
      var ds = all.length || 1;
      $('ddAvg').textContent = n ? 'Avg. ' + avg.toFixed(1) + ' Rating' : 'No ratings yet'; $('ddRc').textContent = n ? n + ' Reviews total' : '';
      $('ddBig').innerHTML = n ? '<b>' + avg.toFixed(1) + '</b>' + (window.lgStars ? lgStars(avg, 18) : '') + '<small>' + n + ' review' + (n === 1 ? '' : 's') + '</small>' : '<b>—</b><small>no reviews</small>';
      $('ddDist').innerHTML = [5, 4, 3, 2, 1].map(function (k) { var p = all.length ? Math.round(dist[k] / ds * 100) : 0; return '<div class="dd-r"><span class="k">' + k + ' <em>★</em></span><div class="tr"><i style="width:' + p + '%"></i></div><span class="v">' + (p ? p + '%' : '0') + '</span></div>'; }).join('');
      var list = all.slice(0, 4);
      $('cdReviews').innerHTML = list.length ? list.map(function (v) { return '<div class="it"><div>' + (window.lgStars ? lgStars(v.rating) : '') + ' <span>' + esc(v.review_text || 'No written comment.') + '</span></div><small>' + esc(v.reviewer_name || 'Buyer') + ' · ' + ref(v.order_id) + ' · Completed</small></div>'; }).join('') : '<div class="dd-em"><small>No ratings yet.</small></div>';
    } catch (e) {}
  }
  setInterval(function () { var pg = $('page-carrierDash'); if (pg && pg.classList.contains('active') && !document.hidden && window.loadCarrierDash) window.loadCarrierDash(); }, 20000);
})();

;(function(){ window.lgDetails = function (id) { return window.lgTrack(id); }; })();
