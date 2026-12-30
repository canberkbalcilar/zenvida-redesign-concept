/* ZenVida admin helpers: photo pickers, add/remove rows, colour pickers,
   show/hide switch and drag-and-drop order in the rituals list. */
jQuery(function ($) {
  const A = Object.assign({}, window.ZV_ADMIN, window.ajaxurl ? { ajax: window.ajaxurl } : {});

  /* Photo picker */
  $(document).on('click', '[data-zv-media] [data-zv-pick]', function (e) {
    e.preventDefault();
    const box = $(this).closest('[data-zv-media]');
    const frame = wp.media({ title: 'Choose a photo', library: { type: 'image' }, button: { text: 'Use this photo' }, multiple: false });
    frame.on('select', () => {
      const m = frame.state().get('selection').first().toJSON();
      const url = m.url; // full size; the site serves smaller versions automatically
      box.find('input[type=hidden]').val(url).trigger('change');
      box.find('.zv-media-preview').prop('hidden', false).find('img').attr('src', url);
      box.find('.zv-media-empty').prop('hidden', true);
      box.find('[data-zv-clear]').prop('hidden', false);
      box.find('[data-zv-pick]').text('Change photo');
    });
    frame.open();
  });
  $(document).on('click', '[data-zv-media] [data-zv-clear]', function (e) {
    e.preventDefault();
    const box = $(this).closest('[data-zv-media]');
    box.find('input[type=hidden]').val('').trigger('change');
    box.find('.zv-media-preview').prop('hidden', true);
    box.find('.zv-media-empty').prop('hidden', false);
    $(this).prop('hidden', true);
    box.find('[data-zv-pick]').text('Choose photo');
  });
  // Press: a newspaper used before brings its logo along.
  $(document).on('change', '[data-zv-paper]', function () {
    const opt = $('#zv-press-papers option').filter((i, o) => o.value === this.value).get(0);
    const box = $('[name="zv_press[logo]"]').closest('[data-zv-media]');
    if (!opt || !opt.dataset.logo || box.find('input[type=hidden]').val()) return;
    box.find('input[type=hidden]').val(opt.dataset.logo);
    box.find('.zv-media-preview').prop('hidden', false).find('img').attr('src', opt.dataset.logo);
    box.find('.zv-media-empty').prop('hidden', true);
    box.find('[data-zv-clear]').prop('hidden', false);
    box.find('[data-zv-pick]').text('Change photo');
  });
  // Term "Add new" form is submitted by AJAX: reset the photo field afterwards.
  $(document).ajaxComplete((e, xhr, s) => {
    if (s && typeof s.data === 'string' && s.data.indexOf('action=add-tag') === 0) $('#addtag [data-zv-clear]').trigger('click');
  });

  /* Area screens: plain label for the description */
  $('.taxonomy-area .term-description-wrap label, .taxonomy-area .term-description-wrap th label').text('Short description (on the area tile)');

  /* Colour pickers */
  const colors = ctx => $('.zv-color', ctx).filter(function () { return !$(this).closest('.wp-picker-container').length; }).wpColorPicker();
  colors(document);

  /* Ritual prices copied from the booking system are read-only; a new row or another duration isn't one of them */
  const unlockPrice = row => {
    row.find('[data-zv-bs]').prop('readonly', false).removeAttr('data-zv-bs title');
    row.find('[data-zv-bs-tag]').remove();
  };
  $(document).on('input', 'input[name="zv_opt_min[]"]', function () {
    unlockPrice($(this).closest('[data-zv-row]'));
  });

  /* Repeating rows: + Add / Remove */
  $(document).on('click', '[data-zv-add]', function (e) {
    e.preventDefault();
    const table = $(this).closest('p').prevAll('[data-zv-repeat]').first();
    const last = table.find('[data-zv-row]').last();
    const row = last.clone();
    row.find('.wp-picker-container').each(function () {
      const input = $(this).find('input.zv-color').clone().removeAttr('style').removeClass('wp-color-picker');
      $(this).replaceWith(input);
    });
    row.find('input').not('.zv-color').val('');
    unlockPrice(row);
    last.after(row);
    colors(row);
    row.find('input').first().trigger('focus');
  });
  $(document).on('click', '[data-zv-del]', function (e) {
    e.preventDefault();
    const row = $(this).closest('[data-zv-row]');
    if (row.siblings('[data-zv-row]').length) row.remove();
    else {
      row.find('input').not('.zv-color').val('');
      unlockPrice(row);
    }
  });

  /* Rituals list: show / hide switch */
  $(document).on('change', '[data-zv-visible]', function () {
    const box = $(this);
    box.prop('disabled', true);
    $.post(A.ajax, { action: 'zv_visible', _ajax_nonce: A.nonce, id: box.data('zv-visible'), on: box.is(':checked') ? 1 : 0 })
      .done(r => { if (!r.success) box.prop('checked', !box.is(':checked')); })
      .fail(x => { box.prop('checked', !box.is(':checked')); alert((x.responseJSON && x.responseJSON.data) || 'Could not save. Please reload the page and try again.'); })
      .always(() => box.prop('disabled', false));
  });

  /* Popups list: on / off switch */
  $(document).on('change', '[data-zv-popup]', function () {
    const box = $(this), row = box.closest('tr');
    box.prop('disabled', true);
    $.post(A.ajax, { action: 'zv_popup_active', _ajax_nonce: A.nonce, id: box.data('zv-popup'), on: box.is(':checked') ? 1 : 0 })
      .done(r => {
        if (!r.success) { box.prop('checked', !box.is(':checked')); return; }
        row.find('.zvp-status').attr('class', 'zvp-status zvp-' + r.data.status).text(r.data.label);
      })
      .fail(x => { box.prop('checked', !box.is(':checked')); alert((x.responseJSON && x.responseJSON.data) || 'Could not save. Please reload the page and try again.'); })
      .always(() => box.prop('disabled', false));
  });

  /* Popup form: show the extra fields that belong to the chosen option */
  const showIf = () => $('.zv-popup-form select').each(function () {
    const td = $(this).closest('td');
    td.find('[data-zv-show-if]').each(function () { $(this).toggle($(this).data('zv-show-if') === $(td.find('select')[0]).val()); });
  });
  $(document).on('change', '.zv-popup-form select', showIf);
  showIf();

  /* Rituals list: drag to reorder (only on the plain, unfiltered list) */
  const list = $('body.post-type-ritual.edit-php #the-list');
  const q = new URLSearchParams(location.search);
  const filtered = ['orderby', 's', 'area', 'need', 'm', 'post_status'].some(k => q.get(k));
  if (list.length && !filtered) {
    list.sortable({
      handle: '.zv-handle', axis: 'y', items: '> tr', cursor: 'grabbing',
      helper: (e, tr) => { tr.children().each(function () { $(this).width($(this).width()); }); return tr; },
      update: () => {
        const ids = list.children('tr').map(function () { return this.id.replace('post-', ''); }).get();
        $.post(A.ajax, { action: 'zv_sort', _ajax_nonce: A.nonce, ids })
          .done(() => { $('.zv-saved').remove(); $('<span class="zv-saved">Order saved ✓</span>').appendTo('.wp-heading-inline').delay(2000).fadeOut(); })
          .fail(() => alert('Could not save the order. Please reload the page and try again.'));
      }
    });
  } else if (list.length) {
    $('.zv-handle').addClass('off').attr('title', 'Clear filters and sorting to reorder');
  }

  /* Promo bar editor: the preview follows what is typed, and warns when the colours are hard to read */
  /* Promo bar editor: live preview, colour and gradient pickers (WordPress's own), contrast warning */
  const pe = $('[data-zv-promo]');
  if (pe.length) {
    const pv = pe.find('.zv-promo-pv'), esc = s => $('<i>').text(s).html(), PAGE = [255, 254, 248];
    const val = n => $.trim(pe.find('[name="' + n + '"]').val() || '');
    // '#rgb', '#rrggbb', '#rrggbbaa', 'rgb(…)' or 'rgba(…)' → [r, g, b, opacity]
    const rgba = c => {
      let m = /^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i.exec($.trim(c));
      if (m) {
        const h = m[1].length === 3 ? m[1].replace(/./g, '$&$&') : m[1];
        return [0, 2, 4].map(i => parseInt(h.substr(i, 2), 16)).concat(h.length === 8 ? parseInt(h.substr(6, 2), 16) / 255 : 1);
      }
      m = /^rgba?\(([^)]+)\)$/i.exec($.trim(c));
      if (!m) return null;
      const n = m[1].split(/[\s,\/]+/).filter(Boolean).map((x, i) => /%$/.test(x) ? parseFloat(x) / 100 * (i < 3 ? 255 : 1) : parseFloat(x));
      return n.length >= 3 && !n.some(isNaN) ? [n[0], n[1], n[2], n.length > 3 ? n[3] : 1] : null;
    };
    const stops = v => (v.match(/#[0-9a-f]{3,8}\b|rgba?\([^)]*\)/gi) || []).map(rgba).filter(Boolean);
    const over = (c, b) => [0, 1, 2].map(i => c[i] * c[3] + b[i] * (1 - c[3]));
    const lum = c => c.reduce((a, x, i) => { x /= 255; return a + [0.2126, 0.7152, 0.0722][i] * (x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4)); }, 0);
    // The text on the weakest part of the bar; a see-through colour is mixed with what is behind it.
    const paint = () => {
      const bg = val('bg') || '#191919', fg = val('fg') || '#FFFEF8', text = rgba(fg) || [255, 254, 248, 1];
      let worst = 21;
      stops(bg).forEach(s => { const b = over(s, PAGE), x = lum(b), y = lum(over(text, b)); worst = Math.min(worst, (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05)); });
      pv.css({ background: bg, color: fg });
      pe.find('[data-zv-contrast]').prop('hidden', worst >= 4.5);
    };
    const draw = () => {
      const bits = [];
      if (val('title')) bits.push('<b>' + esc(val('title')) + '</b>');
      if (val('text')) bits.push('<span>' + esc(val('text')) + '</span>');
      if (val('end')) { const d = new Date(val('end') + 'T12:00:00'); if (!isNaN(d)) bits.push('<b>Until ' + d.getDate() + ' ' + d.toLocaleString('en-GB', { month: 'long' }) + '</b>'); }
      pv.html((bits.join(' <i>·</i> ') || '<span>Your bar</span>') + (val('btn') ? ' <u>' + esc(val('btn')) + ' →</u>' : '') + '<em>×</em>');
      paint();
    };
    const C = window.wp && wp.components, E = window.wp && wp.element, ready = !!(C && E && C.ColorPicker && C.GradientPicker);
    const Solid = p => { const [c, set] = E.useState(p.start); return E.createElement(C.ColorPicker, { color: c, enableAlpha: true, onChange: v => { set(v); p.onPick(v); } }); };
    const Grad = p => { const [g, set] = E.useState(p.start); return E.createElement(C.GradientPicker, { value: g, gradients: [], clearable: false, __experimentalIsRenderedInSidebar: true, onChange: v => { if (v) { set(v); p.onPick(v); } } }); };
    pe.find('[data-zv-colour]').each(function () {
      const box = $(this), hid = box.find('input[type=hidden]'), slot = box.find('[data-zv-picker]');
      const kept = { custom: box.attr('data-solid'), gradient: box.attr('data-grad') };
      let root = null;
      const show = first => {
        const pick = box.find('input[type=radio]:checked').val(), own = pick === 'custom' || pick === 'gradient';
        slot.prop('hidden', !own);
        if (!own) { if (!first) { hid.val(pick); paint(); } return; }
        if (!first) { hid.val(kept[pick]); paint(); }
        const onPick = v => { kept[pick] = v; hid.val(v); box.find('[data-zv-chip="' + (pick === 'gradient' ? 'grad' : 'solid') + '"]').css('background', v); paint(); };
        if (!ready) { // the picker did not load: a plain colour box still works
          slot.html('<input type="color" aria-label="Colour">').find('input').val((kept.custom || '#8a1f2b').slice(0, 7).toLowerCase()).on('input', function () { if (pick === 'custom') onPick(this.value); });
          return;
        }
        const el = E.createElement(pick === 'gradient' ? Grad : Solid, { key: pick, start: kept[pick], onPick: onPick });
        if (E.createRoot) { root = root || E.createRoot(slot[0]); root.render(el); } else { E.render(el, slot[0]); }
      };
      box.on('change', 'input[type=radio]', () => show(false));
      show(true);
    });
    // Enter in the picker's own boxes must not save the whole form.
    pe.find('form').on('keydown', '[data-zv-picker] input', e => { if (e.key === 'Enter') e.preventDefault(); });
    pe.on('input change', 'input[type=text], input[type=date]', draw);
    paint(); // the first preview comes from the server, with price codes filled in
  }
  $(document).on('click', '[data-zv-sure]', function (e) { if (!window.confirm($(this).attr('data-zv-sure'))) e.preventDefault(); });
});
