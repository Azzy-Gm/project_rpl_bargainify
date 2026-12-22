document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('editModal');
    if (!modal) return;
    const open = () => { modal.hidden = false; document.body.style.overflow = 'hidden'; };
    const close = () => { modal.hidden = true; document.body.style.overflow = ''; };
    document.querySelector('[data-open-modal]')?.addEventListener('click', open);
    modal.querySelector('[data-close-modal]')?.addEventListener('click', close);
    modal.addEventListener('click', (event) => { if (event.target === modal) close(); });

    const deleteButton = modal.querySelector('[data-show-delete]');
    const deleteForm = modal.querySelector('[data-delete-confirm]');
    deleteButton?.addEventListener('click', () => {
        deleteForm.hidden = false;
        deleteButton.hidden = true;
        deleteForm.querySelector('input')?.focus();
    });

    modal.querySelector('[data-cancel-delete]')?.addEventListener('click', () => {
        deleteForm.reset();
        deleteForm.hidden = true;
        deleteButton.hidden = false;
    });
    if (!modal.hidden) open(); // terbuka lagi bila password konfirmasi salah

    const photoInput = modal.querySelector('[data-photo-input]');
    const preview = modal.querySelector('[data-photo-preview]');
    photoInput?.addEventListener('change', () => {
        const file = photoInput.files?.[0];
        if (!file) return;
        preview.src = URL.createObjectURL(file);
        preview.hidden = false;
    });
});
