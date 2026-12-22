/* Packs on the Offers page: a few cards at a time, with 1, 2 … underneath. */
(function () {
  document.querySelectorAll('[data-packs]').forEach(box => {
    const nav = box.querySelector('.pk-pager');
    if (!nav) return;
    const cards = [...box.querySelectorAll('.pk-card')];
    const nums = [...nav.querySelectorAll('button')].filter(b => /^\d+$/.test(b.dataset.go));
    const prev = nav.querySelector('[data-go="prev"]');
    const next = nav.querySelector('[data-go="next"]');
    const range = nav.querySelector('[data-range]');
    let page = 1;

    const show = n => {
      page = n;
      cards.forEach(c => { c.hidden = +c.dataset.page !== n; });
      nums.forEach(b => { if (+b.dataset.go === n) b.setAttribute('aria-current', 'page'); else b.removeAttribute('aria-current'); });
      prev.disabled = n === 1;
      next.disabled = n === nums.length;
      const seen = cards.map((c, i) => c.hidden ? 0 : i + 1).filter(Boolean);
      range.textContent = range.dataset.range.replace('{from}', seen[0]).replace('{to}', seen[seen.length - 1]).replace('{n}', cards.length);
    };

    nav.addEventListener('click', e => {
      const b = e.target.closest('button');
      if (!b || b.disabled) return;
      show(b.dataset.go === 'prev' ? page - 1 : b.dataset.go === 'next' ? page + 1 : +b.dataset.go);
      if (b.disabled) nums[page - 1].focus({ preventScroll: true }); // the arrow just switched off
      const top = box.getBoundingClientRect().top;
      if (top < 0) { // phones: the first new card is above the screen
        const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: window.scrollY + top - 100, behavior: calm ? 'auto' : 'smooth' });
      }
    });
    nav.hidden = false;
  });
})();
