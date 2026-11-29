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

=== TUGAS 3: QRIS OTOMATIS SAAT KASIR SIMPAN TRANSAKSI + STRUK ===

- Saat Kasir menekan simpan transaksi / simpan struk, tampilkan modal berisi QR QRIS dengan nominal sesuai total tagihan transaksi tersebut, nomor invoice, dan teks petunjuk "Scan dari m-banking, e-wallet, atau aplikasi apa pun yang mendukung QRIS". Pelanggan cukup scan tanpa mengetik nominal.
- Buat service terpisah (mis. App\Services\Payment\QrisService) di balik interface PaymentGateway, sehingga nanti bisa diganti ke Midtrans/Xendit tanpa mengubah controller.
- Implementasi default (tanpa gateway): ambil payload QRIS statis toko dari .env (QRIS_STATIC_PAYLOAD), ubah menjadi QRIS dinamis sesuai standar EMV/QRIS: ubah Point of Initiation Method (tag 01) dari 11 menjadi 12, sisipkan tag 54 (nominal) sebelum tag 58, hitung ulang CRC16-CCITT (tag 63). Render menjadi gambar QR (gunakan library seperti endroid/qr-code atau simplesoftwareio/simple-qrcode).
- Nominal diambil dari server berdasarkan total transaksi. Validasi bahwa QR hanya bisa dibuat untuk transaksi yang belum lunas.
- Konfirmasi pembayaran: sediakan tombol "Tandai Lunas" untuk Kasir (dicatat siapa dan kapan). Siapkan juga endpoint webhook yang aman (validasi signature) yang tidak aktif sampai gateway dikonfigurasi, agar nanti status lunas bisa otomatis. Saat status berubah menjadi lunas, broadcast event ke Pelanggan (Tugas 2).
- Jangan mengubah format struk/cetak yang sudah ada selain menambahkan alur modal QRIS ini.

=== TUGAS 4: PEMBAYARAN ONLINE PELANGGAN OTOMATIS TERISI ===
Halaman /pelanggan/pembayaran/{invoice}:

- Saat pelanggan memilih metode pembayaran, langsung tampilkan:
    - QRIS: QR dinamis dengan nominal total tagihan (pakai QrisService yang sama dari Tugas 3).
    - Transfer Bank: nomor rekening tujuan + nominal total yang harus dibayar, dengan tombol "Salin" untuk nomor rekening dan nominal.
    - E-Wallet Lainnya: tampilkan QRIS yang sama beserta nominalnya.
- Nominal ditampilkan otomatis dan tidak bisa diedit pelanggan. Pelanggan tidak perlu mengatur nominal.
- Tambahkan tombol "Bayar" / "Saya Sudah Bayar" yang mengirim konfirmasi ke sistem. Tetap pertahankan opsi upload bukti pembayaran yang sudah ada sebagai pelengkap (agar alur lama tidak rusak), tetapi buat tidak wajib jika pembayaran QRIS dikonfirmasi otomatis lewat gateway nantinya. Validasi di server tetap menggunakan nominal dari database.
- Status pembayaran yang berubah (menunggu verifikasi, lunas) harus tampil real-time di dashboard Pelanggan dan Kasir (Tugas 2).
- Perbaiki juga pesan validasi bawaan browser "Please select a file." agar berbahasa Indonesia jika file wajib diunggah.

=== TUGAS 5: HALAMAN CEK RESI / TRACKING PUBLIK ===

- Hapus tombol "Dashboard" dan "Cek Resi" dari header halaman /cek-status. Header hanya menampilkan logo/brand.
- Bedakan tampilan berdasarkan status login:
    - Pelanggan yang login: halaman dirender di dalam layout portal Pelanggan (sidebar pelanggan), tautan "Tracking Publik" di sidebar tetap berfungsi.
    - Karyawan yang login (Owner/Kasir/Petugas): dirender dengan layout karyawan sesuai rolenya.
    - Tamu (belum login): layout publik minimal tanpa tombol navigasi akun.
- Fungsi pencarian (nomor invoice atau nomor WhatsApp) tetap sama. Jangan ubah logika pelacakannya. Pastikan hasil pelacakan tidak membocorkan data sensitif berlebihan kepada tamu.

KRITERIA SELESAI

- Semua 5 tugas berfungsi, halaman dan fitur lain tidak berubah perilakunya.
- Test lama tetap lulus, test baru untuk: pemisahan login, OTP (valid, kedaluwarsa, percobaan berlebih, resend), otorisasi channel, pembuatan payload QRIS (CRC dan nominal benar), dan validasi nominal server-side.
- Laporan akhir berisi daftar file yang diubah, migration baru, variabel .env baru, dan langkah menjalankan.
