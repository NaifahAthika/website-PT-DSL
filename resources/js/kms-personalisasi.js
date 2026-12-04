/**
 * DSL Workspace — KMS Strategi Personalisasi (Bagian 3)
 * - Sidebar mobile, konfirmasi aksi, nama berkas unggahan, @mention
 * - Kanban drag & drop (SortableJS) → PATCH status (F-08, F-11)
 * - Catatan berbasis blok + Kendala (Editor.js) dengan simpan otomatis (F-09)
 * Library besar dimuat dinamis hanya di halaman yang membutuhkannya.
 */

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

async function sendJson(url, method, body) {
    const response = await fetch(url, {
        method,
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(body),
        keepalive: true,
    });
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(data.message || 'Terjadi kesalahan. Muat ulang halaman lalu coba lagi.');
    }

    return data;
}

/* ------------------------------------------------------------------ Toast */
function toast(message, type = 'success') {
    const region = document.querySelector('[data-toast-region]');
    if (!region) return;

    const el = document.createElement('div');
    el.className = `pointer-events-auto max-w-sm rounded-lg px-4 py-3 text-sm font-medium shadow-lg ring-1 transition duration-300 ${
        type === 'error' ? 'bg-red-50 text-red-800 ring-red-200' : 'bg-slate-900 text-white ring-slate-900'
    }`;
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    el.textContent = message;
    region.append(el);

    setTimeout(() => {
        el.classList.add('opacity-0', 'translate-y-2');
        setTimeout(() => el.remove(), 300);
    }, type === 'error' ? 5000 : 2800);
}

/* -------------------------------------------------------- Sidebar mobile */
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

/* ---------------------------------------------------- Konfirmasi & form */
document.querySelectorAll('form[data-confirm]').forEach((form) =>
    form.addEventListener('submit', (e) => {
        if (!window.confirm(form.dataset.confirm)) e.preventDefault();
    }),
);

document.querySelectorAll('[data-autosubmit]').forEach((select) => select.addEventListener('change', () => select.form.requestSubmit()));

document.querySelectorAll('[data-file-input]').forEach((input) =>
    input.addEventListener('change', () => {
        const label = input.closest('form')?.querySelector('[data-file-names]') ?? input.parentElement.querySelector('[data-file-names]');
        if (!label) return;
        const names = [...input.files].map((f) => f.name).join(', ');
        label.textContent = names || label.dataset.placeholder || '';
    }),
);

// Tombol "Kembalikan ke In Progress" butuh catatan revisi
document.querySelectorAll('[data-require-note]').forEach((button) =>
    button.addEventListener('click', (e) => {
        const note = button.form.querySelector('[name="note"]');
        if (note && !note.value.trim()) {
            e.preventDefault();
            note.focus();
            toast('Catatan revisi wajib diisi jika tugas dikembalikan.', 'error');
        }
    }),
);

/* -------------------------------------------------------------- @mention */
const mentionInput = document.querySelector('[data-mention-input]');

document.querySelectorAll('[data-mention]').forEach((chip) =>
    chip.addEventListener('click', () => {
        if (!mentionInput) return;
        const text = `@${chip.dataset.mention} `;
        const { selectionStart: start, selectionEnd: end, value } = mentionInput;
        const prefix = start > 0 && !/\s$/.test(value.slice(0, start)) ? ' ' : '';
        mentionInput.setRangeText(prefix + text, start, end, 'end');
        mentionInput.focus();
    }),
);

/* ---------------------------------------------------------------- Kanban */
const board = document.querySelector('[data-kanban]');

if (board) {
    import('sortablejs').then(({ default: Sortable }) => {
        const allowed = JSON.parse(board.dataset.allowed || '{}');
        const isSupervisor = board.dataset.role === 'supervisor';
        const columns = [...board.querySelectorAll('[data-column]')];
        let justDragged = false;

        const refreshCounts = () =>
            columns.forEach((col) => (col.querySelector('[data-count]').textContent = col.querySelectorAll('.kanban-card').length));

        // klik setelah seret tidak membuka detail tugas
        board.addEventListener('click', (e) => justDragged && e.preventDefault(), true);

        board.querySelectorAll('[data-dropzone]').forEach((zone) =>
            Sortable.create(zone, {
                group: 'kanban',
                animation: 160,
                draggable: '.kanban-card',
                filter: '[data-draggable="false"]',
                preventOnFilter: false,
                delay: 180,
                delayOnTouchOnly: true,
                onStart(evt) {
                    board.classList.add('is-dragging');
                    const ok = allowed[evt.item.dataset.taskId] || [];
                    columns.forEach((col) => (col.dataset.droppable = String(ok.includes(col.dataset.column) || col.contains(evt.from))));
                },
                onMove(evt) {
                    const ok = allowed[evt.dragged.dataset.taskId] || [];
                    return evt.to === evt.from || ok.includes(evt.to.dataset.status);
                },
                async onEnd(evt) {
                    board.classList.remove('is-dragging');
                    justDragged = true;
                    setTimeout(() => (justDragged = false), 50);

                    if (evt.from === evt.to) return;

                    const card = evt.item;
                    const to = evt.to.dataset.status;
                    const revert = () => {
                        evt.from.insertBefore(card, evt.from.children[evt.oldIndex] || null);
                        refreshCounts();
                    };
                    let note = null;

                    refreshCounts();

                    // Supervisor mengembalikan tugas → wajib catatan revisi
                    if (isSupervisor && to === 'in_progress') {
                        note = window.prompt(`Catatan revisi untuk "${card.dataset.title}" (wajib diisi):`);
                        if (!note || !note.trim()) {
                            revert();
                            toast('Dibatalkan: catatan revisi wajib diisi.', 'error');
                            return;
                        }
                    }

                    card.classList.add('opacity-60', 'pointer-events-none');

                    try {
                        const data = await sendJson(card.dataset.statusUrl, 'PATCH', { status: to, note });
                        allowed[card.dataset.taskId] = data.allowed;
                        card.dataset.draggable = String(data.allowed.length > 0);
                        card.classList.toggle('cursor-grab', data.allowed.length > 0);
                        toast(`${card.dataset.title}: ${data.message}`);
                    } catch (error) {
                        revert();
                        toast(error.message, 'error');
                    } finally {
                        card.classList.remove('opacity-60', 'pointer-events-none');
                    }
                },
            }),
        );
    });
}

/* -------------------------------------------- Catatan berbasis blok (Editor.js) */
const holder = document.querySelector('[data-editor]');

if (holder) {
    Promise.all([
        import('@editorjs/editorjs'),
        import('@editorjs/header'),
        import('@editorjs/list'),
        import('@editorjs/checklist'),
        import('@editorjs/warning'),
        import('@editorjs/delimiter'),
    ]).then(([{ default: EditorJS }, { default: Header }, { default: List }, { default: Checklist }, { default: Warning }, { default: Delimiter }]) => {
        const readOnly = holder.dataset.readonly === 'true';
        const status = document.querySelector('[data-editor-status]');
        const data = JSON.parse(document.querySelector('[data-editor-data]').textContent);
        let timer = null;
        let saving = Promise.resolve();

        const editor = new EditorJS({
            holder,
            data,
            readOnly,
            minHeight: 40,
            placeholder: 'Tulis catatan kerja di sini… (Tab untuk memilih jenis blok)',
            inlineToolbar: ['bold', 'italic'],
            tools: {
                header: { class: Header, inlineToolbar: true, config: { levels: [2, 3, 4], defaultLevel: 3, placeholder: 'Judul' } },
                list: { class: List, inlineToolbar: true, config: { defaultStyle: 'unordered' } },
                checklist: { class: Checklist, inlineToolbar: true },
                warning: { class: Warning, inlineToolbar: true, config: { titlePlaceholder: 'Kendala', messagePlaceholder: 'Jelaskan kendala yang dihadapi…' } },
                delimiter: Delimiter,
            },
            i18n: {
                messages: {
                    ui: {
                        blockTunes: { toggler: { 'Click to tune': 'Atur blok', 'or drag to move': 'atau seret untuk memindah' } },
                        inlineToolbar: { converter: { 'Convert to': 'Ubah ke' } },
                        toolbar: { toolbox: { Add: 'Tambah blok' } },
                        popover: { Filter: 'Cari', 'Nothing found': 'Tidak ditemukan', 'Convert to': 'Ubah ke' },
                    },
                    toolNames: {
                        Text: 'Teks',
                        Heading: 'Judul',
                        'Unordered List': 'Daftar',
                        'Ordered List': 'Daftar bernomor',
                        Checklist: 'Checklist',
                        Warning: 'Kendala',
                        Delimiter: 'Pemisah',
                        Bold: 'Tebal',
                        Italic: 'Miring',
                    },
                    blockTunes: {
                        delete: { Delete: 'Hapus', 'Click to delete': 'Klik untuk menghapus' },
                        moveUp: { 'Move up': 'Naikkan' },
                        moveDown: { 'Move down': 'Turunkan' },
                    },
                },
            },
            onChange() {
                if (readOnly) return;
                status.textContent = 'Menyimpan…';
                clearTimeout(timer);
                timer = setTimeout(save, 1200);
            },
        });

        function save() {
            timer = null;
            saving = saving.then(async () => {
                try {
                    const output = await editor.save();
                    const result = await sendJson(holder.dataset.saveUrl, 'PUT', { blocks: output.blocks });
                    status.textContent = `Tersimpan pukul ${result.saved_at}`;
                } catch (error) {
                    status.textContent = 'Gagal menyimpan';
                    toast(error.message, 'error');
                }
            });
            return saving;
        }

        // simpan perubahan yang tertunda saat pengguna meninggalkan halaman
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden' && timer) {
                clearTimeout(timer);
                save();
            }
        });
    });
}
