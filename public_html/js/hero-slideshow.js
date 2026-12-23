/* COUGAR home hero slideshow — v20260910-19 */
(() => {
  const start = () => {
    const root = document.querySelector('.hero-slideshow');
    if (!root) return;

    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const allSlides = Array.from(root.querySelectorAll('.hero-slide'));
    if (!allSlides.length) return;

    let slides = [];
    let current = 0;
    let timer = null;

    const visibleSlides = () => allSlides.filter((slide) => window.getComputedStyle(slide).display !== 'none');

    const show = (index) => {
      if (!slides.length) return;
      slides.forEach((slide) => slide.classList.remove('is-active'));
      current = ((index % slides.length) + slides.length) % slides.length;
      slides[current].classList.add('is-active');
    };

    const restart = () => {
      window.clearInterval(timer);
      if (reducedMotion || slides.length < 2) return;
      timer = window.setInterval(() => show(current + 1), 3000);
    };

    const syncSlides = () => {
      allSlides.forEach((slide) => slide.classList.remove('is-active'));
      slides = visibleSlides();
      if (!slides.length) return;
      current = 0;
      slides[0].classList.add('is-active');
      restart();
    };

    syncSlides();

    const mobileMedia = window.matchMedia('(max-width: 767px)');
    if (mobileMedia.addEventListener) {
      mobileMedia.addEventListener('change', syncSlides);
    } else if (mobileMedia.addListener) {
      mobileMedia.addListener(syncSlides);
    }

    document.addEventListener('visibilitychange', () => {
      window.clearInterval(timer);
      if (!document.hidden) restart();
    });
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once:true });
  else start();
})();
