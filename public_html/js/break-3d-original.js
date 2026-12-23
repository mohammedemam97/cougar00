(function initBreak3D(){
  if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') return;
  gsap.registerPlugin(ScrollTrigger);

  const section = document.querySelector('.break-3d');
  if (!section) return;

  const mm = gsap.matchMedia();
  mm.add('(min-width: 769px)', () => setup3D('desktop'));
  mm.add('(max-width: 768px)', () => setup3D('mobile'));

  function setup3D(version) {
    const tl3 = gsap.timeline({
      scrollTrigger: {
        trigger: '.break-3d',
        start: 'top top',
        end: '+=120%',
        scrub: 1.2,
        pin: true,
        pinSpacing: true
      }
    });

    tl3.to('.break-3d__card', {
      scale: 0.45,
      rotateY: 24,
      rotateX: 4,
      x: '-20vw',
      borderRadius: '30px',
      duration: 1,
      ease: 'power3.inOut'
    }, 0);

    if (version === 'desktop') {
      tl3.to('.break-3d__info', {
        opacity: 1,
        x: 0,
        duration: 0.7,
        ease: 'power2.out'
      }, 0.35);
    } else {
      tl3.to('.break-3d__info', {
        opacity: 1,
        y: 0,
        duration: 0.7,
        ease: 'power2.out'
      }, 0.35);
    }

    gsap.to('.ml', {
      x: '-18vw',
      ease: 'none',
      scrollTrigger: {
        trigger: '.break-3d',
        start: 'top top',
        end: 'bottom top',
        scrub: 1
      }
    });

    gsap.to('.mr', {
      x: '18vw',
      ease: 'none',
      scrollTrigger: {
        trigger: '.break-3d',
        start: 'top top',
        end: 'bottom top',
        scrub: 1
      }
    });

    return () => {
      ScrollTrigger.getAll().forEach(st => {
        if (st.vars.trigger === section || st.vars.trigger === '.break-3d') st.kill();
      });
    };
  }
})();
