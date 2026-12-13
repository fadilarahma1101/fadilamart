# FadilaMart Inventory

Aplikasi web manajemen stok barang berbasis **Laravel 12** yang dirancang untuk berjalan dalam **Docker container** di **Microsoft Azure** (App Service for Containers, Azure Database for PostgreSQL, Azure Blob Storage, Azure Key Vault, dan Azure Monitor).

## Arsitektur Cloud

```text
Pengguna (HTTPS)
   └──> Azure App Service for Containers (app-fadilamart: Nginx + PHP 8.3 FPM + Laravel)
           ├──> Azure Database for PostgreSQL Flexible Server (psql-fadilamart)
           ├──> Azure Blob Storage (stfadilamart / container: product-photos)
           ├──> Azure Key Vault (kv-fadilamart -> App Settings)
           └──> Azure Monitor & Application Insights
```

Seluruh resource dikelompokkan dalam satu Resource Group `rg-fadilamart-prod` dengan tag:
`project=fadilamart`, `owner=fadila`, `env=prod`.

## Fitur Utama

- **Autentikasi & RBAC** (`Admin` dan `Staf`): Password ter-hash bcrypt, proteksi akun nonaktif, dan pembatasan akses per peran.
- **50 Barang Awal dalam 5 Kategori**: Seeder otomatis mengisi 5 kategori × 10 barang sesuai PRD.
- **CRUD Barang & Upload Foto**: Pencarian SKU/nama, filter kategori, filter stok menipis, serta upload foto ke **Azure Blob Storage** (`PHOTO_STORAGE_DRIVER=azure`) atau disk lokal (`PHOTO_STORAGE_DRIVER=local`).
- **Transaksi Barang Masuk & Keluar Atomik**: Pengecekan stok dengan row lock (`lockForUpdate`); barang keluar ditolak jika melebihi stok.
- **Data Streaming Real-Time (SSE)**: Dashboard menerima pembaruan stok dan peringatan stok menipis otomatis melalui `/dashboard/stream`.
- **Laporan Admin**: Ekspor stok ke CSV (`/reports/stock-export`) dan agregasi barang masuk/keluar per kategori dengan pola **MapReduce** (`/reports/category-summary`).

## Akun Default (Seeder)

| Peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@fadilamart.test` | `Admin123!` |
| Staf | `staf@fadilamart.test` | `Staf123!` |

## Menjalankan Secara Lokal (Laragon / PHP)

1. Salin `.env.example` ke `.env` dan sesuaikan koneksi database (`mysql` atau `pgsql`).
2. Jalankan perintah berikut:
   ```bash
   composer install
   php artisan key:generate
   php artisan storage:link
   php artisan migrate --seed
   php artisan serve
   ```
3. Jalankan pengujian:
   ```bash
   php artisan test
   ```

## Menjalankan dengan Docker Compose (PostgreSQL)

```bash
docker compose up -d --build
```

Aplikasi akan tersedia di `http://localhost:8080`, terhubung ke container PostgreSQL 16, dan otomatis menjalankan migrasi serta seeder 50 barang.

## Variabel Environment Produksi (Azure App Service + Key Vault)

Jangan commit secret ke Git. Simpan kredensial sensitif di **Azure Key Vault** (`kv-fadilamart`) dan referensikan melalui **App Settings** pada `app-fadilamart`:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_KEY=<key-dari-key-vault>`
- `APP_URL=https://app-fadilamart.azurewebsites.net`
- `SESSION_SECURE_COOKIE=true`
- `DB_CONNECTION=pgsql`
- `DB_HOST=psql-fadilamart.postgres.database.azure.com`
- `DB_PORT=5432`
- `DB_DATABASE=fadilamart`
- `DB_USERNAME=<user-dari-key-vault>`
- `DB_PASSWORD=<password-dari-key-vault>`
- `DB_SSLMODE=require`
- `PHOTO_STORAGE_DRIVER=azure`
- `AZURE_STORAGE_ACCOUNT=stfadilamart`
- `AZURE_STORAGE_CONTAINER=product-photos`
- `AZURE_STORAGE_KEY=<key-dari-key-vault>`
- `RUN_MIGRATIONS=true`
- `RUN_SEEDER=false` *(aktifkan `true` hanya pada deploy perdana, lalu ubah ke `false`)*
# fadilamart
