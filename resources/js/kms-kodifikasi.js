/* ------------------------------------------------------------------
 * Portal Pengetahuan (KMS Kodifikasi)
 * Menu laci (sidebar) di HP/tablet; di layar lebar sidebar selalu tampil.
 * Pola sama dengan DSL Workspace (kelas .ws-sidebar / body[data-menu]).
 * ------------------------------------------------------------------ */
const sidebar = document.getElementById('ws-sidebar');
const content = document.querySelector('[data-sidebar-content]');
const openButton = document.querySelector('[data-sidebar-open]');
const closeButton = document.querySelector('[data-sidebar-close]');
const desktop = window.matchMedia('(min-width: 1024px)');
let isOpen = false;

// Laci yang tertutup digeser keluar layar, jadi dibuat inert agar tautannya tidak ikut difokus dengan Tab.
// Saat laci terbuka di HP, konten di belakangnya yang inert (perilaku dialog modal).
function syncInert() {
    if (sidebar) sidebar.inert = !desktop.matches && !isOpen;
    if (content) content.inert = !desktop.matches && isOpen;
}

function setSidebar(open) {
    if (open === isOpen) return;
    isOpen = open;
    document.body.dataset.menu = open ? 'open' : 'closed';
    openButton?.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('overflow-hidden', open);
    syncInert();
    (open ? closeButton : openButton)?.focus();
}

openButton?.addEventListener('click', () => setSidebar(true));
closeButton?.addEventListener('click', () => setSidebar(false));
document.querySelector('[data-sidebar-backdrop]')?.addEventListener('click', () => setSidebar(false));
document.addEventListener('keydown', (e) => e.key === 'Escape' && setSidebar(false));
desktop.addEventListener('change', () => (desktop.matches ? setSidebar(false) : syncInert()));
syncInert();

/* ------------------------------------------------------------------
 * Unggah berkas: tombol kirim dikunci dan diberi tanda "Mengunggah…"
 * agar tidak terklik dua kali selama berkas (maks. 10 MB) dikirim.
 * ------------------------------------------------------------------ */
document.querySelectorAll('form[data-upload-form]').forEach((form) => {
    const button = form.querySelector('[data-upload-submit]');
    if (!button) return;
    const label = button.innerHTML;

    form.addEventListener('submit', () => {
        form.setAttribute('aria-busy', 'true');
        button.disabled = true;
        button.textContent = 'Mengunggah…';
    });

    // Kembali lewat tombol Back (bfcache): pulihkan tombol
    window.addEventListener('pageshow', () => {
        form.removeAttribute('aria-busy');
        button.disabled = false;
        button.innerHTML = label;
    });
});
