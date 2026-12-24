<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Casts\TimeOnly;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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

    /** Customer yang ingin diberi tahu bila slot ini kosong lagi. */
    public function waitingUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'waitlists')->withTimestamps();
    }

    /** Slot kosong pada tanggal itu yang jam mulainya belum lewat. */
    public function scopeBookableOn(Builder $query, CarbonInterface $date): void
    {
        $query->where('status', 'available')->where('date', $date->toDateString())
            ->when($date->isToday(), fn ($q) => $q->where('start_time', '>', now()->format('H:i:s')));
    }

    public function isBookable(): bool
    {
        return $this->status === 'available' && $this->startsAt()->isFuture();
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
