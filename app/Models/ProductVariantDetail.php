<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'is_active',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'harga_asli' => 'integer',
            'harga_promo' => 'integer',
            'berat_gram' => 'integer',
            'quantity' => 'integer',
            'quantity_terpakai' => 'integer',
            'is_active' => 'boolean',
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('is_active'), true);
    }

    public function hasOrderHistory(): bool
    {
        return $this->orderItems()->exists();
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
        return $this->is_active
            && ($this->quantity === null || $this->quantity_terpakai < $this->quantity);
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
