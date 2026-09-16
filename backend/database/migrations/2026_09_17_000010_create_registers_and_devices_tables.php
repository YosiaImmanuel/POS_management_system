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
        Schema::create('registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('register_number'); // e.g. REG-01, KASIR-01
            $table->string('name'); // e.g. Kasir Utama, Kasir Bar
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('current_shift_id')->nullable();
            $table->timestamps();

            $table->unique(['outlet_id', 'register_number']);
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('register_id')->nullable()->constrained('registers')->nullOnDelete();
            $table->string('device_uid')->unique(); // Hardware UUID atau browser fingerprint
            $table->string('device_name');
            $table->string('platform')->default('WEB'); // WEB, ANDROID, WINDOWS, IOS
            $table->string('app_version')->nullable();
            $table->string('pairing_code')->nullable();
            $table->timestamp('pairing_code_expires_at')->nullable();
            $table->string('status')->default('PENDING_PAIRING'); // PENDING_PAIRING, ACTIVE, MAINTENANCE, DECOMMISSIONED
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });

        Schema::create('device_peripherals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
            $table->string('peripheral_type'); // PRINTER_RECEIPT, PRINTER_KITCHEN, CASH_DRAWER, BARCODE_SCANNER, CUSTOMER_DISPLAY
            $table->string('connection_type')->default('LAN'); // LAN, USB, BLUETOOTH
            $table->string('ip_address')->nullable();
            $table->jsonb('config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_peripherals');
        Schema::dropIfExists('devices');
        Schema::dropIfExists('registers');
    }
};
