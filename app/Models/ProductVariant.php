<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'nama_varian',
        'foto_varian',
        'is_active',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(ProductVariantDetail::class);
    }

    public function activeDetails(): HasMany
    {
        return $this->hasMany(ProductVariantDetail::class)
            ->where('product_variant_details.is_active', true);
    }

    public function orderItems(): HasManyThrough
    {
        return $this->hasManyThrough(
            OrderItem::class,
            ProductVariantDetail::class,
            'product_variant_id',
            'product_variant_detail_id'
        );
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('is_active'), true);
    }

    public function hasOrderHistory(): bool
    {
        return $this->orderItems()->exists();
    }
}
