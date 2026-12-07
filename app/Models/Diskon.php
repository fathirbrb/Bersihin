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
        'kode',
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
        return $this->belongsTo(PaketLayanan::class, 'paket_layanan_id');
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
            && $this->tanggal_mulai->lte(today())
            && $this->tanggal_berakhir->gte(today());
    }

    public function hitungPotongan($harga): float
    {
        return round($harga * $this->persen / 100, 2);
    }

    // Label status untuk tabel admin
    public function status(): string
    {
        return match (true) {
            ! $this->aktif => 'Nonaktif',
            $this->tanggal_berakhir->lt(today()) => 'Kedaluwarsa',
            $this->tanggal_mulai->gt(today()) => 'Belum mulai',
            default => 'Berlaku',
        };
    }

    // Null kalau kode boleh dipakai untuk pesanan ini
    public function alasanDitolak(Pesanan $pesanan): ?string
    {
        if (! $this->aktif) {
            return 'Kode promo ini sudah dinonaktifkan.';
        }
        if ($this->tanggal_berakhir->lt(today())) {
            return 'Kode promo ini sudah kedaluwarsa sejak ' . $this->tanggal_berakhir->translatedFormat('d F Y') . '.';
        }
        if ($this->tanggal_mulai->gt(today())) {
            return 'Kode promo ini baru bisa dipakai mulai ' . $this->tanggal_mulai->translatedFormat('d F Y') . '.';
        }
        if ($this->paket_layanan_id && $this->paket_layanan_id !== $pesanan->paket_layanan_id) {
            return 'Kode promo ini hanya untuk paket ' . ($this->paket->nama_paket ?? 'lain') . '.';
        }

        $sudahDipakai = Pesanan::where('pelanggan_id', $pesanan->pelanggan_id)
            ->where('diskon_id', $this->id)
            ->where('id', '!=', $pesanan->id)
            ->where('status', '!=', 'dibatalkan')
            ->exists();

        return $sudahDipakai ? 'Kamu sudah memakai kode ini di pesanan lain.' : null;
    }
}
