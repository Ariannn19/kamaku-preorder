<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['product_variant_id']);
            $table->dropColumn([
                'product_variant_id',
                'snapshot_warna',
                'snapshot_ukuran',
                'harga_satuan',
            ]);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('product_variant_detail_id')
                ->after('product_id')
                ->constrained('product_variant_details')
                ->restrictOnDelete();
            $table->string('snapshot_varian', 80)->after('snapshot_nama_produk');
            $table->string('snapshot_spesifikasi', 80)->after('snapshot_varian');
            $table->unsignedBigInteger('snapshot_harga_asli')->after('snapshot_spesifikasi');
            $table->unsignedBigInteger('snapshot_harga_satuan')->after('snapshot_harga_asli');
            $table->unsignedInteger('snapshot_berat_gram')->after('snapshot_harga_satuan');
            $table->unsignedBigInteger('subtotal_item')->change();

            $table->index(['product_variant_detail_id', 'order_id'], 'idx_order_items_detail_order');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex('idx_order_items_detail_order');
            $table->dropForeign(['product_variant_detail_id']);
            $table->dropColumn([
                'product_variant_detail_id',
                'snapshot_varian',
                'snapshot_spesifikasi',
                'snapshot_harga_asli',
                'snapshot_harga_satuan',
                'snapshot_berat_gram',
            ]);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('product_variant_id')
                ->after('product_id')
                ->constrained('product_variants')
                ->restrictOnDelete();
            $table->string('snapshot_warna', 50)->after('snapshot_nama_produk');
            $table->string('snapshot_ukuran', 20)->after('snapshot_warna');
            $table->decimal('harga_satuan', 12, 2)->after('snapshot_ukuran');
            $table->decimal('subtotal_item', 12, 2)->change();
        });
    }
};
