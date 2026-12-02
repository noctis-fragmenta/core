/* Chards admin page — ported from the WordPress wp_footer snippet (adminSettings.php) */
(function () {
  var AJAX_URL = 'admin-actions.php';
  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var CSRF = csrfMeta ? csrfMeta.getAttribute('content') : '';

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  /* One POST helper for everything. cb(res) gets the parsed JSON, or null on failure. */
  function post(data, cb) {
    data.append('csrf', CSRF);
    var xhr = new XMLHttpRequest();
    xhr.open('POST', AJAX_URL);
    xhr.onload = function () {
      var res = null;
      try { res = JSON.parse(xhr.responseText); } catch (e) {}
      cb(res, xhr.responseText);
    };
    xhr.onerror = function () { cb(null, ''); };
    xhr.send(data);
  }

  function simplePost(sub, fields, cb) {
    var d = new FormData();
    d.append('sub', sub);
    for (var k in fields) d.append(k, fields[k]);
    post(d, cb);
  }

  function showMsg(el, cls, text) {
    if (!el) return;
    el.className = 'ca-msg ' + cls;
    el.textContent = text;
    el.style.display = '';
  }

  /* ── UID generate + copy ── */
  var uidInput = document.getElementById('frag-uid-input');
  var uidCopyBtn = document.getElementById('frag-uid-copy');
  var uidGenBtn = document.getElementById('frag-uid-generate');

  function showCopyIfNeeded() {
    if (uidInput && uidCopyBtn) uidCopyBtn.style.display = uidInput.value.trim() ? '' : 'none';
  }
  if (uidInput) uidInput.addEventListener('input', showCopyIfNeeded);
  if (uidGenBtn) uidGenBtn.addEventListener('click', function () {
    var bytes = [];
    var buf = new Uint8Array(7);
    (window.crypto || window.msCrypto).getRandomValues(buf);
    for (var i = 0; i < buf.length; i++) bytes.push(('0' + buf[i].toString(16).toUpperCase()).slice(-2));
    if (uidInput) uidInput.value = bytes.join(':');
    showCopyIfNeeded();
  });
  if (uidCopyBtn) uidCopyBtn.addEventListener('click', function () {
    if (!uidInput || !uidInput.value) return;
    function done() {
      uidCopyBtn.textContent = '✓ Copied!';
      uidCopyBtn.style.color = '#8fcc9f';
      setTimeout(function () { uidCopyBtn.textContent = '⎘ Copy'; uidCopyBtn.style.color = ''; }, 2000);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(uidInput.value).then(done).catch(function () {
        uidInput.select(); document.execCommand('copy'); done();
      });
    } else { uidInput.select(); document.execCommand('copy'); done(); }
  });

  /* ── Live image previews (built with DOM, not innerHTML, so URLs can't inject markup) ── */
  function setPreview(wrap, url) {
    if (!wrap) return;
    wrap.innerHTML = '';
    if (!url) {
      var s = document.createElement('span');
      s.className = 'ca-preview-empty';
      s.textContent = 'Preview';
      wrap.appendChild(s);
      return;
    }
    var img = document.createElement('img');
    img.src = url;
    img.style.cssText = 'width:100%;height:100%;object-fit:cover';
    wrap.appendChild(img);
  }
  function wrapPreview(inputId, wrapId) {
    var inp = document.getElementById(inputId);
    if (!inp) return;
    inp.addEventListener('input', function () { setPreview(document.getElementById(wrapId), this.value.trim()); });
  }
  wrapPreview('add-img-url', 'add-preview-wrap');
  wrapPreview('coll-img-url', 'coll-preview-wrap');

  var editUrl = document.getElementById('edit-img-url');
  if (editUrl) editUrl.addEventListener('input', function () {
    var img = document.getElementById('edit-img-preview');
    if (img) img.src = this.value.trim();
  });

  var tierInputs = document.querySelectorAll('[id^="tier-url-"]');
  for (var t = 0; t < tierInputs.length; t++) {
    (function (inp) {
      var tierId = inp.id.replace('tier-url-', '');
      inp.addEventListener('input', function () {
        var url = this.value.trim();
        if (!url) return;
        var img = document.getElementById('tier-img-' + tierId);
        if (img) img.src = url;
        else setPreview(document.getElementById('tier-preview-' + tierId), url);
      });
    })(tierInputs[t]);
  }

  /* ── Auto-scroll to #hash ── */
  if (window.location.hash) {
    try {
      var target = document.querySelector(window.location.hash);
      if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } catch (e) {}
  }

  /* ── Form submit core ── */
  function caSubmit(formEl, sub, msgId, onSuccess) {
    var data = new FormData(formEl);
    data.delete('action');
    data.append('sub', sub);
    var msgEl = msgId ? document.getElementById(msgId) : null;
    showMsg(msgEl, 'info', 'Saving…');
    post(data, function (res, raw) {
      if (!res) { showMsg(msgEl, 'err', 'Bad response: ' + String(raw).substring(0, 120)); return; }
      var text = (res.data && res.data.msg) ? res.data.msg : (res.success ? 'Done.' : 'Error.');
      showMsg(msgEl, res.success ? 'ok' : 'err', text);
      if (res.success) {
        if (onSuccess) onSuccess(res);
        else setTimeout(function () { window.location.reload(); }, 800);
      }
    });
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-ca-submit]');
    if (!btn) return;
    e.preventDefault();
    var msgId = btn.getAttribute('data-ca-msg');
    var form = document.getElementById(btn.getAttribute('data-ca-submit'));
    if (!form) return;
    var required = form.querySelectorAll('[required]');
    for (var i = 0; i < required.length; i++) {
      if (!required[i].value.trim()) {
        try { required[i].focus(); } catch (err) {}
        showMsg(msgId ? document.getElementById(msgId) : null, 'err', 'Please fill in all required fields.');
        return;
      }
    }
    caSubmit(form, btn.getAttribute('data-ca-sub'), msgId);
  });

  /* ── Reset finds ── */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-ca-reset]');
    if (!btn) return;
    e.preventDefault();
    if (!confirm('Reset ALL found panels in this chapter? This cannot be undone.')) return;
    caSubmit(btn.closest('form'), 'reset_finds', null);
  });

  /* ── Fragmenta: toggle lock ── */
  window.toggleLock = function (fragId, btn) {
    if (!confirm('Toggle lock status for this Fragmenta?')) return;
    simplePost('toggle_fragmenta_lock', { frag_id: fragId }, function (res) {
      if (res && res.success) {
        var locked = !!res.data.is_locked;
        var pill = document.getElementById('frag-status-' + fragId);
        if (pill) {
          pill.textContent = locked ? 'Locked' : 'Active';
          pill.className = 'ca-pill ' + (locked ? 'pill-locked' : 'pill-unlocked');
        }
        btn.textContent = locked ? 'Unlock' : 'Lock';
      } else alert(res && res.data ? res.data.msg : 'Error toggling lock.');
    });
  };

  /* ── Fragmenta: delete ── */
  window.deleteFragmenta = function (fragId, uid) {
    if (!confirm('Permanently delete Fragmenta "' + uid + '"? This cannot be undone.')) return;
    simplePost('delete_fragmenta', { frag_id: fragId }, function (res) {
      if (res && res.success) {
        var row = document.getElementById('frag-row-' + fragId);
        if (row) row.remove();
      } else alert(res && res.data ? res.data.msg : 'Error deleting.');
    });
  };

  /* ── Fragmenta type: delete ── */
  window.deleteType = function (typeId, name) {
    if (!confirm('Delete type "' + name + '"? This will fail if any Fragmenta cards use it.')) return;
    simplePost('delete_fragmenta_type', { type_id: typeId }, function (res) {
      if (res && res.success) {
        var row = document.getElementById('type-row-' + typeId);
        if (row) row.remove();
      } else alert(res && res.data ? res.data.msg : 'Error deleting type.');
    });
  };

  /* ── Fragmenta: log drawer ── */
  window.toggleLog = function (fragId) {
    var drawer = document.getElementById('frag-log-' + fragId);
    if (!drawer) return;
    var isOpen = drawer.classList.contains('open');
    var openDrawers = document.querySelectorAll('.ca-log.open');
    for (var i = 0; i < openDrawers.length; i++) openDrawers[i].classList.remove('open');
    if (isOpen) return;
    drawer.classList.add('open');
    var body = document.getElementById('frag-log-body-' + fragId);
    if (body.dataset.loaded) return;
    simplePost('fragmenta_log', { frag_id: fragId }, function (res) {
      if (res && res.success && res.data.log.length) {
        var html = '';
        res.data.log.forEach(function (row) {
          html += '<div class="ca-log-row"><span class="ca-log-time">' + esc(row.opened_at) + '</span><span>' +
            esc(row.username || row.finder_name || 'Unknown') + '</span></div>';
        });
        body.innerHTML = html;
      } else if (res && res.success) {
        body.innerHTML = '<span class="ca-log-empty">No pack opens recorded yet.</span>';
      } else {
        body.innerHTML = '<span class="ca-log-empty">Error loading log.</span>';
        return;
      }
      body.dataset.loaded = '1';
    });
  };
})();
