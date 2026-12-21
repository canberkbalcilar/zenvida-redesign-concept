/* wp-admin for event tickets: the editor's ticket section, the guest list, codes. */
(function () {
  var A = window.ZV_TKA || {};

  /* Event editor: "Sell tickets" or "Just a button" */
  var modes = document.querySelectorAll('input[name="zv_tk[on]"]');
  if (modes.length) {
    var box = document.querySelector('.zv-event-box');
    var sync = function () {
      var on = document.querySelector('input[name="zv_tk[on]"]:checked');
      box.classList.toggle('zvt-selling', !!(on && on.value));
    };
    modes.forEach(function (m) { m.addEventListener('change', sync); });
    sync();
    var body = document.getElementById('zvtTypes');
    var tpl = document.getElementById('zvtTypeNew');
    var n = body.children.length;
    document.getElementById('zvtAddType').addEventListener('click', function () {
      var row = tpl.innerHTML.replace(/__i__/g, 'n' + (n++));
      body.insertAdjacentHTML('beforeend', row);
      body.lastElementChild.querySelector('input[type=text]').focus();
    });
    body.addEventListener('click', function (e) {
      var b = e.target.closest('.zvt-del');
      if (b && !b.disabled && body.children.length > 1) b.closest('tr').remove();
    });
  }

  /* Confirm before refunds, deletes, cancelling */
  document.addEventListener('submit', function (e) {
    var f = e.target.closest('form[data-confirm]');
    if (f && !window.confirm(f.dataset.confirm)) e.preventDefault();
  });

  /* Guest list: panels, search, filters, check-in */
  document.querySelectorAll('[data-open]').forEach(function (b) {
    b.addEventListener('click', function () {
      var p = document.getElementById(b.dataset.open);
      document.querySelectorAll('.zvt-panel').forEach(function (x) { if (x !== p) x.hidden = true; });
      p.hidden = !p.hidden;
      if (!p.hidden) { var i = p.querySelector('input:not([type=hidden]),textarea'); if (i) i.focus(); }
    });
  });
  document.querySelectorAll('.zvt-panel [data-close]').forEach(function (b) {
    b.addEventListener('click', function () { b.closest('.zvt-panel').hidden = true; });
  });
  var rows = [].slice.call(document.querySelectorAll('.zvt-list tbody tr[data-find]'));
  var search = document.getElementById('zvtSearch');
  var filter = 'all';
  function apply() {
    var q = (search && search.value || '').trim().toLowerCase();
    rows.forEach(function (r) {
      var okF = filter === 'all' || r.dataset.state === filter;
      r.hidden = !(okF && (!q || r.dataset.find.indexOf(q) > -1));
    });
  }
  if (search) search.addEventListener('input', apply);
  document.querySelectorAll('.zvt-filters button').forEach(function (b) {
    b.addEventListener('click', function () {
      filter = b.dataset.f;
      document.querySelectorAll('.zvt-filters button').forEach(function (x) { x.classList.toggle('is-on', x === b); });
      apply();
    });
  });
  var count = document.querySelector('[data-zvt-in]');
  document.querySelectorAll('[data-checkin]').forEach(function (c) {
    c.addEventListener('change', function () {
      var fd = new FormData();
      fd.append('action', 'zv_tk_checkin'); fd.append('_ajax_nonce', A.nonce);
      fd.append('order', c.dataset.order); fd.append('i', c.dataset.i); fd.append('on', c.checked ? '1' : '');
      var tr = c.closest('tr');
      fetch(A.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d || !d.success) throw 0;
          tr.dataset.state = c.checked ? 'in' : 'out';
          if (count) count.textContent = document.querySelectorAll('[data-checkin]:checked').length;
        })
        .catch(function () { c.checked = !c.checked; alert('Could not save. Please try again.'); });
    });
  });
})();
