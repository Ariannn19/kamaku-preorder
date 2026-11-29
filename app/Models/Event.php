<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nama_event',
        'deskripsi',
        'tanggal_mulai',
        'tanggal_berakhir',
        'lokasi_booth_ots',
        'banner_event',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_berakhir' => 'date',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function getIsActiveAttribute(): bool
    {
        if (! $this->tanggal_mulai || ! $this->tanggal_berakhir) {
            return false;
        }

        return now()->between(
            $this->tanggal_mulai->copy()->startOfDay(),
            $this->tanggal_berakhir->copy()->endOfDay()
        );
    }
}
