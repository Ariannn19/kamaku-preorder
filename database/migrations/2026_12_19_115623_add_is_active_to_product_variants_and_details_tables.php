<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('foto_varian');
            $table->index(['product_id', 'is_active'], 'idx_variants_product_active');
        });

        Schema::table('product_variant_details', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('quantity_terpakai');
            $table->index(['product_variant_id', 'is_active'], 'idx_details_variant_active');
        });
    }

    public function down(): void
    {
        Schema::table('product_variant_details', function (Blueprint $table) {
            $table->dropIndex('idx_details_variant_active');
            $table->dropColumn('is_active');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropIndex('idx_variants_product_active');
            $table->dropColumn('is_active');
        });
    }
};
