/* Sends the role picked on the sign-in page with the login request (api/login.php refuses a wrong role),
   and asks for the 6-digit authenticator code when the account has two-factor authentication turned on. */
(function () {
  if (window.__lrLoaded) return; window.__lrLoaded = true;
  var f = window.fetch;

  function askCode(msg) {
    return new Promise(function (resolve) {
      var o = document.createElement('div');
      o.style.cssText = 'position:fixed;inset:0;background:rgba(30,20,10,.55);z-index:10000;display:flex;align-items:center;justify-content:center;padding:16px';
      o.innerHTML = '<div style="background:#fff;border-radius:16px;padding:22px;max-width:380px;width:100%"><h3 style="font-family:\'Playfair Display\',serif;margin-bottom:6px">🔐 Two-factor code</h3>' +
        '<p id="lr2m" style="font-size:13px;color:#8A7060;margin-bottom:10px"></p><input id="lr2c" class="form-control" style="width:100%;font-size:20px;letter-spacing:6px;text-align:center" maxlength="12" autocomplete="one-time-code" inputmode="text" placeholder="000000">' +
        '<p style="font-size:11.5px;color:#8A7060;margin-top:6px">Lost your phone? Type one of your recovery codes instead.</p>' +
        '<div style="display:flex;justify-content:flex-end;gap:8px;margin-top:12px"><button type="button" class="btn btn-ghost btn-sm" id="lr2x">Cancel</button><button type="button" class="btn btn-primary btn-sm" id="lr2o">Verify</button></div></div>';
      document.body.appendChild(o); o.querySelector('#lr2m').textContent = msg;
      var inp = o.querySelector('#lr2c'); inp.focus();
      var done = function (v) { o.remove(); resolve(v); };
      o.querySelector('#lr2x').onclick = function () { done(null); };
      o.querySelector('#lr2o').onclick = function () { done(inp.value.trim()); };
      inp.onkeydown = function (e) { if (e.key === 'Enter') done(inp.value.trim()); };
    });
  }

  window.fetch = function (url, opts) {
    var isLogin = false;
    try {
      isLogin = typeof url === 'string' && url.indexOf('api/login.php') >= 0 && opts && opts.body instanceof FormData;
      if (isLogin && !opts.body.has('role')) opts.body.append('role', typeof currentRole !== 'undefined' ? currentRole : '');
    } catch (e) {}
    var self = this, args = arguments, p = f.apply(this, args);
    if (!isLogin) return p;
    // Two-factor: if the server asks for a code, ask the person and send the same login again with it.
    var step = function (resp, msg) {
      return resp.clone().json().then(function (j) {
        if (!j || !j.need_2fa) return resp;
        return askCode(msg || j.message).then(function (code) {
          if (code === null) return resp;
          var fd = opts.body; fd.delete('totp'); fd.append('totp', code);
          return f.call(self, url, opts).then(function (r2) { return step(r2, null); });
        });
      }).catch(function () { return resp; });
    };
    return p.then(function (r) { return step(r, null); });
  };
})();
