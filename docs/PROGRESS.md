# PROGRESS — Klean Glass Laundry

Branch kerja: `feature/auth-otp-realtime-qris`
Terakhir diperbarui: 2026-11-29
Agent terakhir: Codex

## Status per Tugas

- [x] Tugas 1 — Pisah login, hapus demo login, registrasi + OTP email, persetujuan karyawan
- [ ] Tugas 2 — Real-time tanpa refresh (Reverb + Echo)
- [ ] Tugas 3 — QRIS otomatis saat kasir simpan transaksi
- [ ] Tugas 4 — Pembayaran online pelanggan terisi otomatis
- [ ] Tugas 5 — Halaman cek resi / tracking publik

## Sedang Dikerjakan

Tidak ada. Tugas 1 selesai dan siap di-commit.

## Sudah Selesai (ringkas)

- Login pelanggan dan karyawan dipisah; kredensial harus benar sebelum aplikasi memberi pesan akun milik role lain.
- Demo login satu klik dihapus. Registrasi pelanggan dan karyawan mengirim OTP email 6 digit; kode disimpan dalam hash, berlaku 5 menit, maksimal 5 percobaan, dan resend memiliki cooldown 60 detik serta throttle.
- Karyawan hanya dapat memilih Kasir atau Petugas. Akun baru menunggu persetujuan Owner memakai `approval_status`; akun lama mendapat default `approved` dan tidak dipaksa verifikasi email.
- Ditambahkan halaman Owner untuk menyetujui/menolak pendaftar yang telah memverifikasi email.
- Email memakai queue; `.env.example` menggunakan `QUEUE_CONNECTION=sync` untuk lokal. Produksi perlu mengatur antrean sesuai deployment dan menjalankan `php artisan queue:work`.
- PHPUnit dikonfigurasi memakai database MySQL terpisah `klean_glass_laundry_test`; database development tidak dipakai oleh test.
- Verifikasi: `php artisan test` — 8 test lulus, 76 assertion. `vendor/bin/pint` pada file PHP yang diubah lulus. `php artisan route:list` dan PHP syntax check lulus.

## Langkah Berikutnya

1. Jalankan migration baru pada database aplikasi dengan `php artisan migrate`.
2. Lanjutkan audit dan implementasi Tugas 2 setelah instruksi pengguna.

## Migration Baru

- `2026_11_29_220000_add_approval_status_to_users_table`
- `2026_11_29_220001_create_email_otps_table`

## Variabel .env Baru

Tidak ada variabel baru. Pengaturan `MAIL_*` yang sudah ada dipakai untuk SMTP; `QUEUE_CONNECTION` yang sudah ada diset ke `sync` pada `.env.example` untuk lokal.

## Catatan / Masalah

- Pengujian memakai database terpisah `klean_glass_laundry_test`. PHP runtime tidak memiliki `pdo_sqlite`, jadi PHPUnit menggunakan MySQL test database khusus.
- Jangan jalankan `migrate:fresh` pada database development. Di produksi, jalankan worker antrean agar mail queued diproses.
