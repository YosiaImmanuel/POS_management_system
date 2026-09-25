<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PRD-07 Payment Management:
 * - Kolom `type` memetakan metode ke 7 enum tertutup BRD
 *   (Cash, QRIS, Card, E-wallet, Bank Transfer, Voucher, Gift Card).
 * - Kolom `code` lama (enum CASH/QRIS/DEBIT_CARD/...) diperluas menjadi string:
 *   kode teknis kini diturunkan 1:1 dari `type`.
 * - Unique (organization_id, code): satu kode hanya sekali per organisasi.
 *
 * Data lama di-backfill: DEBIT_CARD / CREDIT_CARD → type CARD, code dinormalisasi ke type.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Bebaskan kolom `code` dari enum lama (nilai BARU tidak ada di enum lama).
        //    Di PostgreSQL enum direalisasikan sebagai CHECK constraint.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE payment_methods DROP CONSTRAINT IF EXISTS payment_methods_code_check');
        }

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->string('code')->change();
            $table->string('type', 20)->nullable()->after('name'); // di-backfill lalu NOT NULL
            $table->unique(['organization_id', 'code']);
        });

        // 2. Backfill dari data lama.
        DB::table('payment_methods')->update([
            'type' => DB::raw("CASE WHEN code IN ('DEBIT_CARD', 'CREDIT_CARD') THEN 'CARD' ELSE code END"),
        ]);
        // Normalisasi code = type (ID tidak berubah, referensi payments tetap aman).
        DB::table('payment_methods')->update([
            'code' => DB::raw('type'),
        ]);

        // 3. Kunci kolom type: NOT NULL tanpa default.
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->string('type', 20)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropUnique(['organization_id', 'code']);
            $table->dropColumn('type');
        });

        // Kembalikan pembatasan enum lama pada PostgreSQL.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE payment_methods ADD CONSTRAINT payment_methods_code_check CHECK (code IN ('CASH', 'QRIS', 'DEBIT_CARD', 'CREDIT_CARD', 'EWALLET', 'VOUCHER'))");
        }
    }
};
