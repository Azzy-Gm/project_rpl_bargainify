document.addEventListener('DOMContentLoaded', () => {
    // Tutup modal dengan tombol silang atau klik area gelap.
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const value = button.getAttribute('data-copy') || '';
            try {
                await navigator.clipboard.writeText(value);
                const old = button.textContent;
                button.textContent = 'Tersalin';
                setTimeout(() => button.textContent = old, 1500);
            } catch (error) {
                window.prompt('Salin teks berikut:', value);
            }
        });
    });
});
