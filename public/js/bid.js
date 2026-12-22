document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-bid-form]');
    if (!form) return;
    const input = form.querySelector('[data-rupiah-input]');
    const submit = form.querySelector('[data-bid-submit]');
    const hint = form.querySelector('[data-bid-hint]');
    const min = Number(form.dataset.min);
    const max = Number(form.dataset.max);
    const digits = (value) => Number(String(value || '').replace(/\D/g, '') || 0);
    const format = (value) => value ? new Intl.NumberFormat('id-ID').format(value) : '';

    function validate() {
        const value = digits(input.value);
        input.value = format(value);
        const valid = value >= min && value <= max;
        submit.disabled = !valid;
        hint.classList.toggle('error', value > 0 && !valid);
        hint.textContent = value === 0
            ? 'Masukkan harga di dalam rentang seller.'
            : (valid ? 'Harga sesuai rentang. Anda dapat memasang penawaran.' : `Harga harus antara Rp ${format(min)} dan Rp ${format(max)}.`);
    }

    input.addEventListener('input', validate);
    validate();
});
