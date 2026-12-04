# TERAPOS database schema

This reference was checked against a separate SQLite database migrated from the
current migration set. It describes the post-cleanup schema; legacy migrations
remain in the repository as migration history.

## Business tables

### `users`

Application accounts and roles (`owner` and `co_owner`).

| Column | SQLite type | Constraint / meaning |
|---|---|---|
| `id` | INTEGER | Primary key |
| `name` | varchar | Required |
| `email` | varchar | Required, unique |
| `email_verified_at` | datetime | Nullable |
| `password` | varchar | Required password hash |
| `remember_token` | varchar | Nullable |
| `created_at`, `updated_at` | datetime | Nullable timestamps |
| `role` | varchar | Required; defaults to `co_owner` |
| `aktif` | tinyint(1) | Required; defaults to `1` |

### `categories`

Product category master data.

| Column | SQLite type | Constraint / meaning |
|---|---|---|
| `id` | INTEGER | Primary key |
| `nama_kategori` | varchar | Required, unique |
| `created_at`, `updated_at` | datetime | Nullable timestamps |

### `products`

Product master, current stock, price, category, and active state. Inactive
products remain in this table.

| Column | SQLite type | Constraint / meaning |
|---|---|---|
| `id` | INTEGER | Primary key |
| `kode_produk` | varchar | Required, unique |
| `nama_produk` | varchar | Required |
| `merk` | varchar | Nullable |
| `stok` | INTEGER | Required; defaults to `0` |
| `stok_minimum` | INTEGER | Required; defaults to `5` |
| `harga_beli`, `harga_jual` | numeric | Required |
| `deskripsi` | TEXT | Nullable |
| `created_at`, `updated_at` | datetime | Nullable timestamps |
| `category_id` | INTEGER | Nullable; references `categories.id`, `ON DELETE SET NULL` |
| `satuan` | varchar | Required; defaults to `pcs` |
| `aktif` | tinyint(1) | Required; defaults to `1` |

### `penjualans`

Sales header, payment, business date, and discount snapshot.

| Column | SQLite type | Constraint / meaning |
|---|---|---|
| `id` | INTEGER | Primary key |
| `nomor_penjualan` | varchar | Required, unique |
| `request_token` | varchar | Nullable, unique idempotency token |
| `user_id` | INTEGER | Required; references `users.id`, `ON DELETE CASCADE` |
| `total` | numeric | Required |
| `tanggal` | date | Required business date |
| `bayar`, `kembalian` | numeric | Required; default `0` |
| `diskon_persen`, `diskon_nominal` | numeric | Required; default `0` |
| `diskon_aktif` | tinyint(1) | Nullable |
| `diskon_minimum_pembelian` | INTEGER | Nullable |
| `diskon_operator` | varchar | Nullable |
| `status` | varchar | Required; defaults to `completed` |
| `created_at`, `updated_at` | datetime | Nullable timestamps |

### `detail_penjualans`

Products and quantities sold on each sales transaction. `discount_share` stores
the allocated discount for each line.

| Column | SQLite type | Constraint / meaning |
|---|---|---|
| `id` | INTEGER | Primary key |
| `penjualan_id` | INTEGER | Required; references `penjualans.id`, `ON DELETE CASCADE` |
| `product_id` | INTEGER | Required; references `products.id`, `ON DELETE CASCADE` |
| `qty` | INTEGER | Required |
| `harga`, `subtotal` | numeric | Required |
| `discount_share` | numeric | Required; defaults to `0` |
| `created_at`, `updated_at` | datetime | Nullable timestamps |

### `penerimaan_barangs`

Goods-receipt header. This is the active receiving workflow, not the removed
legacy purchase-invoice module.

| Column | SQLite type | Constraint / meaning |
|---|---|---|
| `id` | INTEGER | Primary key |
| `nomor_penerimaan` | varchar | Required, unique |
| `user_id` | INTEGER | Required; references `users.id`, `ON DELETE RESTRICT` |
| `tanggal` | date | Required |
| `keterangan` | TEXT | Nullable |
| `created_at`, `updated_at` | datetime | Nullable timestamps |

### `detail_penerimaan_barangs`

Product quantities and stock snapshots for a goods receipt.

| Column | SQLite type | Constraint / meaning |
|---|---|---|
| `id` | INTEGER | Primary key |
| `penerimaan_barang_id` | INTEGER | Required; references `penerimaan_barangs.id`, `ON DELETE CASCADE` |
| `product_id` | INTEGER | Required; references `products.id`, `ON DELETE RESTRICT` |
| `qty` | INTEGER | Required |
| `harga_beli` | numeric | Nullable purchase cost snapshot |
| `stok_sebelum`, `stok_sesudah` | INTEGER | Nullable stock snapshots |
| `created_at`, `updated_at` | datetime | Nullable timestamps |

### `stock_movements`

Stock movement ledger for sales and goods receipts. The table is retained for
movement history; TERAPOS has no stock-adjustment workflow.

| Column | SQLite type | Constraint / meaning |
|---|---|---|
| `id` | INTEGER | Primary key |
| `product_id` | INTEGER | Required; references `products.id`, `ON DELETE CASCADE` |
| `jenis` | varchar | Required movement type |
| `qty` | INTEGER | Required |
| `keterangan` | varchar | Nullable |
| `created_at`, `updated_at` | datetime | Nullable timestamps; movement time is stored in `created_at` |
| `stock_before`, `stock_after` | INTEGER | Nullable stock snapshots |
| `user_id` | INTEGER | Nullable; references `users.id`, `ON DELETE SET NULL` |
| `reference_number` | varchar | Nullable transaction reference |

### `product_price_histories`

Price-change history for products, including optional actor and polymorphic
source reference.

| Column | SQLite type | Constraint / meaning |
|---|---|---|
| `id` | INTEGER | Primary key |
| `product_id` | INTEGER | Required; references `products.id`, `ON DELETE RESTRICT` |
| `jenis_harga` | varchar | Required price kind |
| `harga_lama`, `harga_baru` | numeric | Required |
| `reference_type` | varchar | Nullable polymorphic source type; no database FK |
| `reference_id` | INTEGER | Nullable polymorphic source id; no database FK |
| `user_id` | INTEGER | Nullable; references `users.id`, `ON DELETE SET NULL` |
| `keterangan` | TEXT | Nullable |
| `created_at`, `updated_at` | datetime | Nullable timestamps |

### `discount_settings`

Current automatic discount configuration and the user who last changed it.

| Column | SQLite type | Constraint / meaning |
|---|---|---|
| `id` | INTEGER | Primary key; application uses row `1` |
| `is_active` | tinyint(1) | Required; defaults to `1` |
| `minimum_purchase` | INTEGER | Required; defaults to `300000` |
| `percentage` | numeric | Required; defaults to `5` |
| `condition_operator` | varchar | Required; defaults to `gt` |
| `updated_by` | INTEGER | Nullable; references `users.id`, `ON DELETE SET NULL` |
| `created_at`, `updated_at` | datetime | Nullable timestamps |

## Business relationships and cardinality

| Parent | Child | Cardinality |
|---|---|---|
| `categories` | `products` | One category to zero or many products; each product has zero or one category |
| `users` | `penjualans` | One user to zero or many sales; each sale has one user |
| `penjualans` | `detail_penjualans` | One sale to zero or many detail rows; each detail belongs to one sale |
| `products` | `detail_penjualans` | One product to zero or many sales detail rows |
| `users` | `penerimaan_barangs` | One user to zero or many receipts; each receipt has one user |
| `penerimaan_barangs` | `detail_penerimaan_barangs` | One receipt to zero or many detail rows |
| `products` | `detail_penerimaan_barangs` | One product to zero or many receipt detail rows |
| `products` | `stock_movements` | One product to zero or many movements |
| `users` | `stock_movements` | One user to zero or many movements; movement user is optional |
| `products` | `product_price_histories` | One product to zero or many price-history rows |
| `users` | `product_price_histories` | One user to zero or many history rows; history user is optional |
| `users` | `discount_settings` | One user to zero or one current setting row; `updated_by` is optional |

## Legacy entities

The post-cleanup schema has no supplier, customer, old purchase-invoice,
automatic cross-subsidy, sales-return, or barcode entities/columns. Historical
migrations that originally created these structures are retained unchanged;
the guarded cleanup is a new migration and refuses to drop non-empty or
referenced legacy data. The goods-receipt tables above remain active.

## Laravel framework tables

These are technical persistence tables, not TERAPOS business entities. They
remain separate from the business schema above.

| Table | Primary key | Columns |
|---|---|---|
| `cache` | `key` | `value`, `expiration` |
| `cache_locks` | `key` | `owner`, `expiration` |
| `failed_jobs` | `id` | `uuid`, `connection`, `queue`, `payload`, `exception`, `failed_at` |
| `job_batches` | `id` | `name`, `total_jobs`, `pending_jobs`, `failed_jobs`, `failed_job_ids`, `options`, `cancelled_at`, `created_at`, `finished_at` |
| `jobs` | `id` | `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at` |
| `migrations` | `id` | `migration`, `batch` |
| `password_reset_tokens` | `email` | `token`, `created_at` |
| `personal_access_tokens` | `id` | `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at` |
| `sessions` | `id` | `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity` |

Framework tables are created by Laravel migrations. Morph/session identifiers
are not declared as database foreign keys in the inspected SQLite schema.
