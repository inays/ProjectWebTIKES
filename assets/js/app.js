const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');

const ambientDepth = document.createElement('div');
ambientDepth.className = 'ambient-depth';
ambientDepth.setAttribute('aria-hidden', 'true');
for (const [className, depth] of [['orb-a', 0.1], ['orb-b', 0.2], ['orb-c', 0.07], ['depth-grid', 0.035]]) {
  const layer = document.createElement('span');
  layer.className = className === 'depth-grid' ? className : `depth-orb ${className}`;
  layer.dataset.depth = String(depth);
  ambientDepth.append(layer);
}
document.body.prepend(ambientDepth);
document.body.classList.add('page-enter');

document.querySelectorAll('[data-confirm]').forEach((element) => {
  element.addEventListener('click', (event) => {
    if (!window.confirm(element.dataset.confirm)) event.preventDefault();
  });
});

document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
  const shell = button.closest('.dashboard-shell');
  if (!shell) return;
  const collapsed = localStorage.getItem('campuswell-sidebar-collapsed') === 'true';
  shell.classList.toggle('sidebar-collapsed', collapsed);
  button.setAttribute('aria-expanded', String(!collapsed));
  button.addEventListener('click', () => {
    const isCollapsed = shell.classList.toggle('sidebar-collapsed');
    button.setAttribute('aria-expanded', String(!isCollapsed));
    localStorage.setItem('campuswell-sidebar-collapsed', String(isCollapsed));
  });
});

const publicNavToggle = document.querySelector('[data-nav-toggle]');
const publicNavLinks = document.querySelector('#public-navigation');
if (publicNavToggle && publicNavLinks) {
  const closePublicNav = () => {
    publicNavLinks.classList.remove('is-open');
    publicNavToggle.setAttribute('aria-expanded', 'false');
    publicNavToggle.setAttribute('aria-label', 'Buka navigasi');
  };
  publicNavToggle.addEventListener('click', () => {
    const isOpen = publicNavLinks.classList.toggle('is-open');
    publicNavToggle.setAttribute('aria-expanded', String(isOpen));
    publicNavToggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
  });
  publicNavLinks.addEventListener('click', (event) => {
    if (event.target.closest('a')) closePublicNav();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closePublicNav();
  });
}

document.querySelectorAll('form').forEach((form) => {
  form.addEventListener('submit', (event) => {
    if (event.defaultPrevented || !form.checkValidity()) return;
    const submitter = event.submitter;
    if (!submitter || submitter.matches('[data-confirm]')) return;
    submitter.disabled = true;
    submitter.dataset.originalLabel = submitter.textContent;
    submitter.textContent = 'Menyimpan...';
  });
});

const toastHost = document.createElement('div');
toastHost.className = 'toast-host';
toastHost.setAttribute('aria-live', 'polite');
toastHost.setAttribute('aria-atomic', 'true');
document.body.append(toastHost);
document.querySelectorAll('.form-success, .form-alert').forEach((message) => {
  const toast = document.createElement('div');
  toast.className = `toast ${message.classList.contains('form-alert') ? 'toast-error' : 'toast-success'}`;
  toast.textContent = message.textContent.trim();
  toastHost.append(toast);
  window.setTimeout(() => toast.remove(), 5000);
});

const readingProgress = document.querySelector('[data-reading-progress]');
if (readingProgress) {
  const key = `campuswell-reading-${readingProgress.dataset.readingProgress}`;
  const updateReadingProgress = () => {
    const scrollable = document.documentElement.scrollHeight - window.innerHeight;
    const percent = scrollable > 0 ? Math.min(100, Math.round((window.scrollY / scrollable) * 100)) : 100;
    readingProgress.style.width = `${percent}%`;
    localStorage.setItem(key, String(percent));
  };
  const priorProgress = Number(localStorage.getItem(key));
  if (Number.isFinite(priorProgress)) readingProgress.style.width = `${Math.max(0, Math.min(100, priorProgress))}%`;
  window.addEventListener('scroll', updateReadingProgress, { passive: true });
  updateReadingProgress();
}

const pageProgress = document.createElement('div');
pageProgress.className = 'page-progress';
pageProgress.setAttribute('aria-hidden', 'true');
document.body.append(pageProgress);

const revealTargets = document.querySelectorAll('main > section, main > article, .metric-grid > .metric-card, .feature-strip > article, .steps-grid > article, .dashboard-head');
if ('IntersectionObserver' in window && !motionPreference.matches) {
  const revealObserver = new IntersectionObserver((entries, observer) => {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue;
      entry.target.classList.add('is-visible');
      observer.unobserve(entry.target);
    }
  }, { threshold: 0.08, rootMargin: '0px 0px -28px 0px' });
  revealTargets.forEach((element, index) => {
    element.dataset.reveal = '';
    element.style.transitionDelay = `${Math.min(index % 4, 3) * 55}ms`;
    revealObserver.observe(element);
  });
}

if (finePointer.matches && !motionPreference.matches) {
  document.querySelectorAll('.feature-strip article, .metric-card, .quest-card, .library-card, .insight-card, .preview-card').forEach((card) => {
    card.dataset.tilt = '';
    card.addEventListener('pointermove', (event) => {
      const bounds = card.getBoundingClientRect();
      const x = (event.clientX - bounds.left) / bounds.width;
      const y = (event.clientY - bounds.top) / bounds.height;
      card.style.setProperty('--light-x', `${x * 100}%`);
      card.style.setProperty('--light-y', `${y * 100}%`);
      card.style.transform = `perspective(900px) rotateX(${(0.5 - y) * 3}deg) rotateY(${(x - 0.5) * 4}deg) translateY(-3px)`;
    }, { passive: true });
    card.addEventListener('pointerleave', () => {
      card.style.transform = '';
      card.style.removeProperty('--light-x');
      card.style.removeProperty('--light-y');
    });
  });
}

let pointerX = 0;
let pointerY = 0;
let animationFrame = 0;
const updateDepth = () => {
  animationFrame = 0;
  const scroll = window.scrollY;
  ambientDepth.querySelectorAll('[data-depth]').forEach((layer) => {
    const depth = Number(layer.dataset.depth);
    layer.style.setProperty('--shift-x', `${pointerX * depth}px`);
    layer.style.setProperty('--shift-y', `${-scroll * depth + pointerY * depth}px`);
  });
  const scrollable = document.documentElement.scrollHeight - window.innerHeight;
  pageProgress.style.setProperty('--page-progress', scrollable > 0 ? String(Math.min(1, scroll / scrollable)) : '0');
};
const scheduleDepthUpdate = () => {
  if (!animationFrame) animationFrame = window.requestAnimationFrame(updateDepth);
};
window.addEventListener('scroll', scheduleDepthUpdate, { passive: true });
if (finePointer.matches && !motionPreference.matches) {
  window.addEventListener('pointermove', (event) => {
    pointerX = event.clientX - window.innerWidth / 2;
    pointerY = event.clientY - window.innerHeight / 2;
    scheduleDepthUpdate();
  }, { passive: true });
}
updateDepth();

let pendingPageNavigation = 0;
document.addEventListener('click', (event) => {
  const link = event.target.closest('a[href]');
  if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
  if (link.target || link.hasAttribute('download') || link.hasAttribute('data-no-transition')) return;
  if (document.body.classList.contains('page-leaving')) {
    event.preventDefault();
    return;
  }
  const destination = new URL(link.href, window.location.href);
  if (destination.origin !== window.location.origin || destination.pathname === window.location.pathname && destination.search === window.location.search) return;
  event.preventDefault();
  document.body.classList.add('page-leaving');
  pendingPageNavigation = window.setTimeout(() => window.location.assign(destination.href), motionPreference.matches ? 0 : 120);
});
