/*
 * EduNexa linked public pages — progressive enhancement only.
 * Everything here is additive: without JS the pages render fully
 * (reveal states are gated behind html.js in site.css).
 */

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- Scroll progress, sticky-header elevation, back-to-top ---------- */

const progressBar = document.createElement('div');
progressBar.className = 'site-scroll-progress';
progressBar.setAttribute('aria-hidden', 'true');
document.body.append(progressBar);

const backToTop = document.createElement('button');
backToTop.className = 'site-back-to-top';
backToTop.type = 'button';
backToTop.hidden = true;
backToTop.setAttribute('aria-label', 'Back to top');
backToTop.innerHTML = '<svg class="icon icon-sm" aria-hidden="true"><use href="#icon-arrow"/></svg>';
document.body.append(backToTop);

const siteHeader = document.querySelector('.site-header');
let scrollTicking = false;

const updateScrollChrome = () => {
    const scrollTop = window.scrollY;
    const max = document.documentElement.scrollHeight - window.innerHeight;

    progressBar.style.setProperty('--site-progress', max > 0 ? String(Math.min(scrollTop / max, 1)) : '0');
    siteHeader?.classList.toggle('is-scrolled', scrollTop > 8);
    backToTop.hidden = scrollTop <= 640;
};

const requestScrollUpdate = () => {
    if (scrollTicking) {
        return;
    }
    scrollTicking = true;
    window.requestAnimationFrame(() => {
        updateScrollChrome();
        scrollTicking = false;
    });
};

window.addEventListener('scroll', requestScrollUpdate, { passive: true });
window.addEventListener('resize', requestScrollUpdate, { passive: true });
updateScrollChrome();

backToTop.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
});

/* ---------- Announcement dismiss (home bar duplicated site-wide) ---------- */

document.querySelector('[data-home-announcement-close]')?.addEventListener('click', () => {
    document.querySelector('[data-home-announcement]')?.remove();
    requestScrollUpdate();
});

/* ---------- Scroll reveal ---------- */

const revealElements = document.querySelectorAll('[data-reveal]');

if (prefersReducedMotion || !('IntersectionObserver' in window)) {
    revealElements.forEach((element) => element.classList.add('is-visible'));
} else {
    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                revealObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });

    revealElements.forEach((element) => revealObserver.observe(element));
}
