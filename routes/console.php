<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('users:nonaktifkan-tidak-aktif', function () {
    $jumlah = User::nonaktifkanAkunTidakAktif(30);
    $this->info("Akun dinonaktifkan: {$jumlah}");
})->purpose('Nonaktifkan user yang tidak aktif selama 30 hari');

Schedule::command('users:nonaktifkan-tidak-aktif')->daily();
