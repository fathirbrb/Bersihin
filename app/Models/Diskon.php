<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Diskon extends Model
{
    protected $table = 'diskon';

    protected $fillable = [
        'nama',
        'persen',
        'tanggal_mulai',
        'tanggal_berakhir',
        'aktif',
        'paket_layanan_id',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_berakhir' => 'date',
        'aktif' => 'boolean',
    ];

    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketLayanan::class);
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class);
    }

    public function scopeBerlaku(Builder $query): void
    {
        $query->where('aktif', true)
            ->whereDate('tanggal_mulai', '<=', today())
            ->whereDate('tanggal_berakhir', '>=', today());
    }

    public function masihBerlaku(): bool
    {
        return $this->aktif
            && $this->tanggal_mulai <= today()
            && $this->tanggal_berakhir >= today();
    }

    public function hitungPotongan($harga): float
    {
        return round($harga * $this->persen / 100, 2);
    }
}