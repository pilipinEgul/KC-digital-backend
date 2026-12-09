<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Models;

use App\Modules\Shared\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A money transaction (kc_t_transactions). When posted, LedgerService writes a
 * balanced kc_l_ journal entry and links it via `journal_entry_id`.
 *
 * @property string $txn_no
 * @property string $kind       sale|purchase|payment|payout|payroll|refund|other
 * @property string $direction  inflow|outflow
 * @property string $status     pending|posted|void
 */
final class Transaction extends Model
{
    use HasUuid;

    protected $table = 'kc_t_transactions';

    protected $fillable = [
        'txn_no',
        'kind',
        'direction',
        'party_type',
        'party_id',
        'party_name',
        'amount',
        'currency',
        'status',
        'occurred_on',
        'memo',
        'journal_entry_id',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'occurred_on' => 'immutable_date',
    ];

    /** The ledger entry this transaction posted (null until posted). */
    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }
}
