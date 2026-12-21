/* Light snow over the top photo of the home page (Site settings → Promo bar & header).
   Decoration only: no clicks caught, nothing for screen readers, off when the visitor prefers less motion,
   and it stands still while the photo is out of view. */
(() => {
const hero = document.querySelector('.hero');
const wrap = hero && hero.querySelector('.wrap');
const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
if (!wrap || !window.IntersectionObserver) return;

const cv = document.createElement('canvas');
const ctx = cv.getContext('2d');
if (!ctx) return;
cv.className = 'hero-snow';
cv.setAttribute('aria-hidden', 'true');
hero.insertBefore(cv, wrap); // above the photo, under the text

// One soft round flake, drawn once and reused in every size.
const dot = document.createElement('canvas');
dot.width = dot.height = 32;
const dc = dot.getContext('2d'), g = dc.createRadialGradient(16, 16, 0, 16, 16, 16);
g.addColorStop(0, 'rgba(255,254,248,1)'); g.addColorStop(.35, 'rgba(255,254,248,.85)'); g.addColorStop(1, 'rgba(255,254,248,0)');
dc.fillStyle = g; dc.fillRect(0, 0, 32, 32);

let w = 0, h = 0, flakes = [], frame = 0, last = 0, seen = false;
const rnd = (a, b) => a + Math.random() * (b - a);
const flake = y => {
  const near = Math.random(); // near = bigger, brighter, faster
  return { x: rnd(0, w), y, r: 2.5 + near * 4, a: .4 + near * .5, v: 16 + near * 26, s: rnd(6, 18), p: rnd(0, 6.28), f: rnd(.3, .8) };
};
const size = () => {
  const nw = hero.clientWidth, nh = hero.clientHeight;
  if (!nw || !nh) return;
  const n = Math.max(22, Math.min(70, Math.round(nw * nh / 15000)));
  flakes.forEach(k => { k.x *= nw / (w || nw); });
  w = nw; h = nh;
  cv.width = w; cv.height = h; // soft flakes need no retina pixels, and this keeps the page fast
  while (flakes.length < n) flakes.push(flake(rnd(0, h)));
  flakes.length = n;
  draw(0);
};
const draw = dt => {
  ctx.clearRect(0, 0, w, h);
  flakes.forEach((k, i) => {
    k.y += k.v * dt; k.p += k.f * dt;
    if (k.y > h + 8) k = flakes[i] = flake(-8);
    ctx.globalAlpha = k.a;
    ctx.drawImage(dot, k.x + Math.sin(k.p) * k.s - k.r, k.y - k.r, k.r * 2, k.r * 2);
  });
};
const tick = t => {
  draw(last ? Math.min((t - last) / 1000, .05) : 0);
  last = t; frame = requestAnimationFrame(tick);
};
const run = () => {
  cancelAnimationFrame(frame); frame = 0; last = 0;
  cv.hidden = calm.matches;
  if (seen && !calm.matches) frame = requestAnimationFrame(tick);
};
size();
if (window.ResizeObserver) new ResizeObserver(size).observe(hero); else addEventListener('resize', size);
new IntersectionObserver(e => { seen = e[e.length - 1].isIntersecting; run(); }).observe(hero);
if (calm.addEventListener) calm.addEventListener('change', run);
})();
