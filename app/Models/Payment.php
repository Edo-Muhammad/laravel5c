<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['booking_id', 'method', 'amount', 'refund_amount', 'status', 'proof', 'paid_at'])]
class Payment extends Model
{
    use HasFactory;

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'refund_amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** Uang yang sudah diterima, termasuk booking batal yang refund-nya tidak penuh. */
    public function scopeReceived(Builder $query): void
    {
        $query->whereIn('status', ['paid', 'refunded'])->whereColumn('amount', '>', 'refund_amount');
    }

    /** Jumlah yang tetap menjadi pendapatan setelah refund. */
    public function netAmount(): float
    {
        return (float) $this->amount - (float) $this->refund_amount;
    }

    /** Hanya data yang boleh dilihat pengguna ini. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('booking', fn ($booking) => $booking->visibleTo($user));
    }
}
