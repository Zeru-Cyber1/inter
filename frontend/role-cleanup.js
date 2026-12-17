/* Wholesaler removed from the portal; Logistics registers without an Organization field */
(function () {
  var st = document.createElement('style');
  st.textContent = '.role-option[onclick*="Wholesaler"]{display:none !important}';
  document.head.appendChild(st);
  var st2 = document.createElement('style'); st2.textContent = '@media(min-width:521px){#regRoleSelector,#loginRoleSelector,.role-selector{grid-template-columns:repeat(3,1fr) !important}}'; document.head.appendChild(st2);
  function fixGrid() {
    document.querySelectorAll('.role-option[onclick*="Wholesaler"]').forEach(function (w) {
      var p = w.parentElement; if (p && !p.__ic3) { p.__ic3 = 1; p.style.setProperty('grid-template-columns', 'repeat(3,1fr)', 'important'); }
    });
    document.querySelectorAll('select option').forEach(function (o) {
      if (o.textContent.trim() === 'Wholesaler' || o.value === 'Wholesaler') o.remove();
    });
  }
  function orgGroup() { var i = document.getElementById('regOrg'); return i ? i.closest('.form-group') : null; }
  function sync() {
    var org = document.getElementById('regOrg'), name = document.getElementById('regName'); if (!org) return;
    var sel = ''; try { sel = regRole; } catch (e) {}
    var g = orgGroup(); if (!g) return;
    if (sel === 'Logistics') {
      g.style.display = 'none';
      if (org.__auto !== 1 && org.value.trim()) org.__keep = org.value;
      org.value = (name && name.value.trim()) || 'Logistics'; org.__auto = 1;
    } else {
      g.style.display = '';
      if (org.__auto === 1) { org.value = org.__keep || ''; org.__auto = 0; }
    }
  }
  setInterval(function () { fixGrid(); sync(); }, 300);
  document.addEventListener('input', sync, true);
  document.addEventListener('click', function () { setTimeout(sync, 30); }, true);
})();
