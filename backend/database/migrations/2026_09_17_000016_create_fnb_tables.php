<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dining Areas (Lantai 1, Outdoor, VIP Room, dst.)
        Schema::create('dining_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('name');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Dining Tables (meja fisik + koordinat denah)
        Schema::create('dining_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dining_area_id')->constrained('dining_areas')->cascadeOnDelete();
            $table->string('table_number');
            $table->unsignedTinyInteger('capacity')->default(2);
            $table->enum('shape', ['SQUARE', 'ROUND'])->default('SQUARE');
            $table->integer('pos_x')->default(0);
            $table->integer('pos_y')->default(0);
            $table->enum('status', ['AVAILABLE', 'OCCUPIED', 'RESERVED', 'BILLING', 'CLEANING'])->default('AVAILABLE');
            $table->foreignId('current_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamps();

            $table->unique(['dining_area_id', 'table_number'], 'dining_tables_area_number_unique');
        });

        // Kitchen Stations (Dapur Utama, Bar Minuman, Grill, dst.)
        Schema::create('kitchen_stations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('name');
            $table->string('printer_ip')->nullable();
            $table->boolean('is_kds_enabled')->default(true);
            $table->timestamps();
        });

        // Pivot: routing kategori menu ke stasiun dapur
        Schema::create('category_kitchen_stations', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->foreignId('kitchen_station_id')->constrained('kitchen_stations')->cascadeOnDelete();
            $table->primary(['category_id', 'kitchen_station_id']);
        });

        // KDS Tickets (tiket dapur per stasiun)
        Schema::create('kds_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('kitchen_station_id')->constrained('kitchen_stations')->cascadeOnDelete();
            $table->enum('status', ['PENDING', 'PREPARING', 'READY', 'SERVED', 'CANCELLED'])->default('PENDING');
            $table->enum('priority', ['NORMAL', 'RUSH'])->default('NORMAL');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['kitchen_station_id', 'status'], 'kds_tickets_station_status_index');
        });

        // KDS Ticket Items (baris pesanan per tiket dapur)
        Schema::create('kds_ticket_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kds_ticket_id')->constrained('kds_tickets')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->enum('status', ['PENDING', 'COOKING', 'DONE'])->default('PENDING');
            $table->timestamps();

            $table->unique(['kds_ticket_id', 'order_item_id'], 'kds_ticket_items_pair_unique');
        });

        // Recipes (resep / BOM produk jadi)
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->decimal('yield_quantity', 12, 3)->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'variant_id'], 'recipes_product_variant_unique');
        });

        // Recipe Ingredients (bahan baku per resep)
        Schema::create('recipe_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained('recipes')->cascadeOnDelete();
            $table->foreignId('ingredient_product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->string('unit');
            $table->decimal('waste_percentage', 5, 2)->default(0);
            $table->timestamps();
        });

        // Link order ke meja
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('dining_table_id')->nullable()->after('table_identifier')->constrained('dining_tables')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dining_table_id');
        });

        Schema::dropIfExists('recipe_ingredients');
        Schema::dropIfExists('recipes');
        Schema::dropIfExists('kds_ticket_items');
        Schema::dropIfExists('kds_tickets');
        Schema::dropIfExists('category_kitchen_stations');
        Schema::dropIfExists('kitchen_stations');
        Schema::dropIfExists('dining_tables');
        Schema::dropIfExists('dining_areas');
    }
};
