<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariantDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_variant_id',
        'spesifikasi',
        'harga_asli',
        'harga_promo',
        'berat_gram',
        'quantity',
        'quantity_terpakai',
    ];

    protected function casts(): array
    {
        return [
            'harga_asli' => 'integer',
            'harga_promo' => 'integer',
            'berat_gram' => 'integer',
            'quantity' => 'integer',
            'quantity_terpakai' => 'integer',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getSisaQuantityAttribute(): ?int
    {
        if ($this->quantity === null) {
            return null;
        }

        return max(0, $this->quantity - $this->quantity_terpakai);
    }

    public function getIsAvailableAttribute(): bool
    {
        return $this->quantity === null || $this->quantity_terpakai < $this->quantity;
    }

    public function getHargaAktifAttribute(): int
    {
        return $this->harga_promo ?? $this->harga_asli;
    }

    public function getHasPromoAttribute(): bool
    {
        return $this->harga_promo !== null && $this->harga_promo < $this->harga_asli;
    }
}
