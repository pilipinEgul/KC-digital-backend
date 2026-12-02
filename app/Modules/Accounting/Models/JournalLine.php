<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Models;

use App\Modules\Shared\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of a journal entry — an account debited OR credited.
 *
 * @property string $account
 * @property string $debit
 * @property string $credit
 */
final class JournalLine extends Model
{
    use HasUuid;

    protected $fillable = [
        'account',
        'debit',
        'credit',
        'position',
    ];

    protected $casts = [
        'debit' => 'decimal:2',
        'credit' => 'decimal:2',
    ];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }
}
