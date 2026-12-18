<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_pesanan',
        'user_id',
        'event_id',
        'metode_pemenuhan',
        'snapshot_nama_penerima',
        'snapshot_no_telepon',
        'snapshot_alamat_lengkap',
        'snapshot_kode_pos',
        'total_berat_gram',
        'kurir',
        'layanan_kurir',
        'estimasi_pengiriman',
        'nomor_resi',
        'subtotal',
        'ongkos_kirim',
        'biaya_admin_midtrans',
        'total_bayar',
        'payment_status',
        'snap_token',
        'midtrans_transaction_id',
        'metode_pembayaran',
        'payment_expired_at',
        'paid_at',
        'order_status',
        'estimasi_selesai',
        'catatan_admin',
    ];

    protected function casts(): array
    {
        return [
            'total_berat_gram' => 'integer',
            'subtotal' => 'integer',
            'ongkos_kirim' => 'integer',
            'biaya_admin_midtrans' => 'integer',
            'total_bayar' => 'integer',
            'payment_expired_at' => 'datetime',
            'paid_at' => 'datetime',
            'estimasi_selesai' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class);
    }
}
