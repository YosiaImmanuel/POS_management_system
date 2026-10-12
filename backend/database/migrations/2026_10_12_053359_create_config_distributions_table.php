<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD-02 BR-HQ-06: Config Distribution — publish konfigurasi pusat
     * (TAX_SERVICE, CATALOG) ke kelompok outlet, dengan status per outlet.
     */
    public function up(): void
    {
        Schema::create('config_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('outlet_group_id')->constrained('outlet_groups')->cascadeOnDelete();
            $table->string('config_type'); // TAX_SERVICE, CATALOG
            $table->jsonb('payload'); // {tax_rate, service_charge_rate} atau {reset_custom_price, set_availability}
            $table->string('status')->default('PENDING'); // PENDING, IN_PROGRESS, COMPLETED, FAILED
            $table->foreignId('distributed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('distributed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'config_type']);
        });

        Schema::create('config_distribution_outlets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('config_distribution_id')->constrained('config_distributions')->cascadeOnDelete();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('status')->default('PENDING'); // PENDING, APPLIED, FAILED
            $table->timestamp('applied_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->unique(['config_distribution_id', 'outlet_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('config_distribution_outlets');
        Schema::dropIfExists('config_distributions');
    }
};
