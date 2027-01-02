# Sistem Desain Client Bargainify (`DESIGN.md`)

Dokumen ini mendokumentasikan sistem desain halaman **client** Bargainify berdasarkan stylesheet aktif di `public/css/` (`app.css`, `home.css`, `profile.css`, `auth.css`, `product.css`) dan view Blade non-admin di `resources/views/`. Gunakan dokumen ini sebagai acuan styling untuk setiap halaman client baru atau revisi ke depannya.

> **Catatan Isolasi**: Halaman Admin (`/admin`) menggunakan template Windmill Dashboard (`public/admin-assets/`). Jangan campurkan class atau stylesheet Windmill ke halaman client.

---

## 1. Palet Warna

### Warna Utama (`:root` di `public/css/app.css`)
| Token | Hex | Kegunaan |
| :--- | :--- | :--- |
| `--purple` | `#4c2a85` | Warna primary (tombol solid, tombol `Cari`, aksi utama) |
| `--purple2` | `#6842a6` | Aksen ungu sekunder (hover/variasi) |
| `--purple-hover` *(inline)* | `#392064` | Hover tombol primary |
| `--ink` | `#24213a` | Teks utama gelap |
| `--muted` | `#85839a` | Teks sekunder, label kecil, metadata |
| `--bg` | `#f7f6fa` | Background halaman (soft lavender / abu-abu sangat muda) |
| `--white` | `#ffffff` | Surface kartu, topbar, input, modal |
| `--line` | `#eceaf2` | Border halus kartu, topbar, divider |
| `--dark` | `#24213a` / `#28253a` | Sidebar kanan vertikal gelap |
| `--green` | `#16845d` | Status sukses / aktif |
| `--red` | `#c43d4d` / `#c83d4e` | Error, aksi bahaya / hapus |

### Warna Sekunder, Surface & Aksen
- **Brand Span**: `#7650b0` (kata aksen pada logo `Bargainify`), base logo `#29213c`
- **Eyebrow Label**: `#9679bd`
- **Link & Text Button**: `#7454a3` / `#6e4b9e`
- **Pill / Avatar Soft Lavender**: background `#eee7f8` / `#eee8f7`, teks `#634296` / `#68449a`
- **Subtle Field Surface**: `#faf9fc` (background input pencarian & blok detail profil)
- **Placeholder Foto Produk**: `linear-gradient(135deg, #efedf4, #e6e1ed)`, teks `#9992a8`
- **Alert Sukses**: background `#e9f7f0`, teks `#16714f`
- **Alert Error**: background `#fff0f0`, teks `#a83242`
- **Sidebar Ikon**: default `#e5e0ef`, hover `#c8a8ff`, teks vertikal `#c4bdcf`

### Warna Badge Status Produk (`Produk Saya` / `sts_prod`)
| Status | Background | Teks |
| :--- | :--- | :--- |
| `draft` | `#fff4e5` | `#9a5b00` |
| `active` | `#e9f7f0` | `#16714f` |
| `rejected` | `#fff0f0` | `#a83242` |
| `sold` | `#3a3548` | `#ffffff` |

---

## 2. Tipografi

### Font Family
- **Body / UI**: `'DM Sans', sans-serif` (default `14px`)
- **Display / Judul / Harga / Brand**: `'Plus Jakarta Sans', sans-serif`

Sumber Google Fonts diimpor di baris pertama `public/css/app.css`.

### Skala & Hierarchy
| Elemen | Font | Ukuran | Weight | Tracking / Line-height |
| :--- | :--- | :--- | :--- | :--- |
| Brand (`.brand`) | `Plus Jakarta Sans` | `22px` (mobile `18–19px`) | `800` | `-1px` |
| Judul Halaman (`h1`) | `Plus Jakarta Sans` | `30px` (mobile `25px`) | `800` | `-0.9px` |
| Judul Kartu / Modal (`h2`) | `Plus Jakarta Sans` | `22px` | `800` | normal |
| Harga Besar (`.price-large`) | `Plus Jakarta Sans` | `27px` | `800` | normal |
| Harga Kartu (`.product-info strong`) | `Plus Jakarta Sans` | `15px` (mobile `13px`) | `800` | warna `#302344` |
| Eyebrow (`.eyebrow`) | `DM Sans` | `10px` | `800` | `1.5px`, uppercase, `#9679bd` |
| Label Form (`label`) | `DM Sans` | `12px` | `700` | `#4e4960` |
| Nama Produk Kartu | `DM Sans` | `12px` | `700` | `line-height: 1.4`, `min-height: 34px` |
| Metadata / Caption (`small`) | `DM Sans` | `10px–11px` | `400–600` | `#85839a` |

---

## 3. Komponen UI Utama

### a. Topbar (`.topbar`)
- Sticky top, tinggi `76px`, background `#fff`, border-bawah `1px solid var(--line)`, padding horizontal `36px`, gap `28px`.
- Isi: logo `Bargainify` (`.brand`), link home, search bar (`.search-form`: input `#faf9fc` radius `10px 0 0 10px` + tombol `Cari` solid `--purple` radius `0 10px 10px 0`), ikon notifikasi dengan dot indikator `#7951bd`, dan avatar profil (`38px` lingkaran).

### b. Sidebar Kanan Vertikal Gelap (`.sidebar`)
- Lebar `66px`, background `#28253a`, sticky top `76px`, tinggi `calc(100vh - 76px)`, padding `28px 8px`, gap `25px`.
- Navigasi ikon utama: Beranda, Notifikasi, Profil, spacer fleksibel, dan Logout di bagian bawah.
- **Tidak lagi** memuat toggle/indikator switching peran `BUYER`/`SELLER`.

### c. Tombol (Buttons)
- Tinggi minimum `44px`, padding `0 20px`, border radius `10px`, `font-weight: 700`.
- `.primary-btn`: background `var(--purple)`, teks `#fff`, hover `#392064`.
- `.outline-btn`: border `1px solid #d9d4e3`, background `#fff`, teks `#55456d`.
- `.danger-btn`: background `#c83d4e`, teks `#fff`.
- `.text-btn`: transparan tanpa border, teks `#6e4b9e`.
- Varian ringkas (kartu aksi kecil): padding lebih kecil (`min-height: 36px`), tetap mempertahankan radius `8–10px`.

### d. Kartu Profil & Biodata (`.profile-card`)
- Background `#fff`, border `1px solid #eeeaf3`, radius `18px`, padding `30px`, teks rata tengah.
- Foto profil / inisial `.profile-photo`: lingkaran `94px`.
- Blok detail `.profile-details`: `max-width: 470px`, grid gap `15px`, tiap item background `#faf9fc`, radius `10px`, padding `12px 14px`.

### e. Kartu Produk Grid (`.product-grid` & `.product-card`)
- Desktop: `repeat(6, minmax(0, 1fr))`, gap `18px`.
- Kartu: background `#fff`, border `1px solid #eeebf3`, radius `15px`, hover naik `translateY(-3px)` dengan shadow `0 12px 28px #30234412`.
- Foto `.product-photo`: tinggi `155px`, placeholder gradasi lavender lembut.
- Badge sold `.sold-label`: posisi kanan atas, background `#3a3548`, teks `#fff`, radius `5px`, `10px`.

### f. Pill / Badge & Empty State
- `.role-chip` / badge umum: radius `30px`, background `#eee8f7`, teks `#68449a`, `11px`, `font-weight: 700`, padding `8px 13px`.
- `.empty-state`: background `#fff`, border `1px dashed #d9d3e4`, radius `14px`, padding `28px`, teks `--muted` rata tengah.

### g. Form Panel & Modal
- `.form-panel`: background `#fff`, border `1px solid var(--line)`, radius `18px`, padding `30px`, shadow `0 10px 35px #28213a08`.
- `.modal-card`: background `#fff`, radius `18px`, padding `28px`, lebar `min(560px, 100%)`.

---

## 4. Layout, Spacing, Border Radius & Responsivitas

### Spacing & Radius
- Padding konten utama (`.main-content`): `36px 34px 60px` (tablet/mobile: `25px 18px 90px` / `20px 14px 82px`).
- Lebar halaman sempit (`.narrow-page`): `max-width: 780px`, `margin: 0 auto`.
- Border radius standar: input `9px`, tombol `10px`, kartu produk `15px`, panel/profil/modal `18px`, kartu auth `22px`, pill `30px`, avatar `50%`.

### Breakpoints
- **`<= 900px`**: `.product-grid` menjadi 3 kolom.
- **`<= 800px`**: `.topbar` fleksibel (`flex-wrap`), `.search-form` turun ke baris baru penuh; `.sidebar` berubah menjadi bottom navigation bar horizontal tetap (`height: 58px`).
- **`<= 650px`**: `.product-grid` menjadi 2 kolom, gap `12px`, tinggi foto `135px`.
- **`<= 480px`**: `.profile-actions` menumpuk vertikal penuh, padding kartu diperkecil.
- **`<= 360px`**: `.product-grid` menjadi 1 kolom.
