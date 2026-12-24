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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['court_id', 'date', 'start_time', 'end_time', 'price', 'status'])]
class Schedule extends Model
{
    use HasFactory;

    protected $attributes = ['status' => 'available'];

    protected function casts(): array
    {
        return [
            'date' => DateOnly::class,
            'start_time' => TimeOnly::class,
            'end_time' => TimeOnly::class,
            'price' => 'decimal:2',
        ];
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /** Termasuk booking lama yang sudah dibatalkan. */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** Hanya satu booking aktif per slot. */
    public function activeBooking(): HasOne
    {
        return $this->hasOne(Booking::class)->where('status', '!=', 'cancelled');
    }

    public function startsAt(): CarbonImmutable
    {
        return $this->date->setTimeFromTimeString($this->start_time);
    }

    /** Hanya data yang boleh dilihat pengguna ini. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('court', fn ($court) => $court->visibleTo($user));
    }
}
