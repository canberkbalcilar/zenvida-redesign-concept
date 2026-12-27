/* Memberships page: filter the benefits by club. "Learn more" on a card opens its club's benefits. */
(function () {
  const box = document.querySelector('[data-club-benefits]');
  if (!box) return;
  const tabs = [...box.querySelectorAll('.mship-filter button')];
  const cards = [...box.querySelectorAll('.mship-benefit')];
  const count = box.querySelector('.mship-count');
  const show = club => {
    const tab = tabs.find(t => t.dataset.club === club) || tabs.find(t => t.dataset.club === 'all') || tabs[0];
    tabs.forEach(t => t.setAttribute('aria-pressed', String(t === tab)));
    cards.forEach(c => { c.hidden = tab.dataset.club !== 'all' && !c.dataset.clubs.split(' ').includes(tab.dataset.club); });
    count.textContent = tab.dataset.count;
  };
  tabs.forEach(t => t.addEventListener('click', () => show(t.dataset.club)));
  document.querySelectorAll('.mship-card a[data-club]').forEach(a => a.addEventListener('click', () => show(a.dataset.club)));
})();
