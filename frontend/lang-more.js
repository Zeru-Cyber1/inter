/* More languages: English + Amharic use the built-in dictionary; the rest use Google's website translator (needs internet) */
(function () {
  var LANGS = [['en', 'English'], ['am', 'አማርኛ (Amharic)'], ['om', 'Afaan Oromoo (Oromo)'], ['ti', 'ትግርኛ (Tigrinya)'], ['so', 'Soomaali (Somali)'], ['ar', 'العربية (Arabic)'],
    ['fr', 'Français (French)'], ['es', 'Español (Spanish)'], ['de', 'Deutsch (German)'], ['it', 'Italiano (Italian)'], ['pt', 'Português (Portuguese)'], ['ru', 'Русский (Russian)'],
    ['tr', 'Türkçe (Turkish)'], ['sw', 'Kiswahili (Swahili)'], ['hi', 'हिन्दी (Hindi)'], ['zh-CN', '中文 (Chinese)'], ['ja', '日本語 (Japanese)'], ['ko', '한국어 (Korean)']];
  var orig = window.setLang, KEY = 'ic_lang_x';
  function get() { try { return localStorage.getItem(KEY) || ''; } catch (e) { return ''; } }
  function put(v) { try { if (v) localStorage.setItem(KEY, v); else localStorage.removeItem(KEY); } catch (e) {} }
  function cookie(v) {
    var host = location.hostname, exp = v ? '' : ';expires=Thu, 01 Jan 1970 00:00:00 GMT', val = v ? '/en/' + v : '';
    document.cookie = 'googtrans=' + val + ';path=/' + exp;
    if (host.indexOf('.') > 0) document.cookie = 'googtrans=' + val + ';path=/;domain=' + host + exp;
  }
  var css = document.createElement('style');
  css.textContent = '.goog-te-banner-frame,.skiptranslate>iframe,#goog-gt-tt,.goog-te-balloon-frame{display:none !important}body{top:0 !important}#gt_holder{display:none}.goog-text-highlight{background:none !important;box-shadow:none !important}';
  document.head.appendChild(css);
  function loadGoogle() {
    if (document.getElementById('gt_holder')) return;
    var h = document.createElement('div'); h.id = 'gt_holder'; document.body.appendChild(h);
    window.__gtInit = function () { try { new google.translate.TranslateElement({ pageLanguage: 'en', autoDisplay: false }, 'gt_holder'); } catch (e) {} };
    var s = document.createElement('script'); s.src = 'https://translate.google.com/translate_a/element.js?cb=__gtInit'; document.body.appendChild(s);
  }
  window.setLang = function (l) {
    var prev = get();
    if (l === 'en' || l === 'am') {
      if (orig) orig(l); put('');
      if (prev) { cookie(''); location.reload(); }
      return;
    }
    if (orig) orig('en');
    if (prev === l) return;
    put(l); cookie(l); location.reload();
  };
  if (get()) { cookie(get()); loadGoogle(); }
  function fillSelect() {
    var sel = document.getElementById('apLang'); if (!sel || sel.__more) return; sel.__more = 1;
    var cur = get() || (function () { try { return localStorage.getItem('ic_lang') || 'en'; } catch (e) { return 'en'; } })();
    sel.innerHTML = LANGS.map(function (x) { return '<option value="' + x[0] + '">' + x[1] + '</option>'; }).join('');
    sel.value = cur;
    sel.onchange = function () { var v = this.value; try { var em = (document.getElementById('userEmail') || {}).textContent; var k = 'ic_prefs:' + (em || '').trim(); var p = JSON.parse(localStorage.getItem(k) || '{}'); p.lang = v; localStorage.setItem(k, JSON.stringify(p)); } catch (e) {} window.setLang(v); };
  }
  setInterval(fillSelect, 400);
})();
