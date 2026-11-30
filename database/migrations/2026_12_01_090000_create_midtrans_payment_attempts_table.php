<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('midtrans_payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->string('order_id', 100)->unique();
            $table->string('midtrans_transaction_id', 100)->nullable()->index();
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 30);
            $table->string('bank', 20)->nullable();
            $table->string('status', 30)->default('creating')->index();
            $table->text('qr_code_url')->nullable();
            $table->longText('qr_string')->nullable();
            $table->string('va_number', 64)->nullable();
            $table->json('gateway_payload')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('last_status_checked_at')->nullable();
            $table->timestamps();
            $table->index(['transaction_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('midtrans_payment_attempts');
    }
};
