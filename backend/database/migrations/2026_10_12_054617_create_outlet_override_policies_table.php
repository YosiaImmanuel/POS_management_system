<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD-02 BR-HQ-07: Outlet Override Policy.
     * HQ menetapkan area konfigurasi mana yang BOLEH di-override oleh outlet.
     * config_key: tax_rate, service_charge_rate, operating_hours, custom_price.
     */
    public function up(): void
    {
        Schema::create('outlet_override_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('config_key'); // tax_rate, service_charge_rate, operating_hours, custom_price
            $table->boolean('is_allowed')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'config_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outlet_override_policies');
    }
};
