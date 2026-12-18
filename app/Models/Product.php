<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'event_id',
        'nama_produk',
        'narasi',
        'isi_paket',
        'tagline',
        'estimasi_produksi',
        'foto_produk',
        'size_chart',
        'tanggal_buka_po',
        'tanggal_tutup_po',
        'is_po_open',
        'status_katalog',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_buka_po' => 'datetime',
            'tanggal_tutup_po' => 'datetime',
            'is_po_open' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function variantDetails(): HasManyThrough
    {
        return $this->hasManyThrough(ProductVariantDetail::class, ProductVariant::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeGeneral(Builder $query): Builder
    {
        return $query->whereNull('event_id');
    }

    public function scopeForEvent(Builder $query): Builder
    {
        return $query->whereNotNull('event_id');
    }

    public function getIsGeneralAttribute(): bool
    {
        return $this->event_id === null;
    }

    public function getTanggalBukaEfektifAttribute(): ?Carbon
    {
        return $this->tanggal_buka_po ?? $this->event?->tanggal_mulai;
    }

    public function getTanggalTutupEfektifAttribute(): ?Carbon
    {
        return $this->tanggal_tutup_po ?? $this->event?->tanggal_berakhir;
    }

    public function getIsOtsAvailableAttribute(): bool
    {
        return $this->event_id !== null
            && (bool) $this->event?->is_ots_available
            && $this->po_status === 'open';
    }

    public function getPoStatusAttribute(): string
    {
        if ($this->status_katalog === 'diarsipkan' || ! $this->is_po_open) {
            return 'closed';
        }

        if ($this->event_id !== null && (! $this->event || ! $this->event->is_po_open)) {
            return 'closed';
        }

        $now = now();
        $tanggalBuka = $this->tanggal_buka_efektif;
        $tanggalTutup = $this->tanggal_tutup_efektif;

        if ($tanggalTutup !== null && $now->greaterThan($tanggalTutup)) {
            return 'closed';
        }

        if ($tanggalBuka !== null && $now->lessThan($tanggalBuka)) {
            return 'coming_soon';
        }

        $details = $this->relationLoaded('variantDetails')
            ? $this->variantDetails
            : ($this->relationLoaded('variants')
                ? $this->variants->flatMap(fn (ProductVariant $variant) => $variant->details)
                : $this->variantDetails()->get());

        if ($details->isNotEmpty() && ! $details->contains(fn (ProductVariantDetail $detail) => $detail->is_available)) {
            return 'closed';
        }

        return 'open';
    }
}
