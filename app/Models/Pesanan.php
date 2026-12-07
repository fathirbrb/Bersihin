<?php

namespace App\Models;

use App\Models\Concerns\TampilanPesanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pesanan extends Model
{
    use HasFactory;
    use TampilanPesanan;

    protected $table = 'pesanan';

    protected $fillable = [
        'pelanggan_id',
        'petugas_id',
        'paket_layanan_id',
        'alamat',
        'tanggal',
        'jam_mulai',
        'durasi_jam',
        'catatan',
        'total_harga',
        'status',
        'diskon_id',
        'harga_awal',
        'potongan',
        'harga_akhir',
    ];

    protected function casts(): array
    {
        return [
            'tanggal'     => 'date',
            'total_harga' => 'decimal:2',
        ];
    }

    // Menunggu, belum diambil, belum lewat
    public function scopeBisaDiambil(Builder $query): void
    {
        $query->where('status', 'menunggu')
            ->whereNull('petugas_id')
            ->whereDate('tanggal', '>=', today());
    }

    public function masihTerbuka(): bool
    {
        return $this->status === 'menunggu' && $this->petugas_id === null && ! $this->jadwalLewat();
    }

    public function jadwalLewat(): bool
    {
        return $this->tanggal->lt(today());
    }

    // Hari H atau sesudahnya
    public function jadwalTiba(): bool
    {
        return $this->tanggal->lte(today());
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelanggan_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function paketLayanan(): BelongsTo
    {
        return $this->belongsTo(PaketLayanan::class, 'paket_layanan_id');
    }

    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class, 'pesanan_id');
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'pesanan_id');
    }

    public function diskon(): BelongsTo
    {
        return $this->belongsTo(Diskon::class);
    }

    // Hitung ulang harga, null = tanpa diskon
    public function pakaiDiskon(?Diskon $diskon): void
    {
        $awal = $this->harga_awal ?? $this->total_harga;
        $potongan = $diskon ? $diskon->hitungPotongan($awal) : 0;

        $this->update([
            'diskon_id'   => $diskon?->id,
            'harga_awal'  => $awal,
            'potongan'    => $potongan,
            'harga_akhir' => $awal - $potongan,
            'total_harga' => $awal - $potongan,
        ]);
    }
}
