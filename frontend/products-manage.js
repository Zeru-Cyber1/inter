/* Interconnect - product management for the owner cooperative.
   Adds "Edit" + quick status buttons on the owner's product cards / detail modal.
   Server decides ownership (product.can_edit from api/get_products.php, re-checked in api/update_product.php). */
(function () {
  if (window.__pmLoaded) return; window.__pmLoaded = true;
  var st = document.createElement('style');
  st.textContent = '.pm-row{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}.pm-row .btn{flex:1 1 auto}' +
    '.pm-img{max-width:100%;max-height:140px;border-radius:8px;display:block;margin-bottom:8px}' +
    '.pm-grid{display:grid;grid-template-columns:1fr 1fr;gap:var(--gap,10px)}@media(max-width:520px){.pm-grid{grid-template-columns:1fr}}';
  document.head.appendChild(st);

  var STATUS = { 'Available': 'Available', 'Out of Stock': 'Sold out', 'Unavailable': 'Unavailable (paused)' };
  function statusLabel(s) { return STATUS[s] || s || 'Available'; }
  function esc(v) { return (window.escapeHtml ? window.escapeHtml(v) : String(v == null ? '' : v)); }
  function byId(id) { return (window.getProductById ? window.getProductById(id) : null); }

  // Show the status in friendly words.
  function fixLabels(root) {
    (root || document).querySelectorAll('.product-info strong').forEach(function (el) {
      if (el.textContent.trim() === 'Out of Stock') el.textContent = 'Sold out';
    });
  }

  var origRender = window.renderProducts;
  window.renderProducts = function (products) {
    origRender.apply(this, arguments);
    var box = document.getElementById('productsContainer'); if (!box) return;
    box.querySelectorAll('.product-card').forEach(function (card) {
      var p = byId(card.getAttribute('data-product-id'));
      if (!p || !p.can_edit) return;
      var info = card.querySelector('.product-info');
      var row = document.createElement('div'); row.className = 'pm-row';
      row.innerHTML = '<button type="button" class="btn btn-ghost btn-sm" onclick="pmEdit(' + Number(p.id) + ')">✏️ Edit</button>' +
        (p.status === 'Available'
          ? '<button type="button" class="btn btn-ghost btn-sm" onclick="pmQuick(' + Number(p.id) + ',\'Out of Stock\')">🚫 Mark sold out</button>'
          : '<button type="button" class="btn btn-ghost btn-sm" onclick="pmQuick(' + Number(p.id) + ',\'Available\')">✅ Mark available</button>');
      info.appendChild(row);
    });
    fixLabels(box);
  };

  var origView = window.viewProduct;
  window.viewProduct = function (id) {
    origView.apply(this, arguments);
    var p = byId(id), c = document.getElementById('productDetailsContent');
    if (!p || !c) return;
    c.querySelectorAll('.detail-value').forEach(function (el) { if (el.textContent.trim() === 'Out of Stock') el.textContent = 'Sold out'; });
    var old = document.getElementById('pmDetailEdit'); if (old) old.remove();
    if (p.can_edit) {
      var b = document.createElement('button');
      b.type = 'button'; b.id = 'pmDetailEdit'; b.className = 'btn btn-outline';
      b.textContent = '✏️ Edit product';
      b.onclick = function () { document.getElementById('modal-productDetails').classList.remove('open'); pmEdit(p.id); };
      var foot = document.querySelector('#modal-productDetails .modal-footer');
      if (foot) foot.insertBefore(b, foot.firstChild);
    }
  };

  function ensureModal() {
    if (document.getElementById('modal-pmEdit')) return;
    var d = document.createElement('div');
    d.className = 'modal-overlay'; d.id = 'modal-pmEdit';
    d.onclick = function (e) { if (e.target === d) d.classList.remove('open'); };
    d.innerHTML =
      '<div class="modal" style="width:560px;max-height:90vh;overflow-y:auto;" onclick="event.stopPropagation()">' +
      '<div class="modal-title">✏️ Edit product</div>' +
      '<div class="alert" id="pmBanner"></div>' +
      '<form id="pmForm" onsubmit="return pmSave(event)">' +
      '<input type="hidden" id="pmId">' +
      '<div class="form-group"><label class="form-label">Product</label><div id="pmName" style="font-weight:600"></div></div>' +
      '<div class="pm-grid">' +
      '<div class="form-group"><label class="form-label">Status</label><select class="form-control" id="pmStatus">' +
      '<option value="Available">Available</option><option value="Out of Stock">Sold out</option><option value="Unavailable">Unavailable (paused)</option></select></div>' +
      '<div class="form-group"><label class="form-label">Quality grade</label><select class="form-control" id="pmGrade">' +
      '<option value="A">Grade A</option><option value="B">Grade B</option><option value="C">Grade C</option></select></div>' +
      '<div class="form-group"><label class="form-label">Quantity in stock</label><input class="form-control" id="pmQty" type="number" min="0" step="any"></div>' +
      '<div class="form-group"><label class="form-label">Unit</label><select class="form-control" id="pmUnit">' +
      '<option value="Kg">kg</option><option value="Ton">ton</option><option value="Litre">litre</option><option value="Piece">piece</option></select></div>' +
      '<div class="form-group"><label class="form-label">Price (ETB/unit)</label><input class="form-control" id="pmPrice" type="number" min="0" step="0.01"></div>' +
      '<div class="form-group"><label class="form-label">Location</label><input class="form-control" id="pmLoc" maxlength="150"></div>' +
      '</div>' +
      '<div class="form-group"><label class="form-label">Description</label><textarea class="form-control" id="pmDesc" rows="3"></textarea></div>' +
      '<div class="form-group"><label class="form-label">Picture</label><div id="pmImgBox"></div>' +
      '<input class="form-control" id="pmImage" type="file" accept="image/jpeg,image/png,image/webp">' +
      '<label style="font-size:12.5px;display:flex;gap:6px;align-items:center;margin-top:6px"><input type="checkbox" id="pmRemoveImg"> Remove current picture</label>' +
      '<div class="text-muted" style="font-size:12px;margin-top:4px">JPG, PNG or WebP, max 3 MB.</div></div>' +
      '<div class="modal-footer"><button type="button" class="btn btn-ghost" onclick="document.getElementById(\'modal-pmEdit\').classList.remove(\'open\')">Cancel</button>' +
      '<button type="submit" class="btn btn-primary" id="pmSaveBtn">Save changes</button></div></form></div>';
    document.body.appendChild(d);
  }

  window.pmEdit = function (id) {
    var p = byId(id); if (!p) return;
    ensureModal();
    var set = function (i, v) { document.getElementById(i).value = v; };
    set('pmId', p.id); set('pmStatus', p.status || 'Available'); set('pmGrade', p.quality_grade || 'A');
    set('pmQty', Number(p.quantity || 0)); set('pmPrice', Number(p.price || 0)); set('pmLoc', p.location || ''); set('pmDesc', p.description || '');
    var u = String(p.unit || 'Kg'); u = u.charAt(0).toUpperCase() + u.slice(1).toLowerCase(); set('pmUnit', u);
    document.getElementById('pmName').textContent = p.product_name || '';
    document.getElementById('pmImage').value = ''; document.getElementById('pmRemoveImg').checked = false;
    document.getElementById('pmImgBox').innerHTML = p.image_url ? '<img class="pm-img" src="' + esc(p.image_url) + '" alt="">' : '<div class="text-muted" style="font-size:12.5px;margin-bottom:6px">No picture yet.</div>';
    document.getElementById('pmBanner').className = 'alert';
    document.getElementById('modal-pmEdit').classList.add('open');
  };

  async function send(fd) {
    var r = await fetch('api/update_product.php', { method: 'POST', body: fd });
    var j = await r.json().catch(function () { return {}; });
    if (!r.ok || !j.success) throw new Error(j.message || 'Could not update the product.');
    return j;
  }

  window.pmSave = async function (e) {
    e.preventDefault();
    var b = document.getElementById('pmBanner'), btn = document.getElementById('pmSaveBtn');
    var fd = new FormData();
    fd.append('product_id', document.getElementById('pmId').value);
    [['status', 'pmStatus'], ['quality_grade', 'pmGrade'], ['quantity', 'pmQty'], ['unit', 'pmUnit'], ['price', 'pmPrice'], ['location', 'pmLoc'], ['description', 'pmDesc']]
      .forEach(function (m) { fd.append(m[0], document.getElementById(m[1]).value); });
    var f = document.getElementById('pmImage').files[0];
    if (f) fd.append('image', f); else if (document.getElementById('pmRemoveImg').checked) fd.append('remove_image', '1');
    try {
      btn.disabled = true; btn.textContent = 'Saving...';
      await send(fd);
      document.getElementById('modal-pmEdit').classList.remove('open');
      if (window.showToast) showToast('✅ Product updated.');
      if (window.loadProducts) await loadProducts();
    } catch (err) {
      b.textContent = err.message; b.className = 'alert error show';
    } finally { btn.disabled = false; btn.textContent = 'Save changes'; }
    return false;
  };

  window.pmQuick = async function (id, status) {
    var fd = new FormData(); fd.append('product_id', id); fd.append('status', status);
    var p = byId(id);
    if (status === 'Available' && p && Number(p.quantity) <= 0) { pmEdit(id); if (window.showToast) showToast('⚠️ Add stock quantity first.'); return; }
    try {
      await send(fd);
      if (window.showToast) showToast(status === 'Available' ? '✅ Marked as available.' : '✅ Marked as sold out.');
      if (window.loadProducts) await loadProducts();
    } catch (err) { if (window.showToast) showToast('⚠️ ' + err.message); }
  };
})();
