import Lenis from 'lenis';

const reduce = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
let lenis: Lenis | null = null;

function startLenis() {
  if (lenis || reduce()) return;
  lenis = new Lenis({ duration: 1.1, easing: (t) => 1 - Math.pow(1 - t, 3), anchors: { offset: -96 } });
  const raf = (time: number) => {
    lenis?.raf(time);
    requestAnimationFrame(raf);
  };
  requestAnimationFrame(raf);
  (window as any).__lenis = lenis;
}

let io: IntersectionObserver | null = null;
function reveals() {
  io?.disconnect();
  const els = document.querySelectorAll<HTMLElement>('[data-reveal]:not(.is-in)');
  if (reduce() || !('IntersectionObserver' in window)) {
    els.forEach((el) => el.classList.add('is-in'));
    return;
  }
  io = new IntersectionObserver(
    (entries) => {
      for (const e of entries) {
        if (e.isIntersecting) {
          e.target.classList.add('is-in');
          io?.unobserve(e.target);
        }
      }
    },
    { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
  );
  els.forEach((el) => io!.observe(el));
}

/** Count up numbers like "14+" the first time they are seen. */
function counters() {
  document.querySelectorAll<HTMLElement>('[data-count]').forEach((el) => {
    const m = (el.dataset.count || '').match(/^(\d+)(.*)$/);
    if (!m || reduce()) return;
    const target = Number(m[1]);
    const suffix = m[2];
    const ob = new IntersectionObserver(([e]) => {
      if (!e.isIntersecting) return;
      ob.disconnect();
      el.textContent = `0${suffix}`;
      const t0 = performance.now();
      const step = (t: number) => {
        const p = Math.min(1, (t - t0) / 1400);
        el.textContent = `${Math.round(target * (1 - Math.pow(1 - p, 4)))}${suffix}`;
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    }, { threshold: 0.6 });
    ob.observe(el);
  });
}

/** Header: solid once scrolled, tucks away when scrolling down, returns when scrolling up. */
let lastY = 0;
let headerBound = false;
function header() {
  const h = document.querySelector<HTMLElement>('[data-header]');
  if (!h) return;
  const update = () => {
    const y = window.scrollY;
    h.classList.toggle('is-scrolled', y > 24);
    const menuOpen = h.classList.contains('menu-open');
    h.classList.toggle('is-hidden', !menuOpen && y > 320 && y > lastY + 4);
    if (y < lastY - 4 || y < 320) h.classList.remove('is-hidden');
    lastY = y;
  };
  update();
  if (!headerBound) {
    window.addEventListener('scroll', update, { passive: true });
    headerBound = true;
  }
}

document.addEventListener('astro:page-load', () => {
  document.documentElement.classList.remove('no-js');
  startLenis();
  header();
  reveals();
  counters();
});

document.addEventListener('astro:after-swap', () => {
  lenis?.scrollTo(0, { immediate: true, force: true });
  lenis?.resize();
});
