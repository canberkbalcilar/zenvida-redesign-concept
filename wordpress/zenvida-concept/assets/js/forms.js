/* Contact form and gift card builder. Sends to admin-ajax (action zv_message); see inc/messages.php. */
(() => {
  const C = window.ZV_FORMS || {};
  const T = (s, v) => (window.zvT ? zvT(s, v) : s);
  const eur = n => T('€{n}', { n });

  /* ---------- paying online with Gift Up (inc/giftup.php) ---------- */
  const track = (() => {   // the same events as on the old site, each once per page view, for Tag Manager
    const sent = new Set();
    return name => { if (!sent.has(name)) { sent.add(name); (window.dataLayer = window.dataLayer || []).push({ event: name }); } };
  })();
  let checkout;   // their script, loaded when a visitor first goes to pay
  const loadCheckout = () => checkout = checkout || new Promise((ok, fail) => {
    window.giftup = window.giftup || function () { (window.giftup.q = window.giftup.q || []).push(arguments); };
    window.giftup('page', p => String(p).toLowerCase() === 'payment' && track('zv_gc_payment'));
    const s = document.createElement('script');
    s.src = 'https://cdn.yourgift.cards/dist/gift-up.js';
    s.onload = ok;
    s.onerror = () => { checkout = null; s.remove(); fail(); };
    document.head.appendChild(s);
  });

  /** The form makes room for the checkout, opened with what the visitor already chose and wrote. */
  function pay(form, amount, detail) {
    const G = C.giftup;
    const item = G.items[amount] || G.items.other;
    const free = item && !G.items[amount];   // the item with a free amount
    const es = window.ZV_SITE && ZV_SITE.lang === 'es';
    const el = (tag, cls, text) => { const x = document.createElement(tag); x.className = cls; if (text) x.textContent = text; return x; };
    const box = el('div', 'gift-pay');
    const back = el('button', 'gift-back', '← ' + T('Change the amount or message'));
    back.type = 'button';
    const wait = el('p', 'gift-wait', T('Opening the secure checkout…'));
    wait.setAttribute('role', 'status');
    const target = el('div', 'gift-up-target');
    const set = (k, v) => v && target.setAttribute('data-' + k, v);
    set('site-id', G.id);
    set('platform', 'WordPress');
    set('language', es ? 'es-ES' : 'en-GB');
    set('product-id', item);
    if (free) set('custom-value-amount', amount);
    set('who-for', 'someoneelse');
    set('recipient-name', detail('To'));
    set('purchaser-name', detail('From'));
    set('optional-message', detail('Card message'));
    set('hide-artwork', 'true');   // our own preview of the card is next to it
    set('hide-language-selector', 'true');   // it follows the language of the page
    if (item) set('step', 'details');   // without an item they show the list of gift cards first
    box.append(back, wait, target);

    // Their frame gets its real height once it has something to show.
    const ready = () => { const f = target.querySelector('iframe'); return !!f && parseInt(f.style.height, 10) > 200 && f.style.height !== '2000px'; };
    const help = () => {
      wait.textContent = T('The checkout did not open here.') + ' ';
      const a = el('a', '', T('Open it in a new tab'));
      a.href = 'https://checkout.yourgift.cards/' + G.id + '?language=' + (es ? 'es-ES' : 'en-GB')
        + (item ? '&productid=' + item : '') + (free ? '&customvalueamount=' + amount : '');
      a.target = '_blank'; a.rel = 'noopener';
      wait.append(a);
    };
    let n = 0;
    const timer = setInterval(() => {
      if (ready()) { clearInterval(timer); wait.remove(); } else if (++n === 60) help();   // after 15 seconds
    }, 250);

    back.addEventListener('click', () => {
      clearInterval(timer); box.remove(); form.hidden = false;
      form.querySelector('button[type=submit]').focus({ preventScroll: true });
      form.scrollIntoView({ block: 'start' });
    });
    form.hidden = true;
    form.after(box);
    box.scrollIntoView({ block: 'start' });
    back.focus({ preventScroll: true });
    track('zv_gc_add_to_cart');
    track('zv_gc_begin_checkout');
    loadCheckout().catch(() => { n = 60; help(); });
  }

  document.querySelectorAll('form[data-zv-form]').forEach(form => {
    const kind = form.dataset.zvForm;
    const status = form.querySelector('.zf-status');
    const ts = form.querySelector('[name=ts]');
    if (ts) ts.value = Date.now();

    /* ---------- gift card builder ---------- */
    const gift = { type: 'amount', amount: 0, ritual: '', label: '', price: 0, send: 'me' };
    const root = form.closest('.gift');
    const $ = s => (root || form).querySelector(s);
    const radio = (group, btn) => group.querySelectorAll('[role=radio]').forEach(b => b.setAttribute('aria-checked', b === btn));
    const detail = k => { const el = form.querySelector(`[data-k="${k}"]`); return el ? el.value.trim() : ''; };
    const what = () => gift.type === 'amount' ? eur(gift.amount || 0) : gift.label;   // as the visitor sees it
    const value = () => gift.type === 'amount' ? gift.amount : gift.price;

    function paint() {
      if (!root) return;
      const v = value();
      $('[data-gift-total]').textContent = eur(v || 0);
      const offer = $('[data-gift-offer]');   // the studio's offer line: {pay} follows the amount (inc/offers.php)
      if (offer) {
        const end = +offer.dataset.end, pay = Math.round(v * (100 - +offer.dataset.pct)) / 100;
        const es = (document.documentElement.lang || '').toLowerCase().indexOf('es') === 0;
        const n = pay % 1 ? pay.toFixed(2).replace('.', es ? ',' : '.') : String(pay);
        offer.hidden = !(v > 0) || (end > 0 && Date.now() > end);
        offer.textContent = offer.dataset.text.replace('{pay}', eur(n));
      }
      $('[data-gp="what"]').textContent = what() || T('Choose a gift');
      $('[data-gp="what"]').classList.toggle('long', gift.type === 'ritual');
      $('[data-gp="to"]').textContent = detail('To') || '…';
      $('[data-gp="from"]').textContent = detail('From') || '…';
      $('[data-gp="msg"]').textContent = detail('Card message') || T('Your message appears here.');
      const wa = detail('To') ? T("Hi! I'd like a gift card: {gift} for {name}.", { gift: what(), name: detail('To') }) : T("Hi! I'd like a gift card: {gift}.", { gift: what() });
      $('[data-gift-wa]').href = 'https://wa.me/' + (C.whatsapp || '') + '?text=' + encodeURIComponent(wa);
    }

    if (kind === 'gift') {
      const chips = [...form.querySelectorAll('[data-amount]')];
      const other = form.querySelector('.gift-other input');
      const sel = form.querySelector('.gift-ritual select');
      const pressed = chips.find(c => c.getAttribute('aria-pressed') === 'true') || chips[0];
      gift.amount = pressed ? +pressed.dataset.amount : 50;
      const pickRitual = () => { const o = sel.selectedOptions[0]; gift.ritual = o ? o.value : ''; gift.label = o ? o.dataset.label || o.value : ''; gift.price = o ? +o.dataset.price : 0; };
      if (sel) pickRitual();

      chips.forEach(c => c.addEventListener('click', () => {
        chips.forEach(x => x.setAttribute('aria-pressed', x === c)); other.value = ''; gift.amount = +c.dataset.amount; paint();
      }));
      other.addEventListener('input', () => {
        const n = Math.round(+other.value || 0);
        chips.forEach(x => x.setAttribute('aria-pressed', 'false'));
        gift.amount = n; paint();
      });
      form.querySelectorAll('.gift-type [role=radio]').forEach(b => b.addEventListener('click', () => {
        radio(b.parentElement, b); gift.type = b.dataset.type;
        form.querySelector('.gift-amount').hidden = gift.type !== 'amount';
        form.querySelector('.gift-ritual').hidden = gift.type !== 'ritual';
        paint();
      }));
      if (sel) sel.addEventListener('change', () => { pickRitual(); paint(); });
      form.querySelectorAll('.gift-send [role=radio]').forEach(b => b.addEventListener('click', () => {
        radio(b.parentElement, b); gift.send = b.dataset.send;
        form.querySelector('.gift-them').hidden = gift.send !== 'them';
      }));
      form.querySelectorAll('[data-k]').forEach(i => i.addEventListener('input', paint));
      const d = form.querySelector('[data-k="Send on"]');
      if (d) d.min = new Date().toISOString().slice(0, 10);
      paint();
    }

    const day = kind === 'contact' && form.querySelector('[data-k="Preferred date"]');
    if (day) day.min = new Date().toISOString().slice(0, 10);

    if (kind === 'job') {
      document.querySelectorAll('[data-apply-role]').forEach(a => a.addEventListener('click', () => {
        const sel = form.querySelector('[name=topic]');
        const opt = [...sel.options].find(o => o.value.toLowerCase() === a.dataset.applyRole.toLowerCase());
        if (opt) sel.value = opt.value;
      }));
    }

    /* ---------- validation and sending ---------- */
    const say = (msg, ok) => { status.textContent = msg; status.className = 'zf-status ' + (ok ? 'ok' : 'err'); };
    const bad = (el, msg) => { if (el) { el.setAttribute('aria-invalid', 'true'); el.focus(); } say(msg, false); return false; };

    function validAmount() {
      const el = form.querySelector('.gift-other input');
      if (gift.type === 'amount' && (!gift.amount || gift.amount < 10)) return bad(el, T('Please choose an amount (at least €10).'));
      if (el) el.removeAttribute('aria-invalid');
      say('', true);
      return true;
    }

    function valid() {
      form.querySelectorAll('[aria-invalid]').forEach(e => e.removeAttribute('aria-invalid'));
      const f = n => form.querySelector(`[name="${n}"]`);
      if (kind === 'gift') {
        if (!validAmount()) return false;
        if (gift.send === 'them' && !/^\S+@\S+\.\S+$/.test(detail('Recipient email'))) return bad(form.querySelector('[data-k="Recipient email"]'), T('Please add their email address.'));
      }
      if (!f('name').value.trim()) return bad(f('name'), T('Please add your name.'));
      if (!/^\S+@\S+\.\S+$/.test(f('email').value.trim())) return bad(f('email'), T('Please check your email address.'));
      if (kind === 'contact' && !f('message').value.trim()) return bad(f('message'), T('Please write your message.'));
      if (kind === 'referral') {
        if (!f('phone').value.trim()) return bad(f('phone'), T('Please add your phone number.'));
        if (!detail("Friend's name")) return bad(form.querySelector(`[data-k="Friend's name"]`), T("Please add your friend's name."));
        if (!/^\S+@\S+\.\S+$/.test(detail("Friend's email"))) return bad(form.querySelector(`[data-k="Friend's email"]`), T("Please check your friend's email address."));
      }
      if (kind === 'giveaway') {
        if (!detail('Last name')) return bad(form.querySelector('[data-k="Last name"]'), T('Please add your last name.'));
        if (!f('phone').value.trim()) return bad(f('phone'), T('Please add your WhatsApp number.'));
        if (!detail('Post code')) return bad(form.querySelector('[data-k="Post code"]'), T('Please add your post code.'));
        if (!f('madrid').checked) return bad(f('madrid'), T('Please confirm that you live in Madrid.'));
        if (!f('consent').checked) return bad(f('consent'), T('Please tick the box to enter.'));
      }
      if (kind === 'job') {
        const cv = f('cv') && f('cv').files[0];
        if (cv && cv.size > 5 * 1024 * 1024) return bad(f('cv'), T('The CV is larger than 5 MB. Please send a smaller file.'));
        if (cv && !/\.(pdf|docx?)$/i.test(cv.name)) return bad(f('cv'), T('Please send your CV as a PDF or Word file.'));
        if (!f('message').value.trim() && !cv) return bad(f('message'), T('Tell us a little about yourself, or attach your CV.'));
        if (f('qualified') && !f('qualified').checked) return bad(f('qualified'), T('Please confirm that you speak English and hold the qualifications for the role.'));
      }
      if (!f('consent').checked) return bad(f('consent'), T('Please tick the box so we may keep your message to reply to you.'));
      return true;
    }

    form.addEventListener('submit', async e => {
      e.preventDefault();
      if (kind === 'gift' && C.giftup) { if (validAmount()) pay(form, gift.amount, detail); return; }
      if (!valid()) return;
      const btn = form.querySelector('button[type=submit]');
      const fd = new FormData(form);
      fd.append('action', 'zv_message');
      fd.append('kind', kind);
      fd.append('page', location.href);
      fd.append('zv_lang', (window.ZV_SITE && ZV_SITE.lang) || 'en');
      if (kind === 'job') ['Experience', 'Availability', 'Languages'].forEach(k => detail(k) && fd.append(`details[${k}]`, detail(k)));
      if (kind === 'job' && form.querySelector('[name=qualified]')) fd.append('details[English & qualifications]', 'Confirmed by the applicant');
      if (kind === 'contact' || kind === 'referral' || kind === 'giveaway') form.querySelectorAll('[data-k]').forEach(el => el.value.trim() && fd.append(`details[${el.dataset.k}]`, el.value.trim()));
      if (kind === 'referral') fd.append('topic', 'Referral: ' + detail("Friend's name"));
      if (kind === 'giveaway') fd.append('topic', 'Win a Year of Massages');
      if (kind === 'gift') {
        fd.append('topic', 'Gift card');
        fd.append('details[Gift]', gift.type === 'ritual' ? gift.ritual : what());   // in English for the studio
        fd.append('details[Value]', eur(value()));
        ['To', 'From', 'Card message'].forEach(k => detail(k) && fd.append(`details[${k}]`, detail(k)));
        fd.append('details[Delivery]', gift.send === 'them' ? 'Email to the recipient' : 'Email to the buyer');
        if (gift.send === 'them') ['Recipient email', 'Send on'].forEach(k => detail(k) && fd.append(`details[${k}]`, detail(k)));
      }
      btn.disabled = true; say(T('Sending…'), true);
      try {
        const r = await fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' });
        const j = await r.json();
        if (!j.success) {
          btn.disabled = false;
          const fld = j.data && j.data.field ? form.querySelector(`[name="${j.data.field}"]`) : null;
          return bad(fld, (j.data && j.data.message) || T('Sorry, something went wrong. Please try WhatsApp.'));
        }
        const done = document.createElement('div');
        done.className = 'zf-done';
        done.setAttribute('role', 'status');
        done.innerHTML = '<span class="zf-tick">✓</span><h3>' + T({ gift: 'Request received', job: 'Application sent', referral: 'Referral sent' }[kind] || 'Message sent') + '</h3><p></p>';
        done.querySelector('p').textContent = j.data.message;
        if (j.data.payUrl) {
          const a = document.createElement('a');
          a.className = 'btn btn-dark'; a.href = j.data.payUrl; a.target = '_blank'; a.rel = 'noopener';
          a.textContent = T('Continue to payment');
          done.appendChild(a);
        }
        form.replaceWith(done);
        done.scrollIntoView({ behavior: 'smooth', block: 'center' });
      } catch (err) {
        btn.disabled = false;
        say(T('No connection. Please try again, or write to us on WhatsApp.'), false);
      }
    });
  });
})();
