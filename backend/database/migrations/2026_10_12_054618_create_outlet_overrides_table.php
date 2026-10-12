<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD-02 BR-HQ-08/09: Outlet Override log.
     * Mencatat setiap override yang dilakukan outlet beserta pelaku,
     * nilai pusat (central_value) vs nilai override, dan status revert.
     */
    public function up(): void
    {
        Schema::create('outlet_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('config_key');
            $table->text('central_value')->nullable(); // nilai standar pusat saat override dilakukan
            $table->text('override_value');           // nilai baru yang dipasang outlet
            $table->foreignId('overridden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('ACTIVE'); // ACTIVE, REVERTED
            $table->foreignId('reverted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reverted_at')->nullable();
            $table->timestamps();

            $table->index(['outlet_id', 'config_key', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outlet_overrides');
    }
};
