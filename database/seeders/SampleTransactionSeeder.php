<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Customer;
use App\Models\LaundryStatusHistory;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceMultiplier;
use App\Models\Transaction;
use App\Models\TransactionAddon;
use App\Models\TransactionItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SampleTransactionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kasir = User::where('role', User::ROLE_KASIR)->first();
        $pelangganUser = User::where('role', User::ROLE_PELANGGAN)->first();
        $customerAnisa = Customer::where('user_id', $pelangganUser->id)->first();

        $customerDimas = Customer::firstOrCreate(
            ['phone' => '081987654321'],
            ['name' => 'Dimas Pratama', 'address' => 'Jl. Kemang Raya No. 12, Jakarta Selatan']
        );

        $customerSiti = Customer::firstOrCreate(
            ['phone' => '081233445566'],
            ['name' => 'Siti Aminah', 'address' => 'Jl. Tebet Barat No. 5, Jakarta Selatan']
        );

        $reguler = ServiceMultiplier::where('code', 'REG')->first();
        $ekspres = ServiceMultiplier::where('code', 'EXP')->first();
        $kilat = ServiceMultiplier::where('code', 'KLT')->first();

        $cuciKomplit = Service::where('name', 'like', '%Cuci Komplit%')->first();
        $cuciKering = Service::where('name', 'like', '%Cuci Kering Saja%')->first();
        $setrikaSaja = Service::where('name', 'like', '%Setrika Saja%')->first();
        $bedCover = Service::where('name', 'like', '%Bed Cover%')->first();

        $parfum = Addon::where('name', 'like', '%Parfum%')->first();

        // 1. Order Antrian (Pelanggan Anisa)
        if (!Transaction::where('invoice_number', 'INV-20261123-0001')->exists()) {
            $t1 = Transaction::create([
                'invoice_number' => 'INV-20261123-0001',
                'customer_id' => $customerAnisa->id,
                'user_id' => $kasir?->id,
                'order_type' => 'kiloan',
                'service_multiplier_id' => $reguler->id,
                'multiplier_name' => $reguler->name,
                'multiplier_rate' => $reguler->multiplier,
                'total_weight' => 4.0,
                'subtotal' => 32000,
                'speed_charge' => 0,
                'addon_total' => 0,
                'grand_total' => 32000,
                'paid_amount' => 32000,
                'remaining_amount' => 0,
                'payment_status' => Transaction::PAYMENT_LUNAS,
                'payment_method' => 'qris',
                'laundry_status' => Transaction::STATUS_ANTRIAN,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => true,
                'estimated_completion_at' => Carbon::now()->addHours(48),
                'notes' => 'Pakaian kantor, harap hati-hati pada kemeja putih',
            ]);

            TransactionItem::create([
                'transaction_id' => $t1->id,
                'service_id' => $cuciKomplit->id,
                'item_name' => $cuciKomplit->name,
                'unit' => 'kg',
                'quantity' => 4.0,
                'unit_price' => 8000,
                'subtotal' => 32000,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => true,
            ]);

            Payment::create([
                'transaction_id' => $t1->id,
                'user_id' => $kasir?->id,
                'payment_code' => 'PAY-20261123-0001',
                'amount' => 32000,
                'payment_type' => 'lunas',
                'payment_method' => 'qris',
                'status' => Payment::STATUS_VERIFIED,
                'notes' => 'Pembayaran lunas via QRIS di kasir',
                'paid_at' => Carbon::now(),
            ]);

            LaundryStatusHistory::create([
                'transaction_id' => $t1->id,
                'user_id' => $kasir?->id,
                'previous_status' => null,
                'new_status' => Transaction::STATUS_ANTRIAN,
                'notes' => 'Pesanan diterima di kasir',
            ]);
        }

        // 2. Order Sedang Proses (Dimas Pratama)
        if (!Transaction::where('invoice_number', 'INV-20261123-0002')->exists()) {
            $subtotal2 = 40000;
            $speed2 = 20000;
            $addon2 = 3000;
            $grand2 = $subtotal2 + $speed2 + $addon2;

            $t2 = Transaction::create([
                'invoice_number' => 'INV-20261123-0002',
                'customer_id' => $customerDimas->id,
                'user_id' => $kasir?->id,
                'order_type' => 'kiloan',
                'service_multiplier_id' => $ekspres->id,
                'multiplier_name' => $ekspres->name,
                'multiplier_rate' => $ekspres->multiplier,
                'total_weight' => 5.0,
                'subtotal' => $subtotal2,
                'speed_charge' => $speed2,
                'addon_total' => $addon2,
                'grand_total' => $grand2,
                'paid_amount' => $grand2,
                'remaining_amount' => 0,
                'payment_status' => Transaction::PAYMENT_LUNAS,
                'payment_method' => 'tunai',
                'laundry_status' => Transaction::STATUS_PROSES,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => true,
                'cuci_selesai_at' => Carbon::now()->subHour(),
                'estimated_completion_at' => Carbon::now()->addHours(20),
            ]);

            TransactionItem::create([
                'transaction_id' => $t2->id,
                'service_id' => $cuciKomplit->id,
                'item_name' => $cuciKomplit->name,
                'unit' => 'kg',
                'quantity' => 5.0,
                'unit_price' => 8000,
                'subtotal' => $subtotal2,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => true,
            ]);

            TransactionAddon::create([
                'transaction_id' => $t2->id,
                'addon_id' => $parfum->id,
                'addon_name' => $parfum->name,
                'price' => $addon2,
            ]);

            Payment::create([
                'transaction_id' => $t2->id,
                'user_id' => $kasir?->id,
                'payment_code' => 'PAY-20261123-0002',
                'amount' => $grand2,
                'payment_type' => 'lunas',
                'payment_method' => 'tunai',
                'status' => Payment::STATUS_VERIFIED,
                'paid_at' => Carbon::now()->subHours(2),
            ]);
        }

        // 3. Order Siap Ambil (Pelanggan Anisa - Cuci Kering Saja)
        if (!Transaction::where('invoice_number', 'INV-20261123-0003')->exists()) {
            $t3 = Transaction::create([
                'invoice_number' => 'INV-20261123-0003',
                'customer_id' => $customerAnisa->id,
                'user_id' => $kasir?->id,
                'order_type' => 'kiloan',
                'service_multiplier_id' => $reguler->id,
                'multiplier_name' => $reguler->name,
                'multiplier_rate' => $reguler->multiplier,
                'total_weight' => 3.5,
                'subtotal' => 21000,
                'speed_charge' => 0,
                'addon_total' => 0,
                'grand_total' => 21000,
                'paid_amount' => 21000,
                'remaining_amount' => 0,
                'payment_status' => Transaction::PAYMENT_LUNAS,
                'payment_method' => 'transfer',
                'laundry_status' => Transaction::STATUS_SIAP_AMBIL,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => false, // Non-linear: no ironing needed
                'cuci_selesai_at' => Carbon::now()->subHours(6),
                'kering_selesai_at' => Carbon::now()->subHours(3),
                'estimated_completion_at' => Carbon::now()->addHours(12),
            ]);

            TransactionItem::create([
                'transaction_id' => $t3->id,
                'service_id' => $cuciKering->id,
                'item_name' => $cuciKering->name,
                'unit' => 'kg',
                'quantity' => 3.5,
                'unit_price' => 6000,
                'subtotal' => 21000,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => false,
            ]);

            Payment::create([
                'transaction_id' => $t3->id,
                'user_id' => $kasir?->id,
                'payment_code' => 'PAY-20261123-0003',
                'amount' => 21000,
                'payment_type' => 'lunas',
                'payment_method' => 'transfer',
                'status' => Payment::STATUS_VERIFIED,
                'paid_at' => Carbon::now()->subHours(8),
            ]);
        }

        // 4. Order Menunggu Verifikasi Pembayaran Web (Pelanggan Anisa)
        if (!Transaction::where('invoice_number', 'INV-20261123-0004')->exists()) {
            $t4 = Transaction::create([
                'invoice_number' => 'INV-20261123-0004',
                'customer_id' => $customerAnisa->id,
                'user_id' => $kasir?->id,
                'order_type' => 'satuan',
                'service_multiplier_id' => $kilat->id,
                'multiplier_name' => $kilat->name,
                'multiplier_rate' => $kilat->multiplier,
                'total_weight' => 2.0,
                'subtotal' => 25000,
                'speed_charge' => 25000,
                'addon_total' => 0,
                'grand_total' => 50000,
                'paid_amount' => 0,
                'remaining_amount' => 50000,
                'payment_status' => Transaction::PAYMENT_MENUNGGU_VERIFIKASI,
                'payment_method' => 'transfer',
                'laundry_status' => Transaction::STATUS_PROSES,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => true,
                'cuci_selesai_at' => Carbon::now()->subHours(2),
                'kering_selesai_at' => Carbon::now()->subHour(),
                'bukti_bayar' => 'bukti_bayar/sample_transfer.jpg',
                'estimated_completion_at' => Carbon::now()->addHours(2),
            ]);

            TransactionItem::create([
                'transaction_id' => $t4->id,
                'service_id' => $bedCover->id,
                'item_name' => $bedCover->name,
                'unit' => 'pcs',
                'quantity' => 1.0,
                'unit_price' => 25000,
                'subtotal' => 25000,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => true,
            ]);

            Payment::create([
                'transaction_id' => $t4->id,
                'user_id' => $pelangganUser->id,
                'payment_code' => 'PAY-WEB-20261123-0004',
                'amount' => 50000,
                'payment_type' => 'lunas',
                'payment_method' => 'transfer',
                'status' => Payment::STATUS_PENDING,
                'bukti_bayar' => 'bukti_bayar/sample_transfer.jpg',
                'notes' => 'Pembayaran via m-Banking BCA',
                'paid_at' => Carbon::now()->subMinutes(30),
            ]);
        }

        // 5. Order Selesai / Diambil (Siti Aminah)
        if (!Transaction::where('invoice_number', 'INV-20261120-0001')->exists()) {
            $t5 = Transaction::create([
                'invoice_number' => 'INV-20261120-0001',
                'customer_id' => $customerSiti->id,
                'user_id' => $kasir?->id,
                'order_type' => 'kiloan',
                'service_multiplier_id' => $reguler->id,
                'multiplier_name' => $reguler->name,
                'multiplier_rate' => $reguler->multiplier,
                'total_weight' => 3.0,
                'subtotal' => 24000,
                'speed_charge' => 0,
                'addon_total' => 0,
                'grand_total' => 24000,
                'paid_amount' => 24000,
                'remaining_amount' => 0,
                'payment_status' => Transaction::PAYMENT_LUNAS,
                'payment_method' => 'tunai',
                'laundry_status' => Transaction::STATUS_SELESAI,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => true,
                'cuci_selesai_at' => Carbon::now()->subDays(3),
                'kering_selesai_at' => Carbon::now()->subDays(3),
                'setrika_selesai_at' => Carbon::now()->subDays(2),
                'picked_up_at' => Carbon::now()->subDays(1),
            ]);

            TransactionItem::create([
                'transaction_id' => $t5->id,
                'service_id' => $cuciKomplit->id,
                'item_name' => $cuciKomplit->name,
                'unit' => 'kg',
                'quantity' => 3.0,
                'unit_price' => 8000,
                'subtotal' => 24000,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => true,
            ]);

            Payment::create([
                'transaction_id' => $t5->id,
                'user_id' => $kasir?->id,
                'payment_code' => 'PAY-20261120-0001',
                'amount' => 24000,
                'payment_type' => 'lunas',
                'payment_method' => 'tunai',
                'status' => Payment::STATUS_VERIFIED,
                'paid_at' => Carbon::now()->subDays(3),
            ]);
        }
    }
}
