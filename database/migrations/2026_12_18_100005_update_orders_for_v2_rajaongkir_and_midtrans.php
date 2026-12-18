<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('snapshot_nama_penerima', 150)->nullable(false)->change();
            $table->string('snapshot_no_telepon', 20)->nullable(false)->change();

            $table->unsignedInteger('total_berat_gram')->default(0)->after('snapshot_kode_pos');
            $table->string('kurir', 30)->nullable()->change();
            $table->string('layanan_kurir', 50)->nullable()->after('kurir');
            $table->string('estimasi_pengiriman', 30)->nullable()->after('layanan_kurir');

            $table->unsignedBigInteger('subtotal')->change();
            $table->unsignedBigInteger('ongkos_kirim')->default(0)->change();
            $table->unsignedBigInteger('biaya_admin_midtrans')->default(0)->after('ongkos_kirim');
            $table->unsignedBigInteger('total_bayar')->change();

            $table->enum('payment_status', ['pending', 'settlement', 'expire', 'cancel', 'deny'])
                ->default('pending')
                ->change();
            $table->string('midtrans_transaction_id', 100)->nullable()->after('snap_token');
            $table->string('metode_pembayaran', 50)->nullable()->after('midtrans_transaction_id');
            $table->dateTime('paid_at')->nullable()->after('payment_expired_at');

            $table->index('midtrans_transaction_id', 'idx_orders_midtrans_trx');
            $table->index('paid_at', 'idx_orders_paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_midtrans_trx');
            $table->dropIndex('idx_orders_paid_at');

            $table->dropColumn([
                'total_berat_gram',
                'layanan_kurir',
                'estimasi_pengiriman',
                'biaya_admin_midtrans',
                'midtrans_transaction_id',
                'metode_pembayaran',
                'paid_at',
            ]);

            $table->string('snapshot_nama_penerima')->nullable()->change();
            $table->string('snapshot_no_telepon', 20)->nullable()->change();
            $table->string('kurir', 50)->nullable()->change();
            $table->decimal('subtotal', 12, 2)->change();
            $table->decimal('ongkos_kirim', 12, 2)->default(0)->change();
            $table->decimal('total_bayar', 12, 2)->change();
            $table->enum('payment_status', ['pending', 'settlement', 'expire', 'cancel'])
                ->default('pending')
                ->change();
        });
    }
};
