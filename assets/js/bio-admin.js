(function () {
  var list = document.getElementById('snipr-afl-bio-links');
  var socialList = document.getElementById('snipr-afl-bio-social');
  var addBtn = document.getElementById('snipr-afl-bio-add');
  var socialAdd = document.getElementById('snipr-afl-bio-social-add');
  var jsonField = document.getElementById('snipr-afl-bio-links-json');
  var socialField = document.getElementById('snipr-afl-bio-social-json');
  var slugList = document.getElementById('snipr-bio-slugs');

  if (window.SniprAflBio && slugList && SniprAflBio.links) {
    SniprAflBio.links.forEach(function (l) {
      var opt = document.createElement('option');
      opt.value = l.slug;
      opt.label = l.title;
      slugList.appendChild(opt);
    });
  }

  function linkItemHtml(data) {
    data = data || {};
    return [
      '<span class="dashicons dashicons-menu"></span>',
      '<input type="text" class="regular-text" data-field="icon" placeholder="🔥" value="' + (data.icon || '') + '">',
      '<input type="text" class="regular-text" data-field="label" placeholder="Label" value="' + (data.label || '') + '">',
      '<input type="text" class="regular-text snipr-afl-bio-slug" data-field="slug" placeholder="Snipr slug" value="' + (data.slug || '') + '" list="snipr-bio-slugs">',
      '<input type="url" class="large-text" data-field="url" placeholder="https:// or slug only" value="' + (data.url || '') + '">',
      '<button type="button" class="button-link-delete snipr-afl-bio-remove">×</button>'
    ].join('');
  }

  function socialItemHtml(data) {
    data = data || { network: 'twitter', url: '' };
    var opts = ['twitter', 'instagram', 'tiktok', 'youtube', 'facebook', 'linkedin', 'threads', 'email', 'website'];
    var select = '<select data-field="network">';
    opts.forEach(function (n) {
      select += '<option value="' + n + '"' + (data.network === n ? ' selected' : '') + '>' + n + '</option>';
    });
    select += '</select>';
    return select +
      '<input type="url" class="large-text" data-field="url" placeholder="https://" value="' + (data.url || '') + '">' +
      '<button type="button" class="button-link-delete snipr-afl-bio-social-remove">×</button>';
  }

  function linksToJson() {
    if (!list || !jsonField) return;
    var rows = [];
    list.querySelectorAll('.snipr-afl-bio-admin-item').forEach(function (row) {
      var label = (row.querySelector('[data-field="label"]') || {}).value || '';
      var url = (row.querySelector('[data-field="url"]') || {}).value || '';
      var slug = (row.querySelector('[data-field="slug"]') || {}).value || '';
      var icon = (row.querySelector('[data-field="icon"]') || {}).value || '';
      label = label.trim();
      url = url.trim();
      slug = slug.trim();
      if (!label && slug && window.SniprAflBio) {
        var match = SniprAflBio.links.find(function (l) { return l.slug === slug; });
        if (match) label = match.title;
      }
      if ((!label && !slug) || (!url && !slug)) return;
      rows.push({ label: label, url: url, slug: slug, icon: icon.trim() });
    });
    jsonField.value = JSON.stringify(rows);
  }

  function socialToJson() {
    if (!socialList || !socialField) return;
    var rows = [];
    socialList.querySelectorAll('.snipr-afl-bio-admin-item').forEach(function (row) {
      var network = (row.querySelector('[data-field="network"]') || {}).value || '';
      var url = (row.querySelector('[data-field="url"]') || {}).value || '';
      url = url.trim();
      if (!network || !url) return;
      rows.push({ network: network, url: url });
    });
    socialField.value = JSON.stringify(rows);
  }

  function syncAll() {
    linksToJson();
    socialToJson();
  }

  if (list) {
    if (!list.children.length) {
      var li = document.createElement('li');
      li.className = 'snipr-afl-bio-admin-item';
      li.draggable = true;
      li.innerHTML = linkItemHtml({});
      list.appendChild(li);
    }
    list.addEventListener('input', syncAll);
    list.addEventListener('click', function (e) {
      var removeBtn = e.target.closest('.snipr-afl-bio-remove');
      if (!removeBtn) return;
      e.preventDefault();
      var row = removeBtn.closest('.snipr-afl-bio-admin-item');
      if (row) row.remove();
      syncAll();
    });
    if (addBtn) {
      addBtn.addEventListener('click', function () {
        var li = document.createElement('li');
        li.className = 'snipr-afl-bio-admin-item';
        li.draggable = true;
        li.innerHTML = linkItemHtml({});
        list.appendChild(li);
        syncAll();
      });
    }
    var dragging = null;
    list.addEventListener('dragstart', function (e) {
      var row = e.target.closest('.snipr-afl-bio-admin-item');
      if (!row) return;
      dragging = row;
      row.classList.add('is-dragging');
    });
    list.addEventListener('dragend', function () {
      if (dragging) dragging.classList.remove('is-dragging');
      dragging = null;
      syncAll();
    });
    list.addEventListener('dragover', function (e) {
      e.preventDefault();
      var target = e.target.closest('.snipr-afl-bio-admin-item');
      if (!dragging || !target || target === dragging) return;
      var rect = target.getBoundingClientRect();
      var after = e.clientY > rect.top + rect.height / 2;
      if (after) target.after(dragging); else target.before(dragging);
    });
  }

  if (socialList) {
    socialList.addEventListener('input', syncAll);
    socialList.addEventListener('click', function (e) {
      var btn = e.target.closest('.snipr-afl-bio-social-remove');
      if (!btn) return;
      e.preventDefault();
      var row = btn.closest('.snipr-afl-bio-admin-item');
      if (row) row.remove();
      syncAll();
    });
    if (socialAdd) {
      socialAdd.addEventListener('click', function () {
        var li = document.createElement('li');
        li.className = 'snipr-afl-bio-admin-item';
        li.innerHTML = socialItemHtml({});
        socialList.appendChild(li);
        syncAll();
      });
    }
  }

  syncAll();
})();
