<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_detail_id',
        'snapshot_nama_produk',
        'snapshot_varian',
        'snapshot_spesifikasi',
        'snapshot_harga_asli',
        'snapshot_harga_satuan',
        'snapshot_berat_gram',
        'qty',
        'subtotal_item',
    ];

    protected function casts(): array
    {
        return [
            'snapshot_harga_asli' => 'integer',
            'snapshot_harga_satuan' => 'integer',
            'snapshot_berat_gram' => 'integer',
            'qty' => 'integer',
            'subtotal_item' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variantDetail(): BelongsTo
    {
        return $this->belongsTo(ProductVariantDetail::class, 'product_variant_detail_id');
    }
}
