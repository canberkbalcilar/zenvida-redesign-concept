/* Packs screen (wp-admin): prices in the list, the form behind "Edit" with a preview of the card,
   move / hide / delete with undo, and the "Page 1 / Page 2 / Hidden" headings. */
(function () {
  const form = document.getElementById('zvpkForm');
  if (!form) return;
  const list = document.getElementById('zvpkList');
  const tpl = document.getElementById('zvpkNew');
  const dirtyNote = document.getElementById('zvpkDirty');
  const per = form.elements.per;
  const rituals = (window.ZV_PACKS || {}).rituals || {};
  let dirty = false;

  const boxes = () => [...list.querySelectorAll('.zvpk-pack')];
  const f = (box, k) => box.querySelector('[data-f="' + k + '"]');
  const val = (box, k) => f(box, k).value.trim();
  const num = s => parseFloat(String(s).replace(',', '.')) || 0;
  const money = n => { n = Math.round(n * 100) / 100; return '€' + (Number.isInteger(n) ? n : n.toFixed(2)); };
  const out = (box, k, text) => box.querySelectorAll('[data-out="' + k + '"]').forEach(el => { el.textContent = text; });
  const isOn = box => f(box, 'on').checked;
  const isGone = box => box.classList.contains('is-gone');

  function name(box) {
    const r = rituals[val(box, 'ritual')];
    if (r) return r.name;
    const sel = f(box, 'ritual');
    if (+sel.value > 0) return sel.selectedOptions[0].textContent.replace(' (hidden)', ''); // a ritual that is hidden on the site
    return (sel.value === '0' && val(box, 'name')) || 'New pack';
  }

  /* Everything that is worked out from the fields of one pack. */
  function draw(box) {
    const r = rituals[val(box, 'ritual')];
    const n = parseInt(val(box, 'n'), 10) || 0;
    const min = parseInt(val(box, 'min'), 10) || 0;
    const valid = parseInt(val(box, 'valid'), 10) || 0;
    const price = num(val(box, 'price'));
    const unit = val(box, 'unit');
    const title = name(box);
    const what = n + ' sessions · ' + min + ' min';
    const time = valid + ' ' + (valid === 1 ? unit.slice(0, -1) : unit);
    const opt = r && r.opts.find(o => o[0] === min && o[1] !== null);
    const one = opt ? opt[1] : 0;
    const full = title !== 'New pack' && n && min && valid && price;
    const less = one && n && price ? Math.round((one * n - price) * 100) / 100 : null;

    box.querySelector('[data-own-name]').hidden = val(box, 'ritual') !== '0';
    out(box, 'name', title);
    out(box, 'info', full ? what + ' · valid ' + time : 'Fill in the details below');
    out(box, 'what', what + ' each');
    out(box, 'valid', 'Valid for ' + time);
    out(box, 'price', price ? money(price) : '€');
    out(box, 'label', val(box, 'label'));
    out(box, 'save', less > 0 ? 'Save ' + money(less) : '');
    out(box, 'on', isOn(box) ? 'On the site' : 'Hidden');
    box.querySelector('.zvpk-card').classList.toggle('is-main', !!val(box, 'label'));
    box.querySelector('[data-out="mindbody"]').hidden = !/mindbody/i.test(val(box, 'link'));

    let note = '', sum, bad = false;
    if (!full) {
      note = isOn(box) ? 'Not finished yet' : '';
      sum = 'Fill in the ritual, sessions, minutes, price and validity. The saving is worked out for you.';
    } else if (less === null) {
      note = 'No single price to compare';
      sum = 'That is ' + money(price / n) + ' a session. There is no price for one visit of ' + min + ' minutes, so the website shows no "Save" label.';
    } else if (less < 0) {
      bad = true;
      note = 'Costs more than single visits (' + money(price / n) + ' each, one visit is ' + money(one) + ')';
      sum = 'That is ' + money(price / n) + ' a session. One visit costs ' + money(one) + ', so this pack costs guests more than paying each time. The website shows no "Save" label.';
    } else if (!less) {
      note = 'Same price as single visits';
      sum = 'That is ' + money(price / n) + ' a session, the same as one visit. The website shows no "Save" label.';
    } else {
      note = 'Saves guests ' + money(less);
      sum = 'That is ' + money(price / n) + ' a session. One visit costs ' + money(one) + ', so the website shows "Save ' + money(less) + '".';
    }
    out(box, 'note', note);
    out(box, 'sum', sum);
    box.classList.toggle('is-dear', bad);

    const src = box.dataset.photo || (val(box, 'image') ? '' : (r && r.image) || (title === 'New pack' ? '' : ZV_PACKS.photo));
    box.querySelectorAll('[data-out="photo"]').forEach(img => {
      if (src) img.src = src;
      else if (!val(box, 'image')) img.removeAttribute('src');
      img.hidden = !img.getAttribute('src');
    });
    const label = title + ', ' + n + ' sessions';
    box.querySelector('[data-zvpk="up"]').setAttribute('aria-label', 'Move ' + label + ' up');
    box.querySelector('[data-zvpk="down"]').setAttribute('aria-label', 'Move ' + label + ' down');
    f(box, 'on').setAttribute('aria-label', 'Show ' + label + ' on the website');
    f(box, 'price').setAttribute('aria-label', 'Price of ' + label + ' in euros');
  }

  /* Order: packs on the site first, with a heading for every page, then the hidden ones. */
  function layout() {
    const focus = document.activeElement;
    list.querySelectorAll('.zvpk-head').forEach(h => h.remove());
    const all = boxes();
    const on = all.filter(isOn), off = all.filter(b => !isOn(b));
    const head = (title, text) => {
      const h = document.createElement('h2');
      h.className = 'zvpk-head';
      h.textContent = title + ' ';
      const s = document.createElement('span');
      s.textContent = text;
      h.appendChild(s);
      list.appendChild(h);
    };
    let live = 0, page = 0;
    on.forEach(b => {
      if (!page || (!isGone(b) && live === page * +per.value)) {
        page++;
        head('Page ' + page, page === 1 ? 'guests see these first' : 'guests see these after pressing ' + page);
      }
      list.appendChild(b);
      if (!isGone(b)) live++;
    });
    if (off.length) head('Hidden', 'not on the website');
    off.forEach(b => list.appendChild(b));
    // Names follow the order: packs[0][price], packs[1][price]…
    boxes().forEach((b, i) => b.querySelectorAll('[name^="packs["]').forEach(el => {
      el.name = el.name.replace(/^packs\[[^\]]*\]/, 'packs[' + i + ']');
    }));
    [on, off].forEach(group => {
      const g = group.filter(b => !isGone(b));
      g.forEach((b, i) => {
        b.querySelector('[data-zvpk="up"]').disabled = i === 0;
        b.querySelector('[data-zvpk="down"]').disabled = i === g.length - 1;
      });
    });
    if (focus && list.contains(focus) && focus !== document.activeElement) focus.focus({ preventScroll: true });
  }

  function changed() {
    dirty = true;
    dirtyNote.hidden = false;
  }

  function toggle(box, open) {
    box.querySelector('.zvpk-edit').hidden = !open;
    box.classList.toggle('is-open', open);
    const b = box.querySelector('.zvpk-row [data-zvpk="edit"]');
    b.setAttribute('aria-expanded', String(open));
    b.textContent = open ? 'Close' : 'Edit';
  }

  function flash(box) {
    box.classList.add('is-moved');
    setTimeout(() => box.classList.remove('is-moved'), 700);
  }

  function pickPhoto(box) {
    const frame = wp.media({ title: 'Choose a photo', library: { type: 'image' }, button: { text: 'Use this photo' }, multiple: false });
    frame.on('select', () => {
      const m = frame.state().get('selection').first().toJSON();
      f(box, 'image').value = m.url; // full size; the site serves smaller versions by itself
      const s = m.sizes || {};
      box.dataset.photo = (s.medium_large || s.medium || s.large || m).url;
      draw(box);
      changed();
    });
    frame.open();
  }

  list.addEventListener('click', e => {
    const btn = e.target.closest('[data-zvpk]');
    if (!btn) return;
    const box = btn.closest('.zvpk-pack');
    const act = btn.dataset.zvpk;
    if (act === 'edit') {
      const open = box.querySelector('.zvpk-edit').hidden;
      if (open) boxes().forEach(b => { if (b !== box) toggle(b, false); });
      toggle(box, open);
      if (!open) box.querySelector('.zvpk-row [data-zvpk="edit"]').focus();
      return;
    }
    if (act === 'photo') { pickPhoto(box); return; }
    if (act === 'up' || act === 'down') {
      const g = boxes().filter(b => isOn(b) === isOn(box) && !isGone(b));
      const other = g[g.indexOf(box) + (act === 'up' ? -1 : 1)];
      if (!other) return;
      if (act === 'up') other.before(box); else other.after(box);
      flash(box);
    } else if (act === 'del' || act === 'undo') {
      const gone = act === 'del';
      toggle(box, false);
      box.classList.toggle('is-gone', gone);
      box.querySelectorAll('input, select').forEach(el => { el.disabled = gone; });
      box.querySelector('.zvj-gone span').textContent = name(box) + ', ' + (val(box, 'n') || 0) + ' sessions: will be deleted when you press Save changes.';
    }
    layout();
    if (act === 'del') box.querySelector('[data-zvpk="undo"]').focus();
    if (act === 'undo') box.querySelector('.zvpk-row [data-zvpk="edit"]').focus();
    if ((act === 'up' || act === 'down') && btn.disabled) box.querySelector('.zvpk-move button:not(:disabled)')?.focus();
    changed();
  });

  form.addEventListener('input', e => {
    const box = e.target.closest('.zvpk-pack');
    if (box) {
      const k = e.target.dataset.f;
      if (/^(n|min|valid)$/.test(k)) e.target.value = e.target.value.replace(/\D/g, '');
      if (/^price2?$/.test(k)) {
        e.target.value = e.target.value.replace(/[^\d.,]/g, '');
        f(box, k === 'price' ? 'price2' : 'price').value = e.target.value; // the same price in two places
      }
      draw(box);
    }
    changed();
  });
  form.addEventListener('change', e => {
    const box = e.target.closest('.zvpk-pack');
    if (box) draw(box);
    if (e.target === per || e.target.dataset.f === 'on') {
      layout();
      if (box) { flash(box); box.scrollIntoView({ block: 'nearest' }); }
    }
  });

  document.getElementById('zvpkAdd').addEventListener('click', () => {
    const box = tpl.content.firstElementChild.cloneNode(true);
    list.appendChild(box);
    draw(box);
    layout();
    boxes().forEach(b => toggle(b, b === box));
    changed();
    box.scrollIntoView({ block: 'center' });
    f(box, 'ritual').focus({ preventScroll: true });
  });

  /* Classic packs: the table under the cards. */
  const old = document.getElementById('zvpkOld');
  const drawOld = () => {
    const all = old.querySelector('[data-old="all"]').checked;
    old.classList.toggle('is-off', !all);
    old.querySelector('[data-old-out="all"]').textContent = all ? 'On the site' : 'Hidden';
    old.querySelectorAll('.zvpk-old-pack').forEach(p => {
      const v = k => p.querySelector('[data-old="' + k + '"]');
      const o = (k, t) => { p.querySelector('[data-old-out="' + k + '"]').textContent = t; };
      const price = num(v('price').value), was = num(v('was').value);
      o('name', v('name').value.trim() || 'No name');
      o('title', v('title').value.trim());
      o('on', !all || !v('on').checked ? 'Hidden' : 'On the site');
      o('note', !price ? 'Needs a price' : was > price ? 'Shows "Save ' + Math.round(100 * (was - price) / was) + '%"' : 'No "Save" label');
    });
  };
  old.addEventListener('input', e => {
    if (/^(price|was)$/.test(e.target.dataset.old)) e.target.value = e.target.value.replace(/[^\d.,]/g, '');
    drawOld();
  });
  old.addEventListener('click', e => {
    const b = e.target.closest('[data-old-edit]');
    if (!b) return;
    const box = b.closest('.zvpk-old-pack').querySelector('.zvpk-old-edit');
    box.hidden = !box.hidden;
    b.setAttribute('aria-expanded', String(!box.hidden));
    b.textContent = box.hidden ? 'Edit' : 'Close';
  });
  drawOld();

  form.addEventListener('submit', () => { layout(); dirty = false; });
  window.addEventListener('beforeunload', e => {
    if (dirty) { e.preventDefault(); e.returnValue = ''; }
  });

  boxes().forEach(draw);
  layout();
})();
