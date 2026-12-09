// Galeri foto, tombol Selengkapnya, tombol Beli
const fotoUtama = document.getElementById('foto-utama');
const thumbs = [...document.querySelectorAll('.thumb')];
let posisi = 0;

function tampilkan(i) {
    posisi = (i + thumbs.length) % thumbs.length;
    fotoUtama.src = thumbs[posisi].dataset.foto;
    thumbs.forEach((t, n) => t.classList.toggle('aktif', n === posisi));
}

thumbs.forEach((t, i) => t.addEventListener('click', () => tampilkan(i)));
document.querySelectorAll('[data-geser]').forEach((b) =>
    b.addEventListener('click', () => tampilkan(posisi + Number(b.dataset.geser))));

let awalX = null;
fotoUtama.addEventListener('touchstart', (e) => { awalX = e.touches[0].clientX; }, { passive: true });
fotoUtama.addEventListener('touchend', (e) => {
    const jarak = e.changedTouches[0].clientX - awalX;
    if (Math.abs(jarak) > 40) tampilkan(posisi + (jarak < 0 ? 1 : -1));
});
tampilkan(0);

const teks = document.getElementById('teks-deskripsi');
const lengkap = document.getElementById('tombol-selengkapnya');
lengkap.addEventListener('click', () => {
    const masihRingkas = teks.classList.toggle('ringkas');
    lengkap.textContent = masihRingkas ? 'Selengkapnya' : 'Sembunyikan';
});

document.getElementById('tombol-beli').addEventListener('click', () => {
    document.getElementById('pesan-beli').hidden = false;
});
