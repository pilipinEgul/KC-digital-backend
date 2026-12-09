<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Models;

use App\Modules\Shared\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A double-entry journal entry. Its lines must balance (Σ debit = Σ credit).
 *
 * @property string $id
 * @property string $ref
 * @property string $memo
 * @property string $category
 */
final class JournalEntry extends Model
{
    use HasUuid;

    protected $table = 'kc_l_journal_entries';

    protected $fillable = [
        'ref',
        'date',
        'memo',
        'category',
        'source',
        'transaction_id',
        'created_by',
    ];

    protected $casts = [
        'date' => 'immutable_date',
        'created_at' => 'immutable_datetime',
        'updated_at' => 'immutable_datetime',
    ];

    /** The debit/credit lines that make up this entry. */
    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class)->orderBy('position');
    }
}
