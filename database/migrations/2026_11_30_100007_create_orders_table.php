<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 
 * 
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pesanan', 30)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('event_id')->nullable()->constrained('events')->restrictOnDelete();
            $table->enum('metode_pemenuhan', ['ekspedisi', 'ots_event']);

            // Snapshot alamat pengiriman (null untuk OTS)
            $table->string('snapshot_nama_penerima')->nullable();
            $table->string('snapshot_no_telepon', 20)->nullable();
            $table->text('snapshot_alamat_lengkap')->nullable();
            $table->string('snapshot_kode_pos', 10)->nullable();
            $table->string('kurir', 50)->nullable();
            $table->string('nomor_resi', 100)->nullable();

            // Nominal
            $table->decimal('subtotal', 12, 2);
            $table->decimal('ongkos_kirim', 12, 2)->default(0);
            $table->decimal('total_bayar', 12, 2);

            // Pembayaran (Midtrans)
            $table->enum('payment_status', ['pending', 'settlement', 'expire', 'cancel'])->default('pending');
            $table->string('snap_token')->nullable();
            $table->dateTime('payment_expired_at')->nullable();   // batas bayar 1 jam

            // Pemenuhan / produksi
            $table->enum('order_status', [
                'menunggu_pembayaran', 'diproduksi', 'siap_diambil', 'dikirim', 'selesai', 'dibatalkan',
            ])->default('menunggu_pembayaran');
            $table->date('estimasi_selesai')->nullable();
            $table->text('catatan_admin')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
