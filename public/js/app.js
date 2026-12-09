// Dropdown (notifikasi & profil) dan pop up
const semuaMenu = document.querySelectorAll('.dropdown-menu');

function tutupMenu(kecuali) {
    semuaMenu.forEach((menu) => {
        if (menu === kecuali) return;
        menu.hidden = true;
        document.querySelector(`[data-dropdown-toggle="${menu.id}"]`).setAttribute('aria-expanded', 'false');
    });
}

document.addEventListener('click', (e) => {
    const toggle = e.target.closest('[data-dropdown-toggle]');
    const buka = e.target.closest('[data-modal-open]');
    const tutup = e.target.closest('[data-modal-close]');

    if (toggle) {
        const menu = document.getElementById(toggle.dataset.dropdownToggle);
        tutupMenu(menu);
        menu.hidden = !menu.hidden;
        toggle.setAttribute('aria-expanded', String(!menu.hidden));
    } else if (!e.target.closest('.dropdown-menu')) {
        tutupMenu();
    }

    if (buka) {
        tutupMenu();
        document.querySelectorAll('dialog[open]').forEach((d) => d.close());
        document.getElementById(buka.dataset.modalOpen).showModal();
    }
    if (tutup) tutup.closest('dialog').close();
});

document.addEventListener('keydown', (e) => { if (e.key === 'Escape') tutupMenu(); });

// Buka lagi pop up yang validasinya gagal
document.querySelectorAll('dialog[data-auto-open]').forEach((d) => d.showModal());

const inputFoto = document.getElementById('profil-foto');
if (inputFoto) {
    const preview = document.getElementById('preview-foto');
    const pesanFoto = document.getElementById('error-foto');
    const fotoAwal = preview.src;

    document.getElementById('tombol-pilih-foto').addEventListener('click', () => inputFoto.click());

    inputFoto.addEventListener('change', () => {
        const file = inputFoto.files[0];
        pesanFoto.hidden = true;
        if (!file) { preview.src = fotoAwal; return; }
        if (file.size > 2 * 1024 * 1024) {
            inputFoto.value = '';
            preview.src = fotoAwal;
            pesanFoto.textContent = 'Ukuran foto maksimal 2 MB.';
            pesanFoto.hidden = false;
            return;
        }
        preview.src = URL.createObjectURL(file);
    });
}