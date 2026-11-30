# PROGRESS — Klean Glass Laundry

Branch kerja: `feature/auth-otp-realtime-qris`
Terakhir diperbarui: 2026-11-30
Agent terakhir: Antigravity

## Status per Tugas

- [x] Tugas 1 — Pisah login, hapus demo login, registrasi + OTP email, persetujuan karyawan
- [x] Tugas 2 — Real-time tanpa refresh (Reverb + Echo)
- [ ] Tugas 3 — QRIS otomatis saat kasir simpan transaksi
- [ ] Tugas 4 — Pembayaran online pelanggan terisi otomatis
- [ ] Tugas 5 — Halaman cek resi / tracking publik

## Sedang Dikerjakan

Tugas 2 selesai diimplementasikan dan siap diverifikasi dengan `npm run build` dan `php artisan test` sebelum commit.

## Sudah Selesai (ringkas)

- **Tugas 1**:
  - Login pelanggan dan karyawan dipisah; kredensial harus benar sebelum aplikasi memberi pesan akun milik role lain.
  - Demo login satu klik dihapus. Registrasi pelanggan dan karyawan mengirim OTP email 6 digit; kode disimpan dalam hash, berlaku 5 menit, maksimal 5 percobaan, dan resend memiliki cooldown 60 detik serta throttle.
  - Karyawan hanya dapat memilih Kasir atau Petugas. Akun baru menunggu persetujuan Owner memakai `approval_status`; akun lama mendapat default `approved` dan tidak dipaksa verifikasi email.
  - Ditambahkan halaman Owner untuk menyetujui/menolak pendaftar yang telah memverifikasi email.
- **Tugas 2**:
  - Konfigurasi private channel di `routes/channels.php`: `operasional` (khusus `owner`/`kasir`/`petugas` aktif & approved tanpa OTP tertunda) dan `pelanggan.{userId}` (khusus pemilik akun `pelanggan` bersangkutan).
  - Menambahkan event `TransaksiDibuat`, `TahapanDiperbarui`, dan `PembayaranDiperbarui` (`ShouldBroadcast`, `ShouldDispatchAfterCommit`, `$afterCommit = true`) via `App\Support\RealtimeBroadcaster` (try/catch + `report()`) dan payload aman `App\Support\TransactionPayload` tanpa jalur `bukti_bayar` maupun metadata internal kasir.
  - Penautan transaksi POS pada `TransaksiController::store`: hanya menautkan berdasarkan `new_customer_email` jika cocok dengan akun `pelanggan` yang `email_verified_at`-nya terisi, atau `Customer` terpilih yang sudah memiliki `user_id`; selain itu diperlakukan sebagai walk-in (`user_id = null`, tidak push ke channel pelanggan).
  - Menambahkan subscriber Echo + update DOM parsial idempoten (`#order-card-{id}`) dan fallback polling 8 detik pada dashboard Pelanggan, Petugas (tombol `<form method="POST">` dipertahankan), Kasir (beserta detail/daftar transaksi), serta endpoint JSON `/api/petugas/antrean` dan `/api/kasir/dashboard`.
  - Menambahkan `tests/Feature/RealtimeBroadcastTest.php` untuk otorisasi channel, isolasi payload, penautan email terverifikasi, polling API, dan ketahanan saat transport broadcast gagal.

## Langkah Berikutnya

1. Jalankan `npm run build` dan `php artisan test` untuk memverifikasi Tugas 2.
2. Commit perubahan Tugas 2.
3. Lanjutkan audit dan implementasi Tugas 3 (QRIS otomatis).

## Migration Baru

- `2026_11_29_220000_add_approval_status_to_users_table` (Tugas 1)
- `2026_11_29_220001_create_email_otps_table` (Tugas 1)
- Tidak ada migration baru pada Tugas 2.

## Variabel .env Baru

Ditambahkan di `.env.example` (sesuaikan di `.env` lokal Anda):
- `BROADCAST_CONNECTION=reverb`
- `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`
- `VITE_REVERB_APP_KEY`, `VITE_REVERB_HOST`, `VITE_REVERB_PORT`, `VITE_REVERB_SCHEME`

## Catatan / Masalah

- Pengujian memakai database terpisah `klean_glass_laundry_test`. PHP runtime tidak memiliki `pdo_sqlite`, jadi PHPUnit menggunakan MySQL test database khusus.
- Jangan jalankan `migrate:fresh` pada database development.
- Untuk menjalankan real-time lokal: jalankan `php artisan reverb:start`, `php artisan queue:work` (jika `QUEUE_CONNECTION` bukan `sync`), dan `npm run dev` (atau `npm run build`).
