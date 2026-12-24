<?php

namespace App\Models;

use App\Casts\TimeOnly;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['owner_id', 'name', 'address', 'city', 'latitude', 'longitude', 'open_time', 'close_time', 'status'])]
class Venue extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['open_time' => TimeOnly::class, 'close_time' => TimeOnly::class];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function courts(): HasMany
    {
        return $this->hasMany(Court::class);
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(VenuePhoto::class)->orderByDesc('is_cover')->orderBy('id');
    }

    public function pricingRules(): HasMany
    {
        return $this->hasMany(PricingRule::class);
    }

    /** Semua pemesanan di venue ini, lewat lapangannya. */
    public function bookings(): HasManyThrough
    {
        return $this->hasManyThrough(Booking::class, Court::class);
    }

    /** Dihitung dari ulasan, tidak disimpan sebagai kolom. */
    public function averageRating(): ?float
    {
        $rating = Review::whereHas('booking.court', fn ($q) => $q->where('venue_id', $this->id))->avg('rating');

        return $rating === null ? null : round((float) $rating, 1);
    }

    /** Hanya data yang boleh dilihat pengguna ini. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        match ($user->role) {
            'admin' => null,
            'owner' => $query->where('owner_id', $user->id),
            default => $query->where('status', 'active'),
        };
    }
}
