<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Region scoping (BR-HQ-12): cakupan akses user berdasarkan region.
 *
 * Region adalah dimensi level organisasi (PRD-02:244-246), bukan milik brand.
 * Satu region karena itu dapat mencakup outlet dari beberapa brand sekaligus —
 * berbeda dengan user_brand_scopes yang mengikat user ke brand tertentu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_region_scopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('region_id')->constrained('regions')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'region_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_region_scopes');
    }
};
