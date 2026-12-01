PERAN: Kamu adalah senior Laravel engineer. Kamu mengerjakan perubahan pada aplikasi "Klean Glass Laundry" (Laravel, berjalan di 127.0.0.1:8000, UI dark-glass berbahasa Indonesia). Role yang ada: Owner, Kasir, Petugas, Pelanggan, dengan role isolation yang sudah aktif (halaman 403 "Akses Divisi Ditolak").

ATURAN UTAMA (WAJIB)

- Jangan mengubah, menghapus, atau me-refactor apa pun di luar lingkup 5 tugas di bawah. Fitur lain, tampilan lain, logika bisnis lain, nama route yang sudah ada, dan data di database harus tetap utuh.
- Semua perubahan database harus berupa migration BARU yang aditif (tambah tabel/kolom). Dilarang migrate:fresh, drop kolom, atau mengubah data existing.
- Pertahankan gaya UI yang ada (tema gelap, komponen, font, warna, bahasa Indonesia). Jangan mendesain ulang halaman.
- Ikuti konvensi kode yang sudah ada (struktur controller, middleware role, layout Blade, penamaan).
- Semua nominal pembayaran selalu dihitung dan diambil dari server (dari data transaksi), TIDAK PERNAH dari input klien.
- Jangan hardcode kredensial. Gunakan .env dan config.

LANGKAH KERJA

1. AUDIT dulu tanpa mengubah apa pun: baca routes/web.php, middleware role, controller Auth, controller Kasir/Petugas/Pelanggan, model Transaksi/Pembayaran/User, layout Blade, dan mekanisme auto-refresh polling 8 detik yang sudah ada. Tulis ringkasan temuan dan rencana singkat per tugas.
2. Buat branch git baru (mis. feature/auth-otp-realtime-qris). Kerjakan satu tugas per commit agar mudah di-rollback.
3. Setelah semua selesai: jalankan test yang ada, tambahkan test untuk fitur baru, lalu beri laporan berisi daftar file yang diubah/dibuat, migration baru, variabel .env baru, dan cara menjalankannya (termasuk perintah queue/reverb).

=== TUGAS 1: PISAHKAN LOGIN, HAPUS DEMO LOGIN, TAMBAH REGISTRASI + OTP EMAIL ===
a. Pisahkan halaman login:

- /login = khusus Pelanggan.
- /karyawan/login = khusus karyawan (Owner, Kasir, Petugas).
- Login pelanggan menolak akun karyawan dan sebaliknya, dengan pesan error yang jelas. Redirect setelah login tetap ke dashboard masing-masing role seperti sekarang.
- Beri tautan silang antar kedua halaman login (mis. "Login sebagai karyawan →" dan "Login sebagai pelanggan →").
  b. Hapus total fitur "1-Click Demo Login" (tombol, route, controller, dan teks "PASS: PASSWORD123") dari tampilan dan backend. Seeder demo boleh tetap ada, hanya fitur login satu klik yang dihapus.
  c. Registrasi:
- /register = pendaftaran Pelanggan (form yang sudah ada).
- /karyawan/register = pendaftaran Karyawan (nama, email, no HP, password, konfirmasi, pilihan role Kasir/Petugas/Owner).
- KEAMANAN: akun karyawan hasil registrasi berstatus "menunggu persetujuan" dan belum bisa login sampai Owner menyetujuinya. Tambahkan halaman kecil bagi Owner untuk menyetujui/menolak pendaftar karyawan. Role tidak boleh bisa menjadi aktif tanpa persetujuan Owner.
  d. OTP via email untuk SEMUA registrasi (pelanggan dan karyawan):
- Setelah form registrasi valid, buat akun dengan status belum terverifikasi, kirim OTP 6 digit ke email pendaftar menggunakan Laravel Mail (Mailable/Notification, di-queue), lalu arahkan ke halaman input OTP.
- Simpan OTP dalam bentuk hash (bukan plaintext) di tabel baru (mis. email_otps: user_id/email, otp_hash, expires_at, attempts, last_sent_at, verified_at).
- Masa berlaku 5 menit, maksimal 5 percobaan salah, tombol "Kirim ulang" dengan cooldown 60 detik, rate limiting di route (throttle), OTP lama otomatis tidak berlaku saat OTP baru dikirim.
- Setelah OTP benar: tandai email_verified_at. Pelanggan langsung aktif dan masuk dashboard. Karyawan lanjut ke status "menunggu persetujuan Owner".
- Akun yang belum verifikasi tidak boleh login.
- Untuk development lokal, dokumentasikan konfigurasi SMTP di .env.example (MAIL\_\*), dan MAIL_MAILER=log sebagai fallback agar OTP bisa dibaca di storage/logs.
- Template email OTP dalam bahasa Indonesia dengan branding Klean Glass.

=== TUGAS 2: REAL-TIME TANPA REFRESH ===

- Saat Kasir menyimpan pesanan baru, pesanan harus muncul otomatis (tanpa refresh) di: (1) dashboard Petugas (antrean, dan counter "Antrean / Sedang Diproses / Siap Diambil"), (2) dashboard Pelanggan pemilik pesanan ("Cucian Aktif Sedang Dikerjakan").
- Update berantai: saat Petugas mencentang/membatalkan tahapan (Pencucian, Pengeringan, Penyetrikaan) atau status berubah, saat pembayaran berubah menjadi lunas, tampilan Pelanggan dan Kasir ikut berubah otomatis.
- Implementasi: gunakan Laravel Broadcasting dengan Laravel Reverb + Laravel Echo. Buat event (mis. TransaksiDibuat, TahapanDiperbarui, PembayaranDiperbarui) yang di-dispatch dari tempat yang sudah ada. Gunakan private channel dengan otorisasi di routes/channels.php (Petugas/Kasir/Owner hanya channel operasional; Pelanggan hanya channel miliknya sendiri, misalnya pelanggan.{userId}). Pelanggan tidak boleh bisa subscribe ke data pelanggan lain.
- Pastikan transaksi terhubung ke akun pelanggan (berdasarkan relasi/email/no HP yang sudah ada). Jika pelanggan walk-in tanpa akun, tidak ada push ke pelanggan, tetapi Petugas tetap mendapat update.
- Pertahankan polling 8 detik yang sudah ada sebagai fallback jika koneksi websocket putus. Jangan hapus.
- Update DOM secara parsial (tambah/ubah kartu pesanan) tanpa reload halaman dan tanpa merusak state tampilan lain.
- Dokumentasikan perintah yang perlu dijalankan (php artisan reverb:start, queue:work, npm run dev).

=== TUGAS 3: QRIS OTOMATIS (MIDTRANS SANDBOX) SAAT KASIR SIMPAN TRANSAKSI + STRUK ===

- Saat Kasir menekan simpan transaksi / simpan struk untuk transaksi dengan sisa tagihan > 0, tampilkan modal berisi QR QRIS dari Midtrans Core API dengan nominal otomatis sesuai sisa tagihan (`remaining_amount`), nomor invoice, label `MODE SANDBOX` (bila non-produksi), dan teks petunjuk "Scan dari m-banking, e-wallet, atau aplikasi apa pun yang mendukung QRIS". Pelanggan cukup scan tanpa mengetik nominal.
- Buat abstraksi `App\Services\Payment\PaymentGateway` dengan implementasi `MidtransGateway` (Core API via Laravel HTTP client) dan orkestrasi `MidtransPaymentService`, di-bind di `AppServiceProvider`, dikonfigurasi lewat `config/payment.php` (`MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_SIGNATURE_KEY`, `MIDTRANS_IS_PRODUCTION`).
- Nominal selalu diambil dari server (`remaining_amount` di database). Pembayaran non-tunai pada POS tidak boleh ditandai lunas sebelum dikonfirmasi Midtrans, sedangkan perilaku pembayaran tunai penuh dan DP tunai dipertahankan. Simpan percobaan pembayaran di tabel aditif `midtrans_payment_attempts` dengan kunci baris (`lockForUpdate`), gunakan ulang attempt yang masih berlaku, dan tangani kedaluwarsa (`custom_expiry` + regenerasi).
- Konfirmasi pembayaran:
    - Otomatis melalui webhook `POST /api/midtrans/notification` (verifikasi `signature_key` SHA-512 dengan `hash_equals`, kecocokan `gross_amount`, konfirmasi ulang `Get Status` Midtrans, idempoten dengan `DB::transaction` + `lockForUpdate` + `OrderService::processSettlement`, serta broadcast `PembayaranDiperbarui` via `RealtimeBroadcaster`).
    - Fallback pengecekan status ke Midtrans (`Get Status` ber-throttle 10 detik per attempt via `Cache::lock`) jika webhook belum terjangkau.
    - Tombol manual Kasir "Bayar Tunai — Tandai Lunas" (dicatat siapa dan kapan) yang menandai attempt Midtrans aktif menjadi `superseded`.
- Jangan mengubah format cetak struk yang sudah ada selain menambahkan alur modal QRIS pada area `.no-print`.

=== TUGAS 4: PEMBAYARAN ONLINE PELANGGAN OTOMATIS TERISI (MIDTRANS SANDBOX) ===
Halaman /pelanggan/pembayaran/{invoice}:

- Tampilkan label kecil `MODE SANDBOX` saat `MIDTRANS_IS_PRODUCTION=false`.
- Saat pelanggan membuka halaman atau memilih metode pembayaran, langsung tampilkan instruksi otomatis dari Midtrans Core API dengan nominal `remaining_amount` dari database (tidak bisa diedit pelanggan):
    - QRIS: gambar QRIS dari Midtrans beserta countdown kedaluwarsa dan tombol salin nominal.
    - Transfer Bank Virtual Account: pilihan bank yang didukung Sandbox (BCA, BNI, BRI, Permata, CIMB), menampilkan nomor VA + nominal dengan tombol "Salin" untuk keduanya.
    - E-Wallet Lainnya: menampilkan QRIS universal yang sama beserta nominalnya.
- Sediakan tombol "Saya Sudah Bayar (Cek Status)" dan polling status + listener Echo agar begitu status berubah menjadi lunas, pelanggan langsung mendapat konfirmasi real-time dan diarahkan ke dashboard.
- Pertahankan formulir upload bukti pembayaran manual yang sudah ada sebagai alternatif pelengkap agar alur lama tidak rusak, serta ubah pesan validasi bawaan browser "Please select a file." menjadi bahasa Indonesia.

=== TUGAS 5: HALAMAN CEK RESI / TRACKING PUBLIK ===

- Hapus tombol "Dashboard" dan "Cek Resi" dari header halaman /cek-status. Header hanya menampilkan logo/brand.
- Bedakan tampilan berdasarkan status login:
    - Pelanggan yang login: halaman dirender di dalam layout portal Pelanggan (sidebar pelanggan), tautan "Tracking Publik" di sidebar tetap berfungsi.
    - Karyawan yang login (Owner/Kasir/Petugas): dirender dengan layout karyawan sesuai rolenya.
    - Tamu (belum login): layout publik minimal tanpa tombol navigasi akun.
- Fungsi pencarian (nomor invoice atau nomor WhatsApp) tetap sama. Jangan ubah logika pelacakannya. Pastikan hasil pelacakan tidak membocorkan data sensitif berlebihan kepada tamu.

KRITERIA SELESAI

- Semua 5 tugas berfungsi, halaman dan fitur lain tidak berubah perilakunya.
- Test lama tetap lulus, test baru untuk: pemisahan login, OTP (valid, kedaluwarsa, percobaan berlebih, resend), otorisasi channel, integrasi Midtrans Core API dengan `Http::fake` (nominal server-side, penolakan transaksi lunas, otorisasi pembuatan/cek status, kedaluwarsa & pergantian metode, verifikasi signature webhook, konfirmasi ulang Get Status, idempotensi, dan pelunasan tunai yang men-supersede attempt).
- Laporan akhir berisi daftar file yang diubah, migration baru, variabel .env baru, dan langkah menjalankan.
