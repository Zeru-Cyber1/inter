/* Interconnect UX extras: notifications open the right place; chat gets emoji, stickers, pictures/GIFs, voice and 👍. */
(function () {
  if (window.__uxLoaded) return; window.__uxLoaded = true;
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>'"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' }[c]; }); };
  var toast = function (m) { if (window.showToast) showToast(m); };

  /* ---------- 1) clicking a notification goes to the place it is about ---------- */
  function flash(ref) {
    var tries = 0, t = setInterval(function () {
      tries++;
      var hit = null;
      Array.prototype.forEach.call(document.querySelectorAll('.page.active tr, .page.active .card'), function (el) { if (!hit && el.textContent.indexOf(ref) >= 0 && el.children.length) hit = el; });
      if (hit) { hit.scrollIntoView({ behavior: 'smooth', block: 'center' }); hit.style.transition = 'background .4s'; hit.style.background = 'rgba(232,197,109,.55)'; setTimeout(function () { hit.style.background = ''; }, 2500); clearInterval(t); }
      if (tries > 8) clearInterval(t);
    }, 400);
  }
  window.openNotification = function (id) {
    var n = (typeof notificationCache !== 'undefined' ? notificationCache : []).find(function (x) { return Number(x.id) === Number(id); });
    if (!n) return;
    var dd = $('notificationDropdown'); if (dd) dd.classList.remove('show');
    if (window.markNotificationRead) markNotificationRead(n.id);
    var type = String(n.type || '').toLowerCase(), text = (String(n.title || '') + ' ' + String(n.message || '')).toLowerCase();
    var admin = typeof currentUserRole !== 'undefined' && currentUserRole === 'System Admin';
    var ref = (String(n.message || '').match(/#ORD-\d{5}/) || [])[0];
    if (type === 'message' || /^new message from/.test(text)) { openMessageFromNotification(n); return; }
    if (type === 'dispute' || /dispute/.test(text)) {
      if (admin && $('navDisputes')) { $('navDisputes').click(); } else goToPage('orders');
      if (ref && !admin) flash(ref); return;
    }
    var page = { order: 'orders', payment: 'payments', review: 'reviews', product: 'products', delivery: 'logistics', logistics: 'logistics', account: 'profile' }[type];
    if (!page) { if (/payment|receipt|paid/.test(text)) page = 'payments'; else if (/deliver|shipment|carrier|terms/.test(text)) page = 'logistics'; else if (/order/.test(text)) page = 'orders'; else if (/product|listing/.test(text)) page = 'products'; else if (/review|rating/.test(text)) page = 'reviews'; else if (/verif|password|account|suspend/.test(text)) page = 'profile'; }
    if (page) { goToPage(page); if (ref) flash(ref); }
  };

  /* ---------- 2) sign-out clears the per-user settings view ---------- */
  var f0 = window.fetch;
  window.fetch = function (u) { try { if (typeof u === 'string' && u.indexOf('api/logout.php') >= 0) { var e = $('userEmail'); if (e) e.textContent = ''; } } catch (x) {} return f0.apply(this, arguments); };

  /* ---------- 3) chat: markers in messages ---------- */
  var MK = /\[\[(img|audio|sticker):([^\]]{1,80})\]\]/;
  var prevEsc = window.messageEscape;
  window.messageEscape = function (v) {
    var s = prevEsc ? prevEsc(v) : esc(v), m = MK.exec(s);
    if (!m || s.trim() !== m[0]) return s;
    var k = m[1], val = m[2];
    if (k === 'sticker') return '<span class="mx-m" data-l="' + val + '" style="font-size:44px;line-height:1.1">' + val + '</span>';
    if (!/^uploads\/chat\/[A-Za-z0-9_.-]+$/.test(val)) return s;
    if (k === 'img') return '<span class="mx-m" data-l="📷 Photo"><img src="' + val + '" alt="photo" style="max-width:230px;max-height:260px;border-radius:10px;display:block;cursor:zoom-in" onclick="event.stopPropagation();window.open(\'' + val + '\')"></span>';
    return '<span class="mx-m" data-l="🎤 Voice message"><audio controls preload="none" src="' + val + '" style="max-width:230px;height:38px" onclick="event.stopPropagation()"></audio></span>';
  };
  // previews in the contact list show a short label instead of a picture/player
  new MutationObserver(function () {
    Array.prototype.forEach.call(document.querySelectorAll('div[style*="nowrap"] .mx-m'), function (el) { el.replaceWith(document.createTextNode(el.getAttribute('data-l') || '📎')); });
  }).observe(document.body, { childList: true, subtree: true });

  /* ---------- 4) chat composer extras ---------- */
  var EMO = '😀 😃 😄 😁 😆 😅 😂 🤣 😊 🙂 😉 😍 🥰 😘 😎 🤔 😐 😢 😭 😡 🙏 👍 👎 👏 🙌 💪 🤝 👌 ✌️ ❤️ 💔 🔥 ⭐ ✅ ❌ 🎉 🌾 🌽 🥔 🍅 🥕 ☕ 🚚 📦 💰 📞'.split(' ');
  var STK = '👍 ❤️ 😂 😮 😢 🙏 🎉 👏 🔥 💯 🤝 😍'.split(' ');
  var cs = document.createElement('style');
  cs.textContent = '.mx-b{border:0;background:transparent;font-size:19px;cursor:pointer;padding:5px 6px;border-radius:8px;line-height:1}.mx-b:hover{background:rgba(44,26,14,.07)}.mx-b:disabled{opacity:.35;cursor:not-allowed}.mx-b.rec{background:#fde4e4;animation:mxp 1s infinite}@keyframes mxp{50%{opacity:.5}}' +
    '.mx-p{position:absolute;bottom:62px;left:12px;background:#fff;border:1px solid rgba(44,26,14,.12);border-radius:14px;box-shadow:0 8px 28px rgba(0,0,0,.18);padding:8px;width:296px;z-index:40}.mx-t{display:flex;gap:6px;margin-bottom:6px}.mx-t button{border:0;background:#f4efe6;border-radius:14px;padding:3px 12px;font-size:12px;cursor:pointer}.mx-t button.on{background:#c8860a;color:#fff}' +
    '.mx-g{display:grid;grid-template-columns:repeat(8,1fr);gap:2px;max-height:170px;overflow:auto}.mx-g.st{grid-template-columns:repeat(4,1fr)}.mx-g button{border:0;background:transparent;font-size:22px;cursor:pointer;border-radius:8px;padding:3px}.mx-g.st button{font-size:36px}.mx-g button:hover{background:#f4efe6}.mx-rb{display:none;align-items:center;gap:8px;font-size:12.5px;color:#a23;padding:4px 14px}.mx-rb.on{display:flex}';
  document.head.appendChild(cs);

  var rec = null, chunks = [], panel = null, fileIn = null, gifIn = null, bar = null;
  function inp() { return $('msgInput'); }
  function canChat() { var i = inp(); return i && !i.disabled; }
  function send(text) { var i = inp(); if (!i || !window.sendMsg) return; i.value = text; window.sendMsg(); }
  function upload(file, kind) {
    var fd = new FormData(); fd.append('file', file); fd.append('kind', kind);
    toast(kind === 'audio' ? '⏫ Sending voice message…' : '⏫ Sending…');
    return window.fetch('api/chat_upload.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (!d.success) { toast('⚠️ ' + d.message); return; }
      send('[[' + kind + ':' + d.path + ']]');
    }).catch(function () { toast('⚠️ Could not upload. Try again.'); });
  }
  function closePanel() { if (panel) { panel.remove(); panel = null; } }
  function openPanel(tab) {
    closePanel(); panel = document.createElement('div'); panel.className = 'mx-p';
    var draw = function (t) {
      var list = t === 'st' ? STK : EMO;
      panel.innerHTML = '<div class="mx-t"><button type="button" data-t="e" class="' + (t === 'e' ? 'on' : '') + '">😊 Emoji</button><button type="button" data-t="st" class="' + (t === 'st' ? 'on' : '') + '">🎭 Stickers</button></div><div class="mx-g ' + (t === 'st' ? 'st' : '') + '">' + list.map(function (e) { return '<button type="button">' + e + '</button>'; }).join('') + '</div>';
      Array.prototype.forEach.call(panel.querySelectorAll('[data-t]'), function (b) { b.onclick = function (ev) { ev.stopPropagation(); draw(b.getAttribute('data-t')); }; });
      Array.prototype.forEach.call(panel.querySelectorAll('.mx-g button'), function (b) { b.onclick = function (ev) { ev.stopPropagation(); if (t === 'st') { closePanel(); send('[[sticker:' + b.textContent + ']]'); } else { var i = inp(); i.value += b.textContent; i.focus(); } }; });
    };
    draw(tab || 'e'); bar.parentNode.style.position = 'relative'; bar.parentNode.appendChild(panel);
  }
  document.addEventListener('click', function (e) { if (panel && !e.target.closest('.mx-p') && !e.target.closest('#mxEmo')) closePanel(); });

  function stopRec(send_) {
    if (!rec) return; var r = rec; rec = null;
    r.onstop = function () { r.stream.getTracks().forEach(function (t) { t.stop(); }); $('mxRb').classList.remove('on'); $('mxMic').classList.remove('rec'); if (send_ && chunks.length) { var type = r.mimeType || 'audio/webm'; upload(new File(chunks, 'voice.' + (/ogg/.test(type) ? 'ogg' : /mp4/.test(type) ? 'm4a' : 'webm'), { type: type }), 'audio'); } chunks = []; };
    try { r.stop(); } catch (e) { r.onstop(); }
  }
  function startRec() {
    if (!navigator.mediaDevices || !window.MediaRecorder) { toast('⚠️ This browser cannot record voice.'); return; }
    navigator.mediaDevices.getUserMedia({ audio: true }).then(function (stream) {
      chunks = []; rec = new MediaRecorder(stream); rec.stream = stream;
      rec.ondataavailable = function (e) { if (e.data && e.data.size) chunks.push(e.data); };
      rec.start(); $('mxRb').classList.add('on'); $('mxMic').classList.add('rec');
      setTimeout(function () { if (rec) stopRec(true); }, 120000);
    }).catch(function () { toast('⚠️ Microphone blocked. Allow it in the browser (it needs https or localhost).'); });
  }

  function mount() {
    bar = document.querySelector('.msg-input-bar'); if (!bar || $('mxMic')) return;
    var mk = function (id, label, title, fn) { var b = document.createElement('button'); b.type = 'button'; b.className = 'mx-b'; b.id = id; b.title = title; b.textContent = label; b.onclick = fn; return b; };
    fileIn = document.createElement('input'); fileIn.type = 'file'; fileIn.accept = 'image/jpeg,image/png,image/webp,image/gif'; fileIn.style.display = 'none';
    fileIn.onchange = function () { if (fileIn.files[0]) upload(fileIn.files[0], 'img'); fileIn.value = ''; };
    gifIn = document.createElement('input'); gifIn.type = 'file'; gifIn.accept = 'image/gif'; gifIn.style.display = 'none';
    gifIn.onchange = function () { if (gifIn.files[0]) upload(gifIn.files[0], 'img'); gifIn.value = ''; };
    var rb = document.createElement('div'); rb.id = 'mxRb'; rb.className = 'mx-rb'; rb.innerHTML = '🔴 Recording… <button type="button" class="btn btn-primary btn-sm" id="mxSend">Send</button> <button type="button" class="btn btn-ghost btn-sm" id="mxCancel">Cancel</button>';
    bar.parentNode.insertBefore(rb, bar);
    bar.insertBefore(mk('mxMic', '🎤', 'Voice message', function () { if (!canChat()) return; if (rec) stopRec(true); else startRec(); }), bar.firstChild);
    var b2 = mk('mxImg', '🖼️', 'Send a picture', function () { if (canChat()) fileIn.click(); }); bar.insertBefore(b2, $('msgInput'));
    bar.insertBefore(mk('mxEmo', '😊', 'Emoji and stickers', function (e) { e.stopPropagation(); if (!canChat()) return; panel ? closePanel() : openPanel('e'); }), $('msgInput'));
    bar.insertBefore(mk('mxGif', 'GIF', 'Send a GIF file', function () { if (canChat()) gifIn.click(); }), $('msgInput')); $('mxGif').style.cssText = 'font-size:11px;font-weight:800;border:1.5px solid #c8860a;color:#c8860a;margin:0 2px';
    bar.appendChild(mk('mxLike', '👍', 'Send a like', function () { if (canChat()) send('[[sticker:👍]]'); }));
    bar.appendChild(fileIn); bar.appendChild(gifIn);
    $('mxSend').onclick = function () { stopRec(true); }; $('mxCancel').onclick = function () { stopRec(false); };
  }
  setInterval(function () { mount(); var on = canChat(); ['mxMic', 'mxImg', 'mxEmo', 'mxGif', 'mxLike'].forEach(function (id) { var b = $(id); if (b) b.disabled = !on; }); }, 600);

  /* ---------- 5) typing box: no browser suggestion list, but spell-check stays on ---------- */
  setInterval(function () {
    var i = $('msgInput');
    if (i && i.getAttribute('autocomplete') !== 'off') { i.setAttribute('autocomplete', 'off'); i.setAttribute('autocorrect', 'on'); i.setAttribute('autocapitalize', 'sentences'); i.spellcheck = true; i.setAttribute('name', 'chat-message-' + Math.random().toString(36).slice(2, 7)); }
  }, 500);

  /* ---------- 6) when the other person has seen your latest message, show their profile photo next to it ---------- */
  var avCache = {}, lastMsgs = [];
  function avatarFor(id) {
    if (avCache[id]) return Promise.resolve(avCache[id]);
    return window.fetch('api/user_avatar.php?id=' + id, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) { avCache[id] = d || {}; return avCache[id]; }).catch(function () { return {}; });
  }
  function paintSeen() {
    Array.prototype.forEach.call(document.querySelectorAll('.mx-seen'), function (e) { e.remove(); });
    var seen = lastMsgs.filter(function (m) { return Number(m.is_mine) === 1 && m.seen_at && Number(m.is_unsent) !== 1; }); if (!seen.length) return;
    var m = seen[seen.length - 1], bub = $('messageBubble_' + m.id), cid = typeof activeContactId !== 'undefined' ? activeContactId : 0; if (!bub || !cid) return;
    avatarFor(cid).then(function (a) {
      var b = $('messageBubble_' + m.id); if (!b || b.querySelector('.mx-seen')) return;
      var el = document.createElement('span'); el.className = 'mx-seen'; el.title = 'Seen' + (a.name ? ' by ' + a.name : '');
      var base = 'position:absolute;right:-19px;bottom:-6px;width:17px;height:17px;border-radius:50%;border:1.5px solid #fff;overflow:hidden;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:700;color:#fff;background:#8A7060;';
      if (a.avatar_url) { el.style.cssText = base + 'background:url("' + a.avatar_url + '") center/cover'; } else { el.style.cssText = base; el.textContent = (a.name || '?').trim().charAt(0).toUpperCase(); }
      b.appendChild(el);
    });
  }
  var prevRM = window.renderMessages;
  if (prevRM) window.renderMessages = function (messages) { var r = prevRM.apply(this, arguments); try { lastMsgs = messages || []; paintSeen(); } catch (e) {} return r; };
})();
