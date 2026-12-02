<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscoveryCall extends Model
{
    protected $fillable = [
        'contact_name',
        'contact_email',
        'company',
        'scheduled_for',
        'timezone',
        'notes',
        'status',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'immutable_datetime',
        ];
    }
}
