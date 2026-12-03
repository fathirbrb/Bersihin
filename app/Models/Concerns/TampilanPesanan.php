<?php

namespace App\Models\Concerns;

use Carbon\Carbon;

trait TampilanPesanan
{
    public function getLangkahAttribute(): int
    {
        return match ($this->status) {
            'menunggu'   => 1,
            'diterima'   => 2,
            'dikerjakan' => 3,
            'selesai'    => 4,
            'dibatalkan' => 0,
            default      => 1,
        };
    }

    public function getPersenAttribute(): int
    {
        return $this->langkah * 25;
    }

    public function getLabelStatusAttribute(): string
    {
        return match ($this->status) {
            'menunggu'   => 'Menunggu',
            'diterima'   => 'Diterima',
            'dikerjakan' => 'Dikerjakan',
            'selesai'    => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default      => ucfirst($this->status),
        };
    }

    public function getKeteranganProgresAttribute(): string
    {
        return match ($this->status) {
            'menunggu'   => 'Menunggu petugas',
            'diterima'   => 'Diterima, belum mulai',
            'dikerjakan' => 'Sedang dikerjakan',
            'selesai'    => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default      => ucfirst($this->status),
        };
    }

    public function getKelasStatusAttribute(): string
    {
        return match ($this->status) {
            'menunggu'               => 's-tunggu',
            'diterima', 'dikerjakan' => 's-jalan',
            'selesai'                => 's-beres',
            'dibatalkan'             => 's-batal',
            default                  => 's-jalan',
        };
    }

    public function getJamSelesaiAttribute(): string
    {
        $tanggal = $this->tanggal ? $this->tanggal->format('Y-m-d') . ' ' : '';

        return Carbon::parse($tanggal . $this->jam_mulai)
            ->addHours((int) $this->durasi_jam)
            ->format('H.i');
    }
}
