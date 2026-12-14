import './bootstrap';

const THEME_KEY = 'jejak_tema_v2';

function terapkanTema(tema) {
    const validTema = tema === 'light' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', validTema);
    localStorage.setItem(THEME_KEY, validTema);

    document.querySelectorAll('[data-theme-label]').forEach((el) => {
        el.textContent = validTema === 'light' ? '☀' : '☾';
        el.setAttribute('aria-label', validTema === 'light' ? 'Tema terang' : 'Tema gelap');
    });
}

window.tampilkanToast = (pesan) => {
    const toast = document.getElementById('jejakToast');
    if (!toast) return;
    toast.textContent = pesan;
    toast.classList.add('show');
    clearTimeout(window.__toastTimer);
    window.__toastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
};

document.addEventListener('DOMContentLoaded', () => {
    terapkanTema(localStorage.getItem(THEME_KEY) || 'dark');

    document.querySelectorAll('[data-toggle-theme]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const saatIni = document.documentElement.getAttribute('data-theme');
            terapkanTema(saatIni === 'light' ? 'dark' : 'light');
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

    // Dropdown notifikasi & menu akun
    const lonceng = document.getElementById('notifBellBtn');
    const menuNotif = document.getElementById('notifDropdown');
    const accountWrap = document.getElementById('accountMenuWrap');
    const accountBtn = document.getElementById('accountMenuBtn');

    const tutupNotif = () => {
        menuNotif?.classList.remove('open');
        lonceng?.setAttribute('aria-expanded', 'false');
    };

    const tutupMenuAkun = () => {
        accountWrap?.classList.remove('open');
        accountBtn?.setAttribute('aria-expanded', 'false');
    };

    if (lonceng && menuNotif) {
        lonceng.addEventListener('click', (e) => {
            e.stopPropagation();
            const terbuka = menuNotif.classList.toggle('open');
            lonceng.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
            if (terbuka) tutupMenuAkun();
        });
        menuNotif.addEventListener('click', (e) => e.stopPropagation());
    }

    if (accountWrap && accountBtn) {
        accountBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const terbuka = accountWrap.classList.toggle('open');
            accountBtn.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
            if (terbuka) tutupNotif();
        });
        accountWrap.addEventListener('click', (e) => e.stopPropagation());
    }

    document.addEventListener('click', () => {
        tutupNotif();
        tutupMenuAkun();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            bukaSidebar(false);
            tutupNotif();
            tutupMenuAkun();
        }
    });

    // Tampilkan / sembunyikan password
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-password');
            const target = targetId ? document.getElementById(targetId) : null;
            if (!target) return;
            const tersembunyi = target.type === 'password';
            target.type = tersembunyi ? 'text' : 'password';
            btn.textContent = tersembunyi ? 'Sembunyikan' : 'Tampilkan';
        });
    });

    // Dialog tambah / ubah data
    document.querySelectorAll('dialog.v-dialog').forEach((dialog) => {
        const form = dialog.querySelector('form');
        if (!form) return;

        const metode = form.querySelector('input[name="_method"]');
        const judul = dialog.querySelector('[data-dialog-title]');
        const labelBaru = dialog.getAttribute('data-title-new') || 'Tambah data';
        const labelUbah = dialog.getAttribute('data-title-edit') || 'Ubah data';

        const isi = (data) => {
            form.querySelectorAll('[name]').forEach((el) => {
                if (['_token', '_method'].includes(el.name) || el.type === 'hidden') {
                    return;
                }

                const nilai = data && Object.prototype.hasOwnProperty.call(data, el.name) ? data[el.name] : null;

                if (el.type === 'checkbox') {
                    el.checked = data ? Boolean(Number(nilai)) : el.hasAttribute('data-default-checked');
                } else if (el.tagName === 'SELECT') {
                    el.value = nilai !== null && nilai !== undefined ? String(nilai) : '';
                } else {
                    el.value = nilai ?? '';
                }

                if (el.type === 'password') {
                    el.required = !data;
                }
            });
        };

        document.querySelectorAll(`[data-dialog-new="${dialog.id}"]`).forEach((btn) => {
            btn.addEventListener('click', () => {
                form.action = dialog.getAttribute('data-store-url') || form.action;
                if (metode) metode.value = 'POST';
                if (judul) judul.textContent = labelBaru;
                isi(null);
                dialog.showModal();
            });
        });

        document.querySelectorAll(`[data-dialog-edit="${dialog.id}"]`).forEach((btn) => {
            btn.addEventListener('click', () => {
                let parsed = null;
                const rawValues = btn.getAttribute('data-values');
                if (rawValues) {
                    try {
                        parsed = JSON.parse(rawValues);
                    } catch {
                        window.tampilkanToast?.('Data form tidak valid.');
                        return;
                    }
                }
                form.action = btn.getAttribute('data-update-url') || form.action;
                if (metode) metode.value = 'PUT';
                if (judul) judul.textContent = labelUbah;
                isi(parsed);
                dialog.showModal();
            });
        });

        dialog.querySelectorAll('[data-dialog-close]').forEach((btn) => {
            btn.addEventListener('click', () => dialog.close());
        });

        dialog.addEventListener('click', (e) => {
            if (e.target === dialog) dialog.close();
        });
    });

    // Tombol hapus: klik pertama meminta konfirmasi, klik kedua menghapus
    document.querySelectorAll('[data-delete-confirm]').forEach((btn) => {
        const asal = btn.textContent;
        let timerId = null;

        btn.addEventListener('click', (e) => {
            if (btn.getAttribute('data-armed') === '1') {
                clearTimeout(timerId);
                return;
            }
            e.preventDefault();
            btn.setAttribute('data-armed', '1');
            btn.textContent = 'Yakin hapus?';
            clearTimeout(timerId);
            timerId = setTimeout(() => {
                btn.removeAttribute('data-armed');
                btn.textContent = asal;
            }, 3000);
        });
    });
});