<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isMysql = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);

        if ($isMysql) {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_validate_variant_quota_before_update');
        }

        // Lepas FK sementara supaya composite unique lama bisa dihapus di MySQL
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropUnique(['product_id', 'warna', 'ukuran']);
            $table->dropColumn([
                'warna',
                'ukuran',
                'kuota_po',
                'kuota_terpakai',
                'harga_normal',
                'harga_diskon',
            ]);
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('nama_varian', 80)->after('product_id');
            $table->string('foto_varian')->nullable()->after('nama_varian');
            $table->unique(['product_id', 'nama_varian'], 'uq_product_variants_nama');
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });

        Schema::create('product_variant_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->string('spesifikasi', 80);
            $table->unsignedBigInteger('harga_asli');
            $table->unsignedBigInteger('harga_promo')->nullable();
            $table->unsignedInteger('berat_gram')->default(100);
            $table->unsignedInteger('quantity')->nullable();
            $table->unsignedInteger('quantity_terpakai')->default(0);
            $table->timestamps();

            $table->unique(['product_variant_id', 'spesifikasi'], 'uq_variant_details_spec');
        });

        if ($isMysql) {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_validate_detail_before_insert');
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER trg_validate_detail_before_insert
                BEFORE INSERT ON product_variant_details
                FOR EACH ROW
                BEGIN
                    IF NEW.berat_gram = 0 THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'BERAT_TIDAK_VALID: berat_gram harus lebih dari 0';
                    END IF;
                    IF NEW.harga_promo IS NOT NULL AND NEW.harga_promo >= NEW.harga_asli THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'HARGA_PROMO_TIDAK_VALID: harga_promo harus lebih kecil dari harga_asli';
                    END IF;
                    IF NEW.quantity IS NOT NULL AND NEW.quantity_terpakai > NEW.quantity THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'QUANTITY_DETAIL_PENUH: quantity_terpakai melebihi quantity';
                    END IF;
                END
                SQL);

            DB::unprepared('DROP TRIGGER IF EXISTS trg_validate_detail_before_update');
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER trg_validate_detail_before_update
                BEFORE UPDATE ON product_variant_details
                FOR EACH ROW
                BEGIN
                    IF NEW.berat_gram = 0 THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'BERAT_TIDAK_VALID: berat_gram harus lebih dari 0';
                    END IF;
                    IF NEW.harga_promo IS NOT NULL AND NEW.harga_promo >= NEW.harga_asli THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'HARGA_PROMO_TIDAK_VALID: harga_promo harus lebih kecil dari harga_asli';
                    END IF;
                    IF NEW.quantity IS NOT NULL AND NEW.quantity_terpakai > NEW.quantity THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'QUANTITY_DETAIL_PENUH: quantity_terpakai melebihi quantity';
                    END IF;
                END
                SQL);
        }
    }

    public function down(): void
    {
        $isMysql = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);

        if ($isMysql) {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_validate_detail_before_insert');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_validate_detail_before_update');
        }

        Schema::dropIfExists('product_variant_details');

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropUnique('uq_product_variants_nama');
            $table->dropColumn(['nama_varian', 'foto_varian']);
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('warna', 50)->after('product_id');
            $table->string('ukuran', 20)->after('warna');
            $table->unsignedInteger('kuota_po')->nullable()->after('ukuran');
            $table->unsignedInteger('kuota_terpakai')->default(0)->after('kuota_po');
            $table->decimal('harga_normal', 12, 2)->after('kuota_terpakai');
            $table->decimal('harga_diskon', 12, 2)->nullable()->after('harga_normal');
            $table->unique(['product_id', 'warna', 'ukuran']);
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });
    }
};
