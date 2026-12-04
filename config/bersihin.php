<?php

return [
    'bank' => [
        'nama' => env('BANK_NAMA'),
        'nomor' => env('BANK_NOMOR'),
        'atas_nama' => env('BANK_ATAS_NAMA'),
    ],
    'wallet' => [
        'fee_persen' => (int) env('WALLET_FEE_PERSEN', 10),
        'min_payout' => (int) env('WALLET_MIN_PAYOUT', 500000),
    ],
    'storage' => [
        'bukti_disk' => env('BERSIHIN_BUKTI_DISK', 'local'),
        'foto_disk' => env('BERSIHIN_FOTO_DISK', 'public'),
    ],
];
