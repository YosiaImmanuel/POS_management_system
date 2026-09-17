<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Shifts
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('register_id')->constrained('registers');
            $table->foreignId('user_id')->constrained('users');
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->decimal('starting_cash', 12, 2)->default(0);
            $table->decimal('expected_ending_cash', 12, 2)->default(0);
            $table->decimal('actual_ending_cash', 12, 2)->nullable();
            $table->decimal('difference_amount', 12, 2)->nullable();
            $table->text('difference_reason')->nullable();
            $table->enum('status', ['OPEN', 'CLOSED'])->default('OPEN');
            $table->timestamps();
        });

        // Shift Cash Transactions (Cash In / Cash Out)
        Schema::create('shift_cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_id')->constrained('shifts')->cascadeOnDelete();
            $table->enum('type', ['CASH_IN', 'CASH_OUT']);
            $table->decimal('amount', 12, 2);
            $table->string('reason');
            $table->foreignId('supervisor_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Payment Methods
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('name');
            $table->enum('code', ['CASH', 'QRIS', 'DEBIT_CARD', 'CREDIT_CARD', 'EWALLET', 'VOUCHER']);
            $table->boolean('is_cash')->default(false);
            $table->boolean('requires_trace_number')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Orders
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations');
            $table->foreignId('outlet_id')->constrained('outlets');
            $table->foreignId('register_id')->constrained('registers');
            $table->foreignId('shift_id')->constrained('shifts');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('order_number')->unique();
            $table->string('idempotency_key')->unique();
            $table->enum('order_type', ['DINE_IN', 'TAKE_AWAY', 'DELIVERY'])->default('DINE_IN');
            $table->string('table_identifier')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('service_charge_amount', 12, 2)->default(0);
            $table->decimal('rounding_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->enum('status', ['OPEN', 'COMPLETED', 'CANCELLED', 'REFUNDED'])->default('OPEN');
            $table->text('notes')->nullable();
            $table->foreignId('cashier_id')->constrained('users');
            $table->timestamps();
        });

        // Order Items
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 12, 2);
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->enum('status', ['ACTIVE', 'VOIDED'])->default('ACTIVE');
            $table->string('void_reason')->nullable();
            $table->foreignId('void_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Order Item Modifiers (Snapshot at time of order)
        Schema::create('order_item_modifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('modifier_option_id')->constrained('modifier_options');
            $table->string('name'); // snapshot
            $table->decimal('price', 12, 2)->default(0); // snapshot
            $table->timestamps();
        });

        // Payments
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('payment_method_id')->constrained('payment_methods');
            $table->string('payment_reference_no')->nullable();
            $table->decimal('amount_paid', 12, 2);
            $table->decimal('change_returned', 12, 2)->default(0);
            $table->enum('status', ['SUCCESS', 'PENDING', 'FAILED', 'REFUNDED'])->default('PENDING');
            $table->string('card_last_four')->nullable();
            $table->string('approval_code')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('cashier_id')->constrained('users');
            $table->timestamps();
        });

        // Held Orders (Cart saved temporarily)
        Schema::create('held_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('register_id')->constrained('registers');
            $table->string('hold_reference_name');
            $table->json('cart_data');
            $table->foreignId('cashier_id')->constrained('users');
            $table->timestamps();
        });

        // Approval Requests (Supervisor override)
        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations');
            $table->foreignId('outlet_id')->constrained('outlets');
            $table->enum('action_type', ['VOID_ORDER', 'REFUND', 'MANUAL_DISCOUNT', 'CASH_OUT']);
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['PENDING', 'APPROVED', 'REJECTED'])->default('PENDING');
            $table->text('reason');
            $table->text('rejected_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('held_orders');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_item_modifiers');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('shift_cash_transactions');
        Schema::dropIfExists('shifts');
    }
};
