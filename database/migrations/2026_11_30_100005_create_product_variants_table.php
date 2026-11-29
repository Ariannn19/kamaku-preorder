<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 
 * 
 * 
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('warna', 50);
            $table->string('ukuran', 20);
            $table->unsignedInteger('kuota_po')->nullable();          // 
            $table->unsignedInteger('kuota_terpakai')->default(0);
            $table->decimal('harga_normal', 12, 2);
            $table->decimal('harga_diskon', 12, 2)->nullable();       // harus < harga_normal 
            $table->timestamps();

            $table->unique(['product_id', 'warna', 'ukuran']);        // cegah varian ganda
        });

        DB::unprepared('DROP TRIGGER IF EXISTS trg_validate_variant_quota_before_update');
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_validate_variant_quota_before_update
            BEFORE UPDATE ON product_variants
            FOR EACH ROW
            BEGIN
                IF NEW.kuota_po IS NOT NULL AND NEW.kuota_terpakai > NEW.kuota_po THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'KUOTA_VARIAN_PENUH: kuota_terpakai melebihi kuota_po';
                END IF;
            END
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_validate_variant_quota_before_update');
        Schema::dropIfExists('product_variants');
    }
};
