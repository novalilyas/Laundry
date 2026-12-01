# TUGAS 3-4: Pembayaran QRIS/VA dengan Midtrans (Sandbox)

## STATUS TERKINI (Implementasi Selesai — Siap Migrate, Test, & Commit)

SELESAI: PaymentGateway, MidtransGateway, MidtransPaymentService (termasuk payment expiration,
pembatalan saat pindah metode, konfirmasi ulang Get Status pada webhook, dan supersede saat bayar
tunai), MidtransPaymentAttempt, OrderService::processSettlement, config/payment.php, binding
AppServiceProvider, MidtransPaymentController, route webhook/status/initiate, alur modal QRIS &
Tandai Lunas Tunai Kasir, halaman pembayaran otomatis Pelanggan + validasi bahasa Indonesia,
MidtransPaymentTest (Http::fake), .env.example, serta pembaruan docs/TUGAS.md dan docs/PROGRESS.md.
TINGGAL DIJALANKAN MANUAL: `php artisan migrate`, `php artisan test`, `vendor/bin/pint --test`, dan `git commit`.

## KONTEKS

Tugas 1 (login/OTP) dan Tugas 2 (real-time) SUDAH SELESAI dan teruji. Jangan mengubah hasilnya
selain memanggil event/broadcaster yang sudah ada. Tugas 3 dan 4 digabung dan memakai MIDTRANS
(Sandbox) lewat Core API, bukan QRIS statis. Audit dan rencana sudah DISETUJUI.

## TUJUAN

Saat pembayaran dimulai, QR QRIS dengan nominal otomatis langsung tampil, pelanggan scan, status
lunas berubah otomatis lewat webhook, lalu tersiar real-time ke Kasir dan Pelanggan.

## SPESIFIKASI

- config/payment.php membaca MIDTRANS_SERVER_KEY, MIDTRANS_CLIENT_KEY, MIDTRANS_SIGNATURE_KEY,
  MIDTRANS_IS_PRODUCTION (default false). Hanya .env.example yang diubah (nilai kosong); JANGAN
  menyentuh .env. Jangan pernah menulis kunci atau header Authorization ke kode, log, atau respons.
- Interface App\Services\Payment\PaymentGateway + MidtransGateway memakai Laravel Http client.
- Nominal = remaining_amount dari database, tidak pernah dari klien. Hanya untuk transaksi belum
  lunas dengan sisa > 0. Pembuatan hanya oleh Kasir/Owner, atau Pelanggan untuk transaksinya sendiri.
- Tabel attempt (migration aditif): order_id unik per percobaan, transaksi, nominal, metode, status
  gateway, URL/QR atau VA, bank, kedaluwarsa. Kunci transaksi saat membuat attempt agar tidak ada
  pembayaran pending ganda; gunakan ulang attempt yang masih berlaku.
- QRIS via Core API charge (tampilkan gambar QR dari Midtrans). Virtual Account hanya bank yang
  didukung sandbox (BCA, BNI, BRI, Permata, CIMB); ubah label "Transfer Bank (BCA / Mandiri / BRI)"
  agar sesuai. E-Wallet Lainnya menampilkan QRIS yang sama. Nomor VA dan nominal punya tombol "Salin".
- Kasir: setelah transaksi tersimpan, tampil modal QR (invoice, nominal sisa, teks "Scan dari
  m-banking, e-wallet, atau aplikasi apa pun yang mendukung QRIS"), plus opsi Bayar Tunai (Tandai
  Lunas manual, dicatat siapa dan kapan). Format struk tidak berubah.
- Pelanggan (/pelanggan/pembayaran/{invoice}): begitu metode dipilih, QR/VA tampil otomatis dengan
  nominal tidak bisa diedit. Alur unggah bukti manual dipertahankan (tidak dihapus). Perbaiki pesan
  "Please select a file." menjadi bahasa Indonesia. Tampilkan label kecil "MODE SANDBOX" saat sandbox.
- Webhook POST /api/midtrans/notification (di routes/api.php), throttle longgar (~120/menit):
  signature = SHA512(order_id + status_code + gross_amount + SignatureSecretKey) dengan hash_equals;
  jika MIDTRANS_SIGNATURE_KEY kosong, fallback ke SERVER_KEY. Cocokkan gross_amount dengan database
  dan fraud_status = accept bila ada. Setelah itu KONFIRMASI ulang lewat Get Status Midtrans sebelum
  menandai lunas; jika Get Status gagal karena jaringan, jangan tandai lunas dan balas 5xx. Signature
  salah atau nominal tidak cocok: balas 4xx dan catat. Notifikasi valid yang sudah diproses: balas
  200 tanpa efek ganda (idempoten). Pakai DB transaction + lockForUpdate dan OrderService::
  processSettlement. Setelah commit, panggil PembayaranDiperbarui lewat RealtimeBroadcaster.
- Endpoint status/polling: hanya pemilik transaksi atau Kasir/Owner; batasi panggilan ke Midtrans per
  attempt minimal 10 detik (Cache::lock). Polling internal 8 detik boleh tetap.
- Jangan menulis ulang TransaksiController::pelunasan (pelunasan tunai sebagian tetap seperti
  sekarang). Perubahan pada store() hanya: pembayaran non-tunai (QRIS/transfer) tidak boleh dianggap
  lunas sebelum Midtrans mengonfirmasi; pertahankan perilaku tunai dan DP, dan kunci dengan test.
- Jika transaksi sudah lunas (mis. lewat tunai), abaikan notifikasi berikutnya, tandai attempt
  superseded, dan jangan buat Payment kedua.
- Tidak ada URL/domain yang di-hardcode. Log hanya order_id, status, dan keputusan.
- Migration hanya aditif; dilarang migrate:fresh. Test memakai Http::fake, tanpa memanggil Midtrans
  sungguhan.
- Dua commit: (a) gateway, migration, webhook, status check, alur Kasir (Tugas 3); (b) alur
  Pelanggan dan pesan validasi (Tugas 4). Perbarui docs/TUGAS.md (ganti QRIS statis dengan
  Midtrans) dan rapikan docs/PROGRESS.md.

## ATURAN KERJA

Perbarui docs/PROGRESS.md setiap selesai satu kelompok file dan commit sesering mungkin (awali
"WIP:" bila belum selesai), karena kuota agent bisa habis lagi. Jika runner shell tidak bisa
menjalankan perintah, jangan memaksa: tulis kodenya dan beri daftar perintah (migrate, test) agar
saya jalankan manual. Jangan lanjut ke Tugas 5.
