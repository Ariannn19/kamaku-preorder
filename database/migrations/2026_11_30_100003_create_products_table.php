<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->nullable()->constrained('events')->restrictOnDelete();
            $table->string('nama_produk');
            $table->text('narasi')->nullable();
            $table->text('isi_paket')->nullable();
            $table->string('tagline')->nullable();
            $table->string('estimasi_produksi')->nullable();   // contoh: "14-21 hari kerja"
            $table->string('foto_produk')->nullable();
            $table->string('size_chart')->nullable();
            $table->dateTime('tanggal_buka_po')->nullable();    // null = langsung buka (PO General)
            $table->dateTime('tanggal_tutup_po')->nullable();   // null = sampai ditutup manual
            $table->unsignedInteger('maks_qty_per_order')->nullable();
            $table->boolean('is_po_closed_manual')->default(false);
            $table->enum('status_katalog', ['aktif', 'diarsipkan'])->default('aktif');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
