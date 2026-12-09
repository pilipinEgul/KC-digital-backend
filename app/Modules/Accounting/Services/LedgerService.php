<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Services;

use App\Modules\Accounting\Models\Account;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The t → l half of the i → t → l flow: turns a money transaction
 * (kc_t_transactions) into a balanced double-entry posting in the ledger
 * (kc_l_journal_*), which the reports read from.
 */
final class LedgerService
{
    /**
     * Default debit/credit account codes per transaction kind.
     * Each is [debitAccountCode, creditAccountCode].
     */
    private const POSTING_MAP = [
        'sale' => ['1010', '4010'],      // DR Cash           CR Service Revenue
        'payment' => ['1010', '1100'],   // DR Cash           CR Accounts Receivable
        'purchase' => ['1500', '1010'],  // DR Equipment      CR Cash
        'payout' => ['5120', '1010'],    // DR Creator Payout CR Cash
        'payroll' => ['6100', '1010'],   // DR Salaries       CR Cash
        'refund' => ['4010', '1010'],    // DR Service Revenue CR Cash
    ];

    private const CATEGORY_MAP = [
        'sale' => 'Revenue',
        'payment' => 'Revenue',
        'purchase' => 'Expense',
        'payout' => 'Expense',
        'payroll' => 'Payroll',
        'refund' => 'Loss',
        'other' => 'Other',
    ];

    /**
     * Post a transaction to the ledger. Pass explicit $lines
     * ([['account_code' => '1010', 'debit' => 100], ...]) or let the default
     * map derive a 2-line balanced entry from the transaction's kind + amount.
     */
    public function post(Transaction $txn, ?array $lines = null): JournalEntry
    {
        if ($txn->status === 'posted') {
            throw new RuntimeException("Transaction {$txn->txn_no} is already posted.");
        }

        $lines ??= $this->deriveLines($txn);
        $this->assertBalanced($lines);

        return DB::transaction(function () use ($txn, $lines): JournalEntry {
            $date = Carbon::parse($txn->occurred_on);
            $seq = JournalEntry::query()->where('ref', 'like', "JE-{$date->year}-%")->count() + 1;

            $entry = JournalEntry::create([
                'ref' => sprintf('JE-%d-%03d', $date->year, $seq),
                'date' => $date->toDateString(),
                'memo' => $txn->memo ?: ucfirst($txn->kind)." — {$txn->txn_no}",
                'category' => self::CATEGORY_MAP[$txn->kind] ?? 'Other',
                'source' => 'transaction',
                'transaction_id' => $txn->id,
                'created_by' => $txn->created_by,
            ]);

            $accounts = Account::query()->pluck('name', 'code');
            foreach (array_values($lines) as $position => $line) {
                $code = $line['account_code'] ?? null;
                $entry->lines()->create([
                    'account' => $line['account'] ?? ($accounts[$code] ?? $code ?? 'Unknown'),
                    'account_code' => $code,
                    'debit' => (float) ($line['debit'] ?? 0),
                    'credit' => (float) ($line['credit'] ?? 0),
                    'position' => $position,
                ]);
            }

            $txn->forceFill(['journal_entry_id' => $entry->id, 'status' => 'posted'])->save();

            return $entry->load('lines');
        });
    }

    /** Derive a simple two-line entry from the transaction kind + amount. */
    private function deriveLines(Transaction $txn): array
    {
        [$dr, $cr] = self::POSTING_MAP[$txn->kind]
            ?? throw new RuntimeException("No default posting for kind '{$txn->kind}' — pass explicit lines.");

        $amount = (float) $txn->amount;

        return [
            ['account_code' => $dr, 'debit' => $amount, 'credit' => 0],
            ['account_code' => $cr, 'debit' => 0, 'credit' => $amount],
        ];
    }

    private function assertBalanced(array $lines): void
    {
        $debit = array_sum(array_map(fn ($l) => (float) ($l['debit'] ?? 0), $lines));
        $credit = array_sum(array_map(fn ($l) => (float) ($l['credit'] ?? 0), $lines));

        if (round($debit, 2) !== round($credit, 2) || $debit <= 0) {
            throw new RuntimeException('Ledger posting must balance (Σ debit = Σ credit) and be non-zero.');
        }
    }

    /**
     * Trial balance for reports: net debit/credit per account across the ledger.
     *
     * @return array<int, array{code:?string, account:string, debit:float, credit:float}>
     */
    public function trialBalance(): array
    {
        return DB::table('kc_l_journal_lines')
            ->selectRaw('account_code, account, SUM(debit) as debit, SUM(credit) as credit')
            ->groupBy('account_code', 'account')
            ->orderBy('account_code')
            ->get()
            ->map(fn ($r) => [
                'code' => $r->account_code,
                'account' => $r->account,
                'debit' => (float) $r->debit,
                'credit' => (float) $r->credit,
            ])
            ->all();
    }
}
