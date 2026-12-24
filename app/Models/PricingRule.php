<?php

namespace App\Models;

use App\Casts\TimeOnly;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['venue_id', 'name', 'days', 'start_time', 'end_time', 'percent'])]
class PricingRule extends Model
{
    protected function casts(): array
    {
        return ['start_time' => TimeOnly::class, 'end_time' => TimeOnly::class, 'percent' => 'integer'];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    /** Berlaku untuk slot yang mulai di dalam rentang [start_time, end_time). */
    public function matches(CarbonInterface $date, string $start): bool
    {
        $dayMatches = match ($this->days) {
            'weekday' => $date->isWeekday(),
            'weekend' => $date->isWeekend(),
            default => true,
        };

        return $dayMatches && $start >= $this->start_time && $start < $this->end_time;
    }
}
