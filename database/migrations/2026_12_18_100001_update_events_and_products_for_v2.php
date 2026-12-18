<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dateTime('tanggal_mulai')->change();
            $table->dateTime('tanggal_berakhir')->change();
            $table->boolean('is_po_open')->default(true)->after('banner_event');
            $table->index(['is_po_open', 'tanggal_mulai', 'tanggal_berakhir'], 'idx_events_schedule');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_status_tutup_po');
            $table->boolean('is_po_open')->default(true)->after('tanggal_tutup_po');
        });

        // Pertahankan nilai status lama bila ada data sebelum migrasi
        DB::table('products')->update([
            'is_po_open' => DB::raw('NOT is_po_closed_manual'),
        ]);

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['maks_qty_per_order', 'is_po_closed_manual']);
            $table->index(['status_katalog', 'is_po_open', 'tanggal_tutup_po'], 'idx_products_visibility_schedule');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_visibility_schedule');
            $table->unsignedInteger('maks_qty_per_order')->nullable()->after('tanggal_tutup_po');
            $table->boolean('is_po_closed_manual')->default(false)->after('maks_qty_per_order');
        });

        DB::table('products')->update([
            'is_po_closed_manual' => DB::raw('NOT is_po_open'),
        ]);

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('is_po_open');
            $table->index(['status_katalog', 'tanggal_tutup_po'], 'idx_products_status_tutup_po');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex('idx_events_schedule');
            $table->dropColumn('is_po_open');
            $table->date('tanggal_mulai')->change();
            $table->date('tanggal_berakhir')->change();
        });
    }
};
