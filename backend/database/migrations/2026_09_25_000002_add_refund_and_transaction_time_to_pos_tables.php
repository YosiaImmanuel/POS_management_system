<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tahap A (penuntasan Fase 1): dukungan refund & waktu transaksi offline
        Schema::table('orders', function (Blueprint $table) {
            // Waktu transaksi versi kasir (bisa berbeda dari created_at saat sinkronisasi offline)
            $table->timestamp('transaction_time')->nullable()->after('notes');
        });

        Schema::table('payments', function (Blueprint $table) {
            // Jejak refund parsial/penuh per payment
            $table->decimal('refunded_amount', 12, 2)->default(0)->after('change_returned');
            $table->timestamp('refunded_at')->nullable()->after('refunded_amount');
            $table->text('refund_reason')->nullable()->after('refunded_at');
            $table->foreignId('refunded_by')->nullable()->after('refund_reason')->constrained('users')->nullOnDelete();
        });

        // Penanda bahwa HPP item sudah di-resolve dari master produk/varian
        // (untuk membedakan item lama yang masih tersimpan dengan cost_price = 0)
        Schema::table('order_items', function (Blueprint $table) {
            $table->boolean('cost_resolved')->default(false)->after('cost_price');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['cost_resolved']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('refunded_by');
            $table->dropColumn(['refunded_amount', 'refunded_at', 'refund_reason']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['transaction_time']);
        });
    }
};
