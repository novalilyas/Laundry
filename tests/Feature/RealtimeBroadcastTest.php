<?php

namespace Tests\Feature;

use App\Events\PembayaranDiperbarui;
use App\Events\TahapanDiperbarui;
use App\Events\TransaksiDibuat;
use App\Models\Customer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceMultiplier;
use App\Models\Transaction;
use App\Models\User;
use App\Support\RealtimeBroadcaster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RealtimeBroadcastTest extends TestCase
{
    use RefreshDatabase;

    private function enableReverbAuthDriver(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-reverb-key',
            'broadcasting.connections.reverb.secret' => 'test-reverb-secret',
            'broadcasting.connections.reverb.app_id' => 'test-reverb-app',
            'broadcasting.connections.reverb.options.host' => '127.0.0.1',
            'broadcasting.connections.reverb.options.port' => 8080,
            'broadcasting.connections.reverb.options.scheme' => 'http',
            'broadcasting.connections.reverb.options.useTLS' => false,
        ]);

        Broadcast::purge('reverb');
        Broadcast::setDefaultDriver('reverb');
        require base_path('routes/channels.php');
    }

    /**
     * @return array{service: Service, multiplier: ServiceMultiplier}
     */
    private function seedCatalog(): array
    {
        $category = ServiceCategory::create([
            'name' => 'Laundry Kiloan',
            'code' => 'KIL',
            'description' => 'Kategori uji',
        ]);

        $service = Service::create([
            'category_id' => $category->id,
            'name' => 'Cuci Komplit Uji',
            'unit' => 'kg',
            'base_price' => 8000,
            'butuh_cuci' => true,
            'butuh_kering' => true,
            'butuh_setrika' => true,
            'is_active' => true,
        ]);

        $multiplier = ServiceMultiplier::create([
            'name' => 'Reguler',
            'code' => 'REG',
            'multiplier' => 1.0,
            'estimated_hours' => 48,
            'is_active' => true,
        ]);

        return compact('service', 'multiplier');
    }

    private function createUser(string $role, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'phone' => '081200000000',
            'is_active' => true,
            'approval_status' => 'approved',
            'email_verified_at' => now(),
        ], $overrides));
    }

    public function test_operational_and_customer_channel_authorization(): void
    {
        $this->enableReverbAuthDriver();

        $owner = $this->createUser(User::ROLE_OWNER);
        $kasir = $this->createUser(User::ROLE_KASIR);
        $petugas = $this->createUser(User::ROLE_PETUGAS);
        $pendingStaff = $this->createUser(User::ROLE_PETUGAS, ['approval_status' => 'pending']);
        $rejectedStaff = $this->createUser(User::ROLE_KASIR, ['approval_status' => 'rejected']);
        $inactiveStaff = $this->createUser(User::ROLE_KASIR, ['is_active' => false]);

        $pelangganA = $this->createUser(User::ROLE_PELANGGAN);
        $pelangganB = $this->createUser(User::ROLE_PELANGGAN);
        $unverifiedPelanggan = $this->createUser(User::ROLE_PELANGGAN);
        $unverifiedPelanggan->emailOtp()->create([
            'otp_hash' => 'hash',
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'last_sent_at' => now(),
            'verified_at' => null,
        ]);

        // Karyawan aktif & approved dapat mengakses private-operasional
        foreach ([$owner, $kasir, $petugas] as $staff) {
            $this->actingAs($staff)->post('/broadcasting/auth', [
                'channel_name' => 'private-operasional',
                'socket_id' => '1234.5678',
            ])->assertOk();
        }

        // Karyawan pending, rejected, atau nonaktif ditolak di private-operasional
        foreach ([$pendingStaff, $rejectedStaff, $inactiveStaff] as $blockedStaff) {
            $this->actingAs($blockedStaff)->post('/broadcasting/auth', [
                'channel_name' => 'private-operasional',
                'socket_id' => '1234.5678',
            ])->assertForbidden();
        }

        // Pelanggan ditolak di private-operasional
        $this->actingAs($pelangganA)->post('/broadcasting/auth', [
            'channel_name' => 'private-operasional',
            'socket_id' => '1234.5678',
        ])->assertForbidden();

        // Pelanggan A hanya boleh subscribe channel miliknya sendiri
        $this->actingAs($pelangganA)->post('/broadcasting/auth', [
            'channel_name' => 'private-pelanggan.'.$pelangganA->id,
            'socket_id' => '1234.5678',
        ])->assertOk();

        $this->actingAs($pelangganA)->post('/broadcasting/auth', [
            'channel_name' => 'private-pelanggan.'.$pelangganB->id,
            'socket_id' => '1234.5678',
        ])->assertForbidden();

        // Karyawan tidak bisa subscribe channel pribadi pelanggan
        $this->actingAs($kasir)->post('/broadcasting/auth', [
            'channel_name' => 'private-pelanggan.'.$pelangganA->id,
            'socket_id' => '1234.5678',
        ])->assertForbidden();

        // Pelanggan dengan OTP belum diverifikasi ditolak
        $this->actingAs($unverifiedPelanggan)->post('/broadcasting/auth', [
            'channel_name' => 'private-pelanggan.'.$unverifiedPelanggan->id,
            'socket_id' => '1234.5678',
        ])->assertForbidden();
    }

    public function test_kasir_store_links_verified_customer_by_email_and_broadcasts_safely(): void
    {
        Event::fake([TransaksiDibuat::class]);
        $catalog = $this->seedCatalog();

        $kasir = $this->createUser(User::ROLE_KASIR);
        $pelangganUser = $this->createUser(User::ROLE_PELANGGAN, [
            'email' => 'verified.customer@kleanglass.test',
            'phone' => '081111111111',
            'email_verified_at' => now(),
        ]);

        // Walk-in dengan nomor HP sama tapi tanpa email tidak boleh tertaut ke akun pelanggan
        $this->actingAs($kasir)->post(route('kasir.transaksi.store'), [
            'customer_mode' => 'new',
            'new_customer_name' => 'Walk In Sama HP',
            'new_customer_phone' => '081111111111',
            'order_type' => 'kiloan',
            'service_multiplier_id' => $catalog['multiplier']->id,
            'items' => [
                ['service_id' => $catalog['service']->id, 'quantity' => 2],
            ],
            'paid_amount' => 16000,
            'payment_method' => 'tunai',
        ])->assertRedirect();

        Event::assertDispatched(TransaksiDibuat::class, function (TransaksiDibuat $event) {
            $channels = array_map(fn ($ch) => $ch->name, $event->broadcastOn());

            return $channels === ['private-operasional'] && $event->customerUserId === null;
        });

        // Customer baru dengan email cocok ke User pelanggan terverifikasi tertaut ke akunnya
        $this->actingAs($kasir)->post(route('kasir.transaksi.store'), [
            'customer_mode' => 'new',
            'new_customer_name' => 'Pelanggan Terverifikasi',
            'new_customer_phone' => '089999999999',
            'new_customer_email' => 'verified.customer@kleanglass.test',
            'order_type' => 'kiloan',
            'service_multiplier_id' => $catalog['multiplier']->id,
            'items' => [
                ['service_id' => $catalog['service']->id, 'quantity' => 3],
            ],
            'paid_amount' => 0,
            'payment_method' => 'qris',
        ])->assertRedirect();

        Event::assertDispatched(TransaksiDibuat::class, function (TransaksiDibuat $event) use ($pelangganUser) {
            $channels = array_map(fn ($ch) => $ch->name, $event->broadcastOn());
            $payload = $event->broadcastWith()['transaction'] ?? [];

            return $channels === ['private-operasional', 'private-pelanggan.'.$pelangganUser->id]
                && $event->customerUserId === $pelangganUser->id
                && ! array_key_exists('bukti_bayar', $payload)
                && ! array_key_exists('user_id', $payload);
        });
    }

    public function test_petugas_toggle_and_kasir_payment_verification_dispatch_events_without_sensitive_fields(): void
    {
        Event::fake([TahapanDiperbarui::class, PembayaranDiperbarui::class]);
        $catalog = $this->seedCatalog();

        $kasir = $this->createUser(User::ROLE_KASIR);
        $petugas = $this->createUser(User::ROLE_PETUGAS);
        $pelanggan = $this->createUser(User::ROLE_PELANGGAN);
        $customer = Customer::create([
            'user_id' => $pelanggan->id,
            'name' => $pelanggan->name,
            'phone' => $pelanggan->phone,
        ]);

        $tx = Transaction::create([
            'invoice_number' => 'INV-TEST-0001',
            'customer_id' => $customer->id,
            'user_id' => $kasir->id,
            'order_type' => 'kiloan',
            'service_multiplier_id' => $catalog['multiplier']->id,
            'multiplier_name' => 'Reguler',
            'multiplier_rate' => 1.0,
            'total_weight' => 2.0,
            'subtotal' => 16000,
            'speed_charge' => 0,
            'addon_total' => 0,
            'grand_total' => 16000,
            'paid_amount' => 0,
            'remaining_amount' => 16000,
            'payment_status' => Transaction::PAYMENT_MENUNGGU_VERIFIKASI,
            'payment_method' => 'transfer',
            'laundry_status' => Transaction::STATUS_ANTRIAN,
            'butuh_cuci' => true,
            'butuh_kering' => true,
            'butuh_setrika' => true,
            'bukti_bayar' => 'bukti_bayar/rahasia.jpg',
        ]);

        $this->actingAs($petugas)->post(route('petugas.transaksi.tugas', $tx->id), [
            'tugas' => 'cuci',
            'action' => 'selesai',
        ])->assertRedirect();

        Event::assertDispatched(TahapanDiperbarui::class, function (TahapanDiperbarui $event) use ($pelanggan) {
            $channels = array_map(fn ($ch) => $ch->name, $event->broadcastOn());

            return $channels === ['private-operasional', 'private-pelanggan.'.$pelanggan->id]
                && ($event->transaction['laundry_status'] ?? null) === Transaction::STATUS_PROSES;
        });

        $this->actingAs($kasir)->post(route('kasir.transaksi.verifikasi', $tx->id), [
            'action' => 'setuju',
        ])->assertRedirect();

        Event::assertDispatched(PembayaranDiperbarui::class, function (PembayaranDiperbarui $event) use ($pelanggan) {
            $channels = array_map(fn ($ch) => $ch->name, $event->broadcastOn());
            $payload = $event->broadcastWith()['transaction'] ?? [];

            return $channels === ['private-operasional', 'private-pelanggan.'.$pelanggan->id]
                && ($payload['payment_status'] ?? null) === Transaction::PAYMENT_LUNAS
                && ! array_key_exists('bukti_bayar', $payload);
        });
    }

    public function test_polling_endpoints_enforce_role_and_return_expected_payload(): void
    {
        $catalog = $this->seedCatalog();
        $kasir = $this->createUser(User::ROLE_KASIR);
        $petugas = $this->createUser(User::ROLE_PETUGAS);
        $pelanggan = $this->createUser(User::ROLE_PELANGGAN);
        $customer = Customer::create([
            'user_id' => $pelanggan->id,
            'name' => $pelanggan->name,
            'phone' => $pelanggan->phone,
        ]);

        $tx = Transaction::create([
            'invoice_number' => 'INV-POLL-0001',
            'customer_id' => $customer->id,
            'user_id' => $kasir->id,
            'order_type' => 'kiloan',
            'service_multiplier_id' => $catalog['multiplier']->id,
            'multiplier_name' => 'Reguler',
            'multiplier_rate' => 1.0,
            'total_weight' => 3.0,
            'subtotal' => 24000,
            'speed_charge' => 0,
            'addon_total' => 0,
            'grand_total' => 24000,
            'paid_amount' => 0,
            'remaining_amount' => 24000,
            'payment_status' => Transaction::PAYMENT_BELUM_LUNAS,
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
            'unit_price' => 8000,
            'subtotal' => 24000,
            'butuh_cuci' => true,
            'butuh_kering' => true,
            'butuh_setrika' => true,
        ]);

        $this->actingAs($pelanggan)
            ->getJson('/api/pelanggan/cucian-aktif')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.0.invoice_number', 'INV-POLL-0001')
            ->assertJsonPath('data.0.items.0.item_name', 'Cuci Komplit Uji');

        $this->actingAs($pelanggan)->getJson('/api/petugas/antrean')->assertForbidden();
        $this->actingAs($pelanggan)->getJson('/api/kasir/dashboard')->assertForbidden();

        $this->actingAs($petugas)
            ->getJson('/api/petugas/antrean')
            ->assertOk()
            ->assertJsonPath('data.stats.antrian', 1);

        $this->actingAs($kasir)
            ->getJson('/api/kasir/dashboard')
            ->assertOk()
            ->assertJsonPath('data.stats.count_antrian', 1);
    }

    public function test_broadcaster_helper_swallows_transport_exceptions(): void
    {
        Event::shouldReceive('dispatch')->once()->andThrow(new \RuntimeException('Reverb server offline'));

        RealtimeBroadcaster::dispatch(new \stdClass);

        $this->assertTrue(true);
    }
}
