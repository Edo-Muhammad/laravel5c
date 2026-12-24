<?php

namespace App\Console\Commands;

use App\Models\Court;
use App\Services\ScheduleGenerator;
use Illuminate\Console\Command;

class GenerateSchedules extends Command
{
    protected $signature = 'courtside:generate-schedules {--days=14 : Jumlah hari ke depan}';

    protected $description = 'Siapkan slot jadwal untuk semua lapangan aktif';

    public function handle(ScheduleGenerator $generator): int
    {
        $days = max(1, min(60, (int) $this->option('days')));
        $created = Court::with('venue')->where('status', 'available')
            ->whereHas('venue', fn ($venue) => $venue->where('status', 'active'))->get()
            ->sum(fn (Court $court) => $generator->generate($court, today(), today()->addDays($days)));
        $this->info("Slot baru: $created.");

        return self::SUCCESS;
    }
}
