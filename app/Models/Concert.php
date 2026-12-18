<?php

namespace App\Models;

use Database\Factories\ConcertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'slug',
    'label',
    'title',
    'event_date',
    'editable_until',
    'venue',
    'regular_price',
    'vip_price',
    'is_active',
])]
class Concert extends Model
{
    /** @use HasFactory<ConcertFactory> */
    use HasFactory;

    #[Scope]
    protected function available(Builder $query): void
    {
        $query->where('is_active', true)
            ->where('editable_until', '>', now());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'editable_until' => 'datetime',
            'is_active' => 'boolean',
            'regular_price' => 'integer',
            'vip_price' => 'integer',
        ];
    }
}
