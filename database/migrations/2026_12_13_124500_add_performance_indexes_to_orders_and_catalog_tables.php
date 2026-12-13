<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['payment_status', 'order_status'], 'idx_orders_payment_order_status');
            $table->index(['event_id', 'payment_status'], 'idx_orders_event_payment');
            $table->index(['metode_pemenuhan', 'order_status'], 'idx_orders_metode_status');
            $table->index(['payment_status', 'payment_expired_at'], 'idx_orders_pending_expiry');
            $table->index('created_at', 'idx_orders_created_at');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['status_katalog', 'tanggal_tutup_po'], 'idx_products_status_tutup_po');
            $table->index(['event_id', 'status_katalog'], 'idx_products_event_status');
        });

        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->index(['order_id', 'created_at'], 'idx_order_status_logs_order_created');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_payment_order_status');
            $table->dropIndex('idx_orders_event_payment');
            $table->dropIndex('idx_orders_metode_status');
            $table->dropIndex('idx_orders_pending_expiry');
            $table->dropIndex('idx_orders_created_at');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_status_tutup_po');
            $table->dropIndex('idx_products_event_status');
        });

        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->dropIndex('idx_order_status_logs_order_created');
        });
    }
};
