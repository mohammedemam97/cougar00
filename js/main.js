// ==========================================================================
// COUGAR - Shared Liquid Glass Interactive Logic & Rich Scroll Animations
// ==========================================================================

// Global Toast Notification Helper
// Keep a single notification visible at a time so rapid clicks never create a stack.
let activeToastTimer = null;

window.showToast = function(message, type = 'success') {
  let toastContainer = document.getElementById('toast-container');
  if (!toastContainer) {
    toastContainer = document.createElement('div');
    toastContainer.id = 'toast-container';
    toastContainer.className = 'toast-container';
    document.body.appendChild(toastContainer);
  }

  // Remove any previous notification immediately.
  toastContainer.replaceChildren();
  if (activeToastTimer) {
    clearTimeout(activeToastTimer);
    activeToastTimer = null;
  }

  const toast = document.createElement('div');
  toast.className = `toast toast-${type} animate-slide-up`;

  const icon = type === 'success' ? 'fa-circle-check' : (type === 'info' ? 'fa-circle-info' : 'fa-triangle-exclamation');

  const iconEl = document.createElement('i');
  iconEl.className = `fa-solid ${icon} toast-icon`;
  const messageEl = document.createElement('div');
  messageEl.className = 'toast-message';
  messageEl.textContent = String(message ?? '');
  const closeButton = document.createElement('button');
  closeButton.className = 'toast-close';
  closeButton.type = 'button';
  closeButton.setAttribute('aria-label', 'Close notification');
  closeButton.textContent = '×';
  toast.append(iconEl, messageEl, closeButton);

  
  closeButton.addEventListener('click', () => {
    if (activeToastTimer) clearTimeout(activeToastTimer);
    activeToastTimer = null;
    toast.remove();
  });

  toastContainer.appendChild(toast);

  // Short, simple confirmation. A new notification replaces this one.
  activeToastTimer = setTimeout(() => {
    toast.classList.add('toast-fade-out');
    setTimeout(() => {
      if (toast.isConnected) toast.remove();
    }, 220);
    activeToastTimer = null;
  }, 1800);
};

// Global Scroll Animation Observer
let scrollObserver = null;

window.initScrollAnimations = function() {
  const observerOptions = {
    threshold: 0.08,
    rootMargin: '0px 0px -30px 0px'
  };

  if (!scrollObserver) {
    scrollObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          scrollObserver.unobserve(entry.target);
        }
      });
    }, observerOptions);
  }

  // Observe all scroll animation targets
  document.querySelectorAll('.reveal-on-scroll, .fade-up, .fade-left, .fade-right, .zoom-in, .stagger-item').forEach(el => {
    if (!el.classList.contains('is-visible')) {
      scrollObserver.observe(el);
    }
  });
};

// Initialize App Features on DOM ready
document.addEventListener('DOMContentLoaded', () => {
  // Never carry an old mobile overlay lock into a fresh page load.
  document.body.classList.remove('menu-open');
  initNavbar();
  window.initScrollAnimations();
  initCounters();
  initActiveNavLink();
  initNewsletter();
});

// 1. Liquid Glass Floating Pill Navbar with Scroll Transitions
function initNavbar() {
  const navbar = document.querySelector('.navbar');
  const hamburger = document.querySelector('.hamburger');
  const navMenu = document.querySelector('.nav-menu');

  if (navbar) {
    const updateNavbarState = () => {
      navbar.classList.toggle('scrolled', window.scrollY > 20);
    };
    updateNavbarState();
    window.addEventListener('scroll', updateNavbarState, { passive: true });
  }

  if (!hamburger || !navMenu) return;

  let backdrop = document.querySelector('.mobile-menu-backdrop');
  if (!backdrop) {
    backdrop = document.createElement('div');
    backdrop.className = 'mobile-menu-backdrop';
    backdrop.setAttribute('aria-hidden', 'true');
    document.body.appendChild(backdrop);
  }

  const pageTargets = Array.from(document.body.children).filter((el) =>
    el !== navbar && el !== backdrop && el.tagName !== 'SCRIPT' && el.tagName !== 'STYLE'
  );

  const setPageInert = (locked) => {
    pageTargets.forEach((el) => {
      if (locked) {
        el.setAttribute('inert', '');
        el.setAttribute('aria-hidden', 'true');
      } else {
        el.removeAttribute('inert');
        el.removeAttribute('aria-hidden');
      }
    });
  };

  const openMenu = () => {
    hamburger.classList.add('active');
    navMenu.classList.add('active');
    document.body.classList.add('menu-open');
    hamburger.setAttribute('aria-expanded', 'true');
    backdrop.setAttribute('aria-hidden', 'false');
    setPageInert(true);
  };

  const closeMenu = () => {
    hamburger.classList.remove('active');
    navMenu.classList.remove('active');
    document.body.classList.remove('menu-open');
    hamburger.setAttribute('aria-expanded', 'false');
    backdrop.setAttribute('aria-hidden', 'true');
    setPageInert(false);
  };

  hamburger.addEventListener('click', (event) => {
    event.preventDefault();
    event.stopPropagation();
    navMenu.classList.contains('active') ? closeMenu() : openMenu();
  });

  navMenu.addEventListener('click', (event) => event.stopPropagation());
  backdrop.addEventListener('click', (event) => {
    event.preventDefault();
    event.stopPropagation();
    closeMenu();
  });
  backdrop.addEventListener('touchmove', (event) => event.preventDefault(), { passive:false });

  navMenu.querySelectorAll('.nav-link').forEach((link) => {
    link.addEventListener('click', (event) => {
      const href = link.getAttribute('href');
      if (!href || href.startsWith('#')) {
        closeMenu();
        return;
      }

      let targetUrl;
      try {
        targetUrl = new URL(href, window.location.href);
      } catch (_) {
        closeMenu();
        return;
      }

      const sameDocument = targetUrl.origin === window.location.origin &&
        targetUrl.pathname === window.location.pathname &&
        targetUrl.search === window.location.search;

      if (sameDocument) {
        closeMenu();
        return;
      }

      // Keep the menu visually stable while the next page starts loading.
      // This avoids the old orbit-collapse / white-flash transition.
      event.preventDefault();
      event.stopPropagation();
      document.body.classList.add('menu-navigating');
      link.classList.add('nav-link-committing');
      hamburger.setAttribute('aria-expanded', 'false');

      window.setTimeout(() => {
        window.location.assign(targetUrl.href);
      }, 90);
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && navMenu.classList.contains('active')) closeMenu();
  });

  window.addEventListener('resize', () => {
    if (window.innerWidth > 767 && navMenu.classList.contains('active')) closeMenu();
  }, { passive:true });
}

// 2. Active Navigation Link Highlighting
function initActiveNavLink() {
  const currentPath = window.location.pathname.split('/').pop() || 'index.html';
  const navLinks = document.querySelectorAll('.nav-link');

  navLinks.forEach(link => {
    const linkHref = link.getAttribute('href');
    if (linkHref === currentPath || (currentPath === '' && linkHref === 'index.html')) {
      link.classList.add('active');
    } else {
      link.classList.remove('active');
    }
  });
}

// 3. Number Counters Animation
function initCounters() {
  const counters = document.querySelectorAll('.counter-number');
  if (counters.length === 0) return;

  const counterObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const el = entry.target;
        const target = parseInt(el.getAttribute('data-target'), 10);
        const prefix = el.getAttribute('data-prefix') || '';
        const suffix = el.getAttribute('data-suffix') || '';
        const duration = 1800;
        const startTime = performance.now();

        function updateCounter(currentTime) {
          const elapsed = currentTime - startTime;
          const progress = Math.min(elapsed / duration, 1);
          const easeProgress = 1 - (1 - progress) * (1 - progress);
          const currentVal = Math.floor(easeProgress * target);

          el.textContent = `${prefix}${currentVal.toLocaleString()}${suffix}`;

          if (progress < 1) {
            requestAnimationFrame(updateCounter);
          } else {
            el.textContent = `${prefix}${target.toLocaleString()}${suffix}`;
          }
        }

        requestAnimationFrame(updateCounter);
        counterObserver.unobserve(el);
      }
    });
  }, { threshold: 0.2 });

  counters.forEach(counter => counterObserver.observe(counter));
}

// 4. Newsletter Form Submission Handling
function initNewsletter() {
  const forms = document.querySelectorAll('.newsletter-form');
  forms.forEach(form => {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const input = form.querySelector('input[type="email"]');
      if (input && input.value.trim()) {
        window.showToast(`Welcome to COUGAR VIP, ${input.value.trim()}! Your $100 pass has been emailed.`, 'success');
        input.value = '';
      }
    });
  });
}

// Helper to format currency
window.formatCurrency = function(amount) {
  return 'AED ' + Number(amount).toLocaleString('en-AE', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
};

// Render stars utility
window.renderStars = function(rating) {
  const fullStars = Math.floor(rating);
  const hasHalf = rating % 1 >= 0.5;
  let starsHtml = '';

  for (let i = 0; i < fullStars; i++) {
    starsHtml += '<i class="fa-solid fa-star star-filled"></i>';
  }
  if (hasHalf) {
    starsHtml += '<i class="fa-solid fa-star-half-stroke star-filled"></i>';
  }
  const emptyStars = 5 - fullStars - (hasHalf ? 1 : 0);
  for (let i = 0; i < emptyStars; i++) {
    starsHtml += '<i class="fa-regular fa-star star-empty"></i>';
  }
  return starsHtml;
};


// Restore native page scrolling after browser back/forward cache or orientation changes.
window.addEventListener('pageshow', () => {
  document.body.classList.remove('menu-open');
  const hamburger = document.querySelector('.hamburger');
  const navMenu = document.querySelector('.nav-menu');
  if (hamburger) hamburger.classList.remove('active');
  if (navMenu) navMenu.classList.remove('active');
});

window.addEventListener('resize', () => {
  if (window.innerWidth > 900) {
    document.body.classList.remove('menu-open');
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
    if (hamburger) hamburger.classList.remove('active');
    if (navMenu) navMenu.classList.remove('active');
  }
}, { passive: true });
