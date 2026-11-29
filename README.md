# KLEAN GLASS LAUNDRY MANAGEMENT SYSTEM
**Aplikasi Web Pengelolaan Bisnis Laundry Berbasis Laravel & MySQL**

---

## 1. IDENTITAS PROJECT

- **Nama Aplikasi**: Klean Glass Laundry
- **Jenis Aplikasi**: Web-Based Laundry Management System
- **Framework Backend**: Laravel (MVC Architecture)
- **Database**: MySQL 8.0
- **Frontend**: Blade Template Engine, HTML5, CSS3, Tailwind CSS, JavaScript, Lucide Icons
- **Target OS / Environment**: Laragon (Windows), Apache/Nginx, PHP 8.2+ (Teruji di PHP 8.5)

---

## 2. KREDENSIAL AKUN DEMO

Sistem telah dilengkapi dengan seeder akun demo untuk seluruh role pengguna:

| Role | Email Login | Password Default | Hak Akses Utama |
|---|---|---|---|
| **Admin** | `admin@kleanglass.test` | `password` | Akses Penuh: Kelola pengguna, master tarif/layanan, seluruh transaksi, laporan keuangan, operasional, & pelanggan |
| **Kasir** | `kasir@kleanglass.test` | `password` | POS (Point of Sale), transaksi kiloan/satuan, DP & pelunasan sisa tagihan, cetak struk |
| **Petugas Laundry** | `petugas@kleanglass.test` | `password` | Papan Kanban operasional (Update status: Masuk → Cuci → Jemur → Setrika → Siap Ambil → Diambil) |
| **Owner (Pemilik)** | `owner@kleanglass.test` | `password` | Read-Only Dashboard & Laporan: Pantau omzet kas masuk, piutang, performa layanan, & ekspor CSV |

*Catatan: Tersedia tombol jalan pintas 1-klik di halaman login untuk mengisi email dan password demo secara otomatis.*

---

## 3. PANDUAN INSTALASI & PENGGUNAAN DI LARAGON

### A. Persyaratan Sistem
- Laragon (dengan Apache & MySQL aktif)
- PHP 8.2 atau lebih baru (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `curl`, `zip` aktif)
- Composer 2.x

### B. Langkah Instalasi Cepat
1. **Ekstrak File ZIP**:
   Ekstrak `Klean_Glass_Laundry.zip` ke dalam folder root web Laragon:
   ```
   C:\laragon\www\Klean_Glass_Laundry
   ```
   atau
   ```
   C:\laragon\www\pemrograman web 2\Klean_Glass_Laundry
   ```

2. **Konfigurasi Database MySQL**:
   - Buka HeidiSQL / phpMyAdmin / terminal MySQL di Laragon.
   - Buat database baru bernama `klean_glass_laundry`:
     ```sql
     CREATE DATABASE klean_glass_laundry CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     ```

3. **Pengaturan Berkas `.env`**:
   Salin `.env.example` menjadi `.env` lalu sesuaikan konfigurasi database:
   ```ini
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=klean_glass_laundry
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   *(Sesuaikan password root MySQL Laragon Anda)*

4. **Install Dependensi & Generate Key** (jika belum ada vendor):
   ```bash
   composer install
   php artisan key:generate
   ```

5. **Jalankan Migrasi & Seeder Data Awal**:
   ```bash
   php artisan migrate:fresh --seed
   ```
   *Perintah ini akan membuat seluruh tabel, mengisi data awal kategori, tarif dasar, add-on, akun staf demo, dan sampel transaksi.*

6. **Menjalankan Aplikasi**:
   - Melalui Laragon Auto Virtual Host: `http://klean_glass_laundry.test`
   - Melalui folder Laragon: `http://localhost/Klean_Glass_Laundry/public`
   - Melalui artisan serve:
     ```bash
     php artisan serve
     ```
     Buka di browser: `http://localhost:8000`

---

## 4. STRUKTUR MODUL DAN FITUR UTAMA

### 1. Modul A — Dashboard Berdasarkan Role
- **Admin & Owner**: Total omzet riil kas masuk, total transaksi, pesanan dalam proses vs siap ambil, total piutang belum lunas, grafik tren omzet 7 hari terakhir, dan distribusi jenis layanan.
- **Kasir**: Transaksi hari ini, uang masuk hari ini, order belum lunas, order siap diambil, dan daftar transaksi terakhir.
- **Petugas**: Hitungan antrean per tahapan cucian dan tabel pesanan mendesak terurut estimasi selesai.

### 2. Modul B — Kasir (Point of Sale)
- **Pilihan Layanan Fleksibel**:
  - **Kiloan**: Berat (kg) × Tarif per kg.
  - **Satuan**: Σ (Jumlah barang × Harga satuan) untuk Baju, Celana, Jaket, Selimut, Sprei, Jas, Sepatu, dll.
  - **Campuran**: Kombinasi kiloan dan satuan dalam 1 invoice pesanan.
- **Kecepatan Layanan**:
  - Reguler (1.0x) — 48 Jam
  - Ekspres (1.5x) — 24 Jam
  - Kilat (2.0x) — 8 Jam
- **Add-on Layanan**:
  - Parfum Premium (+Rp 5.000)
  - Anti-Bakteri & Higienis (+Rp 7.000)
- **Metode Pembayaran**:
  - **Lunas**: Otomatis melunasi total tagihan.
  - **Uang Muka (DP)**: Input nominal DP, otomatis hitung sisa tagihan belum lunas.
- **Penerbitan Resi & Struk**:
  - Format kode unik `TRX-YYYYMMDD-XXXX`.
  - Format struk thermal (58mm/80mm) & standar yang siap dicetak langsung (`window.print()`).
  - Seluruh kalkulasi harga dilakukan di backend (`PricingService`) dan dibungkus Database Transaction (`DB::transaction`).

### 3. Modul C — Papan Operasional Kanban
- 6 Kolom Alur Pengerjaan:
  `Barang Masuk` → `Dicuci` → `Dijemur` → `Disetrika` → `Siap Ambil` → `Diambil`
- Validasi urutan status: Mencegah lompatan status yang tidak sah secara sewenang-wenang.
- Setiap perubahan status dicatat ke dalam tabel riwayat `laundry_status_histories` lengkap dengan waktu, user, dan catatan.

### 4. Modul D — Pelacakan Publik (Cek Status Laundry)
- Halaman publik tanpa login di `/cek-status`.
- Pencarian menggunakan nomor resi.
- Menampilkan rincian pesanan, informasi laundry, status pembayaran, sisa tagihan, dan visualisasi timeline interaktif langkah demi langkah.

### 5. Modul E — Manajemen Pelanggan
- Tambah, edit, hapus, dan cari pelanggan.
- Terhubung langsung dengan WhatsApp untuk notifikasi pengambilan cucian.
- Profil pelanggan menyajikan total pesanan, total pengeluaran, sisa piutang, dan riwayat seluruh transaksi.

### 6. Modul F — Manajemen Layanan & Tarif (Admin)
- Kelola harga kiloan, barang satuan, tarif add-on, dan multiplier kecepatan.
- **Integritas Snapshot Harga**: Perubahan harga hanya berlaku untuk transaksi baru. Transaksi historis tetap mempertahankan harga saat pesanan dibuat.

### 7. Modul G — Laporan Keuangan & Ekspor CSV
- **Omzet Riil**: Dihitung murni berdasarkan pembayaran kas/transfer yang benar-benar diterima (`payments`), bukan sekadar nilai faktur terbit.
- Rekapitulasi omzet harian & bulanan.
- Pemantauan total piutang belum lunas.
- Tombol **Ekspor CSV** berstandar UTF-8 BOM yang langsung kompatibel dengan Microsoft Excel dan Google Sheets.

### 8. Modul H — Riwayat Transaksi & Pelunasan
- Filter transaksi berdasarkan resi, rentang tanggal, status laundry, dan status bayar.
- Fitur **Pelunasan Sisa Tagihan (Settlement)**: Kasir dapat langsung menerima pelunasan saat pelanggan mengambil cucian.

---

## 5. DOKUMENTASI DATABASE & SKEMA RELASI

```mermaid
erDiagram
    users ||--o{ transactions : "creates"
    users ||--o{ payments : "records"
    users ||--o{ laundry_status_histories : "logs"
    customers ||--o{ transactions : "places"
    service_categories ||--o{ services : "categorizes"
    services ||--o{ transaction_items : "referenced"
    service_multipliers ||--o{ transactions : "applies"
    addons ||--o{ transaction_addons : "referenced"
    transactions ||--o{ transaction_items : "contains"
    transactions ||--o{ transaction_addons : "includes"
    transactions ||--o{ payments : "paid_by"
    transactions ||--o{ laundry_status_histories : "tracks"
```

### Daftar Tabel Utama:
1. `users` — Data staf login dengan kolom `role` (`admin`, `kasir`, `petugas`, `owner`), `phone`, `is_active`.
2. `customers` — Data pelanggan dengan indeks nomor telepon WhatsApp.
3. `service_categories` — Kategori layanan (`kiloan`, `satuan`).
4. `services` — Master tarif layanan dan jenis barang satuan dengan `base_price` dan `unit`.
5. `service_multipliers` — Data kecepatan pengerjaan (`multiplier`, `estimated_hours`).
6. `addons` — Master layanan tambahan (`Parfum Premium`, `Anti-Bakteri`).
7. `transactions` — Header transaksi, nomor resi, snapshot multiplier, subtotal, grand total, nominal terbayar, sisa, status laundry, status pembayaran.
8. `transaction_items` — Detail pakaian dengan snapshot nama item, kuantitas, harga satuan, dan subtotal.
9. `transaction_addons` — Detail add-on yang dipilih pada transaksi.
10. `payments` — Histori setiap transaksi pembayaran kas masuk (`payment_type`: `dp`, `pelunasan`, `lunas`).
11. `laundry_status_histories` — Audit log setiap perpindahan status operasional.
12. `application_settings` — Konfigurasi nama laundry, alamat, kontak, dan footer struk.

---

## 6. PENGUJIAN OTOMATIS (TESTING)

Seluruh modul dan fungsionalitas telah diuji menggunakan PHPUnit:

```bash
php artisan test
```

Hasil pengujian: **14 Tests Passed, 64 Assertions Passed (0 Failures)**.

Cakupan Pengujian:
- `AuthAndRoleTest`: Hak akses otentikasi role Admin, Kasir, Petugas, Owner, dan Tamu Publik.
- `PosAndPricingTest`: Formula kalkulasi harga kiloan & satuan, add-on, pengali kecepatan, pembuatan pesanan DB transaction, dan pelunasan DP.
- `OperationalKanbanTest`: Alur sekuensial status pengerjaan dan pencegahan lompatan status tidak valid.
- `PublicTrackingAndReportsTest`: Pencarian resi publik, kalkulasi omzet kas masuk, dan integritas ekspor CSV.
