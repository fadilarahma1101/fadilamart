# Arsitektur Cloud, ERD, dan Panduan Demo FadilaMart Inventory

Dokumen ini melengkapi kebutuhan pengumpulan dan demonstrasi pada **Bagian 3, 13, 14, dan 15 PRD FadilaMart**.

---

## 1. Diagram Arsitektur Cloud (Azure + Docker + Laravel)

```mermaid
flowchart LR
    User["Pengguna (Browser / Ponsel - HTTPS)"] --> App["Azure App Service for Containers (app-fadilamart / Nginx + PHP 8.3 Laravel)"]
    ACR["Azure Container Registry (acrfadilamart)"] --> App
    App --> PSQL["Azure Database for PostgreSQL (psql-fadilamart)"]
    App --> Blob["Azure Blob Storage (stfadilamart / product-photos)"]
    KV["Azure Key Vault (kv-fadilamart)"] -. "App Settings & Secret" .-> App
    App --> Monitor["Azure Monitor & Application Insights (appi-fadilamart)"]
```

---

## 2. Diagram Entity-Relationship (ERD)

```mermaid
erDiagram
    USERS ||--o{ STOCK_TRANSACTIONS : "mencatat"
    CATEGORIES ||--o{ PRODUCTS : "mengelompokkan"
    PRODUCTS ||--o{ STOCK_TRANSACTIONS : "memiliki"

    USERS {
        bigint id PK
        string nama
        string email UK
        string password
        string role
        boolean aktif
        timestamp created_at
    }

    CATEGORIES {
        bigint id PK
        string nama_kategori UK
    }

    PRODUCTS {
        bigint id PK
        string kode_sku UK
        string nama
        bigint category_id FK
        decimal harga
        string satuan
        int stok
        int stok_minimum
        string foto_url
        timestamp created_at
        timestamp updated_at
    }

    STOCK_TRANSACTIONS {
        bigint id PK
        bigint product_id FK
        bigint user_id FK
        string tipe
        int jumlah
        text catatan
        timestamp waktu
    }
```

---

## 3. Pemetaan 6 Komponen Wajib Cloud Computing

| No | Komponen Wajib | Implementasi di Proyek | Bukti Demo |
| --- | --- | --- | --- |
| 1 | Cloud Architecture | Laravel container di `app-fadilamart` -> `psql-fadilamart` & `stfadilamart`, secret di `kv-fadilamart`, log di `appi-fadilamart` | Diagram arsitektur di atas & Azure Portal |
| 2 | Cloud Security | Bcrypt (`BCRYPT_ROUNDS=12`), middleware `role:admin` & `active`, HTTPS (`trustProxies`), Key Vault secret, validasi input | Login invalid ditolak, Staf ditolak hapus/user/laporan (`403`) |
| 3 | Cloud Storage | Data relasional di PostgreSQL/MySQL; foto barang di Azure Blob (`ProductPhotoStorage.php`) | Upload foto barang tampil di UI & data tetap ada setelah restart container |
| 4 | Virtualization | `Dockerfile` (PHP 8.3-FPM + Nginx) & `docker-compose.yml` dijalankan di Azure App Service for Containers | Tunjukkan `Dockerfile`, image di ACR, container berjalan di Azure |
| 5 | Azure Subscription | Satu subscription (Azure for Students) memakai script `deploy/azure-provision.ps1` | Azure Portal menampilkan subscription & seluruh layanan aktif |
| 6 | Resource Management | Resource Group `rg-fadilamart-prod`, tag `project=fadilamart`, `owner=fadila`, `env=prod`, Azure Monitor & Budget Alert | Demo Resource Group, tag, grafik CPU/memori/request, stop/start |

---

## 4. Urutan Demo Presentasi (Bagian 13 PRD)

1. **Akses URL Publik & Login Valid/Invalid**:
   - Buka URL publik aplikasi (`https://app-fadilamart.azurewebsites.net`) dari laptop dan ponsel.
   - Uji password salah (ditolak), lalu login sebagai **Staf** (`staf@fadilamart.test` / `Staf123!`).
2. **Pembatasan Hak Akses Staf (RBAC)**:
   - Tunjukkan menu Staf tidak menampilkan `Kategori`, `Laporan`, dan `Pengguna`.
   - Akses langsung `/users` atau `/reports/category-summary` -> tampil **403 Akses Ditolak**.
3. **Transaksi Stok & Validasi Stok Tidak Cukup**:
   - Catat **Barang Keluar** melebihi stok -> sistem menolak dengan pesan kesalahan.
   - Catat **Barang Keluar** hingga stok mencapai `<= stok_minimum`.
4. **Demo Konsep Tambahan — Data Streaming (SSE)**:
   - Buka **Dashboard** sebagai Admin di perangkat/jendela A, lalu catat barang keluar dari jendela B (Staf).
   - Tunjukkan dashboard jendela A otomatis memperbarui total stok, daftar transaksi terbaru, dan memunculkan **Peringatan Stok Menipis** tanpa refresh manual.
5. **Admin: Upload Foto ke Azure Blob Storage & Laporan MapReduce**:
   - Login sebagai **Admin** (`admin@fadilamart.test` / `Admin123!`), unggah foto salah satu barang, lalu buka detail barang untuk menunjukkan URL gambar dari Azure Blob Storage.
   - Buka menu **Laporan** untuk mendemokan agregasi barang masuk/keluar per kategori (**MapReduce**) dan unduh ekspor **CSV**.
6. **Persistensi Data & Azure Portal**:
   - Restart `app-fadilamart` dari Azure Portal, buka kembali aplikasi untuk membuktikan 50 barang, foto, dan transaksi tetap utuh.
   - Tunjukkan Resource Group `rg-fadilamart-prod`, tag resource, Azure Key Vault, grafik Azure Monitor, dan pengaturan Budget Alert.
