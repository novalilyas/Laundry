<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Customers Table (linked optionally to users)
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 150);
            $table->string('phone', 30)->index();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 2. Service Categories (Kiloan, Satuan)
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 3. Services / Items (with production flags: butuh_cuci, butuh_kering, butuh_setrika)
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('service_categories')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('unit', 20)->default('kg'); // 'kg', 'pcs', etc.
            $table->decimal('base_price', 12, 2)->default(0);
            $table->boolean('butuh_cuci')->default(true);
            $table->boolean('butuh_kering')->default(true);
            $table->boolean('butuh_setrika')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 4. Service Multipliers (Speed: Reguler, Ekspres, Kilat)
        Schema::create('service_multipliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->decimal('multiplier', 4, 2)->default(1.00); // 1.00, 1.50, 2.00
            $table->integer('estimated_hours')->default(48);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 5. Add-ons (Parfum Premium, Anti-Bakteri)
        Schema::create('addons', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 6. Transactions
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique()->index();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // Kasir yang input
            $table->string('order_type', 50)->default('kiloan'); // 'kiloan', 'satuan', 'campuran'
            $table->foreignId('service_multiplier_id')->nullable()->constrained('service_multipliers')->nullOnDelete();
            $table->string('multiplier_name', 100)->default('Reguler');
            $table->decimal('multiplier_rate', 4, 2)->default(1.00);
            $table->decimal('total_weight', 8, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('speed_charge', 12, 2)->default(0);
            $table->decimal('addon_total', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('remaining_amount', 12, 2)->default(0);

            // Payment & Operational statuses
            $table->enum('payment_status', ['belum_lunas', 'menunggu_verifikasi', 'lunas'])->default('belum_lunas')->index();
            $table->enum('payment_method', ['tunai', 'transfer', 'qris', 'ewallet'])->default('tunai');
            $table->enum('laundry_status', ['antrian', 'proses', 'siap_ambil', 'selesai'])->default('antrian')->index();

            // Flexible Non-Linear Task Flags
            $table->boolean('butuh_cuci')->default(true);
            $table->boolean('butuh_kering')->default(true);
            $table->boolean('butuh_setrika')->default(true);
            $table->timestamp('cuci_selesai_at')->nullable();
            $table->timestamp('kering_selesai_at')->nullable();
            $table->timestamp('setrika_selesai_at')->nullable();

            $table->string('bukti_bayar', 255)->nullable();
            $table->timestamp('estimated_completion_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 7. Transaction Items (Snapshot of service at order time)
        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('item_name', 150);
            $table->string('unit', 20)->default('kg');
            $table->decimal('quantity', 8, 2)->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->boolean('butuh_cuci')->default(true);
            $table->boolean('butuh_kering')->default(true);
            $table->boolean('butuh_setrika')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 8. Transaction Add-ons
        Schema::create('transaction_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignId('addon_id')->nullable()->constrained('addons')->nullOnDelete();
            $table->string('addon_name', 150);
            $table->decimal('price', 12, 2)->default(0);
            $table->timestamps();
        });

        // 9. Payments (with online payment verification & proof upload)
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // kasir / pelanggan
            $table->string('payment_code', 50)->unique()->index();
            $table->decimal('amount', 12, 2)->default(0);
            $table->enum('payment_type', ['dp', 'pelunasan', 'lunas'])->default('lunas');
            $table->enum('payment_method', ['tunai', 'transfer', 'qris', 'ewallet'])->default('tunai');
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('verified');
            $table->string('bukti_bayar', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('paid_at');
            $table->timestamps();
        });

        // 10. Laundry Status Histories
        Schema::create('laundry_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('previous_status', 50)->nullable();
            $table->string('new_status', 50);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 11. Application Settings
        Schema::create('application_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('application_settings');
        Schema::dropIfExists('laundry_status_histories');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('transaction_addons');
        Schema::dropIfExists('transaction_items');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('addons');
        Schema::dropIfExists('service_multipliers');
        Schema::dropIfExists('services');
        Schema::dropIfExists('service_categories');
        Schema::dropIfExists('customers');
    }
};
