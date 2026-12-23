/* COUGAR mobile scroll reveal — v20260910-26 */
(() => {
  const init = () => {
    if (!document.body.classList.contains('home-page')) return;
    const mobile = window.matchMedia('(max-width: 767px)');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (!mobile.matches || reduced.matches || !('IntersectionObserver' in window)) return;

    const targets = [
      ...document.querySelectorAll('main > section, body.home-page > section, .home-video-section, .home-category-hub, .brand-video-section, .section, .site-footer')
    ].filter((el, index, arr) => arr.indexOf(el) === index && !el.closest('.hero-reference-style'));

    targets.forEach((el, index) => {
      el.classList.add('mobile-scroll-reveal');
      el.style.setProperty('--reveal-delay', `${Math.min(index, 3) * 35}ms`);
    });

    const observer = new IntersectionObserver((entries, obs) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        obs.unobserve(entry.target);
      });
    }, {
      threshold: 0.08,
      rootMargin: '0px 0px -7% 0px'
    });

    targets.forEach((el) => observer.observe(el));
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
})();
