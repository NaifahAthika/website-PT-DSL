const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const header = document.querySelector('[data-header]');

/* ------------------------------------------------------------------
 * Menu mobile
 * ------------------------------------------------------------------ */
const menuToggle = document.querySelector('[data-menu-toggle]');
const mobileMenu = document.getElementById('mobile-menu');

if (menuToggle && mobileMenu) {
    const setMenu = (open) => {
        mobileMenu.classList.toggle('hidden', !open);
        menuToggle.setAttribute('aria-expanded', String(open));
        menuToggle.querySelector('[data-menu-open]')?.classList.toggle('hidden', open);
        menuToggle.querySelector('[data-menu-close]')?.classList.toggle('hidden', !open);
        header?.setAttribute('data-menu-open', String(open));
    };

    menuToggle.addEventListener('click', () => setMenu(mobileMenu.classList.contains('hidden')));
    mobileMenu.querySelectorAll('[data-menu-link]').forEach((link) => link.addEventListener('click', () => setMenu(false)));
    window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => e.matches && setMenu(false));
}

/* ------------------------------------------------------------------
 * Scrollspy — menandai menu sesuai section yang sedang dilihat
 * ------------------------------------------------------------------ */
const sections = [...document.querySelectorAll('[data-section][id]')];
const navLinks = [...document.querySelectorAll('[data-nav-link]')];
let currentId = null;

const setActive = (id) => {
    if (id === currentId) return;
    currentId = id;
    navLinks.forEach((link) => {
        if (link.dataset.navLink === id) link.setAttribute('aria-current', 'true');
        else link.removeAttribute('aria-current');
    });
};

const updateScrollState = () => {
    header?.setAttribute('data-scrolled', String(window.scrollY > 8));
    // navbar transparan hanya saat berada di atas hero
    if (header?.hasAttribute('data-transparent-capable')) {
        header.setAttribute('data-transparent', String(window.scrollY < 40));
    }
    backToTop?.classList.toggle('is-shown', window.scrollY > window.innerHeight * 0.8);

    if (!sections.length || !navLinks.length) return;

    const atBottom = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
    if (atBottom) return setActive(sections[sections.length - 1].id);

    // garis acuan: tepat di bawah header + sepertiga layar
    const line = (header?.offsetHeight ?? 0) + window.innerHeight * 0.3;
    let active = null;
    for (const section of sections) {
        if (section.getBoundingClientRect().top <= line) active = section.id;
    }
    setActive(active);
};

navLinks.forEach((link) => link.addEventListener('click', () => setActive(link.dataset.navLink)));

/* ------------------------------------------------------------------
 * Tombol kembali ke atas
 * ------------------------------------------------------------------ */
const backToTop = document.querySelector('[data-back-to-top]');
backToTop?.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }));

let ticking = false;
window.addEventListener(
    'scroll',
    () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => {
            updateScrollState();
            ticking = false;
        });
    },
    { passive: true },
);
window.addEventListener('resize', updateScrollState);
updateScrollState();

/* ------------------------------------------------------------------
 * Animasi muncul saat elemen masuk layar
 * ------------------------------------------------------------------ */
const playSteps = (panel) => {
    if (reduceMotion || !panel) return;
    panel.classList.remove('is-animating');
    void panel.offsetWidth; // restart animasi
    panel.classList.add('is-animating');
};

if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                if (el.matches('[data-tab-panel]')) playSteps(el);
                else el.classList.add('is-visible');
                observer.unobserve(el);
            });
        },
        { threshold: 0.12, rootMargin: '0px 0px -40px 0px' },
    );

    document.querySelectorAll('.reveal').forEach((el) => observer.observe(el));
    document.querySelectorAll('[data-tab-panel]:not(.hidden)').forEach((el) => observer.observe(el));
} else {
    document.querySelectorAll('.reveal').forEach((el) => el.classList.add('is-visible'));
}

/* ------------------------------------------------------------------
 * Tab alur layanan (Ekspor / Impor) — pola ARIA tabs
 * ------------------------------------------------------------------ */
document.querySelectorAll('[data-tabs]').forEach((tablist) => {
    const tabs = [...tablist.querySelectorAll('[role="tab"]')];

    const activate = (tab) => {
        tabs.forEach((t) => {
            const selected = t === tab;
            const panel = document.getElementById(t.getAttribute('aria-controls'));
            t.setAttribute('aria-selected', String(selected));
            t.tabIndex = selected ? 0 : -1;
            panel?.classList.toggle('hidden', !selected);
            if (selected) playSteps(panel);
        });
    };

    tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => tab.getAttribute('aria-selected') !== 'true' && activate(tab));
        tab.addEventListener('keydown', (e) => {
            if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
            const next = tabs[(i + (e.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length];
            activate(next);
            next.focus();
        });
    });
});

/* ------------------------------------------------------------------
 * Efek hover di perangkat sentuh (HP/tablet)
 * Tidak ada kursor → kartu yang berada di tengah layar otomatis diberi
 * kelas .is-active (lihat @custom-variant hover di app.css), dan kartu
 * juga bisa diketuk untuk menampilkan efeknya.
 * ------------------------------------------------------------------ */
const isTouch = window.matchMedia('(hover: none)').matches;

if (isTouch) {
    const cards = [...document.querySelectorAll('main .group:not(.btn), [data-touch-card]')];

    if ('IntersectionObserver' in window) {
        const centerObserver = new IntersectionObserver(
            (entries) => entries.forEach((entry) => entry.target.classList.toggle('is-active', entry.isIntersecting)),
            // pita tipis di tengah layar
            { rootMargin: '-42% 0px -42% 0px', threshold: 0 },
        );
        cards.forEach((card) => centerObserver.observe(card));
    }

    cards.forEach((card) =>
        card.addEventListener(
            'touchstart',
            () => {
                cards.forEach((c) => c !== card && c.classList.remove('is-active'));
                card.classList.add('is-active');
            },
            { passive: true },
        ),
    );
}

/* ------------------------------------------------------------------
 * Halaman login: isi form dari daftar akun uji (data placeholder)
 * ------------------------------------------------------------------ */
document.querySelectorAll('[data-fill-login]').forEach((button) =>
    button.addEventListener('click', () => {
        const form = document.querySelector('form[action$="/login"]');
        form.email.value = button.dataset.email;
        form.password.value = button.dataset.password;
        form.password.focus();
    }),
);
