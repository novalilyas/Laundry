<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceMultiplier;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingPageTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => ucfirst($role).' Uji',
            'role' => $role,
            'phone' => '081200001111',
            'is_active' => true,
            'approval_status' => 'approved',
            'email_verified_at' => now(),
        ], $overrides));
    }

    private function createSampleTransaction(User $kasir, Customer $customer, string $invoiceNumber = 'INV-TRK-20261204'): Transaction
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

        $transaction = Transaction::create([
            'invoice_number' => $invoiceNumber,
            'customer_id' => $customer->id,
            'user_id' => $kasir->id,
            'order_type' => 'kiloan',
            'service_multiplier_id' => $multiplier->id,
            'multiplier_name' => 'Reguler',
            'multiplier_rate' => 1.0,
            'total_weight' => 4.75,
            'subtotal' => 47500,
            'speed_charge' => 0,
            'addon_total' => 0,
            'grand_total' => 47500,
            'paid_amount' => 0,
            'remaining_amount' => 47500,
            'payment_status' => Transaction::PAYMENT_BELUM_LUNAS,
            'payment_method' => 'qris',
            'laundry_status' => Transaction::STATUS_PROSES,
            'butuh_cuci' => true,
            'butuh_kering' => true,
            'butuh_setrika' => true,
            'cuci_selesai_at' => now()->subHour(),
            'estimated_completion_at' => now()->addDay(),
            'notes' => 'Catatan rahasia internal kasir',
        ]);

        $transaction->items()->create([
            'service_id' => $service->id,
            'item_name' => $service->name,
            'unit' => 'kg',
            'quantity' => 4.75,
            'unit_price' => 10000,
            'subtotal' => 47500,
            'butuh_cuci' => true,
            'butuh_kering' => true,
            'butuh_setrika' => true,
        ]);

        return $transaction;
    }

    public function test_guest_tracking_page_renders_masuk_and_daftar_without_dashboard_or_cek_resi(): void
    {
        $response = $this->get('/cek-status');

        $response->assertOk();
        $response->assertSeeText('Klean Glass');
        $response->assertSeeText('Laundry Management');
        $response->assertSeeText('Pelacakan Pesanan Real-Time');
        $response->assertSeeText('Masuk');
        $response->assertSeeText('Daftar');
        $response->assertSee(route('login'), false);
        $response->assertSee(route('register'), false);

        $response->assertDontSeeText('Cek Resi');
        $response->assertDontSeeText('Dashboard');
        $response->assertDontSeeText('Divisi Otorisasi:');
    }

    public function test_logged_in_pelanggan_renders_inside_customer_portal_layout_without_sidebar_tracking_link(): void
    {
        $pelanggan = $this->createUser('pelanggan', ['name' => 'Pelanggan Aktif']);

        $response = $this->actingAs($pelanggan)->get('/cek-status');

        $response->assertOk();
        $response->assertSeeText('Divisi Otorisasi:');
        $response->assertSeeText('Portal Pelanggan');
        $response->assertSeeText('Cucian & Pesanan Saya');
        $response->assertSeeText('Keluar (Logout)');

        // Sidebar pelanggan tidak lagi menampilkan tautan Tracking Publik maupun judul seksi kosong
        $response->assertDontSeeText('Tautan Eksternal');
        $response->assertDontSee('href="'.route('tracking.index').'"', false);

        $response->assertDontSeeText('Cek Resi');
        $response->assertDontSee(route('login'), false);
        $response->assertDontSee(route('register'), false);
        $response->assertDontSeeText('Menu Owner');
        $response->assertDontSeeText('Front Office Kasir');
        $response->assertDontSeeText('Divisi Produksi');
    }

    public function test_logged_in_employees_render_tracking_page_with_their_respective_role_layouts(): void
    {
        $owner = $this->createUser('owner', ['email' => 'owner-trk@example.test']);
        $kasir = $this->createUser('kasir', ['email' => 'kasir-trk@example.test']);
        $petugas = $this->createUser('petugas', ['email' => 'petugas-trk@example.test']);

        $this->actingAs($owner)->get('/cek-status')
            ->assertOk()
            ->assertSeeText('Menu Owner')
            ->assertSeeText('Dashboard Bisnis')
            ->assertSeeText('Tracking Publik')
            ->assertDontSeeText('Cek Resi')
            ->assertDontSee(route('login'), false)
            ->assertDontSee(route('register'), false)
            ->assertDontSeeText('Front Office Kasir')
            ->assertDontSeeText('Portal Pelanggan');

        $this->actingAs($kasir)->get('/cek-status')
            ->assertOk()
            ->assertSeeText('Front Office Kasir')
            ->assertSeeText('Dashboard Kasir')
            ->assertSeeText('Kasir POS (Order)')
            ->assertSeeText('Tracking Publik')
            ->assertDontSeeText('Cek Resi')
            ->assertDontSee(route('login'), false)
            ->assertDontSee(route('register'), false)
            ->assertDontSeeText('Menu Owner')
            ->assertDontSeeText('Portal Pelanggan');

        $this->actingAs($petugas)->get('/cek-status')
            ->assertOk()
            ->assertSeeText('Divisi Produksi')
            ->assertSeeText('Workspace Produksi')
            ->assertSeeText('Tracking Publik')
            ->assertDontSeeText('Cek Resi')
            ->assertDontSeeText('Dashboard')
            ->assertDontSee(route('login'), false)
            ->assertDontSee(route('register'), false)
            ->assertDontSeeText('Menu Owner')
            ->assertDontSeeText('Portal Pelanggan');
    }

    public function test_search_by_invoice_and_whatsapp_preserves_tracking_and_protects_sensitive_data_from_guests(): void
    {
        $kasir = $this->createUser('kasir', ['email' => 'kasir-pos@example.test']);
        $ownerPelanggan = $this->createUser('pelanggan', [
            'name' => 'Anisa Rahmawati',
            'email' => 'anisa@example.test',
            'phone' => '081299887766',
        ]);
        $otherPelanggan = $this->createUser('pelanggan', [
            'name' => 'Budi Lain',
            'email' => 'budi@example.test',
            'phone' => '081233445566',
        ]);

        $customer = Customer::create([
            'user_id' => $ownerPelanggan->id,
            'name' => 'Anisa Rahmawati',
            'phone' => '081299887766',
            'address' => 'Jl. Melati No. 99 Rahasia',
            'notes' => 'VIP khusus',
        ]);

        $transaction = $this->createSampleTransaction($kasir, $customer, 'INV-TRK-20261204');

        // 1. Tamu mencari dengan nomor invoice
        $guestByInvoice = $this->get('/cek-status?q=INV-TRK-20261204');
        $guestByInvoice->assertOk()
            ->assertSeeText('INV-TRK-20261204')
            ->assertSeeText('A*** R***')
            ->assertSeeText('Sedang Diproses')
            ->assertSeeText('1. Pencucian')
            ->assertSeeText('2. Pengeringan')
            ->assertSeeText('3. Penyetrikaan')
            ->assertSeeText('Belum Lunas')
            ->assertDontSeeText('Anisa Rahmawati')
            ->assertDontSeeText('081299887766')
            ->assertDontSeeText('Jl. Melati No. 99 Rahasia')
            ->assertDontSeeText('Catatan rahasia internal kasir')
            ->assertDontSeeText('47.500')
            ->assertDontSeeText('Struk Digital')
            ->assertDontSee(route('nota.public', $transaction->invoice_number), false);

        // 2. Tamu mencari dengan nomor WhatsApp
        $guestByPhone = $this->get('/cek-status?q=081299887766');
        $guestByPhone->assertOk()
            ->assertSeeText('INV-TRK-20261204')
            ->assertSeeText('A*** R***')
            ->assertSeeText('Sedang Diproses')
            ->assertDontSeeText('Anisa Rahmawati')
            ->assertDontSeeText('Jl. Melati No. 99 Rahasia')
            ->assertDontSeeText('47.500')
            ->assertDontSeeText('Struk Digital')
            ->assertDontSee(route('nota.public', $transaction->invoice_number), false);

        // 3. Pelanggan lain yang bukan pemilik pesanan tetap tidak melihat data sensitif
        $this->actingAs($otherPelanggan)->get('/cek-status?q=INV-TRK-20261204')
            ->assertOk()
            ->assertSeeText('Portal Pelanggan')
            ->assertSeeText('A*** R***')
            ->assertDontSeeText('Anisa Rahmawati')
            ->assertDontSeeText('47.500')
            ->assertDontSeeText('Struk Digital');

        // 4. Pelanggan pemilik pesanan melihat detail penuh & tautan struk
        $this->actingAs($ownerPelanggan)->get('/cek-status?q=INV-TRK-20261204')
            ->assertOk()
            ->assertSeeText('Portal Pelanggan')
            ->assertSeeText('Anisa Rahmawati')
            ->assertSeeText('47.500')
            ->assertSeeText('Struk Digital')
            ->assertSee(route('nota.public', $transaction->invoice_number), false);

        // 5. Karyawan (Kasir) melihat detail penuh di dalam layout Kasir
        $this->actingAs($kasir)->get('/cek-status?q=INV-TRK-20261204')
            ->assertOk()
            ->assertSeeText('Front Office Kasir')
            ->assertSeeText('Anisa Rahmawati')
            ->assertSeeText('47.500')
            ->assertSeeText('Struk Digital')
            ->assertSee(route('nota.public', $transaction->invoice_number), false);
    }
}
