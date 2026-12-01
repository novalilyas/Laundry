<?php

namespace Tests\Feature;

use App\Events\PembayaranDiperbarui;
use App\Models\Customer;
use App\Models\MidtransPaymentAttempt;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceMultiplier;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Http::preventStrayRequests();

        config([
            'payment.midtrans.server_key' => 'SB-Mid-server-test-key',
            'payment.midtrans.client_key' => 'SB-Mid-client-test-key',
            'payment.midtrans.signature_key' => 'SB-Mid-server-test-key',
            'payment.midtrans.is_production' => false,
            'payment.midtrans.base_url' => 'https://api.sandbox.midtrans.com',
            'payment.midtrans.qris_expiry_minutes' => 15,
            'payment.midtrans.va_expiry_minutes' => 1440,
        ]);
    }

    /**
     * @return array{service: Service, multiplier: ServiceMultiplier}
     */
    private function seedCatalog(): array
    {
        $category = ServiceCategory::firstOrCreate(
            ['code' => 'KIL'],
            [
                'name' => 'Laundry Kiloan',
                'description' => 'Kategori uji',
            ]
        );

        $service = Service::firstOrCreate(
            ['name' => 'Cuci Komplit'],
            [
                'category_id' => $category->id,
                'unit' => 'kg',
                'base_price' => 10000,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => true,
                'is_active' => true,
            ]
        );

        $multiplier = ServiceMultiplier::firstOrCreate(
            ['code' => 'REG'],
            [
                'name' => 'Reguler',
                'multiplier' => 1.0,
                'estimated_hours' => 48,
                'is_active' => true,
            ]
        );

        return compact('service', 'multiplier');
    }

    private function createUser(string $role, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'phone' => '081234567890',
            'is_active' => true,
            'approval_status' => 'approved',
            'email_verified_at' => now(),
        ], $overrides));
    }

    private function createUnpaidTransaction(User $kasir, Customer $customer, float $grandTotal = 30000, float $paidAmount = 0): Transaction
    {
        $catalog = $this->seedCatalog();
        $remaining = max(0, $grandTotal - $paidAmount);

        $tx = Transaction::create([
            'invoice_number' => 'INV-MT-'.strtoupper(substr(md5((string) microtime(true)), 0, 6)),
            'customer_id' => $customer->id,
            'user_id' => $kasir->id,
            'order_type' => 'kiloan',
            'service_multiplier_id' => $catalog['multiplier']->id,
            'multiplier_name' => 'Reguler',
            'multiplier_rate' => 1.0,
            'total_weight' => 3.0,
            'subtotal' => $grandTotal,
            'speed_charge' => 0,
            'addon_total' => 0,
            'grand_total' => $grandTotal,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remaining,
            'payment_status' => $remaining <= 0 ? Transaction::PAYMENT_LUNAS : Transaction::PAYMENT_BELUM_LUNAS,
            'payment_method' => 'qris',
            'laundry_status' => Transaction::STATUS_ANTRIAN,
            'butuh_cuci' => true,
            'butuh_kering' => true,
            'butuh_setrika' => true,
        ]);

        $tx->items()->create([
            'service_id' => $catalog['service']->id,
            'item_name' => $catalog['service']->name,
            'unit' => 'kg',
            'quantity' => 3.0,
            'unit_price' => 10000,
            'subtotal' => $grandTotal,
            'butuh_cuci' => true,
            'butuh_kering' => true,
            'butuh_setrika' => true,
        ]);

        return $tx;
    }

    private function signNotification(string $orderId, string $statusCode, string $grossAmount, ?string $secret = null): string
    {
        $key = $secret ?? (string) config('payment.midtrans.signature_key');

        return hash('sha512', $orderId.$statusCode.$grossAmount.$key);
    }

    public function test_pos_store_preserves_cash_and_dp_but_keeps_non_cash_unpaid_until_midtrans_confirms(): void
    {
        $catalog = $this->seedCatalog();
        $kasir = $this->createUser(User::ROLE_KASIR);

        // 1. Tunai lunas langsung tercatat lunas
        $this->actingAs($kasir)->post(route('kasir.transaksi.store'), [
            'customer_mode' => 'new',
            'new_customer_name' => 'Tunai Penuh',
            'new_customer_phone' => '081200000001',
            'order_type' => 'kiloan',
            'service_multiplier_id' => $catalog['multiplier']->id,
            'items' => [['service_id' => $catalog['service']->id, 'quantity' => 2]],
            'paid_amount' => 20000,
            'payment_method' => 'tunai',
        ])->assertRedirect();

        $cashTx = Transaction::latest('id')->firstOrFail();
        $this->assertSame(Transaction::PAYMENT_LUNAS, $cashTx->payment_status);
        $this->assertEquals(20000.0, (float) $cashTx->paid_amount);
        $this->assertEquals(0.0, (float) $cashTx->remaining_amount);
        $this->assertSame(1, Payment::where('transaction_id', $cashTx->id)->count());

        // 2. Tunai DP sebagian tetap mencatat DP dan sisa tagihan
        $this->actingAs($kasir)->post(route('kasir.transaksi.store'), [
            'customer_mode' => 'new',
            'new_customer_name' => 'Tunai DP',
            'new_customer_phone' => '081200000002',
            'order_type' => 'kiloan',
            'service_multiplier_id' => $catalog['multiplier']->id,
            'items' => [['service_id' => $catalog['service']->id, 'quantity' => 3]],
            'paid_amount' => 10000,
            'payment_method' => 'tunai',
        ])->assertRedirect()->assertSessionHas('open_qris_modal', true);

        $dpTx = Transaction::latest('id')->firstOrFail();
        $this->assertSame(Transaction::PAYMENT_BELUM_LUNAS, $dpTx->payment_status);
        $this->assertEquals(10000.0, (float) $dpTx->paid_amount);
        $this->assertEquals(20000.0, (float) $dpTx->remaining_amount);

        // 3. Non-tunai (QRIS) tidak boleh dianggap lunas walau klien mengirim paid_amount penuh
        $this->actingAs($kasir)->post(route('kasir.transaksi.store'), [
            'customer_mode' => 'new',
            'new_customer_name' => 'Pelanggan QRIS',
            'new_customer_phone' => '081200000003',
            'order_type' => 'kiloan',
            'service_multiplier_id' => $catalog['multiplier']->id,
            'items' => [['service_id' => $catalog['service']->id, 'quantity' => 3]],
            'paid_amount' => 30000,
            'payment_method' => 'qris',
        ])->assertRedirect()->assertSessionHas('open_qris_modal', true);

        $qrisTx = Transaction::latest('id')->firstOrFail();
        $this->assertSame(Transaction::PAYMENT_BELUM_LUNAS, $qrisTx->payment_status);
        $this->assertEquals(0.0, (float) $qrisTx->paid_amount);
        $this->assertEquals(30000.0, (float) $qrisTx->remaining_amount);
        $this->assertSame(0, Payment::where('transaction_id', $qrisTx->id)->count());
    }

    public function test_initiate_uses_server_remaining_amount_reuses_active_attempt_and_regenerates_when_expired(): void
    {
        $kasir = $this->createUser(User::ROLE_KASIR);
        $pelanggan = $this->createUser(User::ROLE_PELANGGAN);
        $customer = Customer::create([
            'user_id' => $pelanggan->id,
            'name' => $pelanggan->name,
            'phone' => $pelanggan->phone,
        ]);

        // Transaksi Rp 30.000 dengan DP Rp 5.000 -> sisa server Rp 25.000
        $tx = $this->createUnpaidTransaction($kasir, $customer, 30000, 5000);

        Http::fake(function ($request) {
            $body = $request->data();
            $orderId = $body['transaction_details']['order_id'] ?? 'ORD-UNKNOWN';
            $gross = $body['transaction_details']['gross_amount'] ?? 0;

            return Http::response([
                'status_code' => '201',
                'transaction_id' => 'mid-tx-'.uniqid(),
                'order_id' => $orderId,
                'gross_amount' => number_format((float) $gross, 2, '.', ''),
                'payment_type' => 'qris',
                'transaction_status' => 'pending',
                'expiry_time' => now()->addMinutes(15)->format('Y-m-d H:i:s'),
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'method' => 'GET',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/mock/qr-code',
                    ],
                ],
                'qr_string' => '000201010212MOCKQRIS',
            ], 201);
        });

        // Klien mencoba mengirim amount palsu (Rp 1.000) -> harus diabaikan, tetap Rp 25.000 dari DB
        $res1 = $this->actingAs($pelanggan)->postJson(route('midtrans.initiate', $tx->id), [
            'payment_method' => 'qris',
            'amount' => 1000,
        ]);

        $res1->assertOk()
            ->assertJsonPath('data.attempt.amount', 25000)
            ->assertJsonPath('data.attempt.qr_code_url', 'https://api.sandbox.midtrans.com/v2/qris/mock/qr-code')
            ->assertJsonPath('data.attempt.sandbox', true);

        $firstOrderId = $res1->json('data.attempt.order_id');
        Http::assertSentCount(1);

        // Permintaan kedua untuk ewallet/qris yang masih aktif menggunakan ulang attempt yang sama
        $res2 = $this->actingAs($pelanggan)->postJson(route('midtrans.initiate', $tx->id), [
            'payment_method' => 'ewallet',
        ]);

        $res2->assertOk()->assertJsonPath('data.attempt.order_id', $firstOrderId);
        Http::assertSentCount(1);

        // Simulasikan attempt sudah melewati waktu kedaluwarsa -> harus ditandai expire & dibuat attempt baru
        MidtransPaymentAttempt::where('order_id', $firstOrderId)->update([
            'expires_at' => now()->subMinute(),
        ]);

        $res3 = $this->actingAs($pelanggan)->postJson(route('midtrans.initiate', $tx->id), [
            'payment_method' => 'qris',
        ]);

        $res3->assertOk();
        $newOrderId = $res3->json('data.attempt.order_id');
        $this->assertNotSame($firstOrderId, $newOrderId);
        $this->assertSame(
            MidtransPaymentAttempt::STATUS_EXPIRED,
            MidtransPaymentAttempt::where('order_id', $firstOrderId)->value('status')
        );
        Http::assertSentCount(2);
    }

    public function test_switching_from_qris_to_virtual_account_cancels_previous_attempt_and_creates_va(): void
    {
        $kasir = $this->createUser(User::ROLE_KASIR);
        $pelanggan = $this->createUser(User::ROLE_PELANGGAN);
        $customer = Customer::create([
            'user_id' => $pelanggan->id,
            'name' => $pelanggan->name,
            'phone' => $pelanggan->phone,
        ]);
        $tx = $this->createUnpaidTransaction($kasir, $customer, 40000, 0);

        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/cancel')) {
                return Http::response(['status_code' => '200', 'transaction_status' => 'cancel'], 200);
            }

            $body = $request->data();
            $orderId = $body['transaction_details']['order_id'];
            $gross = number_format((float) $body['transaction_details']['gross_amount'], 2, '.', '');

            if (($body['payment_type'] ?? '') === 'bank_transfer') {
                return Http::response([
                    'status_code' => '201',
                    'transaction_id' => 'mid-va-1',
                    'order_id' => $orderId,
                    'gross_amount' => $gross,
                    'payment_type' => 'bank_transfer',
                    'transaction_status' => 'pending',
                    'va_numbers' => [['bank' => 'bca', 'va_number' => '8830123456789']],
                    'expiry_time' => now()->addHours(24)->format('Y-m-d H:i:s'),
                ], 201);
            }

            return Http::response([
                'status_code' => '201',
                'transaction_id' => 'mid-qris-1',
                'order_id' => $orderId,
                'gross_amount' => $gross,
                'payment_type' => 'qris',
                'transaction_status' => 'pending',
                'actions' => [['name' => 'generate-qr-code-v2', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/1/qr-code']],
            ], 201);
        });

        $qrisRes = $this->actingAs($pelanggan)->postJson(route('midtrans.initiate', $tx->id), [
            'payment_method' => 'qris',
        ])->assertOk();
        $qrisOrderId = $qrisRes->json('data.attempt.order_id');

        $vaRes = $this->actingAs($pelanggan)->postJson(route('midtrans.initiate', $tx->id), [
            'payment_method' => 'transfer',
            'bank' => 'bca',
        ])->assertOk();

        $vaRes->assertJsonPath('data.attempt.va_number', '8830123456789')
            ->assertJsonPath('data.attempt.bank', 'bca');

        $this->assertSame(
            MidtransPaymentAttempt::STATUS_CANCELLED,
            MidtransPaymentAttempt::where('order_id', $qrisOrderId)->value('status')
        );
    }

    public function test_authorization_and_paid_transaction_rejection(): void
    {
        Http::fake([
            '*/v2/charge' => fn ($req) => Http::response([
                'status_code' => '201',
                'transaction_id' => 'mid-owner-1',
                'order_id' => $req->data()['transaction_details']['order_id'],
                'gross_amount' => '20000.00',
                'payment_type' => 'qris',
                'transaction_status' => 'pending',
                'actions' => [['name' => 'generate-qr-code', 'url' => 'https://api.sandbox.midtrans.com/qr']],
            ], 201),
        ]);

        $owner = $this->createUser(User::ROLE_OWNER);
        $kasir = $this->createUser(User::ROLE_KASIR);
        $petugas = $this->createUser(User::ROLE_PETUGAS);
        $pelangganA = $this->createUser(User::ROLE_PELANGGAN);
        $pelangganB = $this->createUser(User::ROLE_PELANGGAN);

        $customerA = Customer::create([
            'user_id' => $pelangganA->id,
            'name' => $pelangganA->name,
            'phone' => $pelangganA->phone,
        ]);

        $unpaidTx = $this->createUnpaidTransaction($kasir, $customerA, 20000, 0);
        $paidTx = $this->createUnpaidTransaction($kasir, $customerA, 20000, 20000);

        // Transaksi sudah lunas ditolak (422) tanpa memanggil Midtrans
        $this->actingAs($kasir)->postJson(route('midtrans.initiate', $paidTx->id), [
            'payment_method' => 'qris',
        ])->assertStatus(422);

        // Pelanggan B & Petugas ditolak (403) pada transaksi Pelanggan A
        $this->actingAs($pelangganB)->postJson(route('midtrans.initiate', $unpaidTx->id), [
            'payment_method' => 'qris',
        ])->assertForbidden();

        $this->actingAs($petugas)->postJson(route('midtrans.initiate', $unpaidTx->id), [
            'payment_method' => 'qris',
        ])->assertForbidden();

        Http::assertNothingSent();

        // Owner diizinkan membuat attempt untuk transaksi mana pun
        $ownerRes = $this->actingAs($owner)->postJson(route('midtrans.initiate', $unpaidTx->id), [
            'payment_method' => 'qris',
        ])->assertOk();

        Http::assertSentCount(1);

        $attemptId = $ownerRes->json('data.attempt.id');

        // Pelanggan B & Petugas juga ditolak pada pengecekan status attempt
        $this->actingAs($pelangganB)->getJson(route('midtrans.status', $attemptId))->assertForbidden();
        $this->actingAs($petugas)->getJson(route('midtrans.status', $attemptId))->assertForbidden();
    }

    public function test_webhook_validates_signature_and_amount_reconfirms_get_status_is_idempotent_and_broadcasts(): void
    {
        Event::fake([PembayaranDiperbarui::class]);

        $kasir = $this->createUser(User::ROLE_KASIR);
        $pelanggan = $this->createUser(User::ROLE_PELANGGAN);
        $customer = Customer::create([
            'user_id' => $pelanggan->id,
            'name' => $pelanggan->name,
            'phone' => $pelanggan->phone,
        ]);

        $tx = $this->createUnpaidTransaction($kasir, $customer, 35000, 0);
        $attempt = MidtransPaymentAttempt::create([
            'transaction_id' => $tx->id,
            'order_id' => $tx->invoice_number.'-TEST01',
            'midtrans_transaction_id' => 'mid-webhook-1',
            'amount' => 35000,
            'payment_method' => 'qris',
            'status' => MidtransPaymentAttempt::STATUS_PENDING,
            'expires_at' => now()->addMinutes(15),
        ]);

        // 1. Signature salah -> 403
        $this->postJson('/api/midtrans/notification', [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => '35000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ])->assertForbidden();

        // 2. Gross amount tidak cocok (walau signature valid untuk angka palsu itu) -> 422
        $this->postJson('/api/midtrans/notification', [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => '1000.00',
            'transaction_status' => 'settlement',
            'signature_key' => $this->signNotification($attempt->order_id, '200', '1000.00'),
        ])->assertStatus(422);

        $this->assertSame(Transaction::PAYMENT_BELUM_LUNAS, $tx->fresh()->payment_status);

        // 3. Get Status gagal karena jaringan -> balas 5xx dan JANGAN tandai lunas
        Http::fakeSequence()
            ->pushFailedConnection()
            ->push([
                'status_code' => '200',
                'transaction_id' => 'mid-webhook-1',
                'order_id' => $attempt->order_id,
                'gross_amount' => '35000.00',
                'payment_type' => 'qris',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ], 200);

        $validPayload = [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => '35000.00',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'signature_key' => $this->signNotification($attempt->order_id, '200', '35000.00'),
        ];

        $this->postJson('/api/midtrans/notification', $validPayload)->assertStatus(503);
        $this->assertSame(Transaction::PAYMENT_BELUM_LUNAS, $tx->fresh()->payment_status);
        Event::assertNotDispatched(PembayaranDiperbarui::class);

        // 4. Retry webhook saat Get Status sukses -> transaksi LUNAS + broadcast event
        $this->postJson('/api/midtrans/notification', $validPayload)->assertOk();

        $freshTx = $tx->fresh();
        $this->assertSame(Transaction::PAYMENT_LUNAS, $freshTx->payment_status);
        $this->assertEquals(0.0, (float) $freshTx->remaining_amount);
        $this->assertEquals(35000.0, (float) $freshTx->paid_amount);
        $this->assertSame(MidtransPaymentAttempt::STATUS_SETTLEMENT, $attempt->fresh()->status);
        $this->assertSame(1, Payment::where('transaction_id', $tx->id)->count());

        Event::assertDispatchedTimes(PembayaranDiperbarui::class, 1);

        // 5. Idempotensi: notifikasi duplikat berulang balas 200 tanpa Payment baru atau broadcast ganda
        $this->postJson('/api/midtrans/notification', $validPayload)->assertOk();
        $this->postJson('/api/midtrans/notification', $validPayload)->assertOk();

        $this->assertSame(1, Payment::where('transaction_id', $tx->id)->count());
        Event::assertDispatchedTimes(PembayaranDiperbarui::class, 1);
    }

    public function test_kasir_manual_cash_settlement_supersedes_attempt_and_ignores_late_webhook(): void
    {
        Event::fake([PembayaranDiperbarui::class]);
        Http::fake([
            '*/cancel' => Http::response(['status_code' => '200', 'transaction_status' => 'cancel'], 200),
            '*/status' => fn () => Http::response([
                'status_code' => '200',
                'transaction_id' => 'mid-late-1',
                'order_id' => 'INV-CASH-LATE',
                'gross_amount' => '25000.00',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ], 200),
        ]);

        $kasir = $this->createUser(User::ROLE_KASIR);
        $pelanggan = $this->createUser(User::ROLE_PELANGGAN);
        $customer = Customer::create([
            'user_id' => $pelanggan->id,
            'name' => $pelanggan->name,
            'phone' => $pelanggan->phone,
        ]);

        $tx = $this->createUnpaidTransaction($kasir, $customer, 25000, 0);
        $attempt = MidtransPaymentAttempt::create([
            'transaction_id' => $tx->id,
            'order_id' => 'INV-CASH-LATE',
            'midtrans_transaction_id' => 'mid-late-1',
            'amount' => 25000,
            'payment_method' => 'qris',
            'status' => MidtransPaymentAttempt::STATUS_PENDING,
            'expires_at' => now()->addMinutes(15),
        ]);

        // Kasir klik Tandai Lunas Tunai
        $this->actingAs($kasir)
            ->postJson(route('kasir.transaksi.lunas_tunai', $tx->id))
            ->assertOk()
            ->assertJsonPath('data.payment_status', Transaction::PAYMENT_LUNAS);

        $payment = Payment::where('transaction_id', $tx->id)->firstOrFail();
        $this->assertSame($kasir->id, $payment->user_id);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame(MidtransPaymentAttempt::STATUS_SUPERSEDED, $attempt->fresh()->status);

        // Notifikasi terlambat dari Midtrans tidak boleh membuat Payment kedua
        $this->postJson('/api/midtrans/notification', [
            'order_id' => 'INV-CASH-LATE',
            'status_code' => '200',
            'gross_amount' => '25000.00',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'signature_key' => $this->signNotification('INV-CASH-LATE', '200', '25000.00'),
        ])->assertOk();

        $this->assertSame(1, Payment::where('transaction_id', $tx->id)->count());
    }

    public function test_status_polling_endpoint_throttles_midtrans_calls_for_ten_seconds_and_settles(): void
    {
        Event::fake([PembayaranDiperbarui::class]);

        $kasir = $this->createUser(User::ROLE_KASIR);
        $pelanggan = $this->createUser(User::ROLE_PELANGGAN);
        $customer = Customer::create([
            'user_id' => $pelanggan->id,
            'name' => $pelanggan->name,
            'phone' => $pelanggan->phone,
        ]);

        $tx = $this->createUnpaidTransaction($kasir, $customer, 18000, 0);
        $attempt = MidtransPaymentAttempt::create([
            'transaction_id' => $tx->id,
            'order_id' => 'INV-POLL-MT-1',
            'midtrans_transaction_id' => 'mid-poll-1',
            'amount' => 18000,
            'payment_method' => 'qris',
            'status' => MidtransPaymentAttempt::STATUS_PENDING,
            'expires_at' => now()->addMinutes(15),
        ]);
        $attempt->forceFill(['created_at' => now()->subMinutes(2)])->save();

        Http::fakeSequence()
            ->push([
                'status_code' => '201',
                'order_id' => 'INV-POLL-MT-1',
                'gross_amount' => '18000.00',
                'transaction_status' => 'pending',
            ], 200)
            ->push([
                'status_code' => '200',
                'transaction_id' => 'mid-poll-1',
                'order_id' => 'INV-POLL-MT-1',
                'gross_amount' => '18000.00',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ], 200);

        // Panggilan pertama memanggil Midtrans Get Status
        $this->actingAs($pelanggan)->getJson(route('midtrans.status', $attempt->id))
            ->assertOk()
            ->assertJsonPath('data.attempt.status', 'pending');
        Http::assertSentCount(1);

        // Panggilan kedua sebelum 10 detik di-throttle (tidak memanggil Midtrans lagi)
        $this->actingAs($pelanggan)->getJson(route('midtrans.status', $attempt->id))
            ->assertOk();
        Http::assertSentCount(1);

        // Setelah jendela 10 detik berlalu, memanggil Midtrans dan melunasi transaksi
        $this->travel(11)->seconds();
        $this->actingAs($pelanggan)->getJson(route('midtrans.status', $attempt->id))
            ->assertOk()
            ->assertJsonPath('data.transaction.payment_status', Transaction::PAYMENT_LUNAS);

        Http::assertSentCount(2);
        Event::assertDispatchedTimes(PembayaranDiperbarui::class, 1);
    }

    public function test_pelanggan_payment_page_shows_sandbox_badge_and_indonesian_file_validation(): void
    {
        $kasir = $this->createUser(User::ROLE_KASIR);
        $pelanggan = $this->createUser(User::ROLE_PELANGGAN);
        $customer = Customer::create([
            'user_id' => $pelanggan->id,
            'name' => $pelanggan->name,
            'phone' => $pelanggan->phone,
        ]);
        $tx = $this->createUnpaidTransaction($kasir, $customer, 30000, 0);

        $this->actingAs($pelanggan)
            ->get(route('pelanggan.pembayaran.show', $tx->invoice_number))
            ->assertOk()
            ->assertSee('MODE SANDBOX')
            ->assertSee('Transfer Bank Virtual Account (BCA / BNI / BRI / Permata / CIMB)')
            ->assertSee('Silakan pilih file bukti pembayaran terlebih dahulu.');

        $this->actingAs($pelanggan)
            ->from(route('pelanggan.pembayaran.show', $tx->invoice_number))
            ->post(route('pelanggan.pembayaran.proses', $tx->invoice_number), [
                'payment_method' => 'transfer',
            ])
            ->assertRedirect(route('pelanggan.pembayaran.show', $tx->invoice_number))
            ->assertSessionHasErrors([
                'bukti_bayar' => 'Silakan pilih file bukti pembayaran terlebih dahulu.',
            ]);
    }
}
