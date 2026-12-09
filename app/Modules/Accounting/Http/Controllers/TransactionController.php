<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Accounting\Services\LedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * kc_t_transactions — create a money transaction and (by default) post it
 * straight to the kc_l_ ledger. This is the t → l step of i → t → l.
 */
final class TransactionController extends Controller
{
    /** Direction implied by each kind unless overridden. */
    private const DIRECTION = [
        'sale' => 'inflow', 'payment' => 'inflow', 'refund' => 'outflow',
        'purchase' => 'outflow', 'payout' => 'outflow', 'payroll' => 'outflow', 'other' => 'inflow',
    ];

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => Transaction::query()
                ->with('journalEntry:id,ref')
                ->orderByDesc('occurred_on')
                ->orderByDesc('created_at')
                ->limit((int) $request->integer('limit', 100))
                ->get(),
        ]);
    }

    public function store(Request $request, LedgerService $ledger): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'in:sale,payment,purchase,payout,payroll,refund,other'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'occurred_on' => ['required', 'date'],
            'party_type' => ['nullable', 'in:brand,customer,creator,employee,partner,vendor'],
            'party_name' => ['nullable', 'string', 'max:190'],
            'memo' => ['nullable', 'string', 'max:2000'],
            // Optional explicit ledger lines; otherwise derived from kind.
            'lines' => ['nullable', 'array', 'min:2'],
            'lines.*.account_code' => ['required_with:lines', 'string', 'max:16'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $year = Carbon::parse($data['occurred_on'])->year;
        $seq = Transaction::query()->where('txn_no', 'like', "TXN-{$year}-%")->count() + 1;

        $txn = Transaction::create([
            'txn_no' => sprintf('TXN-%d-%04d', $year, $seq),
            'kind' => $data['kind'],
            'direction' => self::DIRECTION[$data['kind']],
            'party_type' => $data['party_type'] ?? null,
            'party_name' => $data['party_name'] ?? null,
            'amount' => $data['amount'],
            'currency' => 'PHP',
            'status' => 'pending',
            'occurred_on' => $data['occurred_on'],
            'memo' => $data['memo'] ?? null,
            'created_by' => $request->user()?->id,
        ]);

        // Post to the ledger (auto-balanced from the kind, or explicit lines).
        $entry = $ledger->post($txn, $data['lines'] ?? null);

        return response()->json([
            'data' => $txn->fresh('journalEntry'),
            'ledger_entry' => ['ref' => $entry->ref, 'id' => $entry->id],
        ], 201);
    }

    /** Trial balance report, straight from the ledger. */
    public function trialBalance(LedgerService $ledger): JsonResponse
    {
        $rows = $ledger->trialBalance();

        return response()->json([
            'data' => $rows,
            'totals' => [
                'debit' => array_sum(array_column($rows, 'debit')),
                'credit' => array_sum(array_column($rows, 'credit')),
            ],
        ]);
    }
}
