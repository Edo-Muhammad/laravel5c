<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['venue_id', 'path', 'is_cover'])]
class VenuePhoto extends Model
{
    protected function casts(): array
    {
        return ['is_cover' => 'boolean'];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function url(): string
    {
        return asset('storage/'.$this->path);
    }
}
