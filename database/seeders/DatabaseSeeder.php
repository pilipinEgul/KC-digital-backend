<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Accounting\Services\LedgerService;
use App\Modules\Brand\Models\Brand;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

final class DatabaseSeeder extends Seeder
{
    /** account name => chart-of-accounts code (kc_i_accounts). */
    private const ACCOUNT_CODE = [
        'Cash in Bank' => '1010',
        'Accounts Receivable' => '1100',
        'Office & Studio Equipment' => '1500',
        'Withholding Tax Payable' => '2110',
        'SSS / PhilHealth / Pag-IBIG Payable' => '2120',
        'Service Revenue' => '4010',
        'Salaries & Wages Expense' => '6100',
        'Bad Debts Expense' => '6400',
    ];

    public function run(): void
    {
        // Baseline RBAC roles.
        foreach (['superadmin', 'admin', 'employee', 'brand', 'creator'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        // kc_i_accounts — Chart of Accounts (SETUP).
        $this->call(AccountSeeder::class);

        // Demo accounts (password: "password").
        $demo = [
            ['superadmin@kc.example', 'KC Super Admin', 'superadmin'],
            ['admin@kc.example', 'KC Admin', 'admin'],
            ['employee@kc.example', 'Demo Employee', 'employee'],
            ['brand@kc.example', 'Demo Brand', 'brand'],
            ['creator@kc.example', 'Demo Creator', 'creator'],
        ];

        $brandOwner = null;
        foreach ($demo as [$email, $name, $role]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => 'password', 'is_active' => true],
            );
            $user->syncRoles([$role]);
            if ($role === 'brand') {
                $brandOwner = $user;
            }
        }

        // A few brands owned by the demo brand account.
        if ($brandOwner !== null && Brand::query()->count() === 0) {
            Brand::factory()->count(4)->create(['owner_id' => $brandOwner->id]);
        }

        // Sample general-journal entries (double-entry bookkeeping).
        if (JournalEntry::query()->count() === 0) {
            $author = User::query()->where('email', 'admin@kc.example')->value('id');

            $entries = [
                [
                    'ref' => 'JE-2025-014', 'date' => '2025-10-15', 'category' => 'Payroll',
                    'memo' => 'To record payroll for the Oct 1–15 cycle (18 employees).',
                    'lines' => [
                        ['account' => 'Salaries & Wages Expense', 'debit' => 980000],
                        ['account' => 'Cash in Bank', 'credit' => 803600],
                        ['account' => 'Withholding Tax Payable', 'credit' => 96400],
                        ['account' => 'SSS / PhilHealth / Pag-IBIG Payable', 'credit' => 80000],
                    ],
                ],
                [
                    'ref' => 'JE-2025-013', 'date' => '2025-10-03', 'category' => 'Revenue',
                    'memo' => 'Collection of payment — Cleah Shop (brand identity + Shopify build).',
                    'lines' => [
                        ['account' => 'Cash in Bank', 'debit' => 620000],
                        ['account' => 'Service Revenue', 'credit' => 620000],
                    ],
                ],
                [
                    'ref' => 'JE-2025-010', 'date' => '2025-08-30', 'category' => 'Loss',
                    'memo' => 'Write-off of Orbit Co. receivable unpaid over 90 days.',
                    'lines' => [
                        ['account' => 'Bad Debts Expense', 'debit' => 86000],
                        ['account' => 'Accounts Receivable', 'credit' => 86000],
                    ],
                ],
            ];

            foreach ($entries as $data) {
                $entry = JournalEntry::create([
                    'ref' => $data['ref'],
                    'date' => $data['date'],
                    'memo' => $data['memo'],
                    'category' => $data['category'],
                    'created_by' => $author,
                ]);
                foreach ($data['lines'] as $position => $line) {
                    $entry->lines()->create([
                        'account' => $line['account'],
                        'account_code' => self::ACCOUNT_CODE[$line['account']] ?? null,
                        'debit' => $line['debit'] ?? 0,
                        'credit' => $line['credit'] ?? 0,
                        'position' => $position,
                    ]);
                }
            }
        }

        // kc_t_ demo transactions — each auto-posts to the kc_l_ ledger,
        // demonstrating the i → t → l flow end to end.
        if (Transaction::query()->count() === 0) {
            $author = User::query()->where('email', 'admin@kc.example')->value('id');
            $ledger = app(LedgerService::class);
            $demo = [
                ['sale', 620000, '2026-11-26', 'Cleah Shop', 'brand', 'Q4 brand identity + Shopify build'],
                ['payout', 192000, '2026-11-25', '500+ Creators', 'creator', 'TikTok & Shopee live-selling milestone batch'],
                ['purchase', 48000, '2026-11-20', 'Vertex Supply', 'vendor', 'Studio lighting kit'],
            ];
            foreach ($demo as $i => [$kind, $amount, $date, $party, $ptype, $memo]) {
                $txn = Transaction::create([
                    'txn_no' => sprintf('TXN-2026-%04d', $i + 1),
                    'kind' => $kind,
                    'direction' => in_array($kind, ['sale', 'payment'], true) ? 'inflow' : 'outflow',
                    'party_type' => $ptype,
                    'party_name' => $party,
                    'amount' => $amount,
                    'currency' => 'PHP',
                    'status' => 'pending',
                    'occurred_on' => $date,
                    'memo' => $memo,
                    'created_by' => $author,
                ]);
                $ledger->post($txn);
            }
        }
    }
}
