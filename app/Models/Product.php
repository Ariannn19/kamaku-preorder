<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        'maks_qty_per_order',
        'is_po_closed_manual',
        'status_katalog',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_buka_po' => 'datetime',
            'tanggal_tutup_po' => 'datetime',
            'maks_qty_per_order' => 'integer',
            'is_po_closed_manual' => 'boolean',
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

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getPoStatusAttribute(): string
    {

        if ($this->is_po_closed_manual || $this->status_katalog === 'diarsipkan') {
            return 'closed';
        }

        $now = now();

        if ($this->tanggal_tutup_po !== null && $now->greaterThan($this->tanggal_tutup_po)) {
            return 'closed';
        }

        if ($this->event_id !== null) {
            $event = $this->event;

            if ($event === null || $now->greaterThan($event->tanggal_berakhir->copy()->endOfDay())) {
                return 'closed';
            }
        }

        if ($this->tanggal_buka_po !== null && $now->lessThan($this->tanggal_buka_po)) {
            return 'coming_soon';
        }

        if ($this->tanggal_buka_po !== null && $now->lessThan($this->tanggal_buka_po)) {
            return 'coming_soon';
        }

        if ($this->variants->isNotEmpty()) {
            $hasAvailableVariant = $this->variants->contains(
                fn ($variant) => $variant->kuota_po === null || $variant->kuota_terpakai < $variant->kuota_po
            );

            if (! $hasAvailableVariant) {
                return 'closed';
            }
        }

        return 'open';
    }
}
