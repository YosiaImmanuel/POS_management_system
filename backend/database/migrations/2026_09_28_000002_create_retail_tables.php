<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Product Batches (pelacakan batch & kadaluarsa — FEFO, Modul 2.2)
        Schema::create('product_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('batch_number');
            $table->date('expiry_date')->nullable();
            $table->decimal('quantity', 12, 3)->default(0);
            $table->decimal('cost_per_unit', 14, 2)->default(0);
            $table->timestamps();

            $table->unique(
                ['warehouse_id', 'product_id', 'variant_id', 'batch_number'],
                'product_batches_unique',
            );
            $table->index(['expiry_date', 'quantity'], 'product_batches_expiry_index');
        });

        // Order Returns (retur barang pelanggan / tukar barang, Modul 2.2)
        Schema::create('order_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('original_order_id')->constrained('orders');
            $table->string('return_number')->unique();
            $table->foreignId('outlet_id')->constrained('outlets'); // outlet tempat retur dilakukan (bisa beda dari outlet pembelian)
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->enum('return_type', ['REFUND_CASH', 'REFUND_VOUCHER', 'EXCHANGE']);
            $table->decimal('total_refund_amount', 14, 2)->default(0);
            $table->text('reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['outlet_id', 'created_at'], 'order_returns_outlet_date_index');
        });

        // Order Return Items
        Schema::create('order_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_return_id')->constrained('order_returns')->cascadeOnDelete();
            $table->foreignId('original_order_item_id')->constrained('order_items');
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->decimal('refund_price', 14, 2);
            $table->enum('condition', ['GOOD_RETURN_TO_STOCK', 'DAMAGED_WASTE']);
            $table->timestamps();
        });

        // Product Serials (nomor seri unik barang elektronik, Modul 2.2)
        Schema::create('product_serials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('serial_number')->unique();
            $table->enum('status', ['IN_STOCK', 'SOLD', 'RETURNED', 'DEFECTIVE'])->default('IN_STOCK');
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $table->timestamps();

            $table->index(['warehouse_id', 'status'], 'product_serials_warehouse_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_serials');
        Schema::dropIfExists('order_return_items');
        Schema::dropIfExists('order_returns');
        Schema::dropIfExists('product_batches');
    }
};
