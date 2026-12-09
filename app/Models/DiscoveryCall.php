<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscoveryCall extends Model
{
    protected $table = 'kc_i_discovery_calls';

    protected $fillable = [
        'contact_name',
        'contact_email',
        'company',
        'scheduled_for',
        'timezone',
        'notes',
        'meeting_link',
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
