/*
 * EduNexa home interactions — progressive enhancement only.
 * Everything here is additive: without JS the page renders fully
 * (reveal states are gated behind html.js in home.css).
 */

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = window.matchMedia('(pointer: fine)').matches;

/* ---------- Scroll progress, sticky-header elevation, back-to-top ---------- */

const progressBar = document.querySelector('[data-home-progress]');
const siteHeader = document.querySelector('.site-header');
const backToTop = document.querySelector('[data-home-top]');
let scrollTicking = false;

const updateScrollChrome = () => {
    const scrollTop = window.scrollY;
    const max = document.documentElement.scrollHeight - window.innerHeight;

    if (progressBar) {
        progressBar.style.setProperty('--home-progress', max > 0 ? String(Math.min(scrollTop / max, 1)) : '0');
    }
    siteHeader?.classList.toggle('is-scrolled', scrollTop > 8);

    if (backToTop) {
        const show = scrollTop > 640;
        backToTop.hidden = !show;
    }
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

backToTop?.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
});

/* ---------- Announcement dismiss ---------- */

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

/* ---------- Live-metric count-up (final values are server-rendered) ---------- */

const animateCountUp = (element) => {
    const finalText = element.dataset.countup || element.textContent.trim();
    const match = finalText.match(/^([^0-9]*)([0-9][0-9,]*(?:\.[0-9]+)?)([^0-9]*)$/);

    if (!match || prefersReducedMotion) {
        return;
    }

    const [, prefix, rawNumber, suffix] = match;
    const target = Number(rawNumber.replace(/,/g, ''));
    if (!Number.isFinite(target) || target <= 0) {
        return;
    }

    const decimals = rawNumber.includes('.') ? rawNumber.split('.')[1].length : 0;
    const hasCommas = rawNumber.includes(',');
    const duration = 950;
    const startedAt = performance.now();

    const format = (value) => {
        const fixed = value.toFixed(decimals);
        const [intPart, fraction] = fixed.split('.');
        const grouped = hasCommas
            ? Number(intPart).toLocaleString('en-IN')
            : intPart;
        return `${prefix}${fraction ? `${grouped}.${fraction}` : grouped}${suffix}`;
    };

    const tick = (now) => {
        const progress = Math.min((now - startedAt) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        element.textContent = format(target * eased);
        if (progress < 1) {
            window.requestAnimationFrame(tick);
        } else {
            element.textContent = finalText;
        }
    };

    window.requestAnimationFrame(tick);
};

const countUpElements = document.querySelectorAll('[data-countup]');

if (countUpElements.length > 0 && !prefersReducedMotion && 'IntersectionObserver' in window) {
    const countObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                animateCountUp(entry.target);
                countObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.4 });

    countUpElements.forEach((element) => countObserver.observe(element));
}

/* ---------- Hero preview tilt ---------- */

const tiltElement = document.querySelector('[data-home-tilt]');
const tiltZone = tiltElement?.closest('.edunexa-home-hero__visual');

if (tiltElement && tiltZone && finePointer && !prefersReducedMotion) {
    tiltZone.addEventListener('pointermove', (event) => {
        const rect = tiltZone.getBoundingClientRect();
        const relativeX = (event.clientX - rect.left) / rect.width - 0.5;
        const relativeY = (event.clientY - rect.top) / rect.height - 0.5;
        tiltElement.style.setProperty('--tilt-x', `${(relativeX * 5).toFixed(2)}deg`);
        tiltElement.style.setProperty('--tilt-y', `${(-relativeY * 4).toFixed(2)}deg`);
    });

    tiltZone.addEventListener('pointerleave', () => {
        tiltElement.style.setProperty('--tilt-x', '0deg');
        tiltElement.style.setProperty('--tilt-y', '0deg');
    });
}

/* ---------- Feature-card spotlight ---------- */

if (finePointer && !prefersReducedMotion) {
    document.querySelectorAll('.home-feature-card').forEach((card) => {
        card.addEventListener('pointermove', (event) => {
            const rect = card.getBoundingClientRect();
            card.style.setProperty('--spot-x', `${(((event.clientX - rect.left) / rect.width) * 100).toFixed(1)}%`);
            card.style.setProperty('--spot-y', `${(((event.clientY - rect.top) / rect.height) * 100).toFixed(1)}%`);
        });
    });
}

/* ---------- FAQ: one open at a time ---------- */

document.querySelectorAll('[data-home-faq] details').forEach((details) => {
    details.addEventListener('toggle', () => {
        if (!details.open) {
            return;
        }
        document.querySelectorAll('[data-home-faq] details[open]').forEach((other) => {
            if (other !== details) {
                other.open = false;
            }
        });
    });
});

/* ---------- "/" shortcut focuses portal search ---------- */

const portalSearch = document.querySelector('[data-portal-search]');

if (portalSearch) {
    document.addEventListener('keydown', (event) => {
        if (event.key !== '/' || event.metaKey || event.ctrlKey || event.altKey) {
            return;
        }
        const target = event.target;
        const isTyping = target instanceof HTMLInputElement
            || target instanceof HTMLTextAreaElement
            || target instanceof HTMLSelectElement
            || target?.isContentEditable;

        if (!isTyping) {
            event.preventDefault();
            portalSearch.focus();
            portalSearch.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'center' });
        }
    });
}
