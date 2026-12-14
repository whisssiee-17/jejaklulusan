import './bootstrap';

// Tema: gelap (default, palet Fundcy) atau terang, disimpan di browser
function terapkanTema(tema) {
    document.documentElement.setAttribute('data-theme', tema);
    localStorage.setItem('jejak_tema_v2', tema);
    document.querySelectorAll('[data-theme-label]').forEach((el) => {
        el.textContent = tema === 'light' ? '☀' : '☾';
        el.setAttribute('aria-label', tema === 'light' ? 'Tema terang' : 'Tema gelap');
    });
}

// Toast singkat di pojok layar
window.tampilkanToast = (pesan) => {
    const toast = document.getElementById('jejakToast');
    if (!toast) return;
    toast.textContent = pesan;
    toast.classList.add('show');
    clearTimeout(window.__toastTimer);
    window.__toastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
};

document.addEventListener('DOMContentLoaded', () => {
    terapkanTema(localStorage.getItem('jejak_tema_v2') || 'dark');
    document.querySelectorAll('[data-toggle-theme]').forEach((btn) => {
        btn.addEventListener('click', () => {
            terapkanTema(document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light');
        });
    });

    // Sidebar versi mobile
    const sidebar = document.getElementById('jejakSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const bukaSidebar = (buka) => {
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('open', buka);
        backdrop.classList.toggle('open', buka);
        document.body.style.overflow = buka ? 'hidden' : '';
    };
    document.getElementById('mobileMenuBtn')?.addEventListener('click', () => bukaSidebar(true));
    document.getElementById('mobileCloseBtn')?.addEventListener('click', () => bukaSidebar(false));
    backdrop?.addEventListener('click', () => bukaSidebar(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') bukaSidebar(false); });

    // Dropdown notifikasi
    const lonceng = document.getElementById('notifBellBtn');
    const menuNotif = document.getElementById('notifDropdown');
    if (lonceng && menuNotif) {
        lonceng.addEventListener('click', (e) => { e.stopPropagation(); menuNotif.classList.toggle('open'); });
        document.addEventListener('click', () => menuNotif.classList.remove('open'));
    }

    // Tampilkan / sembunyikan password
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.getAttribute('data-toggle-password'));
            if (!target) return;
            const tersembunyi = target.type === 'password';
            target.type = tersembunyi ? 'text' : 'password';
            btn.textContent = tersembunyi ? 'Sembunyikan' : 'Tampilkan';
        });
    });

    // Dialog tambah / ubah data (dipakai admin dan halaman pekerjaan alumni)
    document.querySelectorAll('dialog.v-dialog').forEach((dialog) => {
        const form = dialog.querySelector('form');
        const metode = form.querySelector('input[name="_method"]');
        const judul = dialog.querySelector('[data-dialog-title]');
        const labelBaru = dialog.getAttribute('data-title-new') || 'Tambah data';
        const labelUbah = dialog.getAttribute('data-title-edit') || 'Ubah data';

        const isi = (data) => {
            form.querySelectorAll('[name]').forEach((el) => {
                if (['_token', '_method'].includes(el.name)) return;
                const nilai = data ? data[el.name] : null;
                if (el.type === 'checkbox') el.checked = data ? !!Number(nilai) : el.hasAttribute('data-default-checked');
                else if (el.type === 'hidden') return;
                else el.value = nilai ?? (el.tagName === 'SELECT' ? el.querySelector('option')?.value ?? '' : '');
                if (el.type === 'password') el.required = !data;
            });
        };

        document.querySelectorAll(`[data-dialog-new="${dialog.id}"]`).forEach((btn) => {
            btn.addEventListener('click', () => {
                form.action = dialog.getAttribute('data-store-url');
                if (metode) metode.value = 'POST';
                if (judul) judul.textContent = labelBaru;
                isi(null);
                dialog.showModal();
            });
        });
        document.querySelectorAll(`[data-dialog-edit="${dialog.id}"]`).forEach((btn) => {
            btn.addEventListener('click', () => {
                form.action = btn.getAttribute('data-update-url');
                if (metode) metode.value = 'PUT';
                if (judul) judul.textContent = labelUbah;
                isi(JSON.parse(btn.getAttribute('data-values')));
                dialog.showModal();
            });
        });
        dialog.querySelectorAll('[data-dialog-close]').forEach((btn) => btn.addEventListener('click', () => dialog.close()));
        dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
    });

    // Tombol hapus: klik pertama meminta konfirmasi, klik kedua menghapus
    document.querySelectorAll('[data-delete-confirm]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            if (btn.getAttribute('data-armed') === '1') return;
            e.preventDefault();
            btn.setAttribute('data-armed', '1');
            const asal = btn.textContent;
            btn.textContent = 'Yakin hapus?';
            setTimeout(() => { btn.removeAttribute('data-armed'); btn.textContent = asal; }, 3000);
        });
    });
});
