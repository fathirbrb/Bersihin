<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletTransaksi extends Model
{
    protected $table = 'wallet_transaksi';

    protected $fillable = [
        'petugas_id',
        'pesanan_id',
        'tipe',
        'jumlah_kotor',
        'fee_sistem',
        'jumlah_bersih',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_kotor'  => 'decimal:2',
            'fee_sistem'    => 'decimal:2',
            'jumlah_bersih' => 'decimal:2',
        ];
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }
}
