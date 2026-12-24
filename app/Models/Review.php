<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'booking_id', 'rating', 'comment'])]
class Review extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** Hanya data yang boleh dilihat pengguna ini. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('booking', fn ($booking) => $booking->visibleTo($user));
    }
}
