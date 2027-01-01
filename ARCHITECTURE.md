# Arsitektur Sistem Bargainify

Dokumen ini merupakan ringkasan arsitektur dari `docs/perancangan.pdf` yang telah diselaraskan dengan skema pada `database/migrations/`.

---

## 1. Daftar Aktor & Role

Berdasarkan tabel `users.role` (`enum('user', 'admin')`):

1. **Admin (`role = 'admin'`)**
   - Login ke panel administrasi.
   - Moderasi produk berstatus `draft` (`approve` → `active`, `reject` → `rejected`).
   - Manajemen seluruh akun pengguna (melihat daftar/detail, menghapus akun).
   - Manajemen & pemantauan seluruh transaksi pengguna.
   - Peninjauan dan penyelesaian laporan sengketa (`open` → `in_review` → `resolved` / `rejected`), termasuk keputusan refund/pencairan dana pada transaksi terkait.

2. **User (`role = 'user'`)**
   Memiliki dua sub-role dinamis yang relatif terhadap produk/transaksi:
   - **Buyer (Pembeli)**:
     - Browsing & pencarian produk `active` serta profil pengguna lain.
     - Mengajukan, mengubah nominal, atau membatalkan penawaran (`bids`).
     - Melakukan pembayaran Virtual Account (`transactions`).
     - Menjadwalkan pengiriman Same Day (`shipments`), mengunggah bukti terima (`bfoto_buy`), dan menyelesaikan pesanan.
     - Mengajukan laporan sengketa (`reports`).
   - **Seller (Penjual)**:
     - Mengunggah, mengubah, dan menghapus produk (`product` + `product_images`).
     - Menerima (`accepted`) atau menolak (`rejected`) penawaran dari buyer.
     - Menyetujui (`scheduled`) atau menolak (`rejected`) jadwal pengiriman Same Day dari buyer, serta menyerahkan barang ke kurir.
     - Mengajukan laporan sengketa (`reports`).

---

## 2. Skema 8 Tabel Utama (PK, FK, & Enum Status)

Seluruh 8 tabel inti berikut sesuai dengan migrasi `0001_01_01_000000` (`users`) dan `2027_01_01_155912` s.d. `2027_01_01_155918`:

| No | Tabel | Primary Key (PK) | Foreign Key (FK) | Enum / Status & Nilai |
| :-: | :--- | :--- | :--- | :--- |
| 1 | `users` | `user_id` | — | `role`: `user`, `admin` (default: `user`) |
| 2 | `product` | `prod_id` | `seller_id` → `users.user_id` | `sts_prod`: `draft`, `active`, `rejected`, `sold` (default: `draft`) |
| 3 | `product_images` | `img_id` | `prod_id` → `product.prod_id` | — (`urutan` integer, default: `1`) |
| 4 | `bids` | `bid_id` | `prod_id` → `product.prod_id`<br>`buyer_id` → `users.user_id` | `sts_bid`: `pending`, `accepted`, `rejected`, `cancelled` (default: `pending`) |
| 5 | `transactions` | `trans_id` | `bid_id` → `bids.bid_id` (unique)<br>`buyer_id` → `users.user_id`<br>`seller_id` → `users.user_id` | `sts_trans`: `unpaid`, `paid`, `completed`, `cancelled`, `refunded` (default: `unpaid`) |
| 6 | `shipments` | `spt_id` | `trans_id` → `transactions.trans_id` (unique) | `sts_kirim`: `pending_approval`, `scheduled`, `in_transit`, `delivered`, `rejected` (default: `pending_approval`) |
| 7 | `reports` | `rep_id` | `trans_id` → `transactions.trans_id`<br>`pel_id` → `users.user_id`<br>`adm_id` → `users.user_id` (nullable) | `sts_laporan`: `open`, `in_review`, `resolved`, `rejected` (default: `open`) |
| 8 | `notifications` | `ntf_id` | `user_id` → `users.user_id`<br>`trans_id` → `transactions.trans_id` (nullable) | `tipe_ntf`: `bid`, `payment`, `shipment`, `report`, `system` |

### Ringkasan Kolom Penting Tiap Tabel
- **`users`**: `user_id`, `nama`, `email` (unique), `password`, `telp`, `alamat`, `fto_profile` (nullable), `role`, `created_at`.
- **`product`**: `prod_id`, `seller_id`, `nama`, `deskripsi`, `harga` (decimal 12,2), `kondisi`, `kategori`, `opsi_nego` (boolean, default `true`), `sts_prod`, `created_at`.
- **`product_images`**: `img_id`, `prod_id`, `url_foto`, `urutan`, `created_at`.
- **`bids`**: `bid_id`, `prod_id`, `buyer_id`, `nominal` (decimal 12,2), `sts_bid`, `created_at`.
- **`transactions`**: `trans_id`, `bid_id`, `buyer_id`, `seller_id`, `no_va` (nullable), `total_byr` (decimal 12,2), `batas_byr`, `sts_trans`, `wkt_trans` (nullable), `created_at`.
- **`shipments`**: `spt_id`, `trans_id`, `ekspedisi`, `alm_tujuan`, `jadwal_kirim` (datetime), `sts_kirim`, `bfoto_buy` (nullable), `batas_waktu` (nullable), `created_at`.
- **`reports`**: `rep_id`, `trans_id`, `pel_id`, `adm_id` (nullable), `kategori`, `kronologi`, `bfoto_laporan` (nullable), `sts_laporan`, `kep_admin` (nullable), `created_at`.
- **`notifications`**: `ntf_id`, `user_id`, `trans_id` (nullable), `tipe_ntf`, `judul`, `pesan`, `is_read` (boolean, default `false`), `created_at`.

---

## 3. Diagram Relasi Tabel (ERD)

```mermaid
erDiagram
    users ||--o{ product : "seller_id"
    users ||--o{ bids : "buyer_id"
    users ||--o{ transactions : "buyer_id / seller_id"
    users ||--o{ reports : "pel_id / adm_id"
    users ||--o{ notifications : "user_id"

    product ||--o{ product_images : "prod_id"
    product ||--o{ bids : "prod_id"

    bids ||--o| transactions : "bid_id"

    transactions ||--o| shipments : "trans_id"
    transactions ||--o{ reports : "trans_id"
    transactions ||--o{ notifications : "trans_id"
```

---

## 4. Alur Bisnis Utama

1. **Moderasi Produk**: Seller mengunggah produk (`sts_prod = 'draft'`) beserta foto (`product_images`). Admin meninjau daftar draft produk lalu menyetujui (`active`) agar tampil di katalog, atau menolak (`rejected`).
2. **Bidding / Negosiasi**: Buyer mengajukan penawaran harga pada produk `active` (`bids.sts_bid = 'pending'`). Buyer dapat mengubah nominal atau membatalkan (`cancelled`). Seller memilih satu penawaran untuk disetujui (`accepted`), menandai produk menjadi `sold`, menolak penawaran lain (`rejected`), dan sistem otomatis membuat transaksi (`transactions.sts_trans = 'unpaid'`) beserta `no_va` dan `batas_byr`.
3. **Pembayaran**: Buyer membayar ke Virtual Account sebelum `batas_byr`. Jika valid, `sts_trans` berubah menjadi `paid`. Jika melewati `batas_byr` atau dibatalkan buyer, `sts_trans` menjadi `cancelled`.
4. **Pengiriman Same Day & Penyelesaian Pesanan**: Buyer menjadwalkan pengiriman Same Day (min H+1, `shipments.sts_kirim = 'pending_approval'`). Seller dapat menolak (`rejected`, buyer menjadwalkan ulang) atau menyetujui (`scheduled`). Setelah diserahkan ke kurir (`in_transit`) dan tiba (`delivered`), buyer mengunggah `bfoto_buy` dan mengonfirmasi pesanan selesai sehingga `transactions.sts_trans = 'completed'`.
5. **Laporan Sengketa & Resolusi Admin**: Buyer/Seller dapat melaporkan transaksi bermasalah (`reports.sts_laporan = 'open'`). Saat admin membuka detail laporan, status berubah menjadi `in_review` (`adm_id` terisi). Admin mengisi `kep_admin` dan memutuskan `resolved` atau `rejected` (serta memperbarui `sts_trans`, misalnya ke `refunded` atau `completed` jika diperlukan).

---

## 5. State Machine Diagram Status

### a. Product (`product.sts_prod`)
```mermaid
stateDiagram-v2
    [*] --> draft : createDraft() [Seller unggah produk]
    draft --> draft : updateDraft() [Seller edit produk]
    draft --> active : approveDraft() [Admin setuju]
    draft --> rejected : approveDraft() [Admin tolak]
    active --> sold : markAsSold() [Bid diterima / Deal]
    active --> [*]
    sold --> [*]
    rejected --> [*] : deleteProduct() [belum ada transaksi]
```

### b. Bid (`bids.sts_bid`)
```mermaid
stateDiagram-v2
    [*] --> pending : placeBid() [nominal valid]
    pending --> pending : updateNominal() [Buyer ubah nominal]
    pending --> cancelled : cancelBid() [Buyer batal]
    pending --> accepted : acceptBid() [Seller setuju / Deal]
    pending --> rejected : rejectBid() [Seller pilih tawaran lain]
    cancelled --> [*]
    accepted --> [*]
    rejected --> [*]
```

### c. Transaction (`transactions.sts_trans`)
```mermaid
stateDiagram-v2
    [*] --> unpaid : createTransaction() [Bid diterima / generateVA]
    unpaid --> cancelled : cancelTransaction() [Buyer batal]
    unpaid --> cancelled : timeout() [melewati batas_byr]
    unpaid --> paid : verifyPayment() [dana valid masuk VA]
    unpaid --> refunded : refundPayment() [gagal & dana > Rp 0]
    paid --> completed : completeOrder() [konfirmasi terima]
    paid --> refunded : resolveDispute() [keputusan refund Admin]
    cancelled --> [*]
    completed --> [*]
    refunded --> [*]
```

### d. Shipment (`shipments.sts_kirim`)
```mermaid
stateDiagram-v2
    [*] --> pending_approval : setSameDaySchedule() [jadwal min H+1]
    pending_approval --> scheduled : approveSchedule() [Seller setuju]
    pending_approval --> rejected : rejectSchedule() [Seller tolak]
    rejected --> pending_approval : setSameDaySchedule() [Buyer jadwalkan ulang]
    scheduled --> in_transit : handoverToCourier() [kurir Same Day]
    in_transit --> delivered : updateTracking() [tiba di tujuan]
    delivered --> [*] : saveReceiptPhoto() [bfoto_buy diunggah]
```

### e. Report (`reports.sts_laporan`)
```mermaid
stateDiagram-v2
    [*] --> open : submitReport() [laporan + bukti foto]
    open --> in_review : setInReview() [Admin buka detail]
    in_review --> resolved : resolveDispute() [terbukti / tindakan]
    in_review --> rejected : resolveDispute() [tidak terbukti / ditolak]
    resolved --> [*]
    rejected --> [*]
```

---

## 6. Catatan Kesesuaian dengan Migrasi & Model Saat Ini

1. **Migrasi 8 Tabel Inti (`0001_01_01_000000` & `2027_01_01_155912` s.d. `2027_01_01_155918`)**:
   - Seluruh tabel (`users` dengan PK `user_id` dan 7 tabel lainnya) sudah **100% selaras**.
2. **Penyesuaian Model yang Perlu Dilakukan Saat Tahap Backend**:
   - **Model `App\Models\User`**: Perlu diarahkan ke `$primaryKey = 'user_id'`, `const UPDATED_AT = null;`, serta `$fillable` disesuaikan ke `['nama', 'email', 'password', 'telp', 'alamat', 'fto_profile', 'role']`.
   - **Model Lainnya**: Di `app/Models/` baru terdapat `User.php`; model untuk `Product`, `ProductImage`, `Bid`, `Transaction`, `Shipment`, `Report`, dan `Notification` perlu dibuat sesuai skema.
