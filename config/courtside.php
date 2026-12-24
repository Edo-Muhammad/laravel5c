<?php

return [
    // Pengembalian dana bila customer membatalkan: jam sebelum main => persen refund.
    'refund_policy' => [24 => 100, 6 => 50],

    // Batas paling lambat pindah jadwal, dalam jam sebelum main.
    'reschedule_hours' => 12,

    // Check-in dibuka sekian menit sebelum jam main.
    'checkin_minutes' => 60,
];
