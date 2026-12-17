/* Interconnect - two-step payment flow.
   1) Buyer pays the cooperative (bank/mobile transfer) and sends the receipt -> cooperative confirms -> only then can delivery start.
   2) After delivery + "Confirm received", buyer pays the logistics provider's delivery fee and sends the receipt -> provider confirms.
   Loaded from logistics-contact.js. Backend: api/payment_receipt.php, api/carrier_actions.php. */
(function () {
  if (window.__pfLoaded) return; window.__pfLoaded = true;
  var X = {}, lastJson = '';
  var st = document.createElement('style');
  st.textContent = '.pf-note{font-size:12px;color:var(--muted);margin-top:4px;line-height:1.4}.pf-fee{font-size:12px;font-weight:600;color:var(--soil);margin-top:6px}' +
    '.pf-wait{font-size:12px;color:#8a5a00;background:#fff4d9;border-radius:8px;padding:5px 8px}.pf-ok{font-size:12px;color:#2f6b3f;background:#e6f4ea;border-radius:8px;padding:5px 8px}' +
    '.pf-bad{font-size:12px;color:#9b2c2c;background:#fde8e8;border-radius:8px;padding:5px 8px}.pf-btns{display:flex;flex-wrap:wrap;gap:5px;margin-top:5px}' +
    '.pf-bank{background:var(--cream);border-radius:10px;padding:10px 12px;font-size:13px;line-height:1.55;margin-bottom:10px}';
  document.head.appendChild(st);

  function esc(v) { return window.escapeHtml ? escapeHtml(v) : String(v == null ? '' : v); }
  function etb(n) { return 'ETB ' + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function role() { return String(typeof currentOrdersRole !== 'undefined' ? currentOrdersRole : '').toLowerCase(); }
  function isBuyer() { return role() === 'hotel manager' || role() === 'wholesaler'; }
  function isCoop() { return role() === 'cooperative admin'; }
  function isCarrier() { return role() === 'logistics'; }
  function toast(m) { if (window.showToast) showToast(m); }
  function paid(o) { return String((o && o.payment_status) || '').toLowerCase() === 'paid'; }
  function receiptable(x) { var m = String(x.payment_method || '').toLowerCase(); return m.indexOf('chapa') < 0 && m.indexOf('cash') < 0; }

  async function pfFetch() {
    try {
      var r = await fetch('api/payment_receipt.php?action=info', { cache: 'no-store', credentials: 'same-origin' });
      var j = await r.json();
      if (!j.success) {
        if (r.status !== 401 && !window.__pfWarned) { window.__pfWarned = true; toast('⚠️ Payment details could not load: ' + (j.message || r.status)); }
        console.error('payment_receipt info failed', j);
        return false;
      }
      window.__pfApi = j.api_version || 1;
      var s = JSON.stringify(j.orders);
      var changed = s !== lastJson; lastJson = s; X = j.orders || {};
      return changed;
    } catch (e) { return false; }
  }
  async function post(data) {
    var fd = new FormData(); Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    var r = await fetch('api/payment_receipt.php', { method: 'POST', body: fd, credentials: 'same-origin' });
    return r.json().catch(function () { return { success: false, message: 'Server error.' }; });
  }
  function refresh() {
    pfFetch().then(function () {
      if (window.loadLogistics) loadLogistics();
      if (window.loadPayments) loadPayments();
    });
  }

  window.pfView = function (id, target) { window.open('api/payment_receipt.php?action=view&order_id=' + id + '&target=' + target, '_blank', 'noopener'); };
  window.pfConfirm = async function (id, target) {
    if (!confirm(target === 'supplier' ? 'Confirm that the money for this order has arrived?' : 'Confirm that you received the delivery fee?')) return;
    var j = await post({ action: 'confirm', order_id: id, target: target });
    toast((j.success ? '✅ ' : '⚠️ ') + j.message); refresh();
  };
  window.pfReject = async function (id, target) {
    var note = prompt('Why is the receipt not accepted? (the buyer will see this)', '');
    if (note === null) return;
    var j = await post({ action: 'reject', order_id: id, target: target, note: note });
    toast((j.success ? '✅ ' : '⚠️ ') + j.message); refresh();
  };

  function modal(html) {
    var el = document.getElementById('modal-pfReceipt');
    if (!el) {
      el = document.createElement('div'); el.className = 'modal-overlay'; el.id = 'modal-pfReceipt'; el.style.zIndex = '260';
      el.addEventListener('click', function (e) { if (e.target === el) el.classList.remove('open'); });
      document.body.appendChild(el);
    }
    el.innerHTML = '<div class="modal" style="width:480px;max-height:90vh;overflow-y:auto" onclick="event.stopPropagation()">' + html + '</div>';
    el.classList.add('open'); return el;
  }

  window.pfOpenSend = async function (id, target) {
    if (!X[id] || X[id]._fallback) await pfFetch();
    var x = X[id]; if (!x) { toast('⚠️ Could not load payment details. Check that api/payment_receipt.php is up to date.'); return; }
    var sup = target === 'supplier';
    var amount = sup ? x.total_price : x.delivery_fee;
    var bank = sup ? x.supplier_bank : x.carrier_bank, phone = sup ? x.supplier_phone : x.carrier_phone;
    var who = sup ? 'the cooperative' : (x.carrier_name || 'the logistics provider');
    var info = (bank ? '<b>' + esc(bank.bank || 'Bank') + '</b><br>' + esc(bank.holder || '') + '<br>Account: <b>' + esc(bank.number) + '</b>' : 'No bank account saved. Ask for payment details in Messages.') +
      (phone ? '<br>Mobile: <b>' + esc(phone) + '</b>' : '');
    modal('<div class="modal-title">💳 Pay ' + esc(who) + ' · #ORD-' + String(id).padStart(5, '0') + '</div>' +
      '<div class="alert" id="pfBanner"></div>' +
      '<div class="pf-bank">Amount to pay: <b>' + etb(amount) + '</b><br>' + info + '</div>' +
      '<div class="form-group"><label class="form-label">Transaction / reference number *</label><input class="form-control" id="pfRef" maxlength="100"></div>' +
      '<div class="form-group"><label class="form-label">Receipt photo or PDF *</label><input class="form-control" id="pfFile" type="file" accept="image/jpeg,image/png,image/webp,application/pdf"><div class="pf-note">JPG, PNG, WebP or PDF, max 3 MB. It is sent to ' + esc(who) + ' with a message.</div></div>' +
      '<div class="modal-footer"><button type="button" class="btn btn-ghost" onclick="document.getElementById(\'modal-pfReceipt\').classList.remove(\'open\')">Cancel</button>' +
      '<button type="button" class="btn btn-primary" id="pfSendBtn" onclick="pfSend(' + id + ',\'' + target + '\')">Send receipt</button></div>');
  };
  window.pfSend = async function (id, target) {
    var b = document.getElementById('pfBanner'), btn = document.getElementById('pfSendBtn');
    var ref = document.getElementById('pfRef').value.trim(), f = document.getElementById('pfFile').files[0];
    if (!ref || !f) { b.textContent = 'Enter the reference number and attach the receipt.'; b.className = 'alert error show'; return; }
    var fd = new FormData(); fd.append('action', 'submit'); fd.append('order_id', id); fd.append('target', target); fd.append('reference', ref); fd.append('receipt', f);
    btn.disabled = true; btn.textContent = 'Sending...';
    try {
      var r = await fetch('api/payment_receipt.php', { method: 'POST', body: fd, credentials: 'same-origin' });
      var j = await r.json().catch(function () { return { success: false, message: 'Server error.' }; });
      if (!j.success) { b.textContent = j.message; b.className = 'alert error show'; return; }
      document.getElementById('modal-pfReceipt').classList.remove('open');
      toast('✅ ' + j.message); refresh();
    } finally { btn.disabled = false; btn.textContent = 'Send receipt'; }
  };

  /* ---- buttons for one payee side ---- */
  function sideBlock(id, x, target) {
    var sup = target === 'supplier';
    var has = sup ? x.pay_has_receipt : x.fee_has_receipt, done = sup ? paid(x) : x.fee_status === 'Paid';
    var note = sup ? x.pay_reject_note : x.fee_reject_note, refNo = sup ? x.pay_reference : x.fee_reference;
    if (done) return '<div class="pf-ok">✓ ' + (sup ? 'Payment confirmed' : 'Delivery fee paid') + '</div>';
    if (isBuyer()) {
      if (has) return '<div class="pf-wait">🧾 Receipt sent (ref ' + esc(refNo) + ') - waiting for confirmation</div><div class="pf-btns"><button type="button" class="btn btn-ghost btn-sm" onclick="pfView(' + id + ',\'' + target + '\')">View</button></div>';
      return (note ? '<div class="pf-bad">Receipt not accepted: ' + esc(note) + '</div>' : '') +
        '<div class="pf-btns"><button type="button" class="btn btn-primary btn-sm" onclick="pfOpenSend(' + id + ',\'' + target + '\')">📤 ' + (sup ? 'Send payment receipt' : 'Pay delivery fee') + '</button></div>';
    }
    if ((isCoop() && sup) || (isCarrier() && !sup)) {
      if (has) return '<div class="pf-wait">🧾 Receipt received (ref ' + esc(refNo) + ')</div><div class="pf-btns">' +
        '<button type="button" class="btn btn-ghost btn-sm" onclick="pfView(' + id + ',\'' + target + '\')">View receipt</button>' +
        '<button type="button" class="btn btn-primary btn-sm" onclick="pfConfirm(' + id + ',\'' + target + '\')">✅ Confirm</button>' +
        '<button type="button" class="btn btn-ghost btn-sm" onclick="pfReject(' + id + ',\'' + target + '\')">Reject</button></div>';
      return '<div class="pf-wait">⏳ Waiting for the buyer\'s payment</div>' + (sup ? '' : '');
    }
    return '';
  }

  /* ---- delivery terms (quote -> buyer agrees -> fee payable after receipt) ---- */
  var VEHICLES = ['Motorbike', 'Three-wheeler (Bajaj)', 'Pickup / small truck', 'Truck', 'Minibus / van', 'Other'];
  function termsHtml(x) {
    if (x.delivery_fee == null) return '';
    var rows = ['<b>Fee:</b> ' + etb(x.delivery_fee), x.vehicle ? '<b>Vehicle:</b> ' + esc(x.vehicle) : '',
      x.distance_km != null && x.distance_km !== '' ? '<b>Distance:</b> ' + esc(x.distance_km) + ' km' : '',
      x.eta ? '<b>Delivery time:</b> ' + esc(x.eta) : '', x.terms ? '<b>Terms:</b> ' + esc(x.terms) : '',
      '<b>Payment:</b> after you confirm receipt, by bank / mobile transfer with a receipt'];
    return rows.filter(Boolean).join('<br>');
  }
  window.pfTermsModal = function (id, mode) {
    var x = X[id] || {}, o = (window.lgOrder ? lgOrder(id) : null) || {};
    var vopts = VEHICLES.map(function (v) { return '<option' + (x.vehicle === v ? ' selected' : '') + '>' + v + '</option>'; }).join('');
    modal('<div class="modal-title">🚚 ' + (mode === 'accept' ? 'Accept job & quote terms' : 'Revise delivery terms') + ' · #ORD-' + String(id).padStart(5, '0') + '</div>' +
      '<div class="alert" id="pfBanner"></div>' +
      '<div class="pf-bank">' + esc(o.product_name || '') + (o.quantity ? ' · ' + Number(o.quantity).toLocaleString() + ' ' + esc(o.unit || '') : '') +
      (o.delivery_address ? '<br>To: ' + esc(o.delivery_address) + ' <a href="https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(o.delivery_address) + '" target="_blank" rel="noopener">📍 map</a>' : '') +
      '<div class="pf-note">The buyer reviews these terms and must agree before paying you.</div></div>' +
      '<div class="form-group"><label class="form-label">Delivery fee (ETB) *</label><input class="form-control" id="pfFee" type="number" min="1" step="0.01" value="' + (x.delivery_fee != null ? esc(x.delivery_fee) : '') + '"></div>' +
      '<div class="form-group"><label class="form-label">Vehicle *</label><select class="form-control" id="pfVeh"><option value="">Select vehicle</option>' + vopts + '</select></div>' +
      '<div class="form-group"><label class="form-label">Distance (km)</label><input class="form-control" id="pfKm" type="number" min="0" step="0.1" value="' + (x.distance_km != null ? esc(x.distance_km) : '') + '"></div>' +
      '<div class="form-group"><label class="form-label">Estimated delivery time</label><input class="form-control" id="pfEta" maxlength="80" placeholder="e.g. within 1 day, 3 hours after pickup" value="' + esc(x.eta || '') + '"></div>' +
      '<div class="form-group"><label class="form-label">Other terms</label><textarea class="form-control" id="pfTerms" rows="3" maxlength="500" placeholder="e.g. loading/unloading included, fuel included, buyer must be present to receive">' + esc(x.terms || '') + '</textarea></div>' +
      '<div class="modal-footer"><button type="button" class="btn btn-ghost" onclick="document.getElementById(\'modal-pfReceipt\').classList.remove(\'open\')">Cancel</button>' +
      '<button type="button" class="btn btn-primary" id="pfTermsBtn" onclick="pfTermsSend(' + id + ',\'' + mode + '\')">' + (mode === 'accept' ? 'Accept job' : 'Send terms') + '</button></div>');
  };
  window.pfTermsSend = async function (id, mode) {
    var b = document.getElementById('pfBanner'), btn = document.getElementById('pfTermsBtn');
    if (mode !== 'accept' && stale()) return;
    var d = { order_id: id, delivery_fee: document.getElementById('pfFee').value, vehicle: document.getElementById('pfVeh').value,
      distance_km: document.getElementById('pfKm').value, eta: document.getElementById('pfEta').value, terms: document.getElementById('pfTerms').value };
    if (!(Number(d.delivery_fee) > 0) || !d.vehicle) { b.textContent = 'Enter the fee and choose a vehicle.'; b.className = 'alert error show'; return; }
    btn.disabled = true;
    try {
      var url = mode === 'accept' ? 'api/carrier_actions.php' : 'api/payment_receipt.php';
      d.action = mode === 'accept' ? 'accept' : 'revise'; if (mode !== 'accept') d.target = 'carrier';
      var fd = new FormData(); Object.keys(d).forEach(function (k) { fd.append(k, d[k]); });
      var r = await fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' });
      var j = await r.json().catch(function () { return { success: false, message: 'Server error.' }; });
      if (!j.success) { b.textContent = j.message; b.className = 'alert error show'; return; }
      document.getElementById('modal-pfReceipt').classList.remove('open');
      toast('✅ ' + j.message); refresh();
    } finally { btn.disabled = false; }
  };
  function stale() { if ((window.__pfApi || 1) < 3) { toast('⚠️ api/payment_receipt.php on the server is an old version. Copy the newest api/payment_receipt.php and try again.'); return true; } return false; }
  window.pfAgree = async function (id) {
    if (stale()) return;
    var j = await post({ action: 'agree', order_id: id, target: 'carrier' });
    toast((j.success ? '✅ ' : '⚠️ ') + j.message); refresh();
  };
  window.pfDecline = async function (id) {
    if (stale()) return;
    var note = prompt('What should the provider change? (fee, vehicle, time...)', '');
    if (note === null) return;
    var j = await post({ action: 'decline_terms', order_id: id, target: 'carrier', note: note });
    toast((j.success ? '✅ ' : '⚠️ ') + j.message); refresh();
  };
  // terms card + the right buttons for each role
  function termsBlock(id, x) {
    if (x.delivery_fee == null) {
      // job accepted before delivery terms existed (or without them): the provider must send terms
      if (!x.carrier_accepted) return '';
      if (isCarrier()) return '<div class="pf-wait">Send your delivery terms (fee, vehicle, time) to the buyer.</div><div class="pf-btns"><button type="button" class="btn btn-primary btn-sm" onclick="pfTermsModal(' + id + ',\'revise\')">📝 Set delivery terms</button></div>';
      return '<div class="pf-note">⏳ Waiting for the logistics provider to send delivery terms.</div>';
    }
    var h = '<div class="pf-bank" style="margin-top:6px;font-size:12px">🚚 ' + termsHtml(x) + '</div>', done = x.fee_status === 'Paid';
    if (done) return h;
    if (isBuyer()) {
      if (x.agree === 'Agreed') h += '<div class="pf-ok">✓ You agreed to these terms</div>';
      else h += '<div class="pf-btns"><button type="button" class="btn btn-primary btn-sm" onclick="pfAgree(' + id + ')">🤝 Agree to terms</button><button type="button" class="btn btn-ghost btn-sm" onclick="pfDecline(' + id + ')">Ask to change</button></div>';
    } else if (isCarrier()) {
      if (x.agree === 'Agreed') h += '<div class="pf-ok">✓ Buyer agreed</div>';
      else h += (x.agree === 'Declined' ? '<div class="pf-bad">Buyer asks to change: ' + esc(x.agree_note || '') + '</div>' : '<div class="pf-wait">⏳ Waiting for the buyer to agree</div>') +
        '<div class="pf-btns"><button type="button" class="btn btn-ghost btn-sm" onclick="pfTermsModal(' + id + ',\'revise\')">✏️ Revise terms</button></div>';
    } else h += x.agree === 'Agreed' ? '<div class="pf-ok">✓ Buyer agreed</div>' : '<div class="pf-note">Waiting for the buyer to agree.</div>';
    return h;
  }

  /* ---- Payments page ---- */
  // Fallback when the info call has not answered: build the minimum from the payment row itself.
  function fromRow(id) {
    try {
      var list = typeof allPayments !== 'undefined' ? allPayments : [];
      var p = list.filter(function (r) { return Number(r.id) === id; })[0]; if (!p) return null;
      return { id: id, payment_method: p.payment_method, payment_status: p.payment_status, total_price: p.total_price, pay_has_receipt: false, fee_status: 'Unpaid', _fallback: true };
    } catch (e) { return null; }
  }
  var origPay = window.renderPayments;
  function decoratePayments() {
    document.querySelectorAll('#paymentsTableBody tr').forEach(function (tr) {
      var idEl = tr.querySelector('.order-id'); if (!idEl || tr.querySelector('.pf-cell')) return;
      var id = parseInt(String(idEl.textContent).replace(/\D/g, ''), 10), x = X[id] || fromRow(id); if (!x) return;
      var box = tr.querySelector('.order-action-group'); if (!box) return;
      var h = '';
      if (isBuyer() || isCoop()) {
        if (receiptable(x) || x.pay_has_receipt) h += sideBlock(id, x, 'supplier');
        else if (!paid(x)) h += isCoop() ? '' : '<div class="pf-note">Pay on delivery orders: the cooperative confirms your payment before delivery.</div>';
      }
      if (x.delivery_fee != null && isBuyer()) h += termsBlock(id, x) + (x.fee_status === 'Paid' ? sideBlock(id, x, 'carrier') : x.agree !== 'Agreed' ? '' : x.received ? sideBlock(id, x, 'carrier') : '<div class="pf-note">Confirm received in Logistics, then pay the delivery fee.</div>');
      if (!h) return;
      var d = document.createElement('div'); d.className = 'pf-cell'; d.innerHTML = h; box.parentNode.appendChild(d);
    });
  }
  if (origPay) window.renderPayments = function (p) {
    var self = this; origPay.apply(self, arguments); decoratePayments();
    pfFetch().then(function (ch) { if (ch) { origPay.call(self, p); decoratePayments(); } });
  };

  /* ---- Logistics page ---- */
  var origNext = window.logisticsNextAction;
  if (origNext) window.logisticsNextAction = function (order) {
    var html = origNext.apply(this, arguments), id = Number(order.id), x = X[id] || {};
    var pay = order.payment_status != null ? order : x;
    if (isCoop() && String(order.status).toLowerCase() === 'confirmed' && !order.carrier_accepted && !paid(pay)) {
      html = html.replace(/<button[^>]*openDispatchModal[^>]*>[\s\S]*?<\/button>/, '<div class="pf-wait">⏳ Confirm the buyer\'s payment first (Payments page). Delivery starts after that.</div>');
    }
    var extra = '';
    if (isCarrier() && String(order.status).toLowerCase() === 'confirmed' && !order.is_open && !order.is_offered && x.agree !== 'Agreed') {
      html = html.replace(/<button[^>]*setDeliveryStatus\(\d+,'In Transit'\)[^>]*>[\s\S]*?<\/button>/, '<div class="pf-wait">⏳ Waiting for the buyer to agree to your terms before you can start</div>');
    }
    if (x.delivery_fee == null && x.carrier_accepted) extra += termsBlock(id, x);
    if (x.delivery_fee != null) {
      extra += termsBlock(id, x);
      var dl = String(order.status).toLowerCase() === 'delivered';
      if (dl && x.agree === 'Agreed') {
        if (isBuyer()) extra += (order.received_at || x.received) ? sideBlock(id, x, 'carrier') : '<div class="pf-note">Confirm received, then pay the delivery fee.</div>';
        if (isCarrier()) extra += (x.fee_status === 'Paid' || x.fee_has_receipt || x.received) ? sideBlock(id, x, 'carrier') : '<div class="pf-wait">⏳ Waiting for the buyer to confirm receipt, then pay</div>';
      }
    }
    return html + extra;
  };
  var origLg = window.renderLogistics;
  if (origLg) window.renderLogistics = function (orders) {
    var self = this; origLg.apply(self, arguments);
    pfFetch().then(function (ch) { if (ch) origLg.call(self, orders); });
  };

  /* ---- carrier asks for the fee when accepting ---- */
  window.carrierAccept = function (id) { pfTermsModal(id, 'accept'); };

  window.pfFetch = pfFetch;
  function watchPayments() {
    var body = document.getElementById('paymentsTableBody');
    if (!body || body.__pfWatch) return;
    body.__pfWatch = true;
    new MutationObserver(function () { try { decoratePayments(); } catch (e) {} }).observe(body, { childList: true });
    try { decoratePayments(); } catch (e) {}
  }
  setInterval(watchPayments, 700);
  pfFetch();
})();
