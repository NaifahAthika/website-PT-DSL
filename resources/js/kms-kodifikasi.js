/* ------------------------------------------------------------------
 * Portal Pengetahuan — KMS Kodifikasi
 * Menu laci (sidebar) di HP/tablet; di layar lebar sidebar selalu tampil.
 * Pola sama dengan DSL Workspace (kelas .ws-sidebar / body[data-menu]).
 * ------------------------------------------------------------------ */
const openButton = document.querySelector('[data-sidebar-open]');

function setSidebar(open) {
    document.body.dataset.menu = open ? 'open' : 'closed';
    openButton?.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('overflow-hidden', open);
}

openButton?.addEventListener('click', () => setSidebar(true));
document.querySelector('[data-sidebar-close]')?.addEventListener('click', () => setSidebar(false));
document.querySelector('[data-sidebar-backdrop]')?.addEventListener('click', () => setSidebar(false));
document.addEventListener('keydown', (e) => e.key === 'Escape' && setSidebar(false));
