# PROGRESS — Klean Glass Laundry

Branch kerja: `feature/auth-otp-realtime-qris`
Terakhir diperbarui: 2026-12-04
Agent terakhir: Antigravity

## Status per Tugas

- [x] Tugas 1 — Pisah login, hapus demo login, registrasi + OTP email, persetujuan karyawan
- [x] Tugas 2 — Real-time tanpa refresh (Reverb + Echo)
- [x] Tugas 3 — QRIS Midtrans otomatis saat kasir simpan transaksi + webhook & status check
- [x] Tugas 4 — Pembayaran online pelanggan otomatis (QRIS & Virtual Account Midtrans) + validasi bahasa Indonesia
- [x] Tugas 5 — Halaman cek resi / tracking publik

## Sedang Dikerjakan

Seluruh Tugas 1 hingga Tugas 5 beserta perbaikan lanjutan (Tugas A–D: penghapusan Tracking Publik dari sidebar pelanggan, auto-refresh polling 5 detik di halaman persetujuan Owner, perbaikan redirect logout karyawan ke `/karyawan/login`, dan penghapusan sapaan di dashboard pelanggan) telah selesai diimplementasikan beserta test otomatis (`AuthOtpFlowTest`, `RealtimeBroadcastTest`, `MidtransPaymentTest`, dan `TrackingPageTest`). Menunggu eksekusi verifikasi `php artisan test` dan commit oleh pengguna.

## Sudah Selesai (ringkas)

- **Tugas 1 (Pembaruan Pemisahan View Auth, Penutupan Registrasi Karyawan Publik, & Persetujuan Pelanggan)**:
  - Pemisahan 4 file Blade halaman auth tanpa toggle/mode bersama: `auth/login.blade.php` (`/login`), `auth/karyawan-login.blade.php` (`/karyawan/login`), `auth/register.blade.php` (`/register`), dan `auth/karyawan-register.blade.php` (non-aktif karena route ditutup); seluruh header halaman auth bersih hanya menampilkan logo Klean Glass (`minimal_header`) dan bebas tautan silang antar peran.
  - Penutupan total pendaftaran karyawan publik pada `/karyawan/register` (`GET` & `POST` mengembalikan `404`), penghapusan seluruh tautan ke URL tersebut, serta penambahan form langsung **Tambah Karyawan** (whitelist `kasir` & `petugas`, langsung `approved` & aktif) pada dashboard Owner (`owner/dashboard.blade.php` -> `OwnerController@karyawanStore`).
  - Kewajiban persetujuan untuk pelanggan baru setelah verifikasi OTP (`approval_status = 'pending'`), penolakan login sebelum disetujui dengan pesan jelas berbahasa Indonesia, serta fitur persetujuan/penolakan pelanggan baru oleh **Kasir** (`kasir/dashboard.blade.php` -> `kasir.customer-applications.update`) dan **Owner** (`owner/dashboard.blade.php` & `owner/karyawan/pendaftar.blade.php` -> `owner.customer-applications.update`) via `CustomerApprovalController` (Petugas ditolak `403`; akun pelanggan lama tetap `'approved'` tanpa perlu migration baru).
- **Tugas 2**:
  - Broadcasting real-time dengan Laravel Reverb + Echo pada private channel `operasional` dan `pelanggan.{userId}`, event `TransaksiDibuat`, `TahapanDiperbarui`, dan `PembayaranDiperbarui` via `RealtimeBroadcaster` (`afterCommit` + `try/catch`), serta fallback polling 8 detik dan `RealtimeBroadcastTest`.
- **Tugas 3 (Midtrans Gateway, Webhook, Status Check, & Alur Kasir)**:
  - Binding `PaymentGateway` -> `MidtransGateway` di `AppServiceProvider` dan konfigurasi `config/payment.php` (otomatis memilih endpoint Sandbox/Produksi berdasarkan `MIDTRANS_IS_PRODUCTION` bila `MIDTRANS_BASE_URL` tidak diisi, mendukung `custom_expiry` QRIS & VA, serta `cancel` attempt).
  - Penyempurnaan `MidtransPaymentService` & `OrderService::processSettlement`: nominal selalu dari `remaining_amount` server, `lockForUpdate` mencegah pembayaran aktif ganda, deteksi & regenerasi otomatis saat attempt kedaluwarsa (`expires_at`), pembatalan attempt lama saat berganti metode/bank, dan penandaan `superseded` bila transaksi dilunasi tunai.
  - Endpoint `POST /api/midtrans/notification` (tanpa CSRF sesi, throttle `120,1`, validasi `signature_key` SHA-512 dengan `hash_equals`, validasi `gross_amount`, konfirmasi ulang `Get Status` sebelum menandai lunas, idempoten, dan broadcast `PembayaranDiperbarui`), serta endpoint berotorisasi `POST /pembayaran/midtrans/transaksi/{transaction}/initiate` dan `GET /pembayaran/midtrans/attempt/{attempt}/status` (throttle panggilan ke Midtrans 10 detik per attempt via `Cache` + `Cache::lock`).
  - Penyesuaian `TransaksiController::store` (pembayaran non-tunai tidak langsung dianggap lunas sebelum dikonfirmasi Midtrans; perilaku tunai penuh & DP tunai tetap utuh), tombol `tandaiLunasTunai` (mencatat kasir & waktu), serta modal QRIS otomatis di halaman struk (`nota.blade.php` dalam `.no-print` sehingga format cetak struk tidak berubah) dan halaman detail transaksi kasir (`show.blade.php`).
- **Tugas 4 (Pembayaran Online Pelanggan Otomatis)**:
  - Halaman `/pelanggan/pembayaran/{invoice}` langsung memuat dan menampilkan QRIS atau nomor Virtual Account (BCA, BNI, BRI, Permata, CIMB) begitu metode dipilih, dengan nominal otomatis yang dikunci dari server, tombol "Salin" untuk nomor VA & nominal, countdown kedaluwarsa, badge `MODE SANDBOX`, tombol "Saya Sudah Bayar (Cek Status)", serta sinkronisasi real-time Echo.
  - Formulir upload bukti transfer manual tetap dipertahankan sebagai alternatif, dengan perbaikan pesan validasi bawaan browser `"Please select a file."` dan validasi server menjadi bahasa Indonesia.
  - Pengujian fitur `tests/Feature/MidtransPaymentTest.php` menggunakan `Http::fake` (tanpa koneksi ke Midtrans sungguhan).
- **Tugas 5 (Halaman Cek Resi / Tracking Publik — Pemisahan View per Audiens)**:
  - Memisahkan file tampilan `/cek-status` menjadi 3 file Blade terpisah per audiens: `tracking/index.blade.php` (tamu: header kanan atas hanya menampilkan `"Masuk"` & `"Daftar"` lewat `@section('header_actions')`, tanpa `"Dashboard"` dan tanpa `"Cek Resi"`), `tracking/pelanggan.blade.php` (pelanggan login di dalam portal Pelanggan dengan sidebar aktif), dan `tracking/karyawan.blade.php` (karyawan login `owner`/`kasir`/`petugas` di dalam layout role masing-masing dengan area header bersih tanpa tombol akun).
  - Mempertahankan logika pencarian nomor invoice dan nomor WhatsApp di `TrackingController::index` tanpa perubahan query, serta melindungi privasi pelanggan bagi tamu / non-pemilik (menyamarkan nama pelanggan mis. `A*** R***`, menyembunyikan nominal `grand_total` dan tautan `Struk Digital`, sementara karyawan & pelanggan pemilik pesanan tetap melihat detail penuh).
  - Memperbarui pengujian fitur `tests/Feature/TrackingPageTest.php` dan `tests/Feature/AuthOtpFlowTest.php`.
- **Perbaikan Lanjutan (Tugas A–D)**:
  - **Tugas A**: Menghapus tautan `"Tracking Publik"` dan judul seksi `"Tautan Eksternal"` dari sidebar portal Pelanggan saja (`layouts/app.blade.php`), sementara sidebar karyawan (`owner`, `kasir`, `petugas`) dan akses langsung `/cek-status` tetap utuh.
  - **Tugas B**: Menambahkan endpoint JSON khusus Owner `GET /owner/pendaftar-karyawan/data` (`StaffApprovalController@data`, menolak tamu/pelanggan/kasir/petugas dengan `403` dan tanpa field sensitif) serta mekanisme polling 5 detik + event delegation aksi Setujui/Tolak tanpa reload halaman pada `owner/karyawan/pendaftar.blade.php`.
  - **Tugas C**: Memperbaiki `AuthController@logout` agar membaca role pengguna sebelum menghapus sesi, sehingga karyawan (`owner`, `kasir`, `petugas`) diarahkan ke `/karyawan/login` dan pelanggan tetap ke `/login`.
  - **Tugas D**: Menghapus banner hijau `"Selamat datang kembali"` dan kartu hero sapaan `"Halo, {nama}!"` beserta badge polling pada `/pelanggan/dashboard` (`pelanggan/dashboard.blade.php` & `layouts/app.blade.php`) tanpa mematikan mekanisme WebSocket/polling 8 detik cucian aktif di latar belakang dan tanpa mengubah sapaan pada dashboard karyawan.

## Langkah Berikutnya

1. Jalankan `php artisan test` dan `vendor/bin/pint --test` untuk memverifikasi seluruh test (termasuk `TrackingPageTest`).
2. Periksa perubahan dengan `git status --short` dan `git diff --stat`, lalu lakukan commit untuk Tugas 5.

## Migration Baru

- `2026_11_29_220000_add_approval_status_to_users_table` (Tugas 1)
- `2026_11_29_220001_create_email_otps_table` (Tugas 1)
- Migration `create_midtrans_payment_attempts_table` (Tugas 3 — aditif, jalankan dengan `php artisan migrate`)

## Variabel .env Baru

Ditambahkan pada `.env.example` (isi nilainya di `.env` lokal Anda):

- Broadcasting (Tugas 2):
  - `BROADCAST_CONNECTION=reverb`
  - `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`
  - `VITE_REVERB_APP_KEY`, `VITE_REVERB_HOST`, `VITE_REVERB_PORT`, `VITE_REVERB_SCHEME`
- Midtrans Payment Gateway (Tugas 3 & 4):
  - `MIDTRANS_SERVER_KEY=` (Server Key dari Midtrans Dashboard -> Settings -> Access Keys)
  - `MIDTRANS_CLIENT_KEY=` (Client Key dari Midtrans Dashboard -> Settings -> Access Keys)
  - `MIDTRANS_SIGNATURE_KEY=` (opsional; kosongkan untuk otomatis memakai `MIDTRANS_SERVER_KEY`)
  - `MIDTRANS_IS_PRODUCTION=false` (`false` untuk mode Sandbox, `true` untuk Production)
  - Opsional tambahan di `config/payment.php`: `MIDTRANS_BASE_URL`, `MIDTRANS_NOTIFICATION_URL`, `MIDTRANS_QRIS_EXPIRY_MINUTES` (default `15`), `MIDTRANS_VA_EXPIRY_MINUTES` (default `1440`).

## Panduan Webhook Midtrans & Pengujian Lokal (ngrok / Cloudflare Tunnel)

Agar Midtrans Sandbox dapat mengirim HTTP Notification (webhook) secara langsung ke aplikasi lokal (`127.0.0.1:8000`):

1. **Ekspos server lokal menggunakan Tunnel**:
   - **Opsi A — ngrok**:
     ```powershell
     ngrok http 8000
     ```
     Salin URL HTTPS publik yang diberikan (mis. `https://abcd-1234.ngrok-free.app`).
   - **Opsi B — Cloudflare Tunnel (`cloudflared`)**:
     ```powershell
     cloudflared tunnel --url http://127.0.0.1:8000
     ```
     Salin URL HTTPS `https://nama-random.trycloudflare.com`.

2. **Atur Notification URL di Dashboard Midtrans (Sandbox)**:
   - Masuk ke [Midtrans Sandbox Dashboard](https://dashboard.sandbox.midtrans.com/), pastikan environment di kiri atas berada pada **Sandbox**.
   - Buka menu **Settings -> Configuration**.
   - Isi kolom **Payment Notification URL** dengan:
     ```text
     https://<domain-tunnel-anda>/api/midtrans/notification
     ```
   - Klik **Save / Update**. (Alternatif: Anda juga bisa mengisi `MIDTRANS_NOTIFICATION_URL=https://<domain-tunnel-anda>/api/midtrans/notification` di `.env` untuk mengirim header `X-Override-Notification` otomatis saat charge).

3. **Simulasi Pembayaran di Sandbox**:
   - Untuk **QRIS**: salin URL gambar QR melalui tombol *"Salin URL QR (Simulator Sandbox)"* pada modal Kasir / halaman Pelanggan, lalu tempel di [Midtrans QRIS Simulator](https://simulator.sandbox.midtrans.com/v2/qris/index) dan klik **Scan QR -> Pay**.
   - Untuk **Virtual Account**: salin nomor VA (BCA/BNI/BRI/Permata/CIMB), lalu bayar melalui menu bank terkait di [Midtrans Sandbox Simulator](https://simulator.sandbox.midtrans.com/).
   - *Catatan*: Meskipun tunnel belum dinyalakan, aplikasi tetap dapat memperbarui status menjadi **Lunas** melalui mekanisme cadangan polling status (`GET /pembayaran/midtrans/attempt/{attempt}/status` atau tombol *"Cek Status Pembayaran"*).

## Catatan / Masalah

- Pengujian memakai database terpisah `klean_glass_laundry_test` (MySQL). Jangan jalankan `migrate:fresh` pada database development.
- Untuk menjalankan fitur real-time secara penuh di lokal: jalankan `php artisan serve`, `php artisan reverb:start`, `php artisan queue:work` (bila `QUEUE_CONNECTION` bukan `sync`), dan `npm run dev` / `npm run build`.
