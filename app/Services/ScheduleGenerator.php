<?php

namespace App\Services;

use App\Models\Court;
use App\Models\PricingRule;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class ScheduleGenerator
{
    /**
     * Buat slot per jam sesuai jam buka venue. Slot yang sudah ada dibiarkan.
     *
     * @return int jumlah slot baru
     */
    public function generate(Court $court, CarbonInterface $from, CarbonInterface $to): int
    {
        $created = 0;
        $open = (int) substr($court->venue->open_time, 0, 2);
        $close = (int) substr($court->venue->close_time, 0, 2);

        for ($date = CarbonImmutable::parse($from)->startOfDay(); $date->lte($to); $date = $date->addDay()) {
            $existing = $court->schedules()->where('date', $date->toDateString())->get()->pluck('start_time');
            $rows = [];
            for ($hour = $open; $hour < $close; $hour++) {
                $start = sprintf('%02d:00', $hour);
                if ($existing->contains($start)) {
                    continue;
                }
                $rows[] = [
                    'court_id' => $court->id,
                    'date' => $date->toDateString(),
                    'start_time' => $start.':00',
                    'end_time' => sprintf('%02d:00:00', $hour + 1),
                    'price' => $this->priceFor($court, $date, $start),
                    'status' => 'available',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            Schedule::insert($rows);
            $created += count($rows);
        }

        return $created;
    }

    /**
     * Hitung ulang harga slot kosong mendatang. Slot yang sudah dipesan tidak berubah.
     *
     * @return int jumlah slot yang harganya berubah
     */
    public function reprice(Court $court): int
    {
        $changed = 0;
        foreach ($court->schedules()->where('status', 'available')->where('date', '>=', today()->toDateString())->get() as $slot) {
            $price = $this->priceFor($court, $slot->date, $slot->start_time);
            if ((float) $slot->price !== $price) {
                $changed += Schedule::whereKey($slot->id)->where('status', 'available')->update(['price' => $price]);
            }
        }

        return $changed;
    }

    protected function priceFor(Court $court, CarbonImmutable $date, string $start): float
    {
        $percent = $court->venue->pricingRules
            ->filter(fn (PricingRule $rule) => $rule->matches($date, $start))->sum('percent');
        $price = (float) $court->price_per_hour * max(10, 100 + $percent) / 100;

        // Bulatkan ke Rp 1.000 terdekat.
        return max(1000, round($price / 1000) * 1000);
    }
}
