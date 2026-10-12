<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD-02 BR-HQ-05/06: Outlet Group — kelompok outlet sebagai target
     * distribusi konfigurasi pusat.
     */
    public function up(): void
    {
        Schema::create('outlet_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('name');
            $table->string('code');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'code']);
        });

        // Pivot membership outlet ↔ group
        Schema::create('outlet_group_member', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_group_id')->constrained('outlet_groups')->cascadeOnDelete();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['outlet_group_id', 'outlet_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outlet_group_member');
        Schema::dropIfExists('outlet_groups');
    }
};
