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
