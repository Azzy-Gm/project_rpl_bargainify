document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-qris-img]').forEach((img) => {
        const wrapper = img.closest('.qris-image');
        img.addEventListener('load', () => wrapper.classList.add('loaded'));
        img.addEventListener('error', () => { img.hidden = true; });
        if (img.complete && img.naturalWidth > 0) wrapper.classList.add('loaded');
    });
});
