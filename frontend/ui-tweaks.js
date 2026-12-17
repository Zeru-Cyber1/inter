/* 1) no harvest/expiry in Add Product  2) no "List Product" on dashboard  3) hover effects  4) Personal Information in profile */
(function () {
  var st = document.createElement('style');
  st.textContent =
    '#productHarvest,#productExpiry{} ' +
    /* hover effects */
    '.card,.stat-card,.product-card,.detail-box,.cd-job,.dd-card,.profile-review,.notif-item,.tk-pt{transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease,background-color .18s ease}' +
    '.card:hover,.detail-box:hover,.cd-job:hover,.profile-review:hover{box-shadow:0 8px 22px rgba(44,26,14,.13);border-color:rgba(200,134,10,.35)}' +
    '.card:hover:not(.modal):not(.profile-section){transform:translateY(-2px)}' +
    '.stat-card:hover,.product-card:hover{transform:translateY(-3px);box-shadow:0 12px 28px rgba(44,26,14,.16)}' +
    'tbody tr{transition:background-color .15s ease}tbody tr:hover{background:rgba(200,134,10,.08) !important}' +
    '.btn{transition:transform .15s ease,box-shadow .15s ease,background-color .15s ease,filter .15s ease}' +
    '.btn:hover:not(:disabled){transform:translateY(-1px);box-shadow:0 5px 14px rgba(44,26,14,.2);filter:brightness(1.05)}.btn:active:not(:disabled){transform:translateY(0)}' +
    '.nav-item{transition:background-color .15s ease,padding-left .15s ease,color .15s ease}.nav-item:hover{padding-left:calc(var(--nav-pl,16px) + 4px)}' +
    '.form-control{transition:border-color .15s ease,box-shadow .15s ease,background-color .15s ease}.form-control:hover{border-color:var(--harvest)}.form-control:focus{box-shadow:0 0 0 3px rgba(200,134,10,.15)}' +
    '.role-option,.gender-opt,.filter-chip{transition:all .15s ease}.role-option:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(44,26,14,.12)}' +
    '.profile-link,.card-link,a{transition:color .15s ease}.badge{transition:transform .15s ease}.badge:hover{transform:scale(1.06)}' +
    '.activity-item,.notif-item,.msg-contact,.contact-item,.cd-job{transition:background-color .15s ease}.activity-item:hover{background:rgba(200,134,10,.07)}' +
    '.profile-avatar,.admin-avatar{transition:transform .2s ease}.profile-avatar:hover,.admin-avatar:hover{transform:scale(1.05)}' +
    '[onclick]{cursor:pointer}';
  document.head.appendChild(st);

  function groupOf(id) { var i = document.getElementById(id); return i ? i.closest('.form-group') : null; }
  function tick() {
    // 1) hide harvest + expiry (inputs stay in the DOM so the save code keeps working)
    ['productHarvest', 'productExpiry'].forEach(function (id) { var g = groupOf(id); if (g && g.style.display !== 'none') g.style.display = 'none'; });
    var loc = groupOf('productLocation'); if (loc && loc.parentElement && loc.parentElement.classList.contains('form-row') && !loc.parentElement.__one) { loc.parentElement.__one = 1; loc.parentElement.style.gridTemplateColumns = '1fr'; }
    // 2) remove "+ List Product" from the dashboard header only
    var dg = document.getElementById('dashGreeting');
    if (dg) { var sh = dg.closest('.section-head'); if (sh) sh.querySelectorAll('button[onclick*="addProduct"]').forEach(function (b) { b.style.setProperty('display', 'none', 'important'); }); }
    // 4) Personal Information as its OWN card + editable About (own profile)
    document.querySelectorAll('.card.profile-section').forEach(function (c) {
      var h3 = c.querySelector(':scope > .card-header h3'); if (!h3 || h3.textContent.trim() !== 'About' || c.__pi) return;
      var g = c.querySelector('.detail-grid'); var body = c.querySelector(':scope > .card-body'); if (!g || !body) return;
      var labels = [].map.call(g.querySelectorAll('.detail-label'), function (l) { return l.textContent.trim(); });
      if (labels.indexOf('Email') < 0) return;
      c.__pi = 1;
      var prof = null; try { prof = currentProfile.profile; } catch (e) {}
      var name = prof && prof.name ? prof.name : ((document.querySelector('.profile-main h2') || {}).textContent || '').trim();
      if (labels.indexOf('Full name') < 0) {
        var bx = document.createElement('div'); bx.className = 'detail-box';
        bx.innerHTML = '<div class="detail-label">Full name</div><div class="detail-value"></div>'; bx.lastChild.textContent = name;
        g.insertBefore(bx, g.firstChild);
      }
      g.style.marginTop = '0';
      var card = document.createElement('div'); card.className = 'card profile-section';
      card.innerHTML = '<div class="card-header"><h3>Personal Information</h3></div><div class="card-body"></div>';
      card.lastChild.appendChild(g); c.parentNode.insertBefore(card, c.nextSibling);
      // editable About
      var para = body.querySelector('p'); if (!para || !prof) return;
      var wrap = document.createElement('div');
      wrap.innerHTML = '<textarea class="form-control ab-text" rows="4" maxlength="500" placeholder="Write something about yourself or your business…"></textarea>' +
        '<div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px"><small class="ab-cnt" style="color:var(--muted,#8a7560)"></small><button type="button" class="btn btn-primary btn-sm ab-save">💾 Save</button></div>';
      var ta = wrap.querySelector('.ab-text'), cnt = wrap.querySelector('.ab-cnt'); ta.value = prof.bio || '';
      var upd = function () { cnt.textContent = ta.value.length + ' / 500'; }; ta.addEventListener('input', upd); upd();
      wrap.querySelector('.ab-save').addEventListener('click', async function () {
        var btn = this; btn.disabled = true;
        try {
          var fd = new FormData(); fd.append('name', prof.name || ''); fd.append('organization', prof.organization || ''); fd.append('phone', prof.phone || ''); fd.append('location', prof.location || ''); fd.append('bio', ta.value.trim());
          var r = await fetch('api/update_profile.php', { method: 'POST', body: fd }); var j = await r.json();
          if (typeof showToast === 'function') showToast(j.success ? '✅ About saved' : '⚠️ ' + (j.message || 'Could not save'));
          if (j.success && typeof loadProfile === 'function') loadProfile();
        } catch (e) { if (typeof showToast === 'function') showToast('⚠️ Cannot connect to the server'); }
        btn.disabled = false;
      });
      para.replaceWith(wrap);
    });
  }
  var st3 = document.createElement('style');
  st3.textContent='.acc-h{cursor:pointer;display:flex;align-items:center;justify-content:space-between;user-select:none;transition:background-color .15s}.acc-h:hover{background:rgba(200,134,10,.08)}' +
    '.acc-h .acc-ch{transition:transform .2s;font-size:13px;color:var(--muted,#8a7560);margin-left:10px}.acc-open>.acc-h .acc-ch,.acc-h.on .acc-ch{transform:rotate(180deg)}' +
    '.pi-title{cursor:pointer;display:flex;align-items:center;justify-content:space-between;user-select:none;padding:8px 10px;border-radius:8px}.pi-title:hover{background:rgba(200,134,10,.08)}';
  document.head.appendChild(st3);
  function accordion() {
    document.querySelectorAll('.card.profile-section').forEach(function (c) {
      if (c.__acc) return;
      var h = c.querySelector(':scope > .card-header'), b = c.querySelector(':scope > .card-body'), t = h && h.querySelector('h3');
      if (!h || !b || !t || /Security|Preferences|Account Information/.test(t.textContent)) return;
      c.__acc = 1; h.classList.add('acc-h'); b.style.display = 'none';
      var ch = document.createElement('span'); ch.className = 'acc-ch'; ch.textContent = '▼'; h.appendChild(ch);
      h.addEventListener('click', function (e) {
        if (e.target.closest('button,a,input,select')) return;
        var open = b.style.display === 'none'; b.style.display = open ? '' : 'none'; h.classList.toggle('on', open);
      });
    });
    document.querySelectorAll('.pi-title').forEach(function (t) {
      if (t.__acc) return; t.__acc = 1;
      var g = t.nextElementSibling; if (!g) return;
      g.style.display = 'none'; var ch = document.createElement('span'); ch.className = 'acc-ch'; ch.textContent = '▼'; ch.style.cssText = 'transition:transform .2s;font-size:13px'; t.appendChild(ch);
      t.addEventListener('click', function () { var open = g.style.display === 'none'; g.style.display = open ? '' : 'none'; ch.style.transform = open ? 'rotate(180deg)' : ''; });
    });
  }
  setInterval(function () { tick(); accordion(); }, 400);
})();
