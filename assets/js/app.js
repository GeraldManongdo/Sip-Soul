document.querySelectorAll('[data-ph-mobile]').forEach((input) => {
  input.addEventListener('input', () => {
    input.value = input.value.replace(/\D/g, '').slice(0, 11);
  });
});

document.querySelectorAll('[data-dialog-open]').forEach((button) => {
  button.addEventListener('click', () => document.getElementById(button.dataset.dialogOpen)?.showModal());
});
document.querySelectorAll('dialog.code-dialog').forEach((dialog) => {
  dialog.querySelectorAll('[data-dialog-close]').forEach((button) => {
    button.addEventListener('click', () => dialog.close());
  });
  if (dialog.hasAttribute('data-auto-open')) dialog.showModal();
});

document.querySelectorAll('[data-countdown]').forEach((timer) => {
  const initial = Number(timer.dataset.countdown);
  const end = Date.now() + initial * 1000;
  const display = timer.querySelector('[role="timer"]');
  const bar = timer.querySelector('.countdown-track i');
  const update = () => {
    const remaining = Math.max(0, Math.ceil((end - Date.now()) / 1000));
    display.textContent = `${String(Math.floor(remaining / 60)).padStart(2, '0')}:${String(remaining % 60).padStart(2, '0')}`;
    bar.style.width = `${initial ? remaining / initial * 100 : 0}%`;
    if (!remaining) {
      timer.classList.add('is-expired');
      const qr = timer.closest('dialog').querySelector('.qr-frame');
      if (qr) qr.hidden = true;
      timer.firstElementChild.firstChild.textContent = 'Code expired · ';
      return false;
    }
    return true;
  };
  if (update()) {
    const interval = window.setInterval(() => {
      if (!update()) window.clearInterval(interval);
    }, 1000);
  }
});

document.querySelectorAll('.member-dropdown').forEach((dropdown) => {
  document.addEventListener('click', (event) => {
    if (!dropdown.contains(event.target)) dropdown.open = false;
  });
  dropdown.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && dropdown.open) {
      dropdown.open = false;
      dropdown.querySelector('summary').focus();
    }
  });
});

document.addEventListener('submit', (event) => {
  const form = event.target.closest('form[data-confirm]');
  if (form && !window.confirm(form.dataset.confirm)) {
    event.preventDefault();
  }
});

document.querySelectorAll('.site-header').forEach((header) => {
  const menuToggle = header.querySelector('.site-menu-toggle');
  const nav = header.querySelector('.main-nav');
  if (!menuToggle || !nav) return;

  header.classList.add('site-menu-enhanced');
  const setMenuOpen = (open) => {
    menuToggle.classList.toggle('is-open', open);
    menuToggle.setAttribute('aria-expanded', String(open));
    menuToggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
    nav.classList.toggle('is-open', open);
  };

  menuToggle.addEventListener('click', () => {
    setMenuOpen(menuToggle.getAttribute('aria-expanded') !== 'true');
  });
  nav.addEventListener('click', (event) => {
    if (event.target.closest('a, button')) {
      setMenuOpen(false);
    }
  });
  document.addEventListener('click', (event) => {
    if (!header.contains(event.target)) {
      setMenuOpen(false);
    }
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      setMenuOpen(false);
    }
  });
  window.addEventListener('resize', () => {
    if (window.innerWidth > 850) {
      setMenuOpen(false);
    }
  }, { passive: true });

  const publicSections = Array.from(nav.querySelectorAll('.public-nav-links a[href*="#"]'))
    .map((link) => ({
      link,
      section: document.getElementById(new URL(link.href, window.location.href).hash.slice(1)),
    }))
    .filter((entry) => entry.section)
    .sort((left, right) => {
      if (left.section === right.section) return 0;
      return left.section.compareDocumentPosition(right.section) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
    });

  if (publicSections.length) {
    const updateActiveSection = () => {
      const activationLine = header.getBoundingClientRect().bottom + 24;
      let activeSection = publicSections[0];

      publicSections.forEach((entry) => {
        if (entry.section.getBoundingClientRect().top <= activationLine) {
          activeSection = entry;
        }
      });

      if (window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 2) {
        activeSection = publicSections[publicSections.length - 1];
      }

      publicSections.forEach(({ link }) => {
        if (link === activeSection.link) {
          link.setAttribute('aria-current', 'location');
        } else {
          link.removeAttribute('aria-current');
        }
      });
    };

    window.addEventListener('scroll', updateActiveSection, { passive: true });
    window.addEventListener('resize', updateActiveSection, { passive: true });
    updateActiveSection();
  }
});

const toast = document.getElementById('flash-toast');
if (toast) {
  let dismissTimer;
  const dismiss = () => {
    toast.classList.add('is-leaving');
    window.setTimeout(() => toast.remove(), 220);
  };

  dismissTimer = window.setTimeout(dismiss, 1000);
  toast.querySelector('.toast-close')?.addEventListener('click', () => {
    window.clearTimeout(dismissTimer);
    dismiss();
  });
}

// Keep the home navigation transparent until the page starts scrolling.
const homeHeader = document.querySelector('.home-site-header');
if (homeHeader) {
  const updateHomeHeader = () => homeHeader.classList.toggle('is-scrolled', window.scrollY > 24);
  const updateHeaderHeight = () => {
    document.documentElement.style.setProperty('--home-header-height', `${homeHeader.offsetHeight}px`);
  };
  window.addEventListener('scroll', updateHomeHeader, { passive: true });
  window.addEventListener('pageshow', updateHomeHeader);
  window.addEventListener('resize', updateHeaderHeight);
  if ('ResizeObserver' in window) new ResizeObserver(updateHeaderHeight).observe(homeHeader);
  homeHeader.addEventListener('click', (event) => {
    const link = event.target.closest('.public-nav-links a[href*="#"]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const destination = new URL(link.href, window.location.href);
    const section = document.getElementById(destination.hash.slice(1));
    if (!section || !section.closest('.home-main')) return;

    event.preventDefault();
    const top = section.id === 'home' ? 0 : window.scrollY + section.getBoundingClientRect().top - homeHeader.offsetHeight;
    window.scrollTo({
      top: Math.max(0, top),
      behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'
    });
    if (window.location.hash !== destination.hash) window.history.pushState(null, '', destination.hash);
  });
  updateHeaderHeight();
  updateHomeHeader();
}

// Reveal each element once with a small stagger as it enters the viewport.
if ('IntersectionObserver' in window) {
  const siblingCounts = new Map();
  const revealElements = Array.from(document.querySelectorAll([
    '.home-main .home-section-heading',
    '.home-main .home-menu-card',
    '.home-main .home-menu-foot',
    '.home-main .home-story-image',
    '.home-main .home-story-copy',
    '.home-main .home-rewards-copy',
    '.home-main .home-sample-card',
    '.home-main .home-how-heading',
    '.home-main .home-steps article',
    '.home-main .home-benefit-grid article',
    '.home-main .home-voices-intro',
    '.home-main .home-quote-list blockquote',
    '.home-main .home-final-cta > div'
  ].join(',')));

  revealElements.forEach((element) => {
    const index = siblingCounts.get(element.parentElement) || 0;
    siblingCounts.set(element.parentElement, index + 1);
    element.style.setProperty('--reveal-delay', `${Math.min(index, 3) * 65 + 100}ms`);
  });
  const observer = new IntersectionObserver((entries, currentObserver) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('is-visible');
      currentObserver.unobserve(entry.target);
    });
  }, { threshold: 0, rootMargin: '0px 0px -5% 0px' });
  revealElements.forEach((element) => {
    element.classList.add('reveal-on-scroll');
    observer.observe(element);
  });
}
