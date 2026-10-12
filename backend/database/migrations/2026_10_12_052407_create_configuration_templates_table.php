<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD-02 BR-HQ-04: Outlet Configuration Template.
     * Template berisi default konfigurasi (pajak, service charge, timezone,
     * currency, operating_hours) yang di-apply saat membuat outlet baru.
     */
    public function up(): void
    {
        Schema::create('configuration_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('name');
            $table->string('code');
            $table->text('description')->nullable();
            $table->jsonb('config')->nullable(); // {tax_rate, service_charge_rate, timezone, currency, operating_hours, ...}
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['organization_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('configuration_templates');
    }
};
