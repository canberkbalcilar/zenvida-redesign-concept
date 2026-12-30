/* Site-wide behaviour. Settings from the "ZenVida" admin screen arrive in window.ZV_SITE. */
(() => {
const S = window.ZV_SITE || {};
// Bookings made in the booking widget. The widget reports a finished booking to the page
// (dataLayer, "cb_booking_complete"); pass it on to the panel, where the team sees it under Bookings.
// It only listens: whatever happens here, the widget, the booking and analytics carry on untouched.
(function () {
  try {
    const url = S.booked;
    if (!url) return;
    const sent = {};
    const take = e => {
      try {
        if (!e || e.event !== 'cb_booking_complete' || !e.transaction_id || sent[e.transaction_id]) return;
        sent[e.transaction_id] = true;
        const body = JSON.stringify({
          event: e.event, ref: e.transaction_id, value: e.value, deposit: e.deposit_amount, currency: e.currency, payment_status: e.payment_status,
          service_id: e.service_id, service_name: e.service_name, duration_min: e.duration_min, when: e.appointment_datetime,
          first_name: e.first_name, last_name: e.last_name, email: e.email, phone: e.phone, env: e.environment,
          lang: S.lang, page: location.pathname,
        });
        fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body, keepalive: true }).catch(() => {});
      } catch (err) { /* the booking itself is not affected */ }
    };
    const dl = window.dataLayer = window.dataLayer || [];
    Array.prototype.forEach.call(dl, take);
    const push = dl.push;
    dl.push = function () {
      Array.prototype.forEach.call(arguments, take);
      return push.apply(this, arguments);
    };
  } catch (err) { /* nothing to pass on */ }
})();

// Language: texts written by the theme's scripts come from ZV_SITE.i18n on the Spanish site.
const I18N = S.i18n || {};
window.zvT = (s, v) => { let t = I18N[s] || s; if (v) t = t.replace(/\{(\w+)\}/g, (_, k) => (v[k] != null ? v[k] : '')); return t; };
window.zvLocale = S.lang === 'es' ? 'es-ES' : 'en';
window.zvCap = s => s ? s.charAt(0).toUpperCase() + s.slice(1) : s;
window.zvDays = [0,1,2,3,4,5,6].map(i => zvCap(new Date(2024, 0, 7 + i).toLocaleDateString(zvLocale, { weekday: 'long' }))); // Sunday first
const T = zvT;
const $ = s => document.querySelector(s);
const $$ = s => [...document.querySelectorAll(s)];

// Toast
const toastEl = $('#toast'); let tt;
window.zvToast = t => {
  if (!toastEl) return;
  toastEl.textContent = t; toastEl.classList.add('show');
  clearTimeout(tt); tt = setTimeout(() => toastEl.classList.remove('show'), 2800);
};

// Header border, mobile menu
const hdr = $('#hdr');
const mnav = $('#mnav'), mbtn = $('.menu-btn');
if (mbtn && mnav) {
  const setMenu = open => {
    mnav.hidden = !open; mbtn.setAttribute('aria-expanded', open);
    mbtn.setAttribute('aria-label', open ? T('Close menu') : T('Open menu'));
    if (open) mnav.querySelector('a')?.focus();
  };
  mbtn.addEventListener('click', () => setMenu(mnav.hidden));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !mnav.hidden) { setMenu(false); mbtn.focus(); } });

  // The menu stays on one line. If it does not fit beside the logo and the buttons, the menu button takes over.
  const bar = hdr && hdr.querySelector('.nav'), list = bar && bar.querySelector(':scope > ul');
  if (list) {
    const fit = () => {
      hdr.classList.remove('nav-fold');
      if (getComputedStyle(list).display !== 'none' && bar.scrollWidth > bar.clientWidth + 1) hdr.classList.add('nav-fold');
      if (!mnav.hidden && getComputedStyle(mbtn).display === 'none') setMenu(false);
    };
    fit();
    addEventListener('resize', fit);
    addEventListener('load', fit);
    document.fonts?.ready.then(fit);
  }
}

// Menu dropdowns: the arrow button opens a parent's sub-items (hover also works on desktop)
$$('.sub-toggle').forEach(btn => {
  const li = btn.parentElement;
  const set = open => { li.classList.toggle('open', open); btn.setAttribute('aria-expanded', open); };
  btn.addEventListener('click', e => {
    e.stopPropagation();
    const open = !li.classList.contains('open');
    $$('.nav li.open').forEach(o => { if (o !== li) { o.classList.remove('open'); o.querySelector('.sub-toggle')?.setAttribute('aria-expanded', 'false'); } });
    set(open);
  });
  li.addEventListener('keydown', e => { if (e.key === 'Escape' && li.classList.contains('open')) { set(false); btn.focus(); } });
  // A parent that only groups items (empty or "#" link) opens its list instead of jumping to the top.
  const a = li.querySelector(':scope > a');
  if (a && /^#?$/.test(a.getAttribute('href') || '')) a.addEventListener('click', e => { e.preventDefault(); btn.click(); });
});
document.addEventListener('click', e => {
  $$('.nav li.open').forEach(li => { if (!li.contains(e.target)) { li.classList.remove('open'); li.querySelector('.sub-toggle')?.setAttribute('aria-expanded', 'false'); } });
});

// Mobile bar: shown on every page, hidden only while an anchor (quick book / booking card / filters) is on screen
const mbar = $('#mbar');
const anchors = $$('[data-mbar-anchor]');
const onScroll = () => {
  hdr && hdr.classList.toggle('scrolled', scrollY > 10);
  if (!mbar) return;
  let show;
  if (anchors.length) {
    const a = anchors[0].getBoundingClientRect();
    show = a.bottom < 0 || a.top > innerHeight;
  } else show = true;   // always there: people press the bar, they do not scroll
  mbar.classList.toggle('show', show);
};
addEventListener('scroll', onScroll, {passive:true}); onScroll();

// Clock of the studio (Europe/Madrid by default), not of the visitor's device.
// Returns a Date whose local fields (day, hours…) are the studio's wall-clock time.
window.zvNow = () => {
  try {
    const p = {};
    new Intl.DateTimeFormat('en-US', { timeZone: S.tz || 'Europe/Madrid', year: 'numeric', month: 'numeric', day: 'numeric', hour: 'numeric', minute: 'numeric', hourCycle: 'h23' })
      .formatToParts(new Date()).forEach(x => { p[x.type] = x.value; });
    return new Date(+p.year, +p.month - 1, +p.day, +p.hour % 24, +p.minute);
  } catch (e) { return new Date(); }
};

// Opening hours (index 0 = Sunday, values in minutes)
const H = S.hours || [];
const DAYN = zvDays;
const fmt = m => String(Math.floor((m%1440)/60)).padStart(2,'0')+':'+String(m%60).padStart(2,'0');
const isClosed = d => H[d][0] === H[d][1];          // a day marked "Closed" in Site settings
if (H.length === 7) {
  const now = zvNow(), dow = now.getDay(), nm = now.getHours()*60 + now.getMinutes();
  const [o, c] = H[dow], open = !isClosed(dow) && nm >= o && nm < c;
  // Next opening: later today, or the first day that is not closed.
  let next = '';
  if (!open) {
    if (!isClosed(dow) && nm < o) next = T('Opens today at {time}', { time: fmt(o) });
    else for (let i = 1; i <= 7; i++) {
      const d = (dow + i) % 7;
      if (!isClosed(d)) { next = i === 1 ? T('Opens tomorrow at {time}', { time: fmt(H[d][0]) }) : T('Opens {day} at {time}', { day: DAYN[d], time: fmt(H[d][0]) }); break; }
    }
  }
  const label = open ? T('Open now · until {time}', { time: fmt(c) }) : (next || T('Closed'));
  $$('[data-open-now]').forEach(el => { el.textContent = label; el.classList.toggle('closed', !open); });
  $$('[data-hours-table]').forEach(t => {
    t.innerHTML = [1,2,3,4,5,6,0].map(i => `<tr class="${i===dow?'today':''}"><td>${DAYN[i]}${i===dow?' · '+T('today'):''}</td><td>${isClosed(i) ? T('Closed') : fmt(H[i][0]) + ' – ' + fmt(H[i][1])}</td></tr>`).join('');
  });
  const everyDay = [0,1,2,3,4,5,6].every(d => !isClosed(d));
  $$('[data-hours-today]').forEach(el => el.textContent = (isClosed(dow) ? T('Closed today.') : T('Today: {open} – {close}.', { open: fmt(o), close: fmt(c) })) + (everyDay ? ' ' + T('Open 7 days a week.') : ''));
  // Quick book "When" options
  $$('[data-qb-when]').forEach(sel => {
    const opts = [];
    for (let i = 0; i < 7; i++) {
      const d = new Date(now); d.setDate(d.getDate()+i);
      if (isClosed(d.getDay()) || (i === 0 && nm > c - 90)) continue;
      const name = i===0 ? T('Today') : i===1 ? T('Tomorrow') : DAYN[d.getDay()];
      opts.push(`<option value="${i}">${name}, ${d.toLocaleDateString(zvLocale,{day:'numeric',month:'short'})}</option>`);
    }
    sel.innerHTML = opts.join('') + '<option value="later">' + T('Later date…') + '</option>';
  });
}

// Quick book: every option value is a URL
$$('form[data-quick-book]').forEach(f => f.addEventListener('submit', e => {
  e.preventDefault();
  const url = f.querySelector('[data-qb-what]').value;
  if (url) location.href = url;
}));

// Cookie settings: the footer link reopens Cookiebot's choices, so Cookiebot's round button is not needed.
// Without Cookiebot on the page the link stays hidden; if this fails, the round button stays.
(() => {
  const btn = $('[data-cookie-settings]');
  if (!btn) return;
  const ready = () => {
    if (!window.Cookiebot || typeof window.Cookiebot.renew !== 'function') return;
    (btn.closest('[data-cookie-wrap]') || btn).hidden = false;
    document.documentElement.classList.add('zv-cookie-link');
  };
  btn.addEventListener('click', () => { if (window.Cookiebot && window.Cookiebot.renew) window.Cookiebot.renew(); });
  ready();
  ['CookiebotOnLoad', 'CookiebotOnDialogInit', 'load'].forEach(e => addEventListener(e, ready));
})();

// Price list: any link to #prices opens it (the phone bar's "Prices" button). A row goes to that ritual's booking card.
const prices = $('#prices');
if (prices && prices.showModal) {
  const open = () => { if (!prices.open) { prices.showModal(); const b = prices.querySelector('.zp-body'); if (b) b.scrollTop = 0; } };
  document.addEventListener('click', e => {
    const a = e.target.closest('a[href$="#prices"]');
    if (a) { e.preventDefault(); open(); return; }
    if (!prices.open) return;
    if (e.target === prices || e.target.closest('[data-prices-close]') || e.target.closest('.zp-body a')) prices.close();
  });
  if (location.hash === '#prices') open();
}

// Booking page: "Most booked" rows choose that ritual inside the widget, without leaving the page
$$('.zvw-most').forEach(box => {
  const widget = box.parentElement.querySelector('zenvida-widget');
  if (!widget) return;
  box.addEventListener('click', e => {
    const a = e.target.closest('a[data-service]');
    if (!a || !a.dataset.service) return;   // no online service: the link opens the ritual page
    e.preventDefault();
    widget.setAttribute('service-id', a.dataset.service);
    box.querySelectorAll('a').forEach(x => x === a ? x.setAttribute('aria-current', 'true') : x.removeAttribute('aria-current'));
    widget.closest('.zvw-frame').scrollIntoView({ behavior: 'instant', block: 'start' });   // a smooth scroll stops when the widget redraws
  });
});

// Arriving with #book: make sure the page really ends up on the booking card. On a slow load
// (photos, the booking widget) the browser's own jump can stop half way and leave the page at the top.
(() => {
  if (location.hash !== '#book') return;
  const el = document.getElementById('book');
  if (!el) return;
  let touched = false;
  ['wheel', 'touchstart', 'keydown', 'mousedown'].forEach(t => addEventListener(t, () => { touched = true; }, { passive: true, once: true }));
  const go = () => {
    if (touched) return;
    const pad = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
    if (Math.abs(el.getBoundingClientRect().top - pad) > 40) el.scrollIntoView({ behavior: 'instant', block: 'start' });
  };
  [0, 400, 1200, 2500].forEach(ms => setTimeout(go, ms));
  addEventListener('load', () => { go(); setTimeout(go, 600); });
  if (window.customElements) customElements.whenDefined('zenvida-widget').then(() => setTimeout(go, 300));
})();

// Newsletter: email goes to Mailchimp, WhatsApp to the team's Messages (inc/newsletter.php)
$$('form[data-newsletter]').forEach(f => {
  let ch = 'email', busy = false;
  const loaded = Date.now();
  const input = f.querySelector('input[data-nval]'), ok = f.querySelector('[data-nok]'), btn = f.querySelector('button[type=submit]');
  f.querySelectorAll('[data-ch]').forEach(b => b.addEventListener('click', () => {
    ch = b.dataset.ch;
    f.querySelectorAll('[data-ch]').forEach(x => x.setAttribute('aria-pressed', x === b));
    if (ch === 'wa') { input.type = 'tel'; input.placeholder = '+34 600 000 000'; input.setAttribute('aria-label', T('WhatsApp number')); input.autocomplete = 'tel'; }
    else { input.type = 'email'; input.placeholder = 'you@example.com'; input.setAttribute('aria-label', T('Email address')); input.autocomplete = 'email'; }
    input.value = ''; ok.hidden = true; input.focus();
  }));
  f.addEventListener('submit', async e => {
    e.preventDefault();
    if (busy) return;
    const v = input.value.trim();
    const valid = ch === 'email' ? /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) : /^\+?[\d\s]{8,}$/.test(v);
    if (!valid) { zvToast(ch === 'email' ? T('Please enter a valid email address.') : T('Please enter a valid WhatsApp number.')); input.focus(); return; }
    if (!f.querySelector('[data-nconsent]').checked) { zvToast(T('Please tick the box to accept the privacy policy.')); return; }
    const fd = new FormData();
    fd.append('action', 'zv_newsletter'); fd.append('channel', ch); fd.append('value', v); fd.append('consent', '1');
    fd.append('website', (f.querySelector('[name=website]') || {}).value || ''); fd.append('ts', loaded); fd.append('page', location.href); fd.append('lang', (window.ZV_SITE || {}).lang || 'en');
    busy = true; btn.disabled = true; ok.hidden = true;
    try {
      const r = await fetch((window.ZV_SITE || {}).ajax, { method: 'POST', body: fd, credentials: 'same-origin' });
      const j = await r.json();
      if (!j.success) throw new Error((j.data && j.data.message) || '');
      ok.textContent = j.data.message; ok.hidden = false; input.value = '';
    } catch (err) {
      zvToast(err.message || T('Sorry, something went wrong. Please try again.'));
    }
    busy = false; btn.disabled = false;
  });
});

// Journal signup: the full form. Email goes to Mailchimp, the rest to the team's Messages (inc/newsletter.php)
$$('form[data-subscribe]').forEach(f => {
  let busy = false;
  const loaded = Date.now();
  const q = n => f.querySelector('[name=' + n + ']'), ok = f.querySelector('[data-nok]'), btn = f.querySelector('button[type=submit]');
  f.addEventListener('submit', async e => {
    e.preventDefault();
    if (busy) return;
    const bad = (el, msg) => { zvToast(T(msg)); el.focus(); };
    if (!q('name').value.trim()) return bad(q('name'), 'Please add your name.');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(q('email').value.trim())) return bad(q('email'), 'Please enter a valid email address.');
    if (!/^\+?[\d\s]{8,20}$/.test(q('phone').value.trim())) return bad(q('phone'), 'Please enter a valid WhatsApp number.');
    if (!q('source').value) return bad(q('source'), 'Please tell us how you heard about us.');
    if (!q('consent').checked) return bad(q('consent'), 'Please tick the box to accept the privacy policy.');
    const fd = new FormData();
    fd.append('action', 'zv_newsletter'); fd.append('full', '1'); fd.append('consent', '1');
    ['name', 'email', 'phone', 'source', 'website'].forEach(n => fd.append(n, q(n).value.trim()));
    fd.append('nlang', (f.querySelector('[name=nlang]:checked') || {}).value || '');
    fd.append('ts', loaded); fd.append('page', location.href); fd.append('lang', (window.ZV_SITE || {}).lang || 'en');
    busy = true; btn.disabled = true; ok.hidden = true;
    try {
      const r = await fetch((window.ZV_SITE || {}).ajax, { method: 'POST', body: fd, credentials: 'same-origin' });
      const j = await r.json();
      if (!j.success) throw new Error((j.data && j.data.message) || '');
      ok.textContent = j.data.message; ok.hidden = false;
      ['name', 'email', 'phone', 'source'].forEach(n => { q(n).value = ''; }); q('consent').checked = false;
    } catch (err) {
      zvToast(err.message || T('Sorry, something went wrong. Please try again.'));
    }
    busy = false; btn.disabled = false;
  });
});

// Foot map
$$('.map-grid').forEach(g => {
  const btns = g.querySelectorAll('.zones button'), zs = g.querySelectorAll('.foot .z');
  const set = z => { btns.forEach(b => b.setAttribute('aria-pressed', b.dataset.z === z)); zs.forEach(e => e.classList.toggle('on', e.dataset.z === z)); };
  btns.forEach(b => { b.addEventListener('click', () => set(b.dataset.z)); b.addEventListener('mouseenter', () => set(b.dataset.z)); });
  zs.forEach(e => e.addEventListener('mouseenter', () => set(e.dataset.z)));
  set('head');
});

// Story "Read more"
$$('.story').forEach(s => {
  const p = s.querySelector('.prose'), b = s.querySelector('.read-more');
  if (!p || !b) return;
  if (p.children.length <= 2) { b.hidden = true; return; }
  b.addEventListener('click', () => {
    const open = p.classList.toggle('clamp') === false;
    b.textContent = open ? T('Read less') : T('Read more');
    b.setAttribute('aria-expanded', open);
  });
});

// Booking widget on ritual pages: the duration buttons switch the widget's service (e.g. ...-60 to ...-90).
$$('[data-widget-durations]').forEach(group => {
  const items = [...group.querySelectorAll('[role=radio]')];
  const widget = group.closest('.book')?.querySelector('zenvida-widget');
  const pick = b => {
    items.forEach(x => { x.setAttribute('aria-checked', x === b); x.tabIndex = x === b ? 0 : -1; });
    if (widget && b.dataset.service && widget.getAttribute('service-id') !== b.dataset.service) widget.setAttribute('service-id', b.dataset.service);
  };
  items.forEach(b => b.addEventListener('click', () => pick(b)));
  group.addEventListener('keydown', e => {
    const i = items.indexOf(document.activeElement);
    const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
    if (i < 0 || !step) return;
    e.preventDefault();
    const to = items[(i + step + items.length) % items.length];
    pick(to); to.focus();
  });
});

// Carousels: arrows move one review card, or a good part of a photo strip; swipe and keyboard scroll as usual
$$('[data-carousel]').forEach(box => {
  const track = box.querySelector('.rev-list,.shots-list'), nav = box.querySelector('.rev-nav');
  if (!track || !nav) return;
  const prev = nav.querySelector('.rev-prev'), next = nav.querySelector('.rev-next');
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const step = () => { const c = track.querySelector('.rev'); return c ? c.getBoundingClientRect().width + 14 : track.clientWidth * .6; };
  const sync = () => {
    const more = track.scrollWidth > track.clientWidth + 2;
    nav.hidden = !more;
    prev.disabled = track.scrollLeft < 4;
    next.disabled = track.scrollLeft + track.clientWidth > track.scrollWidth - 4;
  };
  prev.addEventListener('click', () => track.scrollBy({ left: -step(), behavior: still ? 'auto' : 'smooth' }));
  next.addEventListener('click', () => track.scrollBy({ left: step(), behavior: still ? 'auto' : 'smooth' }));
  track.addEventListener('scroll', () => requestAnimationFrame(sync), { passive: true });
  addEventListener('resize', sync);
  sync();
});

/* Membership card: a switch shows one plan (and its photo) at a time. Without JavaScript every plan shows. */
document.querySelectorAll('[data-plans]').forEach(box => {
  const tabs = [...box.querySelectorAll('[role=tab]')];
  if (tabs.length < 2) return;
  const panes = tabs.map(t => document.getElementById(t.getAttribute('aria-controls')));
  const imgs = [...box.querySelectorAll('img[data-plan]')];
  imgs.forEach(im => { im.loading = 'eager'; }); // the next photo is ready before the switch
  const show = (n, focus) => {
    tabs.forEach((t, i) => { t.setAttribute('aria-selected', i === n ? 'true' : 'false'); t.tabIndex = i === n ? 0 : -1; });
    panes.forEach((p, i) => { if (p) p.hidden = i !== n; });
    imgs.forEach(im => { im.hidden = +im.dataset.plan !== n; });
    if (focus) tabs[n].focus();
  };
  tabs.forEach((t, i) => {
    t.addEventListener('click', () => show(i));
    t.addEventListener('keydown', e => {
      const k = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
      if (k) { e.preventDefault(); show((i + k + tabs.length) % tabs.length, true); }
    });
  });
  box.querySelector('[role=tablist]').hidden = false;
  show(0);
});

})();
