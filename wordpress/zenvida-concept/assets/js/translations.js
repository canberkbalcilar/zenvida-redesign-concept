/* Translations screen: every text of the site, English and Spanish side by side.
   The server side and the notes are in inc/translations.php. */
(() => {
  const { ajax, nonce } = window.ZV_TX;
  let D = window.ZV_TX.data;
  const $ = (id) => document.getElementById(id);
  const nav = $('zvTxNav'), main = $('zvTxMain'), search = $('zvTxSearch'), scanNote = $('zvTxScan');
  const COMMON = 4; // a text on this many pages goes to "On many pages"
  const edits = new Map(); // g → { en?, es?, post? }
  let sections = [], current = '', errors = {}, message = '', leftover = '', saving = false;

  const el = (tag, props = {}, ...kids) => {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(props)) {
      if (v == null || v === false) continue;
      if (k === 'class') n.className = v;
      else if (k.startsWith('on')) n.addEventListener(k.slice(2), v);
      else if (k === 'value') n.value = v;
      else n.setAttribute(k, v === true ? '' : v);
    }
    n.append(...kids.filter((k) => k != null && k !== false));
    return n;
  };
  const post = async (action, data) => {
    const r = await fetch(ajax, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ action: 'zv_tx_' + action, nonce, data: JSON.stringify(data) }) });
    const j = await r.json().catch(() => null);
    if (!j || !j.success) throw new Error((j && j.data && j.data.message) || 'The site did not answer. Reload this page and try again.');
    return j.data;
  };

  /* ---------------------------------------------------------------- data */

  const saved = (g, lang) => {
    if (g.startsWith('u:')) { const u = uiMap.get(g); return lang === 'en' ? u[1] : u[2]; }
    return (D.texts[g] || ['', ''])[lang === 'en' ? 0 : 1];
  };
  const value = (g, lang) => { const e = edits.get(g); return e && lang in e ? e[lang] : saved(g, lang); };
  let uiMap = new Map();

  function build() {
    uiMap = new Map(D.ui.map((u) => ['u:' + u[0], u]));
    const on = new Map(), owner = new Map(), frame = new Map();
    D.sections.forEach((s) => {
      s.own.forEach((g) => owner.set(String(g), s.id));
      new Set(s.items.filter((i) => i[2] === 'm').map((i) => String(i[0]))).forEach((g) => on.set(g, (on.get(g) || 0) + 1));
      s.items.filter((i) => i[2] === 'f').forEach((i) => { if (!frame.has(String(i[0]))) frame.set(String(i[0]), i[1]); });
    });
    const row = (g, kind, p) => ({ g, kind, en: !!D.en[g] || !!p, post: p || 0 });
    const common = [], seen = new Set();
    const pages = D.sections.map((s) => {
      const rows = [], here = new Set();
      s.items.filter((i) => i[2] === 'm').forEach(([id, kind]) => {
        const g = String(id);
        if (here.has(g) || frame.has(g) || (owner.has(g) && owner.get(g) !== s.id)) return;
        if (!owner.has(g) && on.get(g) >= COMMON) {
          if (!seen.has(g)) { seen.add(g); common.push(row(g, kind)); }
          return;
        }
        here.add(g);
        rows.push(row(g, kind, s.title === id ? +s.id.slice(1) : 0));
      });
      // a name that is also in the menu is still renamed on its own page
      if (s.title && !here.has(String(s.title))) rows.unshift(row(String(s.title), 'Name', +s.id.slice(1)));
      const order = { Name: 0, 'Short description': 1, 'Google title': 8, 'Google description': 9 };
      rows.sort((a, b) => (order[a.kind] ?? 5) - (order[b.kind] ?? 5));
      return { ...s, rows };
    });
    const order = ['Menu', 'Header', 'Promo bar', 'Footer'];
    const whole = [
      { id: 'frame', name: 'Menu and footer', note: 'English changes here apply to the menu, the header button, the promo bar and the footer text.', edit: D.settings, editLabel: 'Site settings',
        rows: [...frame].map(([g, kind]) => ({ g, kind, en: !!D.en[g], post: 0 })).sort((a, b) => (order.indexOf(a.kind) + 99) % 99 - (order.indexOf(b.kind) + 99) % 99) },
      { id: 'ui', name: 'Buttons and forms', note: 'Words in curly brackets, like {n}, are filled in by the site. Keep them in the text.',
        rows: D.ui.map((u) => ({ g: 'u:' + u[0], kind: u[3], en: true, post: 0 })).sort((a, b) => a.kind.localeCompare(b.kind)) },
      { id: 'common', name: 'On many pages', note: 'Texts that appear on ' + COMMON + ' or more pages. A change shows on all of them.', rows: common },
    ].map((s) => ({ ...s, group: 'Whole site', url: '', reviewed: D.reviewed[s.id] || '', items: [] }));
    sections = [...whole, ...pages];
    if (!sections.some((s) => s.id === current)) current = 'frame';
  }
  const missing = (s) => s.rows.filter((r) => !value(r.g, 'es').trim()).length;
  const waiting = (s) => (s.id === 'frame' || s.id === 'common' ? !s.rows.length && D.sections.some((x) => x.stale) : s.stale && !s.items.length);

  /* ----------------------------------------------------------- navigation */

  const open = {};
  function drawNav() {
    const groups = new Map();
    sections.forEach((s) => groups.set(s.group, [...(groups.get(s.group) || []), s]));
    const searching = search.value.trim() !== '';
    const here = sections.find((s) => s.id === current);
    nav.replaceChildren(...[...groups].map(([name, list]) => {
      const gaps = list.reduce((n, s) => n + missing(s), 0);
      const isOpen = open[name] ?? (name === 'Whole site' || name === 'Pages' || here.group === name);
      const d = el('details', { open: isOpen }, el('summary', {}, el('b', {}, name), gaps ? el('span', { class: 'zv-tx-gap' }, gaps + ' missing') : null),
        ...list.map((s) => {
          const m = missing(s);
          return el('button', { type: 'button', class: 'zv-tx-item', 'aria-current': !searching && s.id === current ? 'true' : null, onclick: () => go(s.id) },
            el('span', {}, s.name),
            waiting(s) ? el('span', { class: 'zv-tx-wait' }, '…') : m ? el('span', { class: 'zv-tx-gap' }, m + ' missing') : s.reviewed ? el('span', { class: 'zv-tx-ok' }, 'Reviewed') : null);
        }));
      d.addEventListener('toggle', () => { open[name] = d.open; });
      return d;
    }));
  }
  function go(id) {
    current = id; search.value = ''; message = ''; leftover = '';
    draw();
    if (main.getBoundingClientRect().top < 0 || innerWidth < 960) main.scrollIntoView({ block: 'start' });
  }

  /* ------------------------------------------------------------------ rows */

  const changed = (g) => edits.has(g);
  function set(r, lang, v) {
    const e = edits.get(r.g) || {};
    if (v === saved(r.g, lang)) delete e[lang]; else e[lang] = v;
    if (r.post) e.post = r.post;
    if ('en' in e || 'es' in e) edits.set(r.g, e); else edits.delete(r.g);
    delete errors[r.g];
    message = '';
    drawFoot(); drawNav();
  }
  const fit = (t) => { t.style.height = 'auto'; t.style.height = t.scrollHeight + 2 + 'px'; };
  function field(r, lang, after) {
    const t = el('textarea', { rows: 1, lang, 'aria-label': (lang === 'en' ? 'English: ' : 'Spanish: ') + saved(r.g, 'en').slice(0, 60), placeholder: lang === 'es' ? 'Write the Spanish text' : null, value: value(r.g, lang),
      oninput: () => { fit(t); set(r, lang, t.value); after(); } });
    return t;
  }
  function line(r, where) {
    const es = el('td');
    const note = el('div', { class: 'zv-tx-note' });
    const tr = el('tr', {}, el('td', { class: 'zv-tx-where' }, where || r.kind), el('td', {}), es);
    const after = () => {
      const gap = !value(r.g, 'es').trim();
      tr.classList.toggle('is-gap', gap);
      tr.classList.toggle('is-changed', changed(r.g));
      const err = errors[r.g];
      note.className = 'zv-tx-note' + (err ? ' is-error' : '');
      note.replaceChildren(...(err ? [err] : gap ? ['Missing. Visitors see the English text. ',
        el('button', { type: 'button', class: 'button-link', onclick: () => { const t = es.querySelector('textarea'); t.value = value(r.g, 'en'); set(r, 'es', t.value); fit(t); after(); } }, 'Same in Spanish')] : []));
    };
    tr.children[1].append(r.en ? field(r, 'en', after) : el('div', { class: 'zv-tx-en', lang: 'en' }, value(r.g, 'en')));
    es.append(field(r, 'es', after), note);
    after();
    return tr;
  }

  /* ---------------------------------------------------------------- section */

  const foot = el('footer', { class: 'zv-tx-foot' });
  function drawFoot() {
    const n = edits.size;
    const bad = Object.keys(errors).length;
    foot.replaceChildren(
      !n && leftover ? el('div', { class: 'zv-tx-ok' }, message + ' ' + find(leftover).length + ' other texts still say "' + leftover + '". ',
        el('button', { type: 'button', class: 'button-link', onclick: () => { search.value = leftover; leftover = ''; draw(); main.scrollIntoView({ block: 'start' }); } }, 'Show them'))
      : el('div', { role: 'status', class: n ? 'zv-tx-gap' : message ? 'zv-tx-ok' : '' }, saving ? 'Saving…' : n ? n + (n === 1 ? ' change' : ' changes') + ' not saved yet' + (bad ? '. Check the texts marked in red.' : '') : message || 'No changes to save'),
      el('button', { type: 'button', class: 'button button-primary button-large', disabled: !n || saving, onclick: save }, 'Save changes'));
  }
  function draw() {
    drawNav();
    const q = search.value.trim().toLowerCase();
    const s = sections.find((x) => x.id === current);
    let rows, title, sum, tools = [];
    if (q) {
      rows = find(q);
      title = 'Search results';
      sum = rows.length + (rows.length === 1 ? ' text' : ' texts') + ' found' + (rows.length > 200 ? '. The first 200 are shown; type more to narrow it down.' : '');
      rows = rows.slice(0, 200);
    } else {
      const gap = (r) => (saved(r.g, 'es').trim() ? 1 : 0); // by what is saved, so a row does not move while you type
      rows = s.rows.map((r, i) => [r, '', i]).sort((a, b) => gap(a[0]) - gap(b[0]) || a[2] - b[2]);
      title = s.name;
      sum = waiting(s) ? 'Reading this page…' : s.rows.length - missing(s) + ' of ' + s.rows.length + ' texts translated' + (s.reviewed ? ' · ' + s.reviewed : '');
      tools = [
        s.edit && el('a', { href: s.edit }, s.editLabel || 'Edit English page'),
        s.url && el('a', { href: s.url, target: '_blank', rel: 'noopener' }, 'View in Spanish'),
        el('button', { type: 'button', class: 'button' + (s.reviewed ? ' zv-tx-done' : ''), 'aria-pressed': s.reviewed ? 'true' : 'false', onclick: (e) => review(s, e.target) }, s.reviewed ? '✓ Reviewed' : 'Mark as reviewed'),
      ];
    }
    const body = el('tbody');
    main.replaceChildren(
      el('header', { class: 'zv-tx-head' }, el('div', {}, el('h2', {}, title), el('p', {}, sum), !q && s.note ? el('p', {}, s.note) : null), el('div', { class: 'zv-tx-tools' }, ...tools)),
      rows.length ? el('div', { class: 'zv-tx-scroll' }, el('table', {}, el('thead', {}, el('tr', {}, el('th', { scope: 'col' }, 'Where'), el('th', { scope: 'col' }, 'English'), el('th', { scope: 'col' }, 'Español'))), body))
        : el('p', { class: 'zv-tx-empty' }, q ? 'No text matches. Try another word, or clear the search.' : waiting(s) ? 'One moment.' : 'No texts of its own. Everything on this page is under "Menu and footer" or "On many pages".'),
      foot);
    body.append(...rows.map(([r, where]) => line(r, where)));
    body.querySelectorAll('textarea').forEach(fit);
    drawFoot();
  }

  function find(q) {
    const done = new Set(), out = [];
    q = q.toLowerCase();
    sections.forEach((x) => x.rows.forEach((r) => {
      if (done.has(r.g) || !(value(r.g, 'en') + '\n' + value(r.g, 'es')).toLowerCase().includes(q)) return;
      done.add(r.g); out.push([r, x.name]);
    }));
    return out;
  }

  async function review(s, btn) {
    btn.disabled = true;
    try {
      const r = await post('review', { section: s.id, on: !s.reviewed });
      const src = D.sections.find((x) => x.id === s.id);
      if (src) src.reviewed = r.label; else D.reviewed[s.id] = r.label;
      s.reviewed = r.label;
      draw();
    } catch (e) { btn.disabled = false; alert(e.message); }
  }

  async function save() {
    saving = true; drawFoot();
    const renamed = [...edits].filter(([g, e]) => e.post && 'en' in e && !errors[g]).map(([g, e]) => [saved(g, 'en'), e.en]);
    const sent = new Map([...edits].map(([g, e]) => [g, { ...e }]));
    try {
      const r = await post('save', { changes: [...sent].map(([g, e]) => ({ g, ...e })) });
      errors = r.errors || {};
      sent.forEach((e, g) => {
        if (errors[g]) return;
        const now = edits.get(g) || {};
        ['en', 'es'].forEach((l) => {
          if (!(l in e)) return;
          if (g.startsWith('u:')) uiMap.get(g)[l === 'en' ? 1 : 2] = e[l].trim() || (l === 'en' ? g.slice(2) : '');
          else D.texts[g][l === 'en' ? 0 : 1] = e[l].trim();
          if (now[l] === e[l]) delete now[l];
        });
        if (!('en' in now) && !('es' in now)) edits.delete(g);
      });
      message = 'Saved. The site is updated.';
      saving = false;
      draw();
      if (r.renamed) {
        D = await post('data', {}); build();
        const old = renamed.map((x) => x[0]).find((t) => find(t).length);
        if (old) leftover = old;
        draw(); scan();
      }
    } catch (e) {
      saving = false; drawFoot();
      alert(e.message);
    }
  }

  /* ------------------------------------------------------- reading the site */

  const KIND = [['h1', 'Title'], ['h2,h3,h4,h5,h6', 'Heading'], ['button,.btn', 'Button'], ['summary', 'Question'], ['label,legend,option', 'Form'], ['figcaption', 'Caption'], ['a', 'Link'], ['li,dt,dd,td,th', 'List']];
  const FRAME = [['header.site .menu, .mnav .menu', 'Menu'], ['header.site', 'Header'], ['.promo', 'Promo bar'], ['footer.site', 'Footer'], ['[class*="popup"],dialog', 'Popup'], ['.mbar', 'Phone bar']];
  async function page(url, params) {
    const u = new URL(url, location.href);
    u.protocol = location.protocol; // http / https mix-ups would be blocked
    Object.entries(params || {}).forEach(([k, v]) => u.searchParams.set(k, v));
    const r = await fetch(u, { credentials: 'same-origin' });
    if (!r.ok) throw new Error(r.status);
    return new DOMParser().parseFromString(await r.text(), 'text/html');
  }
  const plain = (t) => t.replace(/[\u2018\u2019]/g, "'").replace(/[\u201C\u201D]/g, '"').replace(/[\u2013\u2014]/g, '-').replace(/\u2026/g, '...').replace(/\s+/g, '');
  async function notEnglish(s, gaps) {
    const doc = await page(s.enUrl);
    const all = new Set([plain(doc.title)]);
    for (const w = doc.createTreeWalker(doc, NodeFilter.SHOW_TEXT); w.nextNode();) all.add(plain(w.currentNode.data));
    doc.querySelectorAll('[aria-label],[placeholder],[alt],[title],[content],[value]').forEach((n) => { for (const a of n.attributes) all.add(plain(a.value)); });
    const long = [...all].join('\n'); // a long text may stand inside a script or a longer one
    return Object.keys(gaps).filter((id) => { const t = plain(gaps[id]); return !all.has(t) && !(t.length > 20 && long.includes(t)); }).map(Number);
  }
  async function read(s) {
    const doc = await page(s.url, { 'trp-edit-translation': 'preview', zv_tx: 1 });
    const body = doc.getElementById('main');
    if (!body) throw new Error('no content');
    const items = [];
    doc.querySelectorAll('[data-trp-translate-id],[data-trp-translate-id-outertext],[data-trp-translate-id-innertext],[data-trp-translate-id-aria-label],[data-trp-translate-id-placeholder],[data-trp-translate-id-alt],[data-trp-translate-id-title]').forEach((n) => {
      if (n.closest('#wpadminbar,script,style,.concept,.skip-link')) return;
      const inMain = body.contains(n);
      for (const a of ['', '-outertext', '-innertext', '-placeholder', '-alt', '-title', '-aria-label']) {
        const id = parseInt(n.getAttribute('data-trp-translate-id' + a), 10);
        if (!id) continue;
        const kind = a && !/text$/.test(a) ? (a === '-placeholder' ? 'Form' : 'For screen readers') : ((inMain ? KIND : FRAME).find(([sel]) => n.closest(sel)) || ['', 'Text'])[1];
        items.push([id, kind, inMain ? 'm' : 'f']);
      }
    });
    const used = doc.getElementById('zv-tx-used');
    if (used) JSON.parse(used.textContent).forEach((t) => items.push([t, 'Text', 'm']));
    return items;
  }
  async function refresh() {
    D = await post('data', {});
    build();
    const t = document.activeElement;
    if (t && t.tagName === 'TEXTAREA' && main.contains(t)) { // do not pull a field away from under someone typing
      drawNav();
      t.addEventListener('blur', () => setTimeout(() => saving || draw(), 400), { once: true }); // after a click on Save
    } else draw();
  }
  let scanning = false;
  async function scan() {
    if (scanning) return;
    scanning = true;
    const todo = D.sections.filter((s) => s.stale), total = todo.length;
    let done = 0, failed = 0, store = Promise.resolve(), early = D.sections.some((s) => s.items.length);
    const say = () => { scanNote.textContent = done < total ? 'Reading the site: ' + done + ' of ' + total + '. You can start already.' : ''; };
    if (total) say();
    const worker = async () => {
      for (let s; (s = todo.shift());) {
        try {
          const items = await read(s);
          // one at a time: the list of pages is stored in one place
          const one = (action, data) => (store = store.catch(() => {}).then(() => post(action, data)));
          const { gaps } = await one('index', { section: s.id, items });
          if (Object.keys(gaps).length) {
            const ids = await notEnglish(s, gaps);
            if (ids.length) await one('drop', { section: s.id, ids });
          }
          if (!early) { early = true; await refresh(); }
        } catch (e) { failed++; }
        done++; say();
      }
    };
    await Promise.all([worker(), worker(), worker()]);
    scanning = false;
    if (total) await refresh();
    scanNote.textContent = failed ? failed + (failed === 1 ? ' page' : ' pages') + ' could not be read. Reload this screen to try again.' : '';
  }

  /* ------------------------------------------------------------------ start */

  let wait;
  search.addEventListener('input', () => { clearTimeout(wait); wait = setTimeout(draw, 150); });
  addEventListener('beforeunload', (e) => { if (edits.size) e.preventDefault(); });
  let width = innerWidth;
  addEventListener('resize', () => { if (innerWidth !== width) { width = innerWidth; main.querySelectorAll('textarea').forEach(fit); } });
  build(); draw(); scan();
})();
