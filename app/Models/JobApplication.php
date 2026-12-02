<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    protected $fillable = [
        'job_vacancy_id',
        'name',
        'email',
        'phone',
        'location',
        'portfolio_url',
        'facebook_url',
        'resume_url',
        'experience',
        'expected_salary',
        'available_from',
        'message',
        'status',
    ];

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(JobVacancy::class, 'job_vacancy_id');
    }
}
