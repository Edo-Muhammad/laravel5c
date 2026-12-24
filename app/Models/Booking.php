<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Casts\TimeOnly;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

#[Fillable(['code', 'checked_in_at', 'rescheduled_at', 'cancelled_at', 'cancel_reason', 'user_id', 'court_id', 'schedule_id', 'booking_date', 'start_time', 'end_time', 'total_price', 'status'])]
class Booking extends Model
{
    use HasFactory;

    protected $attributes = ['status' => 'pending'];

    protected static function booted(): void
    {
        static::creating(fn (Booking $booking) => $booking->code ??= self::newCode());
    }

    /** Kode tiket acak tanpa huruf dan angka yang mirip (0/O, 1/I/L). */
    public static function newCode(): string
    {
        do {
            $code = collect(range(1, 8))->map(fn () => 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'[random_int(0, 30)])->implode('');
        } while (DB::table('bookings')->where('code', $code)->exists());

        return $code;
    }

    protected function casts(): array
    {
        return [
            'booking_date' => DateOnly::class,
            'start_time' => TimeOnly::class,
            'end_time' => TimeOnly::class,
            'total_price' => 'decimal:2',
            'checked_in_at' => 'datetime',
            'rescheduled_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function openMatch(): HasOne
    {
        return $this->hasOne(OpenMatch::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function startsAt(): CarbonImmutable
    {
        return $this->booking_date->setTimeFromTimeString($this->start_time);
    }

    public function endsAt(): CarbonImmutable
    {
        return $this->booking_date->setTimeFromTimeString($this->end_time);
    }

    /** Hanya data yang boleh dilihat pengguna ini. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        match ($user->role) {
            'admin' => null,
            'owner' => $query->whereHas('court.venue', fn ($venue) => $venue->where('owner_id', $user->id)),
            default => $query->where('user_id', $user->id),
        };
    }
}
