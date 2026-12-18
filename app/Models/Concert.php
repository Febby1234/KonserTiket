<?php

namespace App\Models;

use Database\Factories\ConcertFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Concert extends Model
{
    /** @use HasFactory<ConcertFactory> */
    use HasFactory;

    protected $fillable = [
        'slug',
        'title',
        'event_date',
        'venue',
        'regular_price',
        'vip_price',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'regular_price' => 'integer',
            'vip_price' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
