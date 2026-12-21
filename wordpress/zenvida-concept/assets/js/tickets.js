/* Event tickets: the ticket card's steppers, total and discount code; the details step's timer.
   Works without this file too (plain number fields, the server checks everything). */
(function () {
  var C = window.ZV_TK || {};
  var T = C.t || {};
  var es = C.lang === 'es';

  function money(c) {
    var neg = c < 0; c = Math.abs(c);
    var whole = c % 100 === 0;
    var n = (c / 100).toFixed(whole ? 0 : 2);
    if (es) n = n.replace('.', ',');
    return (neg ? '−' : '') + (es ? n + ' €' : '€' + n);
  }

  /* ------------------------------------------------ ticket card */
  var card = document.querySelector('[data-tk-card]');
  if (card) {
    var inputs = [].slice.call(card.querySelectorAll('input[type=number]'));
    var code = null; // {code, type, value, label}
    var totalEl = card.querySelector('[data-tk-total]');
    var ivaEl = card.querySelector('[data-tk-iva]');
    var offLine = card.querySelector('.tk-off');
    var note = card.querySelector('.tk-code-note');
    var codeIn = card.querySelector('#tkCode');

    function count() { return inputs.reduce(function (s, i) { return s + (parseInt(i.value, 10) || 0); }, 0); }

    function update() {
      var sub = 0, n = 0;
      inputs.forEach(function (i) {
        var q = Math.max(0, Math.min(parseInt(i.max, 10) || 0, parseInt(i.value, 10) || 0));
        if (String(q) !== i.value) i.value = q;
        sub += q * (parseInt(i.dataset.price, 10) || 0); n += q;
        var row = i.closest('.tk-step');
        row.querySelector('[data-step="-1"]').disabled = q <= 0;
        row.querySelector('[data-step="1"]').disabled = q >= (parseInt(i.max, 10) || 0) || n >= C.max;
      });
      var off = 0;
      if (code) {
        off = code.type === 'free' ? sub : code.type === 'percent' ? Math.round(sub * Math.min(100, code.value) / 100) : Math.min(sub, code.value);
      }
      offLine.hidden = !code || !n;
      if (code) {
        offLine.querySelector('[data-tk-offname]').textContent = code.code + ' · ' + code.label;
        offLine.querySelector('[data-tk-off]').textContent = money(-off);
      }
      var total = Math.max(0, sub - off);
      totalEl.textContent = n ? (total ? money(total) : T.free) : '—';
      if (ivaEl) ivaEl.textContent = C.iva && total ? ': ' + money(Math.round(total - total / (1 + C.iva / 100))) : '';
    }

    card.addEventListener('click', function (e) {
      var b = e.target.closest('[data-step]');
      if (!b) return;
      var i = b.parentNode.querySelector('input');
      var d = parseInt(b.dataset.step, 10);
      if (d > 0 && count() >= C.max) return;
      i.value = Math.max(0, (parseInt(i.value, 10) || 0) + d);
      update();
    });
    inputs.forEach(function (i) { i.addEventListener('input', update); });

    function applyCode() {
      var v = (codeIn.value || '').replace(/\s+/g, '').toUpperCase();
      if (!v) return;
      note.textContent = '…';
      fetch(C.rest + '?code=' + encodeURIComponent(v) + '&event=' + C.event + '&lang=' + C.lang)
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d && d.ok) {
            code = d; codeIn.value = d.code;
            note.innerHTML = '';
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'tk-code-x'; b.textContent = T.remove;
            b.onclick = function () { code = null; codeIn.value = ''; note.textContent = ''; update(); codeIn.focus(); };
            note.append(d.code + ' · ' + d.label + ' ', b);
          } else {
            code = null; note.textContent = (d && d.message) || '';
          }
          update();
        })
        .catch(function () { note.textContent = ''; });
    }
    card.querySelector('[data-tk-apply]').addEventListener('click', applyCode);
    codeIn.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); applyCode(); } });

    card.addEventListener('submit', function (e) {
      if (!count()) { e.preventDefault(); note.textContent = ''; alertMsg(T.pick); }
    });
    function alertMsg(t) {
      var p = card.parentNode.querySelector('.tk-msg');
      if (!p) { p = document.createElement('p'); p.className = 'tk-msg'; p.setAttribute('role', 'alert'); card.parentNode.insertBefore(p, card); }
      p.textContent = t;
    }
    update();
  }

  /* ------------------------------------------ details: hold timer */
  var hold = document.querySelector('[data-tk-until]');
  if (hold) {
    var until = parseInt(hold.dataset.tkUntil, 10) * 1000;
    var left = hold.querySelector('[data-tk-left]');
    var pay = document.querySelector('.tk-pay');
    var tick = function () {
      var s = Math.max(0, Math.round((until - Date.now()) / 1000));
      left.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
      if (s <= 0) {
        clearInterval(iv);
        hold.textContent = T.ran_out;
        hold.classList.add('is-out');
        if (pay) pay.disabled = true;
      }
    };
    var iv = setInterval(tick, 1000);
    tick();
  }
  var form = document.querySelector('[data-tk-details]');
  if (form) {
    form.addEventListener('submit', function () {
      var b = form.querySelector('.tk-pay');
      setTimeout(function () { b.disabled = true; }, 0); // no double payments
    });
  }
})();
