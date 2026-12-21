/* Jobs screen (wp-admin): add, move, delete / undo job boxes; show the "not hiring" parts; warn about unsaved changes. */
(function () {
  const form = document.getElementById('zvjForm');
  if (!form) return;
  const list = document.getElementById('zvjList');
  const tpl = document.getElementById('zvjNew');
  const dirtyNote = document.getElementById('zvjDirty');
  let dirty = false;

  const boxes = () => [...list.querySelectorAll('.zvj-job')];

  // Names follow the order of the boxes: jobs[0][title], jobs[1][title]…
  function renumber() {
    boxes().forEach((box, i) => box.querySelectorAll('[name^="jobs["]').forEach(el => {
      el.name = el.name.replace(/^jobs\[[^\]]*\]/, 'jobs[' + i + ']');
    }));
    const live = boxes().filter(b => !b.classList.contains('is-gone'));
    boxes().forEach(b => {
      const i = live.indexOf(b);
      b.querySelector('[data-zvj="up"]').disabled = i <= 0;
      b.querySelector('[data-zvj="down"]').disabled = i < 0 || i === live.length - 1;
    });
  }

  function changed() {
    dirty = true;
    dirtyNote.hidden = false;
  }

  function hiringState() {
    const yes = form.querySelector('input[name="hiring"]:checked');
    form.classList.toggle('is-hiring', !!yes && yes.value === '1');
  }

  function name(box) {
    const t = box.querySelector('[data-zvj-title]').value.trim();
    return t || 'New job';
  }

  list.addEventListener('input', e => {
    if (e.target.matches('[data-zvj-title]')) {
      const box = e.target.closest('.zvj-job');
      box.querySelector('.zvj-job-name').textContent = name(box);
    }
  });

  list.addEventListener('click', e => {
    const btn = e.target.closest('[data-zvj]');
    if (!btn) return;
    const box = btn.closest('.zvj-job');
    const act = btn.dataset.zvj;
    if (act === 'up' || act === 'down') {
      const live = boxes().filter(b => !b.classList.contains('is-gone'));
      const i = live.indexOf(box);
      const other = live[act === 'up' ? i - 1 : i + 1];
      if (!other) return;
      if (act === 'up') list.insertBefore(box, other); else list.insertBefore(other, box);
      box.classList.add('is-moved');
      setTimeout(() => box.classList.remove('is-moved'), 700);
      btn.focus();
    } else if (act === 'del') {
      box.classList.add('is-gone');
      box.querySelectorAll('input, textarea').forEach(el => { el.disabled = true; });
      box.querySelector('.zvj-gone span').textContent = '"' + name(box) + '" will be removed when you press Save changes.';
      box.querySelector('[data-zvj="undo"]').focus();
    } else if (act === 'undo') {
      box.classList.remove('is-gone');
      box.querySelectorAll('input, textarea').forEach(el => { el.disabled = false; });
      box.querySelector('[data-zvj="del"]').focus();
    }
    renumber();
    changed();
  });

  document.getElementById('zvjAdd').addEventListener('click', () => {
    const box = tpl.content.firstElementChild.cloneNode(true);
    list.appendChild(box);
    renumber();
    changed();
    box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    box.querySelector('[data-zvj-title]').focus({ preventScroll: true });
  });

  form.addEventListener('input', changed);
  form.addEventListener('change', e => {
    if (e.target.name === 'hiring') hiringState();
    changed();
  });
  form.addEventListener('submit', () => {
    renumber();
    dirty = false;
  });
  window.addEventListener('beforeunload', e => {
    if (dirty) { e.preventDefault(); e.returnValue = ''; }
  });

  hiringState();
  renumber();
})();
