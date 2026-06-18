(function () {
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.snipr-afl-copy');
    if (!btn) return;
    e.preventDefault();
    var text = btn.getAttribute('data-copy') || btn.closest('td')?.querySelector('.snipr-afl-copy-src')?.textContent || btn.previousElementSibling?.textContent;
    if (!text) return;
    navigator.clipboard.writeText(text.trim()).then(function () {
      var orig = btn.textContent;
      btn.textContent = (window.SniprAflAdmin && SniprAflAdmin.copied) || 'Copied!';
      setTimeout(function () { btn.textContent = orig; }, 1500);
    });
  });

  var sel = document.getElementById('snipr-afl-metabox-select');
  var code = document.getElementById('snipr-afl-metabox-code');
  if (sel && code) {
    sel.addEventListener('change', function () {
      code.textContent = '[snipr_link slug="' + (sel.value || '') + '"]' + (sel.value ? 'Link text' : '') + '[/snipr_link]';
    });
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.snipr-afl-random-slug');
    if (!btn) return;
    var input = document.getElementById('snipr-afl-slug');
    if (!input) return;
    var chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
    var len = 3 + Math.floor(Math.random() * 2);
    var slug = '';
    for (var i = 0; i < len; i++) slug += chars.charAt(Math.floor(Math.random() * chars.length));
    input.value = slug;
  });

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.snipr-afl-fetch-title');
    if (!btn || !window.SniprAflAdmin) return;
    var dest = document.querySelector('input[name="destination"]');
    var title = document.getElementById('snipr-afl-title');
    if (!dest || !title || !dest.value) return;
    btn.disabled = true;
    var fd = new FormData();
    fd.append('action', 'snipr_afl_fetch_title');
    fd.append('nonce', SniprAflAdmin.fetchNonce);
    fd.append('url', dest.value);
    fetch(SniprAflAdmin.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.success && data.data && data.data.title) title.value = data.data.title;
      })
      .finally(function () { btn.disabled = false; });
  });
})();
