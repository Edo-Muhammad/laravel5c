<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['booking_id', 'level', 'seats', 'note', 'status'])]
class OpenMatch extends Model
{
    protected $attributes = ['status' => 'open'];

    protected function casts(): array
    {
        return ['seats' => 'integer'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function players(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'match_players')->withTimestamps();
    }

    /** Booking masih terkonfirmasi dan belum mulai. */
    public function scopeUpcoming(Builder $query): void
    {
        $query->whereHas('booking', fn ($booking) => $booking->where('status', 'confirmed')
            ->where(fn ($q) => $q->where('booking_date', '>', today()->toDateString())
                ->orWhere(fn ($today) => $today->where('booking_date', today()->toDateString())->where('start_time', '>', now()->format('H:i:s')))));
    }

    public function seatsLeft(): int
    {
        return max(0, $this->seats - $this->players->count());
    }
}
