/* Interconnect - Logistics page: logistics providers (carriers), contact buttons, delivery confirmation.
   Loaded by index.php just before </body>. It replaces renderLogistics / logisticsNextAction.

   Who does what
   - Cooperative : "Choose logistics provider" -> picks a registered provider from the list
                   (every account registered as Logistics appears there). There is no self-delivery.
   - Logistics   : sees open jobs and jobs offered to them -> Accept -> Start delivery -> Mark delivered.
   - Buyer       : "Confirm received" after delivery.
   - Everybody on an order can reach the others: message, email, phone, video call. */
(function () {
  var st = document.createElement('style');
  st.textContent = `
  :root { --cbtn:28px; --cgap:4px; }  /* â† CHANGE THESE TWO: button size and gap between buttons */
  .contact-cell { min-width:0; max-width:100%; }
  .contact-row { margin-bottom:5px; }
  .contact-row:last-child { margin-bottom:0; }
  .contact-name { font-size:12.5px; font-weight:600; color:var(--soil); margin-bottom:2px; line-height:1.25; }
  .contact-role { font-weight:400; color:var(--muted); font-size:11px; }
  .contact-btns { display:flex; flex-wrap:nowrap; gap:var(--cgap); }
  .contact-btn { display:inline-flex; align-items:center; justify-content:center; width:var(--cbtn); height:var(--cbtn); flex:0 0 var(--cbtn); border-radius:8px; border:1px solid rgba(44,26,14,.12); background:var(--cream); font-size:13px; text-decoration:none; cursor:pointer; padding:0; }
  .contact-btn:hover { background:#f3e6cf; }
  .contact-btn.disabled { opacity:.35; pointer-events:none; }
  .received-note { font-size:11px; margin-top:4px; color:#3f7a35; font-weight:600; }
  .await-note { font-size:11px; margin-top:4px; color:var(--muted); }
  .carrier-note { font-size:11px; margin-top:5px; color:var(--bark); }
  .lg-prov { background:var(--white); border:1px solid rgba(44,26,14,.06); border-radius:14px; box-shadow:var(--shadow); padding:16px 18px; margin-bottom:18px; }
  .lg-prov h3 { font-family:'Playfair Display',serif; font-size:16px; color:var(--soil); margin-bottom:10px; display:flex; justify-content:space-between; align-items:center; }
  .lg-prov-list { display:grid; grid-template-columns:repeat(auto-fill,minmax(min(260px,100%),1fr)); gap:12px; }
  .lg-prov-item { border:1px solid rgba(44,26,14,.08); border-radius:12px; padding:12px 14px; background:var(--cream); }
  .lg-prov-item .nm { font-weight:600; color:var(--soil); font-size:14px; }
  .lg-prov-item .meta { font-size:12px; color:var(--muted); margin:2px 0 8px; }
  .lg-statuscell { min-width:130px; }
  .lg-st-top { display:flex; align-items:center; justify-content:space-between; gap:8px; }
  .lg-st-pct { font-size:11px; color:var(--muted); }
  .lg-statuscell .shipment-progress-line { height:5px; margin-top:5px; }
  @media (max-width:1180px) {
  #logisticsTableBody td:nth-child(3)::before { content:'Destination & date'; }
  #logisticsTableBody td:nth-child(4)::before { content:'Status'; }
  #logisticsTableBody td:nth-child(5)::before { content:'Contact'; }
  #logisticsTableBody td:nth-child(6)::before { content:'Action'; }
  #logisticsTableBody td:nth-child(7)::before, #logisticsTableBody td:nth-child(8)::before { content:none; }
  }
  .lg-actions { display:flex; flex-direction:column; align-items:flex-start; gap:6px; }
  .lg-actions .row { display:flex; flex-wrap:wrap; gap:6px; }
  .lg-detail-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:10px; }
  .lg-detail-grid .full { grid-column:1 / -1; }
  .lg-detail-grid .detail-label { font-size:11px; color:var(--muted); text-transform:uppercase; letter-spacing:.6px; }
  .lg-detail-grid .detail-value { font-size:14px; color:var(--soil); margin-top:2px; }
  `;
  document.head.appendChild(st);

  // "Contact" column header
  var body = document.getElementById('logisticsTableBody');
  if (body) {
    var row = body.closest('table').querySelector('thead tr');
    if (row && !row.querySelector('[data-contact]')) {
      var th = document.createElement('th'); th.textContent = 'Contact'; th.setAttribute('data-contact', '1');
      row.insertBefore(th, row.lastElementChild);
    }
  }
})();

/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ registered logistics providers (always visible, even without orders) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
function lgMountProviders() {
  var page = document.getElementById('page-logistics');
  if (!page || document.getElementById('lgProvidersBox')) return;
  var box = document.createElement('div');
  box.id = 'lgProvidersBox';
  box.className = 'lg-prov';
  box.style.display = 'none';
  var grid = page.querySelector('.logistics-stats-grid');
  if (grid) page.insertBefore(box, grid); else page.appendChild(box);
}
async function lgLoadProviders() {
  lgMountProviders();
  var box = document.getElementById('lgProvidersBox');
  if (!box) return;
  if (lgIsCarrier()) { box.style.display = 'none'; return; }   // providers do not need this list
  try {
    var j = await lgPost('api/carrier_actions.php', { action: 'list_carriers', order_id: 0 });
    if (!j.success) { box.style.display = 'none'; return; }
    window.__lgProviders = j.carriers || [];
    var list = window.__lgProviders;
    box.innerHTML = '<h3><span>ðŸšš Registered logistics providers</span><span class="text-muted" style="font-size:12px;font-family:inherit;">' + list.length + '</span></h3>' +
      (list.length ? '<div class="lg-prov-list">' + list.map(function (c) {
        var tel = String(c.phone || '').replace(/[^\d+]/g, '');
        return '<div class="lg-prov-item"><div class="nm">' + escapeHtml(c.name) + '</div>' +
          '<div class="meta">' + escapeHtml([c.organization, c.phone].filter(Boolean).join(' Â· ') || 'â€”') + '</div>' +
          '<div style="margin:-4px 0 8px">' + lgRatingBadge(c.avg_rating, Number(c.review_count)) + '</div>' +
          '<div class="contact-btns">' +
          '<button type="button" class="contact-btn" title="Send a message" onclick="messageUser(' + c.id + ')">ðŸ’¬</button>' +
          (c.email ? '<a class="contact-btn" title="Email" href="mailto:' + escapeHtml(c.email) + '">âœ‰ï¸</a>' : '<span class="contact-btn disabled">âœ‰ï¸</span>') +
          (tel ? '<a class="contact-btn" title="Call ' + escapeHtml(c.phone) + '" href="tel:' + escapeHtml(tel) + '">ðŸ“ž</a>' : '<span class="contact-btn disabled">ðŸ“ž</span>') +
          '<button type="button" class="contact-btn" title="Start a video call" onclick="startDirectVideoCall(' + c.id + ')">ðŸŽ¥</button>' +
          '</div></div>';
      }).join('') + '</div>' : '<div class="text-muted" style="font-size:13px;">No logistics provider has registered yet. They appear here as soon as they register.</div>') +
      (lgIsCoop() ? '<div class="text-muted" style="font-size:11.5px;margin-top:10px;">To use one for an order: press â€œðŸšš Use logistics providerâ€ on a confirmed order below.</div>' : '');
    box.style.display = '';
  } catch (e) { box.style.display = 'none'; }
}
// Video call without an order: a private random room, link sent in Messages.
async function startDirectVideoCall(toId) {
  var rnd = Array.from(crypto.getRandomValues(new Uint8Array(8))).map(function (b) { return b.toString(16).padStart(2, '0'); }).join('');
  var link = 'https://meet.jit.si/Interconnect-' + rnd;
  var win = window.open(link, '_blank', 'noopener');
  try {
    var j = await lgPost('api/send_message.php', { receiver_id: toId, message: 'ðŸŽ¥ Video call invitation: ' + link });
    showToast(j.success ? 'ðŸŽ¥ Call started. They got the link in Messages.' : 'âš ï¸ Call opened, but the invitation was not sent: ' + (j.message || ''));
  } catch (e) { showToast('âš ï¸ Call opened, but the invitation could not be sent.'); }
  if (!win) showToast('âš ï¸ Your browser blocked the call window. Allow pop-ups and try again.');
}

/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ small helpers â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
function lgRole() { return normalizeText(currentOrdersRole); }
function lgIsCarrier() { return lgRole() === 'logistics'; }
function lgIsCoop() { return lgRole() === 'cooperative admin' || lgRole() === 'system admin'; }
function lgRef(id) { return '#ORD-' + String(id).padStart(5, '0'); }
function mapLink(addr) { return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(addr || ''); }
function lgOrder(id) { return (window.__logisticsOrders || []).find(function (o) { return Number(o.id) === Number(id); }); }

async function lgPost(url, data) {
  var fd = new FormData();
  Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
  var r = await fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' });
  var j = await r.json();
  return j;
}
async function lgRun(url, data, okIcon) {
  try {
    var j = await lgPost(url, data);
    showToast((j.success ? (okIcon || 'âœ…') : 'âš ï¸') + ' ' + j.message);
    return j;
  } catch (e) {
    showToast('âš ï¸ Cannot connect to the server.');
    return { success: false };
  } finally {
    loadLogistics();
    if (typeof loadCarrierDash === 'function' && document.getElementById('page-carrierDash') && document.getElementById('page-carrierDash').classList.contains('active')) loadCarrierDash();
  }
}

/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ actions â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
function carrierAccept(id) {
  if (!confirm('Accept delivery job ' + lgRef(id) + '?')) return;
  lgRun('api/carrier_actions.php', { action: 'accept', order_id: id });
}
function carrierDecline(id) {
  if (!confirm('Give up job ' + lgRef(id) + '? It will be open to other providers.')) return;
  lgRun('api/carrier_actions.php', { action: 'decline', order_id: id });
}
function setDeliveryStatus(id, status) {
  var q = status === 'Delivered' ? 'Mark ' + lgRef(id) + ' as delivered to the buyer?' : 'Start delivering ' + lgRef(id) + ' now? (status: In Transit)';
  if (!confirm(q)) return;
  lgRun('api/update_order_status.php', { order_id: id, status: status });
}
async function confirmDelivery(orderId) {
  if (!confirm('Did you receive this order at the delivery address?')) return;
  lgRun('api/confirm_delivery.php', { order_id: orderId });
}

/* Cooperative: ask for a delivery */
function lgEnsureModal(id, html) {
  var el = document.getElementById(id);
  if (!el) {
    el = document.createElement('div');
    el.className = 'modal-overlay';
    el.id = id;
    el.style.zIndex = '250';
    el.addEventListener('click', function (e) { if (e.target === el) el.classList.remove('open'); });
    document.body.appendChild(el);
  }
  el.innerHTML = '<div class="modal" style="width:480px;" onclick="event.stopPropagation()">' + html + '</div>';
  return el;
}
async function openDispatchModal(orderId) {
  var order = lgOrder(orderId);
  if (!order) return;
  var el = lgEnsureModal('modal-lgDispatch',
    '<div class="modal-title">ðŸšš Logistics provider for ' + lgRef(orderId) + '</div>' +
    '<p class="text-muted" style="font-size:13px;line-height:1.6;margin-bottom:10px;">' + escapeHtml(order.product_name || '') + ' â†’ ' + escapeHtml(order.delivery_address || '') + '</p>' +
    '<div class="form-group"><label class="form-label">Registered logistics provider</label>' +
    '<select class="form-control" id="lgCarrierSelect"><option value="">Loadingâ€¦</option></select></div>' +
    '<div class="text-muted" style="font-size:11.5px;margin-bottom:6px;" id="lgCarrierHint">The provider will be notified and must accept the job. After that the provider delivers it and updates the status.</div>' +
    '<div class="modal-footer">' +
    '<button type="button" class="btn btn-ghost" onclick="document.getElementById(\'modal-lgDispatch\').classList.remove(\'open\')">Cancel</button>' +
    '<button type="button" class="btn btn-primary" id="lgSendBtn" onclick="lgSendRequest(' + orderId + ')" disabled>Send request</button></div>');
  el.classList.add('open');
  var sel = document.getElementById('lgCarrierSelect');
  try {
    var j = await lgPost('api/carrier_actions.php', { action: 'list_carriers', order_id: orderId });
    var list = j.carriers || [];
    sel.innerHTML = '';
    if (!list.length) {
      sel.innerHTML = '<option value="">No logistics provider registered yet</option>';
      return;
    }
    list.forEach(function (c) {
      var o = document.createElement('option');
      o.value = c.id;
      o.textContent = c.name + (c.organization ? ' â€” ' + c.organization : '') + (c.phone ? ' (' + c.phone + ')' : '') + (Number(c.review_count) ? '  â˜… ' + Number(c.avg_rating).toFixed(1) + ' (' + c.review_count + ')' : '  â€” no ratings yet');
      if (Number(order.carrier_id) === Number(c.id)) o.selected = true;
      sel.appendChild(o);
    });
    document.getElementById('lgSendBtn').disabled = false;
  } catch (e) { sel.innerHTML = '<option value="">Could not load providers</option>'; }
}
async function lgSendRequest(orderId) {
  var carrierId = document.getElementById('lgCarrierSelect').value;
  if (!carrierId) return;
  document.getElementById('modal-lgDispatch').classList.remove('open');
  lgRun('api/carrier_actions.php', { action: 'request_delivery', order_id: orderId, carrier_id: carrierId }, 'ðŸšš');
}

/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ contact: message / email / phone / video â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
async function messageUser(userId) {
  navigate('messages', document.querySelector('.nav-item[onclick*="\'messages\'"]'));
  try { await loadMessageContacts(); await openConversation(userId); } catch (e) { console.error(e); }
}
// Free video room (Jitsi Meet). The room name contains a private key, so only people who got the link can join.
async function startVideoCall(orderId, toId) {
  var order = lgOrder(orderId);
  if (!order) return;
  var link = 'https://meet.jit.si/Interconnect-ORD' + String(orderId).padStart(5, '0') + '-' + order.video_token;
  var win = window.open(link, '_blank', 'noopener');
  try {
    var j = await lgPost('api/send_message.php', { receiver_id: toId, message: 'ðŸŽ¥ Video call invitation for order ' + lgRef(orderId) + ': ' + link });
    showToast(j.success ? 'ðŸŽ¥ Call started. They got the link in Messages.' : 'âš ï¸ Call opened, but the invitation was not sent: ' + (j.message || ''));
  } catch (e) { showToast('âš ï¸ Call opened, but the invitation could not be sent.'); }
  if (!win) showToast('âš ï¸ Your browser blocked the call window. Allow pop-ups and try again.');
}
function lgContactRow(p, orderId) {
  var tel = String(p.phone || '').replace(/[^\d+]/g, '');
  var mail = p.email ? '<a class="contact-btn" title="Email ' + escapeHtml(p.name) + '" href="mailto:' + escapeHtml(p.email) + '?subject=' + encodeURIComponent('Order ' + lgRef(orderId)) + '">âœ‰ï¸</a>' : '<span class="contact-btn disabled">âœ‰ï¸</span>';
  var call = tel ? '<a class="contact-btn" title="Call ' + escapeHtml(p.phone) + '" href="tel:' + escapeHtml(tel) + '">ðŸ“ž</a>' : '<span class="contact-btn disabled">ðŸ“ž</span>';
  return '<div class="contact-row"><div class="contact-name">' + escapeHtml(p.name) + ' <span class="contact-role">' + p.label + '</span></div><div class="contact-btns">' +
    '<button type="button" class="contact-btn" title="Send a message" onclick="messageUser(' + p.id + ')">ðŸ’¬</button>' + mail + call +
    '<button type="button" class="contact-btn" title="Start a video call" onclick="startVideoCall(' + orderId + ',' + p.id + ')">ðŸŽ¥</button></div></div>';
}
// Communication on this page is only with the registered logistics provider of the order:
//   cooperative / buyer  -> the provider (once one is chosen)
//   provider             -> the cooperative and the buyer of the jobs they accepted
function lgParties(order) {
  var role = lgRole();

  var carrier = order.carrier_id
    ? { id: Number(order.carrier_id), name: order.carrier_name || 'Logistics', email: order.carrier_email, phone: order.carrier_phone, label: 'Logistics' } : null;
  if (role === 'logistics') {
    if (!order.carrier_accepted || order.is_open || order.is_offered) return [];
    var coop = { id: Number(order.supplier_id), name: order.supplier_name || 'Cooperative', email: order.supplier_email, phone: order.supplier_phone, label: 'Cooperative' };
    var buyer = { id: Number(order.user_id), name: order.buyer_name || 'Buyer', email: order.buyer_email, phone: order.buyer_phone, label: 'Buyer' };
    // one contact only: the cooperative while collecting the goods, the buyer once the goods are on the way / delivered
    var stg = normalizeText(order.status);
    return (stg === 'in transit' || stg === 'delivered') ? [buyer] : [coop];
  }
  if (carrier && (order.carrier_accepted || role === 'cooperative admin' || role === 'system admin')) return [carrier];
  return [];
}
function orderContactCell(order) {
  var parties = lgParties(order);
  if (!parties.length) return '<div class="await-note">' + (lgIsCarrier() ? 'Accept the job to see contacts' : 'Available once a logistics provider is chosen') + '</div>';
  var fin2 = normalizeText(order.status);
  return (fin2 === 'delivered' ? '<div class="received-note" style="margin-bottom:6px">âœ“ Delivery completed</div>' : '') + '<div class="contact-cell">' + parties.map(function (p) { return lgContactRow(p, Number(order.id)); }).join('') + '</div>';
}

/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ job details (for providers) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
function lgDetails(id) {
  var o = lgOrder(id);
  if (!o) return;
  var pickup = [o.supplier_org || o.supplier_name, o.pickup_location].filter(Boolean).join(' â€” ') || '-';
  var el = lgEnsureModal('modal-lgDetails',
    '<div class="modal-title">ðŸ“¦ Delivery job ' + lgRef(id) + '</div>' +
    '<div class="lg-detail-grid">' +
    '<div><div class="detail-label">Product</div><div class="detail-value">' + escapeHtml(o.product_name || '-') + '</div></div>' +
    '<div><div class="detail-label">Quantity</div><div class="detail-value">' + Number(o.quantity || 0).toLocaleString() + ' ' + escapeHtml(productUnitLabel(o.unit || 'kg')) + '</div></div>' +
    '<div class="full"><div class="detail-label">Pick up from</div><div class="detail-value">' + escapeHtml(pickup) + '</div></div>' +
    '<div class="full"><div class="detail-label">Deliver to</div><div class="detail-value">' + escapeHtml(o.delivery_address || '-') + ' <a href="' + mapLink(o.delivery_address) + '" target="_blank" rel="noopener">ðŸ“ map</a></div></div>' +
    '<div><div class="detail-label">Delivery date</div><div class="detail-value">' + formatOrderDate(o.delivery_date) + '</div></div>' +
    '<div><div class="detail-label">Status</div><div class="detail-value">' + escapeHtml(o.status || '') + '</div></div>' +
    (o.special_instructions ? '<div class="full"><div class="detail-label">Notes</div><div class="detail-value">' + escapeHtml(o.special_instructions) + '</div></div>' : '') +
    '</div><div class="modal-footer"><button type="button" class="btn btn-primary" onclick="document.getElementById(\'modal-lgDetails\').classList.remove(\'open\')">Close</button></div>');
  el.classList.add('open');
}
function lgViewBtn(id) {
  return lgIsCarrier()
    ? '<button type="button" class="btn btn-ghost btn-sm" onclick="lgDetails(' + id + ')">Details</button>'
    : '<button type="button" class="btn btn-ghost btn-sm" onclick="viewOrderDetails(' + id + ')">View</button>';
}

/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ buttons in the Action column â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
function logisticsNextAction(order) {
  var status = normalizeText(order.status || 'Pending');
  var id = Number(order.id || 0);
  var view = lgViewBtn(id);
  var accepted = !!order.carrier_accepted;
  var rows = [];

  if (lgIsCarrier()) {
    if (order.is_open) rows.push('<button type="button" class="btn btn-primary btn-sm" onclick="carrierAccept(' + id + ')">âœ“ Accept job</button>');
    else if (order.is_offered) rows.push('<button type="button" class="btn btn-primary btn-sm" onclick="carrierAccept(' + id + ')">âœ“ Accept</button><button type="button" class="btn btn-ghost btn-sm" onclick="carrierDecline(' + id + ')">Decline</button>');
    else if (status === 'confirmed') rows.push('<button type="button" class="btn btn-primary btn-sm" onclick="setDeliveryStatus(' + id + ',\'In Transit\')">â–¶ Start delivery</button><button type="button" class="btn btn-ghost btn-sm" onclick="carrierDecline(' + id + ')">Release</button>');
    else if (status === 'in transit') rows.push('<button type="button" class="btn btn-primary btn-sm" onclick="setDeliveryStatus(' + id + ',\'Delivered\')">âœ“ Mark delivered</button>');
    else if (status === 'delivered') rows.push(order.received_at ? '<div class="received-note">âœ“ Buyer confirmed receipt</div>' : '<div class="await-note">Waiting for buyer to confirm</div>');
    return '<div class="lg-actions"><div class="row">' + rows.join('') + '</div>' + view + '</div>';
  }

  if (lgIsCoop()) {
    if (status === 'confirmed') {
      if (accepted) rows.push('<div class="carrier-note">Logistics provider is handling this</div>');
      else rows.push('<button type="button" class="btn btn-primary btn-sm" onclick="openDispatchModal(' + id + ')">ðŸšš ' + (order.carrier_id ? 'Change provider' : 'Choose logistics provider') + '</button>');
    } else if (status === 'delivered') {
      rows.push(order.received_at ? '<div class="received-note">âœ“ Buyer confirmed receipt</div>' : '<div class="await-note">Waiting for buyer to confirm</div>');
    }
    return '<div class="lg-actions"><div class="row">' + rows.join('') + '</div>' + view + '</div>';
  }

  // buyer
  if (status === 'delivered') {
    rows.push(order.received_at ? '<div class="received-note">âœ“ Received</div>' : '<button type="button" class="btn btn-primary btn-sm" onclick="confirmDelivery(' + id + ')">âœ“ Confirm received</button>');
    if (order.carrier_id) {
      rows.push(order.carrier_rating
        ? '<div class="received-note" title="Your rating">' + lgStars(order.carrier_rating) + '</div>'
        : '<button type="button" class="btn btn-ghost btn-sm" onclick="openRateModal(' + id + ')">â­ Rate provider</button>');
    }
  }
  return '<div class="lg-actions"><div class="row">' + rows.join('') + '</div>' + view + '</div>';
}

/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ the table â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
function lgCarrierNote(order) {
  if (lgIsCarrier()) {
    if (order.is_open) return '<div class="carrier-note">ðŸ”Ž Open job</div>';
    if (order.is_offered) return '<div class="carrier-note">ðŸ“¨ Offered to you</div>';
    return '<div class="carrier-note">ðŸšš Your delivery</div>';
  }
  if (order.carrier_id && order.carrier_accepted) return '<div class="carrier-note">ðŸšš ' + escapeHtml(order.carrier_name || 'Logistics') + '</div>';
  if (order.carrier_id) return '<div class="carrier-note">ðŸ“¨ Offered to ' + escapeHtml(order.carrier_name || 'a provider') + '</div>';
  if (order.dispatched_at && normalizeText(order.status) === 'confirmed') return '<div class="carrier-note">ðŸ”Ž Open to all providers</div>';
  return '';
}

function renderLogistics(orders) {
  window.__logisticsOrders = orders;
  lgLoadProviders();
  var body = document.getElementById('logisticsTableBody');
  if (!body) return;
  // Status and Progress share one column
  var hr = body.closest('table').querySelector('thead tr');
  if (hr) Array.prototype.slice.call(hr.children).forEach(function (th) {
    var t = th.textContent.trim();
    if (t === 'Progress' || t === 'Delivery Date') th.remove();
    else if (t === 'Destination') th.textContent = 'Destination & Date';
  });
  var carrier = lgIsCarrier();
  var count = function (fn) { return orders.filter(fn).length; };
  var st = function (o) { return normalizeText(o.status); };
  var set = function (id, val) { var el = document.getElementById(id); if (el) el.textContent = val; };

  if (carrier) {
    set('logisticsActiveCount', count(function (o) { return !o.is_open && !o.is_offered && st(o) !== 'delivered'; }));
    set('logisticsPendingCount', count(function (o) { return o.is_open || o.is_offered; }));
  } else {
    set('logisticsPendingCount', count(function (o) { return st(o) === 'pending'; }));
    set('logisticsActiveCount', count(function (o) { return st(o) === 'confirmed' || st(o) === 'in transit'; }));
  }
  set('logisticsTransitCount', count(function (o) { return st(o) === 'in transit'; }));
  set('logisticsDeliveredCount', count(function (o) { return st(o) === 'delivered'; }));
  set('logisticsResultCount', orders.length + ' order' + (orders.length === 1 ? '' : 's'));

  var labels = document.querySelectorAll('.logistics-stat-label');
  var names = carrier ? ['My Active Jobs', 'Open / Offered Jobs', 'In Transit', 'Delivered'] : ['Active Shipments', 'Pending Confirmation', 'In Transit', 'Delivered'];
  labels.forEach(function (el, i) { if (names[i]) el.textContent = names[i]; });
  var sub = document.getElementById('logisticsSubtitle');
  if (sub) sub.textContent = carrier ? 'Accept delivery jobs, collect from the cooperative and deliver to the buyer'
    : (lgIsCoop() ? 'Send confirmed orders for delivery and follow them to the buyer' : 'Track your orders and confirm when they arrive');

  if (!orders.length) {
    body.innerHTML = '<tr><td colspan="6"><div class="logistics-empty"><div class="order-empty-icon">' + (carrier ? 'ðŸšš' : 'ðŸ“¦') + '</div><h3 style="font-family:\'Playfair Display\',serif;margin-bottom:6px;color:var(--soil);">' +
      (carrier ? 'No delivery jobs yet' : 'No deliveries found') + '</h3><p class="text-muted">' +
      (carrier ? 'When a cooperative requests a delivery, the job appears here.' : 'Orders will appear here after they are placed.') + '</p></div></td></tr>';
    return;
  }

  body.innerHTML = orders.map(function (order) {
    var id = Number(order.id || 0);
    var status = order.status || 'Pending';
    var pct = logisticsProgress(status);
    var unit = escapeHtml(productUnitLabel(order.unit || 'kg'));
    var qty = Number(order.quantity || 0).toLocaleString();
    var from = [order.supplier_org || order.supplier_name, order.pickup_location].filter(Boolean).join(', ');
    var meta = carrier ? ('From ' + escapeHtml(from || '-')) : escapeHtml(orderPartyName(order));
    return '<tr>' +
      '<td><span class="shipment-id">SHP-' + String(id).padStart(5, '0') + '</span><div class="order-meta">' + lgRef(id) + '</div></td>' +
      '<td><span class="order-product-name">' + escapeHtml(order.product_name || '-') + '</span><div class="order-meta">' + qty + ' ' + unit + ' Â· ' + meta + '</div></td>' +
      '<td>' + escapeHtml(order.delivery_address || '-') + (order.delivery_address ? '<div class="order-meta"><a href="' + mapLink(order.delivery_address) + '" target="_blank" rel="noopener">ðŸ“ Open map</a></div>' : '') + '<div class="order-meta lg-date">ðŸ“… ' + formatOrderDate(order.delivery_date) + '</div></td>' +
      '<td class="lg-statuscell"><div class="lg-st-top"><span class="badge ' + logisticsStatusClass(status) + '">' + escapeHtml(status) + '</span><strong class="lg-st-pct">' + pct + '%</strong></div>' +
      '<div class="shipment-progress-line"><div class="shipment-progress-fill" style="width:' + pct + '%"></div></div>' + lgCarrierNote(order) + '</td>' +
      '<td>' + orderContactCell(order) + '</td>' +
      '<td>' + logisticsNextAction(order) + '</td></tr>';
  }).join('');
}



/* â•â•â•â•â•â•â•â•â•â•â•â•â• Rating the logistics provider â•â•â•â•â•â•â•â•â•â•â•â•â• */
function lgStars(n, size) {
  n = Math.round(Number(n) || 0);
  return '<span style="color:#d99a00;letter-spacing:1px;' + (size ? 'font-size:' + size + 'px;' : '') + '">' + 'â˜…'.repeat(n) + '<span style="color:#d8cdb8">' + 'â˜…'.repeat(5 - n) + '</span></span>';
}
function lgRatingBadge(avg, cnt) {
  if (!cnt) return '<span class="text-muted" style="font-size:11.5px">No ratings yet</span>';
  return '<span style="font-size:12px;font-weight:600;color:var(--soil)">â˜… ' + Number(avg).toFixed(1) + '</span> <span class="text-muted" style="font-size:11.5px">(' + cnt + ')</span>';
}
var lgRateValue = 0;
function openRateModal(orderId) {
  var o = lgOrder(orderId);
  if (!o) return;
  lgRateValue = 0;
  var el = lgEnsureModal('modal-lgRate',
    '<div class="modal-title">â­ Rate ' + escapeHtml(o.carrier_name || 'the logistics provider') + '</div>' +
    '<p class="text-muted" style="font-size:13px;margin-bottom:10px;">' + lgRef(orderId) + ' Â· ' + escapeHtml(o.product_name || '') + '</p>' +
    '<div id="lgRateStars" style="display:flex;gap:6px;justify-content:center;font-size:38px;margin:6px 0 12px;">' +
    [1, 2, 3, 4, 5].map(function (i) { return '<span data-v="' + i + '" role="button" tabindex="0" style="cursor:pointer;color:#d8cdb8;user-select:none" onclick="lgPickStar(' + i + ')">â˜…</span>'; }).join('') + '</div>' +
    '<div class="form-group"><label class="form-label">Comment (optional)</label><textarea class="form-control" id="lgRateText" rows="3" maxlength="1000" placeholder="Was the delivery on time and safe?"></textarea></div>' +
    '<div class="modal-footer"><button type="button" class="btn btn-ghost" onclick="document.getElementById(\'modal-lgRate\').classList.remove(\'open\')">Cancel</button>' +
    '<button type="button" class="btn btn-primary" onclick="lgSubmitRating(' + orderId + ')">Submit rating</button></div>');
  el.classList.add('open');
}
function lgPickStar(v) {
  lgRateValue = v;
  document.querySelectorAll('#lgRateStars span').forEach(function (e) { e.style.color = Number(e.getAttribute('data-v')) <= v ? '#d99a00' : '#d8cdb8'; });
}
async function lgSubmitRating(orderId) {
  if (!lgRateValue) { showToast('âš ï¸ Please choose 1 to 5 stars.'); return; }
  var text = (document.getElementById('lgRateText') || {}).value || '';
  document.getElementById('modal-lgRate').classList.remove('open');
  await lgRun('api/carrier_reviews.php', { action: 'submit', order_id: orderId, rating: lgRateValue, review_text: text }, 'â­');
}

/* â•â•â•â•â•â•â•â•â•â•â•â•â• Carrier Dashboard â•â•â•â•â•â•â•â•â•â•â•â•â• */
(function () {
  var css = document.createElement('style');
  css.textContent = '.cd-grid{display:grid;grid-template-columns:repeat(4,1fr)}' +
    '@media(max-width:900px){.cd-grid{grid-template-columns:repeat(2,1fr)}}' +
    '.cd-job{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:12px 0;border-bottom:1px solid rgba(44,26,14,.08)}' +
    '.cd-job:last-child{border-bottom:0}.cd-job .t{font-weight:600;color:var(--soil)}.cd-job .m{font-size:12px;color:var(--muted);margin-top:2px}' +
    '.cd-job .b{display:flex;gap:6px;flex-wrap:wrap}.cd-empty{padding:14px 22px;color:var(--muted);font-size:13px}#cdOpenList,#cdActiveList,#cdReviews{padding:4px 22px 8px}#cdOpenList.cd-empty,#cdActiveList.cd-empty,#cdReviews.cd-empty{padding:14px 22px}';
  document.head.appendChild(css);

  var main = document.querySelector('.page-content');
  if (main && !document.getElementById('page-carrierDash')) {
    var pg = document.createElement('div');
    pg.className = 'page'; pg.id = 'page-carrierDash';
    pg.innerHTML = '<div class="section-head"><div><h2 id="cdGreeting">Delivery Dashboard</h2><p>Your delivery jobs at a glance</p></div>' +
      '<button class="btn btn-primary" type="button" onclick="loadCarrierDash()">â†» Refresh</button></div>' +
      '<div class="cd-grid">' +
      '<div class="stat-card amber"><div class="stat-icon">ðŸ”Ž</div><div class="stat-val" id="cdOpen">0</div><div class="stat-label">Open jobs</div></div>' +
      '<div class="stat-card blue"><div class="stat-icon">âœ…</div><div class="stat-val" id="cdAccepted">0</div><div class="stat-label">Accepted (ready to start)</div></div>' +
      '<div class="stat-card red"><div class="stat-icon">ðŸšš</div><div class="stat-val" id="cdTransit">0</div><div class="stat-label">In transit</div></div>' +
      '<div class="stat-card green"><div class="stat-icon">ðŸ“¦</div><div class="stat-val" id="cdDone">0</div><div class="stat-label">Completed</div></div></div>' +
      '<div class="card"><div class="card-header"><h3>â­ My rating</h3><span id="cdRatingSummary" class="text-muted" style="font-size:13px">â€”</span></div><div id="cdReviews" class="cd-empty">No ratings yet.</div></div>' +
      '<div class="card"><div class="card-header"><h3>Open &amp; offered jobs</h3></div><div id="cdOpenList" class="cd-empty">Loadingâ€¦</div></div>' +
      '<div class="card"><div class="card-header"><h3>My active deliveries</h3><a href="#" onclick="navigate(\'logistics\',document.querySelector(\'.nav-item[onclick*=&quot;logistics&quot;]\'));return false;" style="font-size:13px">All jobs â†’</a></div><div id="cdActiveList" class="cd-empty">Loadingâ€¦</div></div>';
    main.appendChild(pg);
  }
  var nav = document.querySelector('.sidebar-nav');
  if (nav && !document.getElementById('navCarrierDash')) {
    var ni = document.createElement('div');
    ni.className = 'nav-item'; ni.id = 'navCarrierDash'; ni.style.display = 'none';
    ni.setAttribute('data-carrier-only', '');
    ni.setAttribute('onclick', "navigate('carrierDash',this)");
    ni.innerHTML = '<span class="nav-icon">ðŸ“Š</span> Dashboard';
    nav.insertBefore(ni, nav.firstElementChild.nextSibling);
  }
})();

function cdJob(o, open) {
  var id = Number(o.id);
  var from = [o.supplier_org || o.supplier_name, o.pickup_location].filter(Boolean).join(', ') || '-';
  var st = normalizeText(o.status), btn = '';
  if (open) btn = '<button type="button" class="btn btn-primary btn-sm" onclick="carrierAccept(' + id + ')">âœ“ Accept</button>';
  else if (st === 'confirmed') btn = '<button type="button" class="btn btn-primary btn-sm" onclick="setDeliveryStatus(' + id + ',\'In Transit\')">â–¶ Start delivery</button>';
  else if (st === 'in transit') btn = '<button type="button" class="btn btn-primary btn-sm" onclick="setDeliveryStatus(' + id + ',\'Delivered\')">âœ“ Mark delivered</button>';
  return '<div class="cd-job"><div><div class="t">' + escapeHtml(o.product_name || '-') + ' Â· ' + Number(o.quantity || 0).toLocaleString() + ' ' + escapeHtml(productUnitLabel(o.unit || 'kg')) + '</div>' +
    '<div class="m">' + lgRef(id) + ' Â· From ' + escapeHtml(from) + ' â†’ ' + escapeHtml(o.delivery_address || '-') + '</div></div>' +
    '<div class="b">' + btn + '<button type="button" class="btn btn-ghost btn-sm" onclick="lgDetails(' + id + ')">Details</button></div></div>';
}
async function loadCarrierDash() {
  try {
    var r = await fetch('api/get_my_orders.php', { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
    var j = await r.json();
    if (!r.ok || !j.success) throw new Error(j.message || 'Could not load jobs.');
    var orders = Array.isArray(j.orders) ? j.orders : [];
    window.__logisticsOrders = orders;
    var st = function (o) { return normalizeText(o.status); };
    var mine = function (o) { return !o.is_open && !o.is_offered; };
    var open = orders.filter(function (o) { return o.is_open || o.is_offered; });
    var accepted = orders.filter(function (o) { return mine(o) && st(o) === 'confirmed'; });
    var transit = orders.filter(function (o) { return mine(o) && st(o) === 'in transit'; });
    var done = orders.filter(function (o) { return mine(o) && st(o) === 'delivered'; });
    var set = function (id, v) { var e = document.getElementById(id); if (e) e.textContent = v; };
    set('cdOpen', open.length); set('cdAccepted', accepted.length); set('cdTransit', transit.length); set('cdDone', done.length);
    var ol = document.getElementById('cdOpenList'), al = document.getElementById('cdActiveList');
    ol.className = open.length ? '' : 'cd-empty';
    ol.innerHTML = open.length ? open.map(function (o) { return cdJob(o, true); }).join('') : 'No open jobs right now.';
    var act = accepted.concat(transit);
    al.className = act.length ? '' : 'cd-empty';
    al.innerHTML = act.length ? act.map(function (o) { return cdJob(o, false); }).join('') : 'No active deliveries.';
    loadCarrierRatings();
  } catch (e) {
    var ol2 = document.getElementById('cdOpenList');
    if (ol2) { ol2.className = 'cd-empty'; ol2.textContent = 'âš ï¸ ' + (e.message || 'Could not load jobs.'); }
  }
}

async function loadCarrierRatings() {
  try {
    var r = await fetch('api/carrier_reviews.php', { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
    var j = await r.json();
    if (!j.success) return;
    var sum = document.getElementById('cdRatingSummary'), box = document.getElementById('cdReviews');
    if (!sum || !box) return;
    sum.innerHTML = j.review_count ? lgStars(j.avg_rating, 16) + ' <strong>' + Number(j.avg_rating).toFixed(1) + '</strong> (' + j.review_count + ')' : 'No ratings yet';
    var list = (j.reviews || []).slice(0, 5);
    box.className = list.length ? '' : 'cd-empty';
    box.innerHTML = list.length ? list.map(function (v) {
      return '<div class="cd-job"><div><div class="t">' + lgStars(v.rating) + '</div><div class="m">' + escapeHtml(v.review_text || 'No written comment.') + '</div></div>' +
        '<div class="m">' + escapeHtml(v.reviewer_name || 'Buyer') + ' Â· ' + lgRef(v.order_id) + '</div></div>';
    }).join('') : 'No ratings yet.';
  } catch (e) { /* ratings are optional on the dashboard */ }
}

/* load product management (owner can edit products) */
(function(){var s=document.createElement('script');s.src='products-manage.js?v='+Date.now();document.body.appendChild(s);})();
(function(){var s=document.createElement('script');s.src='payments-flow.js?v='+Date.now();document.body.appendChild(s);})();
(function(){var s=document.createElement('script');s.src='login-role.js?v='+Date.now();document.body.appendChild(s);})();
(function(){var s=document.createElement('script');s.src='ui-polish.js?v='+Date.now();document.body.appendChild(s);})();
(function(){var s=document.createElement('script');s.src='admin-ui.js?v='+Date.now();document.body.appendChild(s);})();
(function(){var s=document.createElement('script');s.src='admin-manage.js?v='+Date.now();document.body.appendChild(s);})();
(function(){var s=document.createElement('script');s.src='admin-profile.js?v='+Date.now();document.body.appendChild(s);})();
(function(){var s=document.createElement('script');s.src='ux-extras.js?v='+Date.now();document.body.appendChild(s);})();
(function(){var s=document.createElement('script');s.src='track-dash.js?v='+Date.now();document.body.appendChild(s);})();
(function(){var s=document.createElement('script');s.src='role-cleanup.js?v='+Date.now();document.body.appendChild(s);})();
(function(){var s=document.createElement('script');s.src='ui-tweaks.js?v='+Date.now();document.body.appendChild(s);})();
(function(){var s=document.createElement('script');s.src='lang-more.js?v='+Date.now();document.body.appendChild(s);})();

