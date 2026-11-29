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
        'kurir',
        'nomor_resi',
        'subtotal',
        'ongkos_kirim',
        'total_bayar',
        'payment_status',
        'snap_token',
        'payment_expired_at',
        'order_status',
        'estimasi_selesai',
        'catatan_admin',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'ongkos_kirim' => 'decimal:2',
            'total_bayar' => 'decimal:2',
            'payment_expired_at' => 'datetime',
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
