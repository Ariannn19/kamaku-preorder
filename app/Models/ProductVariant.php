<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'warna',
        'ukuran',
        'kuota_po',
        'kuota_terpakai',
        'harga_normal',
        'harga_diskon',
    ];

    protected function casts(): array
    {
        return [
            'kuota_po' => 'integer',
            'kuota_terpakai' => 'integer',
            'harga_normal' => 'decimal:2',
            'harga_diskon' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Mengembalikan sisa kuota varian
     */
    public function getSisaKuotaAttribute(): ?int
    {
        if ($this->kuota_po === null) {
            return null;
        }

        return max(0, $this->kuota_po - $this->kuota_terpakai);
    }

    /**
     * Harga yang berlaku saat checkout
     */
    public function getHargaAktifAttribute(): string
    {
        return $this->harga_diskon ?? $this->harga_normal;
    }
}
