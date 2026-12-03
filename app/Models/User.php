<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nama',
        'email',
        'password',
        'no_hp',
        'foto',
        'role',
        'status_verifikasi',
        'saldo_wallet',
        'status_akun',
        'terakhir_aktif_pada',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password'            => 'hashed',
            'saldo_wallet'        => 'decimal:2',
            'terakhir_aktif_pada' => 'datetime',
        ];
    }

    public function pesananPelanggan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'pelanggan_id');
    }

    public function pesananPetugas(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'petugas_id');
    }

    public function walletTransaksi(): HasMany
    {
        return $this->hasMany(WalletTransaksi::class, 'petugas_id');
    }

    public function payout(): HasMany
    {
        return $this->hasMany(Payout::class, 'petugas_id');
    }

    // Nonaktifkan akun jika melewati batas hari tidak aktif
    public function nonaktifkanJikaTidakAktif(int $hari = 30): bool
    {
        if ($this->status_akun === 'nonaktif') {
            return true;
        }

        $acuan = $this->terakhir_aktif_pada ?? $this->created_at;
        if ($acuan && $acuan->lte(now()->subDays($hari))) {
            $this->forceFill(['status_akun' => 'nonaktif'])->save();
            return true;
        }

        return false;
    }

    // Sinkronisasi massal akun yang tidak aktif
    public static function nonaktifkanAkunTidakAktif(int $hari = 30): int
    {
        $batas = now()->subDays($hari);

        return static::where('status_akun', 'aktif')
            ->where(function ($query) use ($batas) {
                $query->where('terakhir_aktif_pada', '<=', $batas)
                    ->orWhere(function ($q) use ($batas) {
                        $q->whereNull('terakhir_aktif_pada')
                            ->where('created_at', '<=', $batas);
                    });
            })
            ->update(['status_akun' => 'nonaktif']);
    }

    // Perbarui waktu aktivitas terakhir secara hemat
    public function catatAktivitas(): void
    {
        if (!$this->terakhir_aktif_pada || $this->terakhir_aktif_pada->lte(now()->subMinutes(5))) {
            $this->forceFill(['terakhir_aktif_pada' => now()])->saveQuietly();
        }
    }

    public function dashboardRouteName(): ?string
    {
        return match ($this->role) {
            'admin' => 'admin.beranda',
            'petugas' => 'petugas.dashboard',
            'pelanggan' => 'pelanggan.beranda',
            default => null,
        };
    }
}
