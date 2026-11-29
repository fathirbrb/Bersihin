<?php

namespace App\Models\Concerns;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait TampilanPesanan
{
    // Langkah, kelas, label pendek, label progres
    private const TAHAP = [
        'menunggu'   => [1, 's-tunggu', 'Menunggu', 'Menunggu petugas'],
        'diterima'   => [2, 's-jalan', 'Diterima', 'Diterima, belum mulai'],
        'dikerjakan' => [3, 's-jalan', 'Dikerjakan', 'Sedang dikerjakan'],
        'selesai'    => [4, 's-beres', 'Selesai', 'Selesai'],
        'dibatalkan' => [0, 's-batal', 'Dibatalkan', 'Dibatalkan'],
    ];

    protected function langkah(): Attribute
    {
        return Attribute::get(fn () => self::TAHAP[$this->status][0]);
    }

    protected function persen(): Attribute
    {
        return Attribute::get(fn () => $this->langkah * 25);
    }

    protected function kelasStatus(): Attribute
    {
        return Attribute::get(fn () => self::TAHAP[$this->status][1]);
    }

    protected function labelStatus(): Attribute
    {
        return Attribute::get(fn () => self::TAHAP[$this->status][2]);
    }

    protected function labelLangkah(): Attribute
    {
        return Attribute::get(fn () => self::TAHAP[$this->status][3]);
    }

    protected function jamTampil(): Attribute
    {
        return Attribute::get(fn () => str_replace(':', '.', substr($this->jam_mulai, 0, 5)));
    }

    protected function jamSelesai(): Attribute
    {
        return Attribute::get(fn () => Carbon::parse($this->jam_mulai)->addHours($this->durasi_jam)->format('H.i'));
    }
}
